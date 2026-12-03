<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Achievement;
use App\Models\AchievementFile;
use App\Models\FileAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji revisi Task 1 (2026-12-03) — bukti prestasi wajib + versi scan.
 *
 * - Submit tanpa bukti ditolak 422; dengan bukti lolos.
 * - Foto bukti dibuatkan versi scan BERWARNA (GD): lebih jelas,
 *   orientasi EXIF diterapkan, rotasi manual 90°/180°/270° tersimpan.
 * - File asli tidak pernah diubah dan TIDAK ditampilkan: API/UI hanya
 *   mengekspos versi scan; unduhan langsung file asli ditolak (403)
 *   bila scan sudah ada. Dokumen non-foto (PDF) tetap memakai aslinya.
 */
class AchievementScanEvidenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        Storage::fake('private');
    }

    // ------------------------------------------------------------------
    // Pembantu
    // ------------------------------------------------------------------

    private function createAchievement(Account $member): Achievement
    {
        $response = $this->actingAs($member)->postJson('/api/v1/achievements', [
            'event_name' => 'Kejuaraan Scan '.uniqid(),
            'organizer' => 'Panitia Fiktif',
            'event_date' => '2026-11-01',
            'event_level' => 'Kota Serang',
            'participation_type' => 'prestasi',
            'result' => 'Juara 1',
        ]);
        $response->assertCreated();

        return Achievement::query()->findOrFail($response->json('data.id'));
    }

    /** Gambar kusam kontras rendah dengan blok merah & biru (uji warna). */
    private function dullPhotoBytes(int $width = 60, int $height = 40, string $format = 'jpeg'): string
    {
        $image = imagecreatetruecolor($width, $height);

        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                // Latar kusam: nilai 100–130, nyaris abu-abu.
                $v = 105 + (($x + $y) % 25);
                $color = imagecolorallocate($image, $v + 8, $v, $v - 6);
                imagesetpixel($image, $x, $y, $color);
            }
        }

        // Blok warna jelas: merah kiri, biru kanan.
        $red = imagecolorallocate($image, 200, 40, 40);
        $blue = imagecolorallocate($image, 40, 40, 200);
        imagefilledrectangle($image, 2, 2, (int) ($width / 3), (int) ($height / 2), $red);
        imagefilledrectangle($image, (int) ($width * 2 / 3), (int) ($height / 2), $width - 3, $height - 3, $blue);

        ob_start();
        $format === 'png' ? imagepng($image) : imagejpeg($image, null, 90);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }

    /** Sisipkan segmen EXIF Orientation ke bytes JPEG (setelah SOI). */
    private function jpegWithExifOrientation(string $jpeg, int $orientation): string
    {
        // TIFF little-endian: 1 entri IFD0, tag 0x0112 (Orientation),
        // tipe SHORT, jumlah 1, nilai = $orientation.
        $tiff = 'II'.pack('v', 0x2A).pack('V', 8)
            .pack('v', 1)
            .pack('v', 0x0112).pack('v', 3).pack('V', 1).pack('v', $orientation).pack('v', 0)
            .pack('V', 0);
        $app1Data = "Exif\0\0".$tiff;
        $segment = "\xFF\xE1".pack('n', strlen($app1Data) + 2).$app1Data;

        return substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
    }

    private function uploadPhoto(Account $member, Achievement $achievement, string $bytes, string $name = 'ijazah.jpg', string $mime = 'image/jpeg')
    {
        $path = tempnam(sys_get_temp_dir(), 'pimpda145-foto-');
        file_put_contents($path, $bytes);

        $response = $this->actingAs($member)->postJson("/api/v1/achievements/{$achievement->id}/files", [
            'file' => new UploadedFile($path, $name, $mime, null, true),
        ]);

        @unlink($path);

        return $response;
    }

    /** Simpangan baku luminansi (ukuran "kejelasan"/kontras). */
    private function luminanceStdDev(string $bytes): float
    {
        $image = imagecreatefromstring($bytes);
        $this->assertNotFalse($image);
        $width = imagesx($image);
        $height = imagesy($image);
        $values = [];

        for ($x = 0; $x < $width; $x += 2) {
            for ($y = 0; $y < $height; $y += 2) {
                $rgb = imagecolorsforindex($image, imagecolorat($image, $x, $y));
                $values[] = 0.299 * $rgb['red'] + 0.587 * $rgb['green'] + 0.114 * $rgb['blue'];
            }
        }

        imagedestroy($image);
        $mean = array_sum($values) / count($values);
        $variance = array_sum(array_map(fn (float $v): float => ($v - $mean) ** 2, $values)) / count($values);

        return sqrt($variance);
    }

    /** Apakah ada piksel yang jelas berwarna (bukan abu-abu)? */
    private function hasColouredPixel(string $bytes): bool
    {
        $image = imagecreatefromstring($bytes);
        $this->assertNotFalse($image);
        $width = imagesx($image);
        $height = imagesy($image);

        for ($x = 0; $x < $width; $x += 2) {
            for ($y = 0; $y < $height; $y += 2) {
                $rgb = imagecolorsforindex($image, imagecolorat($image, $x, $y));
                if (max($rgb['red'], $rgb['green'], $rgb['blue']) - min($rgb['red'], $rgb['green'], $rgb['blue']) > 30) {
                    imagedestroy($image);

                    return true;
                }
            }
        }

        imagedestroy($image);

        return false;
    }

    private function imageSize(string $bytes): array
    {
        $size = getimagesizefromstring($bytes);
        $this->assertNotFalse($size);

        return [$size[0], $size[1]];
    }

    // ------------------------------------------------------------------
    // 1a — Bukti wajib sebelum submit
    // ------------------------------------------------------------------

    public function test_submit_without_evidence_is_rejected_422_and_with_evidence_passes(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $achievement = $this->createAchievement($siswa);

        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/submit")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Prestasi tidak dapat dikirim: lampirkan minimal satu bukti (foto ijazah/sertifikat atau dokumen) sebelum mengirim untuk ditinjau.');
        $this->assertSame('draft', $achievement->refresh()->review_status);

        // Web juga ditolak (backend yang sama).
        $this->actingAs($siswa)->post("/prestasi/{$achievement->id}/kirim")->assertStatus(422);

        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/files", [
            'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertCreated();

        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/submit")->assertOk();
        $this->assertSame('pending_review', $achievement->refresh()->review_status);
    }

    public function test_evidence_can_be_uploaded_together_with_create_form(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $bytes = $this->dullPhotoBytes();
        $path = tempnam(sys_get_temp_dir(), 'pimpda145-foto-');
        file_put_contents($path, $bytes);

        // Web: formulir buat prestasi kini punya kolom unggah bukti.
        $response = $this->actingAs($siswa)->post('/prestasi', [
            'event_name' => 'Kejuaraan Buat Langsung',
            'organizer' => 'Panitia Fiktif',
            'event_date' => '2026-11-01',
            'event_level' => 'Kota Serang',
            'participation_type' => 'prestasi',
            'result' => 'Juara 1',
            'file' => new UploadedFile($path, 'ijazah.jpg', 'image/jpeg', null, true),
        ]);
        $response->assertRedirect();
        @unlink($path);

        $achievement = Achievement::query()->latest('id')->firstOrFail();
        $this->assertSame('draft', $achievement->review_status);
        $this->assertCount(1, $achievement->files);
        $this->assertNotNull($achievement->files->first()->scanned_file_asset_id);

        // Dengan bukti dari formulir, submit langsung lolos.
        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/submit")->assertOk();
        $this->assertSame('pending_review', $achievement->refresh()->review_status);
    }

    // ------------------------------------------------------------------
    // 1b — Versi scan: warna, kejelasan, EXIF, rotasi, asli utuh
    // ------------------------------------------------------------------

    public function test_photo_upload_creates_coloured_clearer_scan_and_original_is_untouched(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $achievement = $this->createAchievement($siswa);
        $originalBytes = $this->dullPhotoBytes();

        $upload = $this->uploadPhoto($siswa, $achievement, $originalBytes);
        $upload->assertCreated();
        $this->assertTrue($upload->json('data.is_scan'));

        $file = AchievementFile::query()->firstOrFail();
        $this->assertNotNull($file->scanned_file_asset_id);

        $originalAsset = FileAsset::query()->findOrFail($file->file_asset_id);
        $scannedAsset = FileAsset::query()->findOrFail($file->scanned_file_asset_id);

        // File asli tidak berubah: bytes & checksum sama seperti diunggah.
        $this->assertSame(hash('sha256', $originalBytes), $originalAsset->checksum);
        $this->assertSame($originalBytes, Storage::disk('private')->get($originalAsset->storage_key));
        $this->assertNotSame($originalAsset->storage_key, $scannedAsset->storage_key);
        $this->assertSame('private', $scannedAsset->visibility);

        // Scan tetap berwarna (bukan grayscale) dan lebih jelas.
        $scannedBytes = Storage::disk('private')->get($scannedAsset->storage_key);
        $this->assertTrue($this->hasColouredPixel($scannedBytes), 'Versi scan harus tetap berwarna.');
        $this->assertGreaterThan(
            $this->luminanceStdDev($originalBytes),
            $this->luminanceStdDev($scannedBytes),
            'Versi scan harus lebih jelas (kontras lebih tinggi) daripada foto asli.'
        );

        // Pembuatan scan diaudit.
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'achievement_files',
            'entity_id' => $file->id,
            'action' => 'achievement.file.scan',
        ]);
    }

    public function test_exif_orientation_is_applied_on_upload(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $achievement = $this->createAchievement($siswa);

        // Foto landscape 60x40 dengan EXIF Orientation 6 (miring 90°).
        $bytes = $this->jpegWithExifOrientation($this->dullPhotoBytes(60, 40), 6);

        $upload = $this->uploadPhoto($siswa, $achievement, $bytes);
        $upload->assertCreated();

        $file = AchievementFile::query()->firstOrFail();
        $scannedBytes = Storage::disk('private')->get(
            FileAsset::query()->findOrFail($file->scanned_file_asset_id)->storage_key
        );

        // Orientasi 6 = diputar 90° searah jarum jam: 60x40 menjadi 40x60.
        $this->assertSame([40, 60], $this->imageSize($scannedBytes));
    }

    public function test_manual_rotate_works_and_original_bytes_stay_unchanged(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $achievement = $this->createAchievement($siswa);
        $originalBytes = $this->dullPhotoBytes(60, 40);

        $this->uploadPhoto($siswa, $achievement, $originalBytes)->assertCreated();
        $file = AchievementFile::query()->firstOrFail();
        $scannedAsset = FileAsset::query()->findOrFail($file->scanned_file_asset_id);
        $this->assertSame([60, 40], $this->imageSize(Storage::disk('private')->get($scannedAsset->storage_key)));

        $rotate = $this->actingAs($siswa)->postJson(
            "/api/v1/achievements/{$achievement->id}/files/{$file->id}/rotate",
            ['degrees' => 90]
        );
        $rotate->assertOk();
        $this->assertSame(90, $rotate->json('data.rotation_degrees'));

        $file->refresh();
        $this->assertSame(90, (int) $file->rotation_degrees);
        $scannedBytes = Storage::disk('private')->get($scannedAsset->refresh()->storage_key);
        $this->assertSame([40, 60], $this->imageSize($scannedBytes));

        // Asli tetap sama persis setelah rotasi scan.
        $originalAsset = FileAsset::query()->findOrFail($file->file_asset_id);
        $this->assertSame($originalBytes, Storage::disk('private')->get($originalAsset->storage_key));
        $this->assertSame(hash('sha256', $originalBytes), $originalAsset->checksum);

        // Rotasi diaudit dan derajat tidak valid ditolak.
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'achievement_files',
            'entity_id' => $file->id,
            'action' => 'achievement.file.rotate',
        ]);
        $this->actingAs($siswa)->postJson(
            "/api/v1/achievements/{$achievement->id}/files/{$file->id}/rotate",
            ['degrees' => 45]
        )->assertStatus(422);
    }

    public function test_reviewer_can_rotate_scan_while_pending_review(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $admin = Account::factory()->admin()->create();
        $achievement = $this->createAchievement($siswa);

        $this->uploadPhoto($siswa, $achievement, $this->dullPhotoBytes(60, 40))->assertCreated();
        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/submit")->assertOk();

        $file = AchievementFile::query()->firstOrFail();
        $this->actingAs($admin)->postJson(
            "/api/v1/achievements/{$achievement->id}/files/{$file->id}/rotate",
            ['degrees' => 180]
        )->assertOk();
        $this->assertSame(180, (int) $file->refresh()->rotation_degrees);

        // Anggota lain tidak boleh memutar.
        $other = Account::factory()->level('siswa_2')->create();
        $this->actingAs($other)->postJson(
            "/api/v1/achievements/{$achievement->id}/files/{$file->id}/rotate",
            ['degrees' => 90]
        )->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Tampilan scan-only (klarifikasi pemilik 2026-12-03)
    // ------------------------------------------------------------------

    public function test_display_shows_scan_only_and_original_download_is_forbidden(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_2')->create();
        $admin = Account::factory()->admin()->create();
        $achievement = $this->createAchievement($siswa);

        $upload = $this->uploadPhoto($siswa, $achievement, $this->dullPhotoBytes());
        $upload->assertCreated();

        $file = AchievementFile::query()->firstOrFail();
        $originalId = (int) $file->file_asset_id;
        $scannedId = (int) $file->scanned_file_asset_id;

        // API hanya mengekspos URL scan, bukan URL asli.
        $detail = $this->actingAs($siswa)->getJson("/api/v1/achievements/{$achievement->id}")->assertOk();
        $this->assertTrue($detail->json('data.files.0.is_scan'));
        $this->assertSame(route('api.files.download', ['asset' => $scannedId]), $detail->json('data.files.0.download_url'));

        // Unduhan langsung file asli ditolak; scan dapat diunduh pemilik & reviewer.
        $this->actingAs($siswa)->get("/api/v1/files/{$originalId}")->assertForbidden();
        $this->actingAs($admin)->get("/api/v1/files/{$originalId}")->assertForbidden();
        $this->actingAs($siswa)->get("/api/v1/files/{$scannedId}")->assertOk();
        $this->actingAs($admin)->get("/api/v1/files/{$scannedId}")->assertOk();
        $this->actingAs($other)->get("/api/v1/files/{$scannedId}")->assertForbidden();

        // UI anggota & reviewer menampilkan scan, bukan URL asli.
        $this->actingAs($siswa)->get("/prestasi/{$achievement->id}")->assertOk()
            ->assertSee("/api/v1/files/{$scannedId}", false)
            ->assertDontSee("/api/v1/files/{$originalId}", false);
        $this->actingAs($admin)->get("/admin/tinjauan/prestasi/{$achievement->id}")->assertOk()
            ->assertSee("/api/v1/files/{$scannedId}", false)
            ->assertDontSee("/api/v1/files/{$originalId}", false);
    }

    public function test_non_photo_pdf_has_no_scan_and_original_is_shown(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $achievement = $this->createAchievement($siswa);

        $upload = $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/files", [
            'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ]);
        $upload->assertCreated();
        $this->assertFalse($upload->json('data.is_scan'));

        $file = AchievementFile::query()->firstOrFail();
        $this->assertNull($file->scanned_file_asset_id);

        // PDF: download_url tetap file asli dan dapat diunduh pemilik.
        $this->assertSame(route('api.files.download', ['asset' => $file->file_asset_id]), $upload->json('data.download_url'));
        $this->actingAs($siswa)->get("/api/v1/files/{$file->file_asset_id}")->assertOk();

        // Submit tetap lolos dengan bukti PDF.
        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/submit")->assertOk();
    }
}
