<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Announcement;
use App\Models\GalleryAlbum;
use App\Models\Material;
use App\Models\MaterialCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji materi, kegiatan, pengumuman & galeri (Tahap 06 — API-CONTRACTS C1–C35, P1–P7).
 * Mencakup draft tidak tampil publik, audience materi, file privat,
 * kuota/jendela pendaftaran, alt text galeri, dan endpoint publik.
 */
class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        Storage::fake('private');
    }

    private function createMaterial(Account $admin, array $overrides = []): Material
    {
        $category = MaterialCategory::query()->firstOrCreate(
            ['slug' => 'dasar'],
            ['name' => 'Dasar'],
        );

        $response = $this->actingAs($admin)->postJson('/api/v1/materials', array_merge([
            'category_id' => $category->id,
            'title' => 'Materi Fiktif '.uniqid(),
            'body' => 'Isi materi fiktif untuk pengujian.',
        ], $overrides));

        $response->assertCreated();

        return Material::query()->findOrFail($response->json('data.id'));
    }

    private function publishMaterial(Account $admin, Material $material, array $overrides = []): void
    {
        $response = $this->actingAs($admin)->postJson("/api/v1/materials/{$material->id}/publish", $overrides);
        $response->assertOk();
    }

    public function test_draft_material_not_visible_to_members(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $material = $this->createMaterial($admin);
        $this->assertSame('draft', $material->status);

        $list = $this->actingAs($siswa)->getJson('/api/v1/materials');
        $list->assertOk();
        $this->assertSame([], $list->json('data'));

        $this->publishMaterial($admin, $material);

        $list = $this->actingAs($siswa)->getJson('/api/v1/materials');
        $this->assertCount(1, $list->json('data'));
    }

    public function test_material_audience_restricts_by_level(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $kader = Account::factory()->level('kader_muda')->create();

        $material = $this->createMaterial($admin, ['target_levels' => ['kader_muda']]);
        $this->publishMaterial($admin, $material);

        $this->assertSame([], $this->actingAs($siswa)->getJson('/api/v1/materials')->json('data'));
        $this->assertCount(1, $this->actingAs($kader)->getJson('/api/v1/materials')->json('data'));

        // Detail langsung juga ditolak untuk tingkatan di luar audience.
        $this->actingAs($siswa)->getJson("/api/v1/materials/{$material->id}")->assertForbidden();
        $this->actingAs($kader)->getJson("/api/v1/materials/{$material->id}")->assertOk();
    }

    public function test_private_material_attachment_download_rules(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $kader = Account::factory()->level('kader_muda')->create();

        $material = $this->createMaterial($admin, ['target_levels' => ['kader_muda']]);
        $this->publishMaterial($admin, $material);

        $upload = $this->actingAs($admin)->postJson("/api/v1/materials/{$material->id}/attachments", [
            'file' => UploadedFile::fake()->create('materi.pdf', 100, 'application/pdf'),
            'label' => 'Materi PDF',
        ]);
        $upload->assertCreated();
        $assetId = $upload->json('data.file_asset_id');

        // Tamu (tanpa login) tidak boleh mengunduh file privat.
        // (actingAs bertahan selama test — keluar dulu agar benar-benar tamu.)
        auth()->logout();
        $this->getJson("/api/v1/files/{$assetId}")->assertForbidden();

        // Siswa di luar audience tidak boleh.
        $this->actingAs($siswa)->getJson("/api/v1/files/{$assetId}")->assertForbidden();

        // Kader dalam audience boleh.
        $this->actingAs($kader)->getJson("/api/v1/files/{$assetId}")->assertOk();
    }

    public function test_invalid_file_type_rejected(): void
    {
        $admin = Account::factory()->admin()->create();
        $material = $this->createMaterial($admin);

        $response = $this->actingAs($admin)->postJson("/api/v1/materials/{$material->id}/attachments", [
            'file' => UploadedFile::fake()->create('jahat.exe', 100, 'application/x-msdownload'),
        ]);

        $response->assertUnprocessable();
    }

    private function createActivity(Account $admin, array $overrides = []): Activity
    {
        $response = $this->actingAs($admin)->postJson('/api/v1/activities', array_merge([
            'title' => 'Kegiatan Fiktif '.uniqid(),
            'description' => 'Kegiatan fiktif untuk pengujian.',
            'starts_at' => now()->addDays(2)->toDateTimeString(),
            'location' => 'Lapangan Fiktif',
            'registration_enabled' => true,
            'quota' => 1,
        ], $overrides));

        $response->assertCreated();

        return Activity::query()->findOrFail($response->json('data.id'));
    }

    public function test_activity_registration_quota_and_window(): void
    {
        $admin = Account::factory()->admin()->create();
        $member1 = Account::factory()->level('siswa_1')->create();
        $member2 = Account::factory()->level('siswa_2')->create();

        $activity = $this->createActivity($admin);
        $this->actingAs($admin)->postJson("/api/v1/activities/{$activity->id}/publish")->assertOk();

        // Pendaftaran pertama berhasil.
        $first = $this->actingAs($member1)->postJson("/api/v1/activities/{$activity->id}/register");
        $first->assertCreated();

        // Kuota 1 sudah penuh — pendaftar kedua ditolak.
        $second = $this->actingAs($member2)->postJson("/api/v1/activities/{$activity->id}/register");
        $second->assertConflict();

        // Batalkan, lalu pendaftar kedua bisa mendaftar.
        $this->actingAs($member1)->postJson(
            "/api/v1/activities/{$activity->id}/registrations/{$first->json('data.id')}/cancel",
        )->assertOk();

        $retry = $this->actingAs($member2)->postJson("/api/v1/activities/{$activity->id}/register");
        $retry->assertCreated();
    }

    public function test_activity_registration_closed_when_disabled(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();

        $activity = $this->createActivity($admin, ['registration_enabled' => false]);
        $this->actingAs($admin)->postJson("/api/v1/activities/{$activity->id}/publish")->assertOk();

        $response = $this->actingAs($member)->postJson("/api/v1/activities/{$activity->id}/register");
        $response->assertConflict();
    }

    public function test_draft_activity_not_visible_publicly(): void
    {
        $admin = Account::factory()->admin()->create();

        $activity = $this->createActivity($admin);

        $this->getJson("/api/v1/public/activities/{$activity->id}")->assertNotFound();

        $this->actingAs($admin)->postJson("/api/v1/activities/{$activity->id}/publish")->assertOk();

        $this->getJson("/api/v1/public/activities/{$activity->id}")->assertOk();
        $this->getJson('/api/v1/public/activities')->assertOk();
    }

    public function test_announcement_draft_not_public(): void
    {
        $admin = Account::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/announcements', [
            'title' => 'Pengumuman Fiktif',
            'body' => 'Isi pengumuman fiktif.',
        ]);
        $response->assertCreated();
        $announcement = Announcement::query()->findOrFail($response->json('data.id'));

        $public = $this->getJson('/api/v1/public/announcements')->assertOk();
        $this->assertSame([], $public->json('data'));

        $this->actingAs($admin)->postJson("/api/v1/announcements/{$announcement->id}/publish")->assertOk();

        $public = $this->getJson('/api/v1/public/announcements')->assertOk();
        $this->assertCount(1, $public->json('data'));
    }

    public function test_gallery_requires_alt_text_and_publish_requires_items(): void
    {
        $admin = Account::factory()->admin()->create();

        $album = $this->actingAs($admin)->postJson('/api/v1/gallery/albums', [
            'title' => 'Album Fiktif',
            'description' => 'Album fiktif untuk pengujian.',
        ]);
        $album->assertCreated();
        $albumId = $album->json('data.id');

        // Album kosong tidak boleh diterbitkan.
        $this->actingAs($admin)->postJson("/api/v1/gallery/albums/{$albumId}/publish")->assertConflict();

        // Tanpa alt_text ditolak (aksesibilitas).
        $noAlt = $this->actingAs($admin)->postJson("/api/v1/gallery/albums/{$albumId}/items", [
            'file' => UploadedFile::fake()->image('foto.jpg'),
        ]);
        $noAlt->assertUnprocessable();

        $withAlt = $this->actingAs($admin)->postJson("/api/v1/gallery/albums/{$albumId}/items", [
            'file' => UploadedFile::fake()->image('foto.jpg'),
            'alt_text' => 'Foto latihan fiktif.',
        ]);
        $withAlt->assertCreated();

        // Setelah ada item, album dapat diterbitkan dan terlihat publik.
        $this->actingAs($admin)->postJson("/api/v1/gallery/albums/{$albumId}/publish")->assertOk();

        $public = $this->getJson("/api/v1/public/gallery/albums/{$albumId}")->assertOk();
        $this->assertSame('Foto latihan fiktif.', $public->json('data.items.0.alt_text'));

        // Item galeri (public) dapat diunduh tamu.
        $assetId = $withAlt->json('data.file_asset_id');
        auth()->logout();
        $this->getJson("/api/v1/files/{$assetId}")->assertOk();
    }

    public function test_public_statistics_has_no_personal_data(): void
    {
        $response = $this->getJson('/api/v1/public/statistics');
        $response->assertOk();
        $this->assertArrayHasKey('branches_public', $response->json('data'));
        $this->assertArrayHasKey('activities_upcoming', $response->json('data'));
    }

    public function test_home_page_renders_with_empty_states(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Belum ada pengumuman');
    }
}
