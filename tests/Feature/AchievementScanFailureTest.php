<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\ScanException;
use App\Models\Account;
use App\Models\Achievement;
use App\Models\AchievementFile;
use App\Models\FileAsset;
use App\Services\ScanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji perbaikan UAT-06 (2026-12-03) — kegagalan membuat versi scan
 * tidak boleh menjadi HTTP 500.
 *
 * Penyebab: di server pemilik (XAMPP) ekstensi GD PHP kemungkinan
 * belum aktif, sehingga imagecreatefromstring() tidak ada dan di PHP 8
 * melempar Error yang tidak dapat diredam @ (ScanService.php:65).
 *
 * Perilaku yang diharapkan:
 * - Foto yang tidak dapat diproses menjadi scan (GD tidak aktif, atau
 *   bytes tidak dapat didekode) ditolak dengan pesan validasi berbahasa
 *   Indonesia yang jelas (422), bukan 500.
 * - Draft prestasi dan file asli tetap tersimpan supaya pengguna dapat
 *   mencoba lagi setelah GD diaktifkan.
 * - Tidak ada baris bukti foto tanpa scan yang tertinggal (tampilan
 *   displayFileAsset() akan jatuh kembali ke file asli bila begitu).
 */
class AchievementScanFailureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        Storage::fake('private');
    }

    private function createAchievement(Account $member): Achievement
    {
        $response = $this->actingAs($member)->postJson('/api/v1/achievements', [
            'event_name' => 'Kejuaraan Scan Gagal '.uniqid(),
            'organizer' => 'Panitia Fiktif',
            'event_date' => '2026-11-01',
            'event_level' => 'Kota Serang',
            'participation_type' => 'prestasi',
            'result' => 'Juara 1',
        ]);
        $response->assertCreated();

        return Achievement::query()->findOrFail($response->json('data.id'));
    }

    /**
     * Bytes yang lolos validasi `mimes:jpg` (finfo membaca magic bytes
     * JPEG) tetapi BUKAN gambar yang dapat didekode — simulasi foto
     * rusak, dan jalur kegagalan yang sama dengan GD yang tidak aktif
     * (keduanya berakhir di ScanException).
     */
    private function undecodableJpegBytes(): string
    {
        return "\xFF\xD8\xFF\xE0".str_repeat('bukan-gambar-yang-valid', 40);
    }

    private function uploadBytes(Account $member, Achievement $achievement, string $bytes, string $name = 'ijazah.jpg', string $mime = 'image/jpeg')
    {
        $path = tempnam(sys_get_temp_dir(), 'pimpda145-foto-rusak-');
        file_put_contents($path, $bytes);

        $response = $this->actingAs($member)->postJson("/api/v1/achievements/{$achievement->id}/files", [
            'file' => new UploadedFile($path, $name, $mime, null, true),
        ]);

        @unlink($path);

        return $response;
    }

    public function test_undecodable_photo_upload_is_rejected_422_with_friendly_message_not_500(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $achievement = $this->createAchievement($siswa);
        $bytes = $this->undecodableJpegBytes();

        // Sanity: bytes ini memang lolos deteksi MIME JPEG tapi gagal didekode.
        $this->assertSame('image/jpeg', finfo_buffer(finfo_open(FILEINFO_MIME_TYPE), $bytes));
        $this->assertFalse(@imagecreatefromstring($bytes));

        $response = $this->uploadBytes($siswa, $achievement, $bytes);

        $response->assertStatus(422);
        $response->assertJsonPath('errors.file.0', ScanException::UNDECODABLE_MESSAGE);

        // Draft prestasi tetap ada; TIDAK ada baris bukti tanpa scan.
        $this->assertSame('draft', $achievement->refresh()->review_status);
        $this->assertSame(0, AchievementFile::query()->count());

        // File asli tetap tersimpan (dapat dilampirkan ulang setelah perbaikan).
        $this->assertSame(1, FileAsset::query()->count());
        $asset = FileAsset::query()->firstOrFail();
        $this->assertSame($bytes, Storage::disk('private')->get($asset->storage_key));
        $this->assertSame(hash('sha256', $bytes), $asset->checksum);
    }

    public function test_undecodable_photo_via_web_create_form_returns_422_and_preserves_draft(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $bytes = $this->undecodableJpegBytes();
        $path = tempnam(sys_get_temp_dir(), 'pimpda145-foto-rusak-');
        file_put_contents($path, $bytes);

        $response = $this->actingAs($siswa)->post('/prestasi', [
            'event_name' => 'Kejuaraan Web Gagal',
            'organizer' => 'Panitia Fiktif',
            'event_date' => '2026-11-01',
            'event_level' => 'Kota Serang',
            'participation_type' => 'prestasi',
            'result' => 'Juara 1',
            'file' => new UploadedFile($path, 'ijazah.jpg', 'image/jpeg', null, true),
        ]);
        @unlink($path);

        // ValidationException di web: kembali ke formulir dengan error.
        $response->assertRedirect();
        $response->assertSessionHasErrors('file');
        $this->assertSame(
            ScanException::UNDECODABLE_MESSAGE,
            session('errors')->get('file')[0]
        );

        // Draft tersimpan sebagai draft; tidak ada baris bukti tanpa scan.
        $achievement = Achievement::query()->firstOrFail();
        $this->assertSame('draft', $achievement->review_status);
        $this->assertSame(0, AchievementFile::query()->count());
        $this->assertSame(1, FileAsset::query()->count());
    }

    public function test_rotate_with_undecodable_photo_returns_422_not_500(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $achievement = $this->createAchievement($siswa);
        $bytes = $this->undecodableJpegBytes();

        // Baris bukti foto TANPA scan (seperti unggahan lama sebelum
        // perbaikan): rotasi harus membuat scan dulu, dan gagal dengan
        // pesan yang jelas — bukan 500.
        $asset = FileAsset::query()->create([
            'storage_key' => 'achievements/rusak-'.uniqid().'.jpg',
            'original_name' => 'ijazah.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => strlen($bytes),
            'checksum' => hash('sha256', $bytes),
            'visibility' => FileAsset::VISIBILITY_PRIVATE,
            'uploaded_by' => $siswa->id,
        ]);
        Storage::disk('private')->put($asset->storage_key, $bytes);

        $file = AchievementFile::query()->create([
            'achievement_id' => $achievement->id,
            'file_asset_id' => $asset->id,
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($siswa)->postJson(
            "/api/v1/achievements/{$achievement->id}/files/{$file->id}/rotate",
            ['degrees' => 90]
        );

        $response->assertStatus(422);
        $response->assertJsonPath('message', ScanException::UNDECODABLE_MESSAGE);
        $this->assertSame(0, (int) $file->refresh()->rotation_degrees);
        $this->assertNull($file->scanned_file_asset_id);
    }

    public function test_gd_availability_guard_reports_true_on_this_vm(): void
    {
        // Guard yang dipakai attachAchievementFile sebelum memanggil
        // fungsi GD apa pun. Jalur GD-tidak-aktif diverifikasi terpisah
        // dengan menjalankan suite ini memakai
        // php -d disable_functions=imagecreatefromstring.
        $this->assertTrue(ScanService::gdAvailable());
        $this->assertTrue(extension_loaded('gd'));
        $this->assertTrue(function_exists('imagecreatefromstring'));
    }
}
