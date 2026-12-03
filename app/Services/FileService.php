<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\AchievementFile;
use App\Models\Certificate;
use App\Models\FileAsset;
use App\Models\Journal;
use App\Models\MaterialAttachment;
use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Upload file tervalidasi + storage privat (SECURITY-BOUNDARIES.md §4).
 *
 * Aturan: nama file asli TIDAK PERNAH dipakai sebagai path tepercaya —
 * file disimpan dengan kunci acak; MIME divalidasi dari isi file
 * (bukan hanya dari browser); metadata dicatat di `file_assets`.
 * Batas teknis: dokumen/gambar maks. 10 MB, video maks. 50 MB
 * (bukan kebijakan organisasi; dapat diubah di konfigurasi teknis).
 */
class FileService
{
    public const MAX_DOCUMENT_KB = 10 * 1024;
    public const MAX_VIDEO_KB = 50 * 1024;

    public const DOCUMENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'webp', 'gif'];
    public const VIDEO_EXTENSIONS = ['mp4', 'webm'];
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * Simpan upload ke disk privat dengan kunci acak.
     *
     * @param  string[]  $allowedExtensions
     */
    public function store(
        UploadedFile $file,
        Account $uploader,
        string $visibility,
        array $allowedExtensions,
        string $directory,
    ): FileAsset {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, $allowedExtensions, true)) {
            abort(422, "Jenis file .{$extension} tidak diizinkan.");
        }

        $maxKb = in_array($extension, self::VIDEO_EXTENSIONS, true)
            ? self::MAX_VIDEO_KB
            : self::MAX_DOCUMENT_KB;

        if ($file->getSize() > $maxKb * 1024) {
            abort(422, 'Ukuran file melebihi batas yang diizinkan.');
        }

        $storageKey = $directory.'/'.Str::random(40).'.'.$extension;
        $contents = $file->getContent();
        Storage::disk('private')->put($storageKey, $contents);

        return FileAsset::query()->create([
            'storage_key' => $storageKey,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'checksum' => hash('sha256', $contents),
            'visibility' => $visibility,
            'uploaded_by' => $uploader->id,
        ]);
    }

    /** Hapus file fisik + metadata (soft delete record). */
    public function delete(FileAsset $asset, Account $actor, string $reason): void
    {
        Storage::disk('private')->delete($asset->storage_key);
        $asset->delete();

        $this->audit->log(
            $actor,
            'file.delete',
            'file_assets',
            $asset->id,
            ['original_name' => $asset->original_name, 'storage_key' => $asset->storage_key],
            null,
            $reason,
        );
    }

    /**
     * Apakah akun ini boleh mengunduh file ini?
     * - visibility public: siapa pun (dipakai item galeri terbit).
     * - visibility private: Admin/pengelola konten, pengunggah sendiri,
     *   atau anggota yang berhak atas materi yang melampirkan file ini,
     *   atau pemilik/reviewer data prestasi, sertifikat, dan jurnal yang
     *   memakai file ini (Tahap 07).
     */
    public function canDownload(?Account $account, FileAsset $asset): bool
    {
        if ($asset->isPublic()) {
            return true;
        }

        // Bukti prestasi FOTO: bila versi scan sudah ada, file ASLI adalah
        // master/arsip privat dan TIDAK boleh diunduh/ditampilkan lewat
        // rute unduhan normal (klarifikasi pemilik 2026-12-03 — yang
        // tampil hanya versi scan; akses asli untuk audit adalah
        // keputusan terpisah dan belum ditambahkan).
        $achievementFileForOriginal = AchievementFile::query()
            ->where('file_asset_id', $asset->id)
            ->whereNotNull('scanned_file_asset_id')
            ->first();

        if ($achievementFileForOriginal !== null) {
            return false;
        }

        if ($account === null || ! $account->isActive()) {
            return false;
        }

        $permissions = app(PermissionService::class);

        if ($permissions->has($account, 'admin.access') || $permissions->has($account, 'content.create')) {
            return true;
        }

        if ((int) $asset->uploaded_by === (int) $account->id) {
            return true;
        }

        $attachment = MaterialAttachment::query()
            ->with('material')
            ->where('file_asset_id', $asset->id)
            ->first();

        if ($attachment !== null && $attachment->material !== null) {
            return $attachment->material->isPublishedNow()
                && $permissions->has($account, 'material.view')
                && $attachment->material->visibleToAudience($account);
        }

        // Bukti prestasi: pemilik prestasi atau reviewer prestasi.
        // Berlaku untuk file asli (bila belum ada scan) MAUPUN versi
        // scan yang ditampilkan; file asli yang sudah punya scan sudah
        // ditolak di atas.
        $achievementFile = AchievementFile::query()
            ->with('achievement')
            ->where(function ($query) use ($asset): void {
                $query->where('file_asset_id', $asset->id)
                    ->orWhere('scanned_file_asset_id', $asset->id);
            })
            ->first();

        if ($achievementFile !== null && $achievementFile->achievement !== null) {
            $ownerId = (int) $achievementFile->achievement->member->account_id;

            return $ownerId === (int) $account->id
                || $permissions->has($account, 'achievement.review');
        }

        // File sertifikat: pemilik sertifikat atau verifier.
        $certificate = Certificate::query()
            ->where('file_asset_id', $asset->id)
            ->first();

        if ($certificate !== null) {
            $ownerId = (int) $certificate->member->account_id;

            return $ownerId === (int) $account->id
                || $permissions->has($account, 'certificate.verify');
        }

        // Dokumen jurnal: penulis (utama/tambahan), reviewer, atau anggota
        // bila jurnal sudah disetujui.
        $journal = Journal::query()
            ->where('file_asset_id', $asset->id)
            ->first();

        if ($journal !== null) {
            if ($journal->isAuthor($account) || $permissions->has($account, 'journal.review')) {
                return true;
            }

            return $journal->review_status === Journal::STATUS_APPROVED;
        }

        // Bukti pembayaran UKT: pemilik pendaftaran atau petugas
        // verifikasi pembayaran (Tahap 08).
        $payment = Payment::query()
            ->with('registration')
            ->where('proof_file_asset_id', $asset->id)
            ->first();

        if ($payment !== null && $payment->registration !== null) {
            return (int) $payment->registration->member->account_id === (int) $account->id
                || $permissions->has($account, 'payment.verify');
        }

        return false;
    }
}
