<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Foto profil anggota (revisi 2026-12-03, pasca Tahap 11).
 *
 * - Kolom `members.photo_path` sudah ada sejak Tahap 04, tetapi upload/
 *   tampil ditunda di Tahap 05: `photo_path` tidak bisa diisi lewat
 *   endpoint profil manapun. Jalur khusus inilah yang mengisinya; path
 *   ditentukan SERVER, bukan klien.
 * - Yang disimpan HANYA versi olahan yang aman ditampilkan (berbeda
 *   dengan bukti prestasi: tidak ada master/asli yang dipertahankan).
 *   Olahan: perbaiki orientasi EXIF, crop tengah jadi persegi, resize
 *   maks. 512×512, simpan sebagai JPEG (GD bawaan PHP, tanpa dependensi
 *   baru). PNG/WebP bertansparansi diratakan ke latar putih.
 * - Storage privat (`private` disk): file TIDAK PERNAH bisa diakses
 *   lewat URL publik yang mudah ditebak; penayangan lewat
 *   ProfilePhotoController yang memeriksa MemberPolicy::view (pemilik
 *   sendiri atau pemegang `member.view`, mis. Admin).
 */
class ProfilePhotoService
{
    /** Batas ukuran upload: 5 MB (batas teknis, bukan kebijakan organisasi). */
    public const MAX_PHOTO_KB = 5 * 1024;

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Sisi maks. foto tampilan (persegi) dalam piksel. */
    public const DISPLAY_SIZE = 512;

    public const STORAGE_DIRECTORY = 'profile-photos';

    /** Pesan bila ekstensi GD PHP tidak aktif di server. */
    public const GD_UNAVAILABLE_MESSAGE = 'Ekstensi GD PHP belum aktif di server. Aktifkan extension=gd di php.ini lalu restart server.';

    /** Pesan bila isi file bukan gambar yang dapat dibaca/didekode. */
    public const UNDECODABLE_MESSAGE = 'File gambar tidak dapat dibaca.';

    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * Apakah akun ini boleh MELIHAT foto profil anggota ini?
     * Sama dengan aturan melihat profil (MemberPolicy::view): pemilik
     * sendiri, atau pemegang permission `member.view` (mis. Admin).
     */
    public function canView(?Account $account, Member $member): bool
    {
        if ($account === null || ! $account->isActive()) {
            return false;
        }

        return $account->can('view', $member);
    }

    /**
     * Olah + simpan foto profil baru, ganti yang lama (file lama dihapus
     * dari storage privat agar tidak bocor ke akun lain maupun tertinggal
     * sebagai sampah). Mengembalikan member yang sudah diperbarui.
     *
     * @throws \Illuminate\Validation\ValidationException bila isi file bukan gambar yang didukung
     */
    public function store(
        Member $member,
        UploadedFile $file,
        Account $actor,
        bool $isAdminEdit,
        ?Request $request = null,
    ): Member {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            abort(422, "Jenis file .{$extension} tidak diizinkan untuk foto profil.");
        }

        if ($file->getSize() > self::MAX_PHOTO_KB * 1024) {
            abort(422, 'Ukuran foto profil melebihi batas 5 MB.');
        }

        $processed = $this->processImage($file->getContent(), $file->getMimeType());

        $oldKey = $member->photo_path;
        $newKey = self::STORAGE_DIRECTORY.'/'.Str::random(40).'.jpg';

        Storage::disk('private')->put($newKey, $processed);

        $member->update(['photo_path' => $newKey]);

        if (is_string($oldKey) && $oldKey !== '' && $oldKey !== $newKey) {
            Storage::disk('private')->delete($oldKey);
        }

        $this->audit->log(
            $actor,
            'member.photo.update',
            'members',
            $member->id,
            ['has_photo' => $oldKey !== null && $oldKey !== ''],
            ['has_photo' => true],
            $isAdminEdit ? 'Foto profil anggota diubah oleh Admin.' : 'Foto profil sendiri diperbarui.',
            $request,
        );

        return $member->fresh();
    }

    /**
     * Apakah GD tersedia untuk mengolah foto. Bila GD tidak aktif (mis.
     * ekstensi belum diaktifkan di php.ini XAMPP), fungsi
     * imagecreatefromstring()/getimagesizefromstring() tidak ada dan
     * pemanggilannya di PHP 8 melempar Error yang tidak dapat diredam @
     * — jadi periksa dulu di sini, jangan coba-coba memanggilnya.
     * Pola yang sama dengan ScanService::gdAvailable().
     */
    public static function gdAvailable(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring');
    }

    /**
     * Olah isi file gambar menjadi JPEG persegi siap tampil.
     * Validasi ISI (bukan hanya MIME browser): `imagecreatefromstring`
     * gagal bila file bukan gambar asli → ValidationException (422)
     * pada field `photo`, konsisten dengan validasi FormRequest.
     *
     * Bila GD tidak aktif di server, lempar ValidationException (422)
     * dengan pesan yang jelas, bukan error 500.
     *
     * @throws \Illuminate\Validation\ValidationException bila isi file bukan gambar yang didukung
     */
    public function processImage(string $contents, ?string $declaredMime = null): string
    {
        if (! self::gdAvailable()) {
            throw ValidationException::withMessages([
                'photo' => self::GD_UNAVAILABLE_MESSAGE,
            ]);
        }

        try {
            $info = @getimagesizefromstring($contents);
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'photo' => self::UNDECODABLE_MESSAGE,
            ]);
        }

        if ($info === false || ! in_array($info['mime'] ?? '', self::ALLOWED_MIME_TYPES, true)) {
            throw ValidationException::withMessages([
                'photo' => 'File bukan gambar yang didukung (jpg/jpeg/png/webp).',
            ]);
        }

        try {
            $image = @imagecreatefromstring($contents);
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'photo' => self::UNDECODABLE_MESSAGE,
            ]);
        }

        if ($image === false) {
            throw ValidationException::withMessages([
                'photo' => self::UNDECODABLE_MESSAGE,
            ]);
        }

        try {
            $image = $this->fixExifOrientation($image, $contents, $info['mime']);

            // Ratakan transparansi (PNG/WebP) ke latar putih sebelum
            // encode JPEG — JPEG tidak punya kanal alfa.
            if (in_array($info['mime'], ['image/png', 'image/webp'], true)) {
                $image = $this->flattenOnWhite($image);
            }

            // Crop tengah menjadi persegi (sisi = dimensi terkecil).
            $width = imagesx($image);
            $height = imagesy($image);
            $side = min($width, $height);
            $cropped = imagecreatetruecolor($side, $side);

            if ($cropped === false) {
                abort(422, 'Foto profil tidak dapat diolah.');
            }

            imagecopyresampled(
                $cropped, $image,
                0, 0,
                (int) (($width - $side) / 2), (int) (($height - $side) / 2),
                $side, $side,
                $side, $side,
            );
            imagedestroy($image);
            $image = $cropped;

            // Resize hanya bila lebih besar dari ukuran tampil; gambar
            // kecil tidak di-upscale (menghindari blur).
            if ($side > self::DISPLAY_SIZE) {
                $resized = imagescale($image, self::DISPLAY_SIZE, self::DISPLAY_SIZE);

                if ($resized === false) {
                    abort(422, 'Foto profil tidak dapat diolah.');
                }

                imagedestroy($image);
                $image = $resized;
            }

            ob_start();
            imagejpeg($image, null, 85);
            $jpeg = ob_get_clean();

            if ($jpeg === false || $jpeg === '') {
                abort(422, 'Foto profil tidak dapat diolah.');
            }

            return $jpeg;
        } finally {
            if (is_resource($image) || $image instanceof \GdImage) {
                imagedestroy($image);
            }
        }
    }

    /**
     * Perbaiki orientasi dari tag EXIF (hanya JPEG yang membawa EXIF).
     * Pemetaan standar: 2 = cermin horizontal, 3 = putar 180°, 4 = cermin
     * vertikal, 5 = putar 90° CW + cermin horizontal, 6 = putar 90° CW,
     * 7 = putar 90° CCW + cermin horizontal, 8 = putar 90° CCW.
     * Bila EXIF tidak terbaca, gambar dibiarkan apa adanya.
     */
    private function fixExifOrientation(\GdImage $image, string $contents, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'pimpda145-photo-exif-');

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

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            // 5 (transpose) dan 7 (transverse): putar lalu cermin horizontal.
            5 => imagerotate($image, -90, 0),
            7 => imagerotate($image, 90, 0),
            default => false,
        };

        if ($rotated instanceof \GdImage) {
            imagedestroy($image);
            $image = $rotated;
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            $flipped = $orientation === 4
                ? imageflip($image, IMG_FLIP_VERTICAL)
                : imageflip($image, IMG_FLIP_HORIZONTAL);

            if ($flipped === false) {
                return $image;
            }
        }

        return $image;
    }

    /** Ratakan gambar (yang mungkin bertansparansi) ke latar putih. */
    private function flattenOnWhite(\GdImage $image): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $canvas = imagecreatetruecolor($width, $height);

        if ($canvas === false) {
            return $image;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);
        imagedestroy($image);

        return $canvas;
    }
}
