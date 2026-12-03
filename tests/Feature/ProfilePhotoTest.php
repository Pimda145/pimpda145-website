<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji foto profil (revisi 2026-12-03, pasca Tahap 11).
 *
 * - Pemilik boleh mengunggah/mengganti fotonya sendiri; Admin boleh
 *   mengatur foto anggota mana pun; anggota lain DITOLAK (403).
 * - Validasi: hanya jpg/jpeg/png/webp, maks. 5 MB; isi file harus
 *   gambar asli (bukan hanya MIME browser).
 * - Yang disimpan adalah versi olahan (persegi, maks. 512×512, JPEG)
 *   di storage privat dengan kunci acak; foto lama terhapus saat
 *   diganti dan tidak bocor ke akun lain.
 * - Penayangan lewat route terotorisasi; tanpa foto → 404 pada route
 *   dan placeholder inisial di halaman (bukan gambar rusak).
 * - `photo_path` mentah dari klien TETAP ditolak 422 — path ditentukan
 *   server lewat jalur upload khusus.
 * - Perubahan foto diaudit (`member.photo.update`).
 */
class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        Storage::fake('private');
    }

    public function test_owner_can_upload_own_photo_via_api(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($siswa)->postJson('/api/v1/profile/photo', [
            'photo' => UploadedFile::fake()->image('foto.jpg', 800, 600),
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.member.photo_url', route('profile.photo.show', $siswa->member));

        $member = $siswa->member->fresh();
        $this->assertNotNull($member->photo_path);
        $this->assertStringStartsWith('profile-photos/', $member->photo_path);
        $this->assertTrue(Storage::disk('private')->exists($member->photo_path));

        // Versi olahan: JPEG persegi maks. 512×512 (800×600 → crop 600 → 512).
        $stored = Storage::disk('private')->get($member->photo_path);
        $info = getimagesizefromstring($stored);
        $this->assertSame('image/jpeg', $info['mime']);
        $this->assertSame([512, 512], [$info[0], $info[1]]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'member.photo.update',
            'entity_type' => 'members',
            'entity_id' => $member->id,
            'actor_account_id' => $siswa->id,
        ]);
    }

    public function test_owner_upload_via_web_and_photo_displays_on_profile_and_dashboard(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $member = $siswa->member;
        $member->update(['full_name' => 'Budi Santoso']);

        $this->actingAs($siswa)->post('/profil-saya/foto', [
            'photo' => UploadedFile::fake()->image('foto.png', 400, 400),
        ])->assertRedirect(route('profile.show'));

        $photoUrl = route('profile.photo.show', $member->fresh());

        // Foto tampil di halaman profil + dashboard (header/sapaan).
        $this->actingAs($siswa)->get('/profil-saya')
            ->assertOk()
            ->assertSee($photoUrl, false)
            ->assertSee('Foto profil Budi Santoso', false);
        $this->actingAs($siswa)->get('/dashboard')
            ->assertOk()
            ->assertSee($photoUrl, false);

        // Route penayangan mengembalikan gambar (bukan redirect publik).
        $this->actingAs($siswa)->get($photoUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_other_member_cannot_upload_or_view_someone_elses_photo(): void
    {
        $owner = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_2')->create();

        $this->actingAs($owner)->postJson('/api/v1/profile/photo', [
            'photo' => UploadedFile::fake()->image('foto.jpg', 200, 200),
        ])->assertOk();

        // Anggota lain tidak boleh mengunggah ke profil orang lain.
        $this->actingAs($other)->postJson("/api/v1/members/{$owner->member->id}/photo", [
            'photo' => UploadedFile::fake()->image('foto.jpg', 200, 200),
        ])->assertForbidden();

        // ... dan tidak boleh memuat fotonya.
        $this->actingAs($other)->get(route('profile.photo.show', $owner->member))
            ->assertForbidden();

        // Foto pemilik tidak berubah oleh percobaan itu.
        $this->assertNotNull($owner->member->fresh()->photo_path);
        $this->assertNull($other->member->fresh()->photo_path);
    }

    public function test_admin_can_set_any_members_photo(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($admin)->postJson("/api/v1/members/{$siswa->member->id}/photo", [
            'photo' => UploadedFile::fake()->image('foto.webp', 300, 500),
        ]);

        $response->assertOk();
        $this->assertNotNull($siswa->member->fresh()->photo_path);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'member.photo.update',
            'entity_id' => $siswa->member->id,
            'actor_account_id' => $admin->id,
        ]);

        // Jalur web Admin juga bekerja + tampil di detail anggota Admin.
        $this->actingAs($admin)->post(route('admin.members.photo.update', $siswa->member), [
            'photo' => UploadedFile::fake()->image('foto2.jpg', 300, 300),
        ])->assertRedirect(route('admin.members.show', $siswa->member));
        $this->actingAs($admin)->get(route('admin.members.show', $siswa->member))
            ->assertOk()
            ->assertSee(route('profile.photo.show', $siswa->member), false);
    }

    public function test_non_image_file_is_rejected(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        // File teks yang mengaku sebagai gambar (MIME browser dipalsukan).
        $response = $this->actingAs($siswa)->postJson('/api/v1/profile/photo', [
            'photo' => UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg'),
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors('photo');
        $this->assertNull($siswa->member->fresh()->photo_path);

        // Ekstensi yang jelas bukan gambar juga ditolak.
        $this->actingAs($siswa)->postJson('/api/v1/profile/photo', [
            'photo' => UploadedFile::fake()->create('jahat.exe', 10, 'application/x-msdownload'),
        ])->assertStatus(422);
        $this->assertNull($siswa->member->fresh()->photo_path);
    }

    public function test_oversized_file_is_rejected(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        // JPEG asli > 5 MB (noise agar tidak terkompres jadi kecil).
        $file = $this->noisyJpeg('besar.jpg', 2600, 2600);
        $this->assertGreaterThan(5 * 1024 * 1024, $file->getSize());

        $response = $this->actingAs($siswa)->postJson('/api/v1/profile/photo', [
            'photo' => $file,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('photo');
        $this->assertNull($siswa->member->fresh()->photo_path);
    }

    public function test_replacing_photo_deletes_old_file_and_does_not_leak(): void
    {
        $owner = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_2')->create();

        $this->actingAs($owner)->postJson('/api/v1/profile/photo', [
            'photo' => UploadedFile::fake()->image('satu.jpg', 200, 200),
        ])->assertOk();
        $oldKey = $owner->member->fresh()->photo_path;
        $this->assertTrue(Storage::disk('private')->exists($oldKey));

        $this->actingAs($owner)->postJson('/api/v1/profile/photo', [
            'photo' => UploadedFile::fake()->image('dua.jpg', 200, 200),
        ])->assertOk();

        $newKey = $owner->member->fresh()->photo_path;
        $this->assertNotSame($oldKey, $newKey);
        $this->assertFalse(Storage::disk('private')->exists($oldKey), 'File foto lama harus terhapus.');
        $this->assertTrue(Storage::disk('private')->exists($newKey));

        // Akun lain tetap tanpa foto dan tidak bisa memuat foto pemilik.
        $this->assertNull($other->member->fresh()->photo_path);
        $this->actingAs($other)->get(route('profile.photo.show', $owner->member))->assertForbidden();
        $this->actingAs($owner)->get(route('profile.photo.show', $owner->member))->assertOk();
    }

    public function test_placeholder_shows_when_no_photo_exists(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $siswa->member->update(['full_name' => 'Budi Santoso']);

        // Route foto → 404; halaman menampilkan inisial, bukan <img> rusak.
        $this->actingAs($siswa)->get(route('profile.photo.show', $siswa->member))->assertNotFound();

        $this->actingAs($siswa)->get('/profil-saya')
            ->assertOk()
            ->assertSee('BS')
            ->assertDontSee('foto-profil/'.$siswa->member->id, false);

        $this->actingAs($siswa)->get('/dashboard')
            ->assertOk()
            ->assertSee('BS');

        $this->assertNull($siswa->member->fresh()->photo_path);
        $this->assertNull($siswa->member->fresh()->photoUrl());
        $this->assertSame('BS', $siswa->member->fresh()->initials());
    }

    public function test_raw_photo_path_is_still_rejected(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        // Jalur profil biasa: `photo_path` mentah tetap 422.
        $this->actingAs($siswa)->patchJson('/api/v1/profile', [
            'photo_path' => 'profile-photos/palsu.jpg',
        ])->assertStatus(422);

        // Jalur edit anggota oleh diri sendiri juga menolaknya.
        $this->actingAs($siswa)->patchJson("/api/v1/members/{$siswa->member->id}", [
            'photo_path' => 'profile-photos/palsu.jpg',
        ])->assertStatus(422);

        $this->assertNull($siswa->member->fresh()->photo_path);
    }

    public function test_guest_cannot_view_photo(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->get(route('profile.photo.show', $siswa->member))->assertRedirect(route('login'));
    }

    /** Buat JPEG asli berisi noise (nyaris tak terkompres) di file temp. */
    private function noisyJpeg(string $name, int $width, int $height): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y += 7) {
            for ($x = 0; $x < $width; $x += 7) {
                $color = imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255));
                imagefilledrectangle($image, $x, $y, $x + 6, $y + 6, $color);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'pimpda145-photo-test-').'.jpg';
        imagejpeg($image, $path, 100);
        imagedestroy($image);

        return new UploadedFile($path, $name, 'image/jpeg', null, true);
    }
}
