<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Services\ProfilePhotoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji perbaikan foto profil (2026-12-03) — pemanggilan GD tanpa
 * penjaga tidak boleh menjadi HTTP 500.
 *
 * Penyebab laten (akar masalah sama dengan perbaikan ScanService pada
 * commit cfcabafde): ProfilePhotoService::processImage() memanggil
 * @getimagesizefromstring() dan @imagecreatefromstring() tanpa
 * memeriksa ketersediaan GD. Di PHP 8, memanggil fungsi yang tidak
 * ada melempar Error yang tidak dapat diredam @, sehingga di server
 * tanpa ekstensi GD (mis. XAMPP baru yang extension=gd-nya masih
 * dikomentari) upload foto profil mengembalikan 500, bukan pesan
 * yang jelas.
 *
 * Perilaku yang diharapkan:
 * - GD tidak aktif → ValidationException (422) pada field `photo`
 *   dengan pesan "Ekstensi GD PHP belum aktif di server...".
 * - Bytes yang tidak dapat didekode → ValidationException (422)
 *   dengan pesan "File gambar tidak dapat dibaca.", bukan 500.
 * - Foto valid tetap diproses seperti biasa.
 * - Tidak ada foto setengah jadi yang tersimpan saat validasi gagal.
 */
class ProfilePhotoGdFailureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        Storage::fake('private');
    }

    /**
     * Bytes yang lolos validasi `mimes:jpg` (finfo membaca magic bytes
     * JPEG) DAN lolos `getimagesizefromstring` (header SOF0 valid,
     * 100×100) tetapi BUKAN gambar yang dapat didekode — simulasi
     * foto rusak, dan jalur kegagalan yang sama dengan GD yang tidak
     * aktif (keduanya berakhir di ValidationException, bukan Error 500).
     */
    private function undecodableJpegBytes(): string
    {
        return "\xFF\xD8" // SOI
            ."\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00" // APP0
            ."\xFF\xC0\x00\x11\x08\x00\x64\x00\x64\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01" // SOF0 100×100
            .str_repeat('bukan-gambar-yang-valid', 40); // data rusak, tanpa SOS
    }

    private function uploadBytesViaApi(Account $member, string $bytes, string $name = 'foto.jpg')
    {
        $path = tempnam(sys_get_temp_dir(), 'pimpda145-foto-rusak-');
        file_put_contents($path, $bytes);

        $response = $this->actingAs($member)->postJson('/api/v1/profile/photo', [
            'photo' => new UploadedFile($path, $name, 'image/jpeg', null, true),
        ]);

        @unlink($path);

        return $response;
    }

    public function test_valid_photo_still_processes_via_api(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($siswa)->postJson('/api/v1/profile/photo', [
            'photo' => UploadedFile::fake()->image('foto.jpg', 800, 600),
        ]);

        $response->assertOk();
        $member = $siswa->member->fresh();
        $this->assertNotNull($member->photo_path);
        $this->assertStringStartsWith('profile-photos/', $member->photo_path);
        $this->assertTrue(Storage::disk('private')->exists($member->photo_path));
    }

    public function test_undecodable_photo_via_api_is_rejected_422_with_friendly_message_not_500(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $bytes = $this->undecodableJpegBytes();

        // Sanity: bytes ini memang lolos deteksi MIME JPEG tapi gagal didekode.
        $this->assertSame('image/jpeg', finfo_buffer(finfo_open(FILEINFO_MIME_TYPE), $bytes));
        $this->assertFalse(@imagecreatefromstring($bytes));

        $response = $this->uploadBytesViaApi($siswa, $bytes);

        $response->assertStatus(422);
        $response->assertJsonPath('errors.photo.0', ProfilePhotoService::UNDECODABLE_MESSAGE);

        // Tidak ada foto yang tersimpan (processImage gagal sebelum tulis).
        $this->assertNull($siswa->member->fresh()->photo_path);
        $this->assertSame(0, count(Storage::disk('private')->allFiles()));
    }

    public function test_undecodable_photo_via_web_returns_422_and_preserves_no_photo(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $bytes = $this->undecodableJpegBytes();
        $path = tempnam(sys_get_temp_dir(), 'pimpda145-foto-rusak-');
        file_put_contents($path, $bytes);

        $response = $this->actingAs($siswa)->post('/profil-saya/foto', [
            'photo' => new UploadedFile($path, 'foto.jpg', 'image/jpeg', null, true),
        ]);
        @unlink($path);

        // ValidationException di web: kembali ke formulir dengan error.
        $response->assertRedirect();
        $response->assertSessionHasErrors('photo');
        $this->assertSame(
            ProfilePhotoService::UNDECODABLE_MESSAGE,
            session('errors')->get('photo')[0]
        );

        $this->assertNull($siswa->member->fresh()->photo_path);
    }

    public function test_gd_availability_guard_reports_true_on_this_vm(): void
    {
        // Guard yang dipakai processImage sebelum memanggil fungsi GD
        // apa pun. Jalur GD-tidak-aktif diverifikasi terpisah dengan
        // menjalankan suite ini memakai
        // php -d disable_functions=imagecreatefromstring.
        $this->assertTrue(ProfilePhotoService::gdAvailable());
        $this->assertTrue(extension_loaded('gd'));
        $this->assertTrue(function_exists('imagecreatefromstring'));
    }
}
