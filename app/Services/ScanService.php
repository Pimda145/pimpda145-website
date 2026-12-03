<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ScanException;
use App\Models\Account;
use App\Models\FileAsset;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Turunan "mirip scan" (berwarna) dari foto bukti ijazah/sertifikat.
 *
 * Hanya memakai PHP GD (tanpa dependency baru; Imagick tidak tersedia).
 * Aturan pemilik (2026-12-03):
 * - TETAP BERWARNA — tidak pernah diubah menjadi hitam-putih/grayscale.
 * - Lebih jelas: kontras dinaikkan, kecerahan sedikit dinaikkan, dan
 *   penajaman (sharpen) diterapkan untuk mengurangi kesan kusam.
 * - Orientasi kertas diperbaiki: rotasi otomatis dari EXIF (JPEG) saat
 *   unggah, ditambah rotasi manual 90° lewat AchievementService.
 * - File ASLI tidak pernah diubah: scan selalu ditulis sebagai FileAsset
 *   baru di storage privat; bytes asli tidak disentuh.
 * - Koreksi perspektif otomatis TIDAK dilakukan (hanya EXIF + manual).
 *
 * Dokumen non-foto (mis. PDF) tidak punya versi scan: kembalikan null
 * dan tampilan memakai file aslinya.
 */
class ScanService
{
    public const PHOTO_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const PHOTO_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function isPhoto(FileAsset $asset): bool
    {
        $extension = strtolower(pathinfo((string) $asset->original_name, PATHINFO_EXTENSION));

        return in_array($extension, self::PHOTO_EXTENSIONS, true)
            && in_array((string) $asset->mime_type, self::PHOTO_MIME_TYPES, true);
    }

    /**
     * Apakah GD tersedia untuk membuat scan. Bila GD tidak aktif (mis.
     * ekstensi belum diaktifkan di php.ini XAMPP), fungsi
     * imagecreatefromstring() tidak ada dan pemanggilannya di PHP 8
     * melempar Error yang tidak dapat diredam @ — jadi periksa dulu di
     * sini, jangan coba-coba memanggilnya.
     */
    public static function gdAvailable(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring');
    }

    /**
     * Buat versi scan dari foto asli. Kembalikan null bila bukan foto
     * atau file tidak ditemukan di storage.
     *
     * Bila aset ADALAH foto tetapi scan tidak dapat dibuat (GD tidak
     * aktif di server, atau foto tidak dapat didekode/dikodekan),
     * lempar ScanException — pemanggil mengubahnya menjadi pesan
     * validasi yang jelas, bukan error 500. File asli tidak disentuh.
     *
     * @throws ScanException
     */
    public function generateScan(FileAsset $original, Account $uploader): ?FileAsset
    {
        if (! $this->isPhoto($original)) {
            return null;
        }

        if (! Storage::disk('private')->exists($original->storage_key)) {
            return null;
        }

        $contents = Storage::disk('private')->get($original->storage_key);

        if ($contents === false || $contents === '') {
            return null;
        }

        // $image sengaja diinisialisasi null: bila decode melempar,
        // blok finally di bawah hanya membebaskan bila benar-benar
        // sudah menjadi GdImage (sebelumnya, finally memanggil
        // imagedestroy() tanpa guard).
        $image = null;

        try {
            if (! self::gdAvailable()) {
                throw ScanException::gdUnavailable();
            }

            try {
                $decoded = @imagecreatefromstring($contents);
            } catch (\Throwable) {
                throw ScanException::undecodable();
            }

            if (! $decoded instanceof GdImage) {
                throw ScanException::undecodable();
            }

            $image = $decoded;

            $image = $this->applyExifOrientation($image, $contents, (string) $original->mime_type);
            $image = $this->enhance($image);

            $encoded = $this->encode($image, (string) $original->mime_type);

            if ($encoded === null) {
                throw ScanException::undecodable();
            }

            $extension = strtolower(pathinfo((string) $original->original_name, PATHINFO_EXTENSION));
            $storageKey = 'achievements/scans/'.Str::random(40).'.'.$extension;
            Storage::disk('private')->put($storageKey, $encoded);

            return FileAsset::query()->create([
                'storage_key' => $storageKey,
                'original_name' => mb_substr('scan-'.(string) $original->original_name, 0, 255),
                'mime_type' => $original->mime_type,
                'size_bytes' => strlen($encoded),
                'checksum' => hash('sha256', $encoded),
                'visibility' => FileAsset::VISIBILITY_PRIVATE,
                'uploaded_by' => $uploader->id,
            ]);
        } finally {
            if ($image instanceof GdImage) {
                imagedestroy($image);
            }
        }
    }

    /**
     * Putar versi scan searah jarum jam sebesar 90/180/270 derajat,
     * menimpa file scan yang sama (file asli tidak disentuh).
     * Kembalikan null bila derajat tidak valid atau file tidak ada.
     * Bila GD tidak aktif atau scan tidak dapat didekode, lempar
     * ScanException (bukan error 500).
     *
     * @throws ScanException
     */
    public function rotateScan(FileAsset $scanned, int $degrees): ?FileAsset
    {
        $degrees = ((int) $degrees % 360 + 360) % 360;

        if (! in_array($degrees, [90, 180, 270], true)) {
            return null;
        }

        if (! Storage::disk('private')->exists($scanned->storage_key)) {
            return null;
        }

        $contents = Storage::disk('private')->get($scanned->storage_key);

        if ($contents === false || $contents === '') {
            return null;
        }

        $image = null;

        try {
            if (! self::gdAvailable()) {
                throw ScanException::gdUnavailable();
            }

            try {
                $decoded = @imagecreatefromstring($contents);
            } catch (\Throwable) {
                throw ScanException::undecodable();
            }

            if (! $decoded instanceof GdImage) {
                throw ScanException::undecodable();
            }

            $image = $decoded;

            // GD memutar berlawanan arah jarum jam, jadi negasikan.
            $rotated = imagerotate($image, -$degrees, 0);

            if (! $rotated instanceof GdImage) {
                throw ScanException::undecodable();
            }

            $encoded = $this->encode($rotated, (string) $scanned->mime_type);
            imagedestroy($rotated);

            if ($encoded === null) {
                throw ScanException::undecodable();
            }

            Storage::disk('private')->put($scanned->storage_key, $encoded);
            $scanned->update([
                'size_bytes' => strlen($encoded),
                'checksum' => hash('sha256', $encoded),
            ]);

            return $scanned->refresh();
        } finally {
            if ($image instanceof GdImage) {
                imagedestroy($image);
            }
        }
    }

    /**
     * Rotasi/flip dari tag EXIF Orientation (hanya JPEG). Nilai 1 = sudah
     * benar; 3 = 180°; 6 = 90° searah jarum jam; 8 = 90° berlawanan arah;
     * 2/4/5/7 = cermin (flip) beserta rotasi.
     */
    private function applyExifOrientation(GdImage $image, string $contents, string $mimeType): GdImage
    {
        if ($mimeType !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'pimpda145-exif-');

        if ($tmp === false) {
            return $image;
        }

        try {
            file_put_contents($tmp, $contents);
            $exif = @exif_read_data($tmp);
        } finally {
            @unlink($tmp);
        }

        if (! is_array($exif) || ! isset($exif['Orientation'])) {
            return $image;
        }

        $orientation = (int) $exif['Orientation'];

        if ($orientation === 1) {
            return $image;
        }

        // Flip cermin dulu bila ada, lalu rotasi.
        if (in_array($orientation, [2, 4, 5, 7], true) && function_exists('imageflip')) {
            imageflip($image, in_array($orientation, [2, 5], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
        }

        $degrees = match ($orientation) {
            3, 4 => 180,
            5, 6 => -90, // GD: -90 = 90° searah jarum jam
            7, 8 => 90,  // GD: 90 = 90° berlawanan arah jarum jam
            default => 0,
        };

        if ($degrees === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $degrees, 0);

        if (! $rotated instanceof GdImage) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    /**
     * Lebih jelas TANPA menghilangkan warna: kontras dinaikkan (nilai
     * negatif = kontras naik di GD), kecerahan sedikit naik, lalu
     * penajaman. Tidak ada IMG_FILTER_GRAYSCALE di sini — sengaja.
     */
    private function enhance(GdImage $image): GdImage
    {
        imagefilter($image, IMG_FILTER_CONTRAST, -15);
        imagefilter($image, IMG_FILTER_BRIGHTNESS, 5);

        if (function_exists('imageconvolution')) {
            imageconvolution($image, [[-1, -1, -1], [-1, 16, -1], [-1, -1, -1]], 8, 0);
        }

        return $image;
    }

    private function encode(GdImage $image, string $mimeType): ?string
    {
        ob_start();

        $ok = match ($mimeType) {
            'image/jpeg' => imagejpeg($image, null, 90),
            'image/png' => imagepng($image, null, 6),
            'image/webp' => function_exists('imagewebp') ? imagewebp($image, null, 90) : false,
            default => false,
        };

        $encoded = ob_get_clean();

        if ($ok === false || $encoded === false || $encoded === '') {
            return null;
        }

        return $encoded;
    }
}
