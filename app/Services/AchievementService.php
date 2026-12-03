<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ScanException;
use App\Models\Account;
use App\Models\Achievement;
use App\Models\AchievementFile;
use App\Models\Certificate;
use App\Models\FileAsset;
use App\Models\Journal;
use App\Models\JournalAuthor;
use App\Models\Member;
use App\Models\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika prestasi, sertifikat & jurnal (Tahap 07, API-CONTRACTS §7.7).
 *
 * Aturan inti:
 * - Anggota hanya melihat/mengubah prestasi & sertifikat miliknya sendiri;
 *   Admin/reviewer melihat semua + antrean review.
 * - Pengirim TIDAK dapat menyetujui/memverifikasi data sendiri — dicegah
 *   di service (bukan hanya di UI): reviewer harus berbeda akun dengan
 *   pengaju/penulis.
 * - Keputusan review wajib beralasan bila perlu perbaikan/ditolak/dicabut,
 *   dan diaudit.
 * - Sertifikat UKT hanya diterbitkan setelah hasil UKT disahkan — pada
 *   Tahap 07 belum ada hasil UKT, jadi `certificate.issue` hanya untuk
 *   sertifikat kegiatan/pelatihan/lainnya; sertifikat UKT menunggu Tahap 08.
 * - Verifikasi publik/QR TIDAK dibangun (U-017, backlog); kolom
 *   `verification_token` tidak pernah diisi.
 */
class AchievementService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PermissionService $permissions,
        private readonly NotificationService $notifications,
        private readonly ScanService $scans,
        private readonly FileService $files,
    ) {}

    private function memberOf(Account $account): Member
    {
        $member = $account->member()->first();

        if ($member === null) {
            throw new AuthorizationException('Akun ini tidak memiliki profil anggota.');
        }

        return $member;
    }

    private function isReviewer(Account $account): bool
    {
        return $this->permissions->has($account, 'achievement.review')
            || $this->permissions->has($account, 'certificate.verify')
            || $this->permissions->has($account, 'journal.review');
    }

    // ------------------------------------------------------------------
    // Prestasi (H1–H8)
    // ------------------------------------------------------------------

    /** @param  array<string, mixed>  $filters */
    public function visibleAchievements(Account $account, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Achievement::query()->with(['member.account', 'files.fileAsset', 'files.scannedFileAsset', 'reviewer']);

        if (! $this->permissions->has($account, 'achievement.review')) {
            $query->where('member_id', $this->memberOf($account)->id);
        }

        if (! empty($filters['member_id']) && $this->permissions->has($account, 'achievement.review')) {
            $query->where('member_id', (int) $filters['member_id']);
        }

        foreach (['participation_type', 'event_level', 'result', 'category'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (! empty($filters['review_status'])) {
            $query->where('review_status', $filters['review_status']);
        }

        if (! empty($filters['q'])) {
            $q = '%'.mb_strtolower((string) $filters['q']).'%';
            $query->where(function ($inner) use ($q): void {
                $inner->whereRaw('LOWER(event_name) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(organizer) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(result) LIKE ?', [$q]);
            });
        }

        return $query->orderByDesc('event_date')->orderByDesc('id')->paginate($perPage);
    }

    /** @param  array<string, mixed>  $data */
    public function createAchievement(Account $account, array $data): Achievement
    {
        $achievement = Achievement::query()->create(array_merge($data, [
            'member_id' => $this->memberOf($account)->id,
            'review_status' => Achievement::STATUS_DRAFT,
        ]));

        $this->audit->log($account, 'achievement.create', 'achievements', $achievement->id, null, [
            'event_name' => $achievement->event_name,
            'participation_type' => $achievement->participation_type,
        ]);

        return $achievement;
    }

    /** @param  array<string, mixed>  $data */
    public function updateAchievement(Achievement $achievement, array $data, Account $account): Achievement
    {
        $this->assertOwnAchievement($achievement, $account);

        if (! $achievement->isEditableByOwner()) {
            abort(403, 'Prestasi yang sudah disetujui atau sedang ditinjau tidak dapat diubah.');
        }

        $before = $achievement->only(array_keys($data));
        $achievement->update($data);

        $this->audit->log($account, 'achievement.update', 'achievements', $achievement->id, $before, $achievement->only(array_keys($data)));

        return $achievement->refresh();
    }

    public function submitAchievement(Achievement $achievement, Account $account): Achievement
    {
        $this->assertOwnAchievement($achievement, $account);

        if (! in_array($achievement->review_status, [Achievement::STATUS_DRAFT, Achievement::STATUS_NEEDS_REVISION], true)) {
            abort(400, 'Prestasi ini tidak dapat dikirim untuk ditinjau dari status saat ini.');
        }

        // Bukti wajib sebelum kirim (revisi Task 1, 2026-12-03): tanpa
        // bukti, prestasi tidak dapat masuk antrean tinjauan.
        if ($achievement->files()->count() === 0) {
            abort(422, 'Prestasi tidak dapat dikirim: lampirkan minimal satu bukti (foto ijazah/sertifikat atau dokumen) sebelum mengirim untuk ditinjau.');
        }

        $achievement->update([
            'review_status' => Achievement::STATUS_PENDING_REVIEW,
            'submitted_at' => now(),
        ]);

        $this->audit->log($account, 'achievement.submit', 'achievements', $achievement->id, null, [
            'review_status' => Achievement::STATUS_PENDING_REVIEW,
        ]);

        return $achievement->refresh();
    }

    public function reviewAchievement(Achievement $achievement, string $decision, ?string $note, Account $reviewer): Achievement
    {
        $this->assertCanReviewAchievement($achievement, $reviewer);

        if (! in_array($achievement->review_status, [Achievement::STATUS_PENDING_REVIEW], true)) {
            abort(400, 'Prestasi ini tidak sedang menunggu tinjauan.');
        }

        if (in_array($decision, ['needs_revision', 'rejected'], true) && trim($note ?? '') === '') {
            abort(422, 'Alasan wajib diisi bila prestasi perlu perbaikan atau ditolak.');
        }

        $status = match ($decision) {
            'approved' => Achievement::STATUS_APPROVED,
            'needs_revision' => Achievement::STATUS_NEEDS_REVISION,
            'rejected' => Achievement::STATUS_REJECTED,
        };

        $achievement->update([
            'review_status' => $status,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        $this->audit->log($reviewer, 'achievement.review', 'achievements', $achievement->id, null, [
            'review_status' => $status,
            'note' => $note,
        ], $note);

        // Notifikasi in-app ke pemilik prestasi (Tahap 09, F-16).
        $this->notifications->sendFromTemplate(
            'verification',
            (int) $achievement->member->account_id,
            Notification::TYPE_VERIFICATION,
            [
                'nama' => $achievement->member->full_name,
                'judul' => 'Prestasi: '.$achievement->event_name,
                'detail' => match ($decision) {
                    'approved' => 'Prestasi Anda disetujui.',
                    'needs_revision' => 'Prestasi Anda perlu perbaikan. '.($note ?? ''),
                    default => 'Prestasi Anda ditolak. '.($note ?? ''),
                },
            ],
            'Hasil tinjauan prestasi: '.$achievement->event_name,
            null,
            'achievements',
            $achievement->id,
        );

        return $achievement->refresh();
    }

    public function attachAchievementFile(Achievement $achievement, FileAsset $asset, Account $account): AchievementFile
    {
        $this->assertOwnAchievement($achievement, $account);

        if (! $achievement->isEditableByOwner()) {
            abort(403, 'Bukti tidak dapat ditambahkan setelah prestasi disetujui atau sedang ditinjau.');
        }

        // Foto bukti WAJIB punya versi scan (aturan pemilik: yang
        // ditampilkan hanya versi scan berwarna). Bila GD tidak aktif
        // di server, gagalkan di awal dengan pesan yang jelas — bukan
        // error 500, dan jangan simpan baris bukti tanpa scan (tampilan
        // displayFileAsset() akan jatuh kembali ke file asli).
        if ($this->scans->isPhoto($asset) && ! ScanService::gdAvailable()) {
            throw ValidationException::withMessages(['file' => ScanException::GD_UNAVAILABLE_MESSAGE]);
        }

        $file = AchievementFile::query()->create([
            'achievement_id' => $achievement->id,
            'file_asset_id' => $asset->id,
            'uploaded_at' => now(),
        ]);

        $this->audit->log($account, 'achievement.file.attach', 'achievement_files', $file->id, null, [
            'achievement_id' => $achievement->id,
            'original_name' => $asset->original_name,
        ]);

        // Foto bukti (jpg/jpeg/png/webp): buat turunan "mirip scan"
        // berwarna. File asli tetap utuh sebagai master; yang
        // ditampilkan di UI adalah versi scan (displayFileAsset()).
        // Bila scan gagal dibuat (mis. foto rusak), hapus baris bukti
        // yang baru dibuat supaya tidak ada bukti foto tanpa scan —
        // file asli tetap tersimpan dan dapat dilampirkan ulang.
        try {
            $scanned = $this->scans->generateScan($asset, $account);
        } catch (ScanException $e) {
            $file->delete();

            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if ($scanned === null && $this->scans->isPhoto($asset)) {
            $file->delete();

            throw ValidationException::withMessages(['file' => ScanException::UNDECODABLE_MESSAGE]);
        }

        if ($scanned !== null) {
            $file->update(['scanned_file_asset_id' => $scanned->id]);

            $this->audit->log($account, 'achievement.file.scan', 'achievement_files', $file->id, null, [
                'achievement_id' => $achievement->id,
                'original_file_asset_id' => $asset->id,
                'scanned_file_asset_id' => $scanned->id,
            ]);
        }

        return $file->refresh();
    }

    /**
     * Putar versi scan bukti foto 90°/180°/270° (perbaiki orientasi
     * kertas yang miring). Yang boleh memutar: pemilik (selama masih
     * dapat diubah) atau reviewer (selama menunggu tinjauan). File
     * asli tidak pernah diputar/diubah. Bila belum ada versi scan
     * (mis. unggahan lama), scan dibuat dulu dari aslinya.
     */
    public function rotateEvidence(AchievementFile $file, Account $account, int $degrees): AchievementFile
    {
        $achievement = $file->achievement;
        $degrees = ((int) $degrees % 360 + 360) % 360;

        if (! in_array($degrees, [90, 180, 270], true)) {
            abort(422, 'Rotasi hanya dapat 90, 180, atau 270 derajat.');
        }

        $ownMemberId = $account->member()->first()?->id;
        $isOwner = $ownMemberId !== null && (int) $achievement->member_id === (int) $ownMemberId;
        $isReviewer = $this->permissions->has($account, 'achievement.review')
            && (int) $achievement->member->account_id !== (int) $account->id;

        if ($isOwner && ! $achievement->isEditableByOwner()) {
            // Pemilik yang prestasinya sedang ditinjau/disahkan tidak
            // memutar sendiri; reviewer yang melakukannya.
            if (! $isReviewer) {
                abort(403, 'Bukti tidak dapat diputar setelah prestasi disetujui atau sedang ditinjau.');
            }
        }

        if (! $isOwner && ! $isReviewer) {
            throw new AuthorizationException('Anda tidak dapat memutar bukti prestasi ini.');
        }

        $scanned = $file->scannedFileAsset;

        if ($scanned === null) {
            try {
                $scanned = $this->scans->generateScan($file->fileAsset, $account);
            } catch (ScanException $e) {
                abort(422, $e->getMessage());
            }

            if ($scanned === null) {
                abort(422, 'Bukti ini bukan foto, sehingga tidak dapat diputar sebagai scan.');
            }

            $file->update(['scanned_file_asset_id' => $scanned->id]);
        }

        try {
            $rotated = $this->scans->rotateScan($scanned, $degrees);
        } catch (ScanException $e) {
            abort(422, $e->getMessage());
        }

        if ($rotated === null) {
            abort(422, 'Versi scan tidak dapat diputar.');
        }

        $before = (int) $file->rotation_degrees;
        $file->update(['rotation_degrees' => ($before + $degrees) % 360]);

        $this->audit->log($account, 'achievement.file.rotate', 'achievement_files', $file->id, [
            'rotation_degrees' => $before,
        ], [
            'rotation_degrees' => (int) $file->rotation_degrees,
            'rotated_by_degrees' => $degrees,
        ]);

        return $file->refresh();
    }

    public function deleteAchievementFile(AchievementFile $file, Account $account): void
    {
        $achievement = $file->achievement;
        $this->assertOwnAchievement($achievement, $account);

        if (! $achievement->isEditableByOwner()) {
            abort(403, 'Bukti tidak dapat dihapus setelah prestasi disetujui atau sedang ditinjau.');
        }

        $scanned = $file->scannedFileAsset;

        $file->delete();

        // Versi scan ikut dihapus (fisik + metadata); file asli tetap
        // mengikuti perilaku lama (tidak dihapus fisik di sini).
        if ($scanned !== null) {
            $this->files->delete($scanned, $account, 'Bukti prestasi dihapus.');
        }

        $this->audit->log($account, 'achievement.file.delete', 'achievement_files', $file->id, [
            'achievement_id' => $achievement->id,
        ], null);
    }

    private function assertOwnAchievement(Achievement $achievement, Account $account): void
    {
        if ((int) $achievement->member_id !== (int) $this->memberOf($account)->id) {
            throw new AuthorizationException('Prestasi ini bukan milik Anda.');
        }
    }

    private function assertCanReviewAchievement(Achievement $achievement, Account $reviewer): void
    {
        if (! $this->permissions->has($reviewer, 'achievement.review')) {
            throw new AuthorizationException('Anda tidak memiliki izin meninjau prestasi.');
        }

        if ((int) $achievement->member->account_id === (int) $reviewer->id) {
            throw new AuthorizationException('Anda tidak dapat meninjau prestasi sendiri.');
        }
    }

    // ------------------------------------------------------------------
    // Sertifikat (H9–H15)
    // ------------------------------------------------------------------

    /** @param  array<string, mixed>  $filters */
    public function visibleCertificates(Account $account, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Certificate::query()->with(['member.account', 'fileAsset', 'verifier']);

        if (! $this->permissions->has($account, 'certificate.verify')) {
            $query->where('member_id', $this->memberOf($account)->id);
        }

        if (! empty($filters['member_id']) && $this->permissions->has($account, 'certificate.verify')) {
            $query->where('member_id', (int) $filters['member_id']);
        }

        foreach (['certificate_type', 'verification_status'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (! empty($filters['q'])) {
            $q = '%'.mb_strtolower((string) $filters['q']).'%';
            $query->where(function ($inner) use ($q): void {
                $inner->whereRaw('LOWER(title) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(issuer) LIKE ?', [$q]);
            });
        }

        return $query->orderByDesc('issue_date')->orderByDesc('id')->paginate($perPage);
    }

    /** @param  array<string, mixed>  $data */
    public function createCertificate(Account $account, array $data, ?FileAsset $asset = null): Certificate
    {
        $certificate = Certificate::query()->create(array_merge($data, [
            'member_id' => $this->memberOf($account)->id,
            'file_asset_id' => $asset?->id,
            // Kontrak H10: unggahan anggota langsung menunggu verifikasi.
            'verification_status' => Certificate::STATUS_PENDING_VERIFICATION,
        ]));

        $this->audit->log($account, 'certificate.create', 'certificates', $certificate->id, null, [
            'certificate_type' => $certificate->certificate_type,
            'title' => $certificate->title,
        ]);

        return $certificate;
    }

    /** @param  array<string, mixed>  $data */
    public function updateCertificate(Certificate $certificate, array $data, Account $account, ?FileAsset $asset = null): Certificate
    {
        if ((int) $certificate->member_id !== (int) $this->memberOf($account)->id) {
            throw new AuthorizationException('Sertifikat ini bukan milik Anda.');
        }

        if (! $certificate->isEditableByOwner()) {
            abort(403, 'Sertifikat yang sudah terverifikasi atau sedang diverifikasi tidak dapat diubah.');
        }

        if ($asset !== null) {
            $data['file_asset_id'] = $asset->id;
        }

        // Perbaikan setelah needs_revision kembali menunggu verifikasi
        // (tidak ada endpoint submit terpisah untuk sertifikat).
        if ($certificate->verification_status === Certificate::STATUS_NEEDS_REVISION) {
            $data['verification_status'] = Certificate::STATUS_PENDING_VERIFICATION;
        }

        $before = $certificate->only(array_keys($data));
        $certificate->update($data);

        $this->audit->log($account, 'certificate.update', 'certificates', $certificate->id, $before, $certificate->only(array_keys($data)));

        return $certificate->refresh();
    }

    public function verifyCertificate(Certificate $certificate, string $decision, ?string $note, Account $verifier): Certificate
    {
        if (! $this->permissions->has($verifier, 'certificate.verify')) {
            throw new AuthorizationException('Anda tidak memiliki izin memverifikasi sertifikat.');
        }

        if ((int) $certificate->member->account_id === (int) $verifier->id) {
            throw new AuthorizationException('Anda tidak dapat memverifikasi sertifikat sendiri.');
        }

        if ($certificate->verification_status !== Certificate::STATUS_PENDING_VERIFICATION) {
            abort(400, 'Sertifikat ini tidak sedang menunggu verifikasi.');
        }

        if (in_array($decision, ['needs_revision', 'rejected'], true) && trim($note ?? '') === '') {
            abort(422, 'Alasan wajib diisi bila sertifikat perlu perbaikan atau ditolak.');
        }

        $status = match ($decision) {
            'verified' => Certificate::STATUS_VERIFIED,
            'needs_revision' => Certificate::STATUS_NEEDS_REVISION,
            'rejected' => Certificate::STATUS_REJECTED,
        };

        $certificate->update([
            'verification_status' => $status,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);

        $this->audit->log($verifier, 'certificate.verify', 'certificates', $certificate->id, null, [
            'verification_status' => $status,
            'note' => $note,
        ], $note);

        $this->notifications->sendFromTemplate(
            'verification',
            (int) $certificate->member->account_id,
            Notification::TYPE_VERIFICATION,
            [
                'nama' => $certificate->member->full_name,
                'judul' => 'Sertifikat: '.$certificate->title,
                'detail' => match ($decision) {
                    'verified' => 'Sertifikat Anda terverifikasi.',
                    'needs_revision' => 'Sertifikat Anda perlu perbaikan. '.($note ?? ''),
                    default => 'Sertifikat Anda ditolak. '.($note ?? ''),
                },
            ],
            'Hasil verifikasi sertifikat: '.$certificate->title,
            null,
            'certificates',
            $certificate->id,
        );

        return $certificate->refresh();
    }

    /**
     * Terbitkan sertifikat atas nama anggota (H14). Sertifikat UKT
     * (`certificate_type = ukt`) DITOLAK di sini sampai Tahap 08 —
     * sertifikat UKT hanya diterbitkan setelah hasil UKT disahkan.
     *
     * @param  array<string, mixed>  $data
     */
    public function issueCertificate(Member $member, array $data, Account $issuer, ?FileAsset $asset = null): Certificate
    {
        if (! $this->permissions->has($issuer, 'certificate.issue')) {
            throw new AuthorizationException('Anda tidak memiliki izin menerbitkan sertifikat.');
        }

        if (($data['certificate_type'] ?? null) === Certificate::TYPE_UKT) {
            abort(400, 'Sertifikat UKT hanya dapat diterbitkan setelah hasil UKT disahkan (Tahap 08).');
        }

        $certificate = Certificate::query()->create(array_merge($data, [
            'member_id' => $member->id,
            'file_asset_id' => $asset?->id,
            'verification_status' => Certificate::STATUS_VERIFIED,
            'verified_by' => $issuer->id,
            'verified_at' => now(),
        ]));

        $this->audit->log($issuer, 'certificate.issue', 'certificates', $certificate->id, null, [
            'member_id' => $member->id,
            'certificate_type' => $certificate->certificate_type,
            'title' => $certificate->title,
        ]);

        $this->notifications->sendFromTemplate(
            'verification',
            (int) $member->account_id,
            Notification::TYPE_VERIFICATION,
            [
                'nama' => $member->full_name,
                'judul' => 'Sertifikat: '.$certificate->title,
                'detail' => 'Sertifikat baru diterbitkan untuk Anda.',
            ],
            'Sertifikat diterbitkan: '.$certificate->title,
            null,
            'certificates',
            $certificate->id,
        );

        return $certificate;
    }

    public function revokeCertificate(Certificate $certificate, string $reason, Account $actor): Certificate
    {
        if (! $this->permissions->has($actor, 'certificate.revoke')) {
            throw new AuthorizationException('Anda tidak memiliki izin mencabut sertifikat.');
        }

        if ($certificate->verification_status !== Certificate::STATUS_VERIFIED) {
            abort(400, 'Hanya sertifikat terverifikasi yang dapat dicabut.');
        }

        $certificate->update(['verification_status' => Certificate::STATUS_REVOKED]);

        $this->audit->log($actor, 'certificate.revoke', 'certificates', $certificate->id, null, [
            'verification_status' => Certificate::STATUS_REVOKED,
        ], $reason);

        $this->notifications->sendFromTemplate(
            'verification',
            (int) $certificate->member->account_id,
            Notification::TYPE_VERIFICATION,
            [
                'nama' => $certificate->member->full_name,
                'judul' => 'Sertifikat: '.$certificate->title,
                'detail' => 'Sertifikat Anda dicabut. '.$reason,
            ],
            'Sertifikat dicabut: '.$certificate->title,
            null,
            'certificates',
            $certificate->id,
        );

        return $certificate->refresh();
    }

    // ------------------------------------------------------------------
    // Jurnal (H16–H21)
    // ------------------------------------------------------------------

    /** @param  array<string, mixed>  $filters */
    public function visibleJournals(Account $account, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Journal::query()->with(['author', 'fileAsset', 'reviewer', 'authors.account']);

        $isReviewer = $this->permissions->has($account, 'journal.review');
        $isAdmin = $this->permissions->has($account, 'admin.access');

        if (! $isReviewer && ! $isAdmin) {
            // Anggota biasa: jurnal yang disetujui + karya sendiri.
            $query->where(function ($inner) use ($account): void {
                $inner->where('review_status', Journal::STATUS_APPROVED)
                    ->orWhere('author_account_id', $account->id)
                    ->orWhereHas('authors', fn ($q) => $q->where('account_id', $account->id));
            });
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['review_status'])) {
            $query->where('review_status', $filters['review_status']);
        }

        if (! empty($filters['author_id'])) {
            $query->where('author_account_id', (int) $filters['author_id']);
        }

        if (! empty($filters['q'])) {
            $q = '%'.mb_strtolower((string) $filters['q']).'%';
            $query->where(function ($inner) use ($q): void {
                $inner->whereRaw('LOWER(title) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(abstract) LIKE ?', [$q]);
            });
        }

        return $query->orderByDesc('publication_date')->orderByDesc('id')->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  int[]  $coAuthorIds
     */
    public function createJournal(Account $account, array $data, array $coAuthorIds = [], ?FileAsset $asset = null): Journal
    {
        if (! $this->permissions->has($account, 'journal.submit')) {
            throw new AuthorizationException('Hanya Kader/Pendekar yang dapat menulis jurnal.');
        }

        return DB::transaction(function () use ($account, $data, $coAuthorIds, $asset): Journal {
            $journal = Journal::query()->create(array_merge($data, [
                'author_account_id' => $account->id,
                'file_asset_id' => $asset?->id,
                'review_status' => Journal::STATUS_DRAFT,
            ]));

            $this->syncCoAuthors($journal, $coAuthorIds, $account->id);

            $this->audit->log($account, 'journal.create', 'journals', $journal->id, null, [
                'title' => $journal->title,
            ]);

            return $journal;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  int[]|null  $coAuthorIds  null = jangan ubah penulis tambahan
     */
    public function updateJournal(Journal $journal, array $data, Account $account, ?array $coAuthorIds = null, ?FileAsset $asset = null): Journal
    {
        if (! $journal->isAuthor($account)) {
            throw new AuthorizationException('Jurnal ini bukan karya Anda.');
        }

        if (! $journal->isEditableByAuthor()) {
            abort(403, 'Jurnal yang sudah disetujui atau sedang ditinjau tidak dapat diubah.');
        }

        return DB::transaction(function () use ($journal, $data, $account, $coAuthorIds, $asset): Journal {
            if ($asset !== null) {
                $data['file_asset_id'] = $asset->id;
            }

            $before = $journal->only(array_keys($data));
            $journal->update($data);

            if ($coAuthorIds !== null) {
                $this->syncCoAuthors($journal, $coAuthorIds, (int) $journal->author_account_id);
            }

            $this->audit->log($account, 'journal.update', 'journals', $journal->id, $before, $journal->only(array_keys($data)));

            return $journal->refresh();
        });
    }

    public function submitJournal(Journal $journal, Account $account): Journal
    {
        if (! $journal->isAuthor($account)) {
            throw new AuthorizationException('Jurnal ini bukan karya Anda.');
        }

        if (! in_array($journal->review_status, [Journal::STATUS_DRAFT, Journal::STATUS_NEEDS_REVISION], true)) {
            abort(400, 'Jurnal ini tidak dapat diajukan dari status saat ini.');
        }

        $journal->update(['review_status' => Journal::STATUS_SUBMITTED]);

        $this->audit->log($account, 'journal.submit', 'journals', $journal->id, null, [
            'review_status' => Journal::STATUS_SUBMITTED,
        ]);

        return $journal->refresh();
    }

    public function reviewJournal(Journal $journal, string $decision, ?string $note, Account $reviewer): Journal
    {
        if (! $this->permissions->has($reviewer, 'journal.review')) {
            throw new AuthorizationException('Anda tidak memiliki izin meninjau jurnal.');
        }

        if ($journal->isAuthor($reviewer)) {
            throw new AuthorizationException('Anda tidak dapat meninjau jurnal sendiri.');
        }

        if ($journal->review_status !== Journal::STATUS_SUBMITTED) {
            abort(400, 'Jurnal ini tidak sedang diajukan untuk ditinjau.');
        }

        if ($decision === 'needs_revision' && trim($note ?? '') === '') {
            abort(422, 'Alasan wajib diisi bila jurnal perlu revisi.');
        }

        $status = match ($decision) {
            'approved' => Journal::STATUS_APPROVED,
            'needs_revision' => Journal::STATUS_NEEDS_REVISION,
            'archived' => Journal::STATUS_ARCHIVED,
        };

        $journal->update([
            'review_status' => $status,
            'reviewer_account_id' => $reviewer->id,
            'review_note' => $note,
        ]);

        if ($status === Journal::STATUS_APPROVED && $journal->publication_date === null) {
            $journal->update(['publication_date' => now()->toDateString()]);
        }

        $this->audit->log($reviewer, 'journal.review', 'journals', $journal->id, null, [
            'review_status' => $status,
            'note' => $note,
        ], $note);

        // Notifikasi ke penulis utama + penulis tambahan (bukan reviewer).
        $recipients = JournalAuthor::query()
            ->where('journal_id', $journal->id)
            ->whereNotNull('account_id')
            ->pluck('account_id')
            ->push($journal->author_account_id)
            ->unique();
        $this->notifications->sendMany(
            $recipients->all(),
            Notification::TYPE_VERIFICATION,
            'Hasil tinjauan jurnal: '.$journal->title,
            match ($decision) {
                'approved' => 'Jurnal Anda disetujui.',
                'needs_revision' => 'Jurnal Anda perlu revisi. '.($note ?? ''),
                default => 'Jurnal Anda diarsipkan. '.($note ?? ''),
            },
            'journals',
            $journal->id,
        );

        return $journal->refresh();
    }

    /** @param  int[]  $coAuthorIds */
    private function syncCoAuthors(Journal $journal, array $coAuthorIds, int $mainAuthorId): void
    {
        $ids = collect($coAuthorIds)
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === $mainAuthorId)
            ->unique()
            ->values();

        $valid = Account::query()->whereIn('id', $ids->all())->pluck('id')->all();

        $journal->authors()->delete();

        foreach ($valid as $order => $accountId) {
            JournalAuthor::query()->create([
                'journal_id' => $journal->id,
                'account_id' => $accountId,
                'author_order' => $order,
            ]);
        }
    }

    // ------------------------------------------------------------------
    // Ringkasan dashboard & antrean review
    // ------------------------------------------------------------------

    /** @return array<string, int> */
    public function memberSummary(Member $member): array
    {
        return [
            'achievements_total' => Achievement::query()->where('member_id', $member->id)->count(),
            'achievements_approved' => Achievement::query()->where('member_id', $member->id)->where('review_status', Achievement::STATUS_APPROVED)->count(),
            'achievements_pending' => Achievement::query()->where('member_id', $member->id)->where('review_status', Achievement::STATUS_PENDING_REVIEW)->count(),
            'certificates_total' => Certificate::query()->where('member_id', $member->id)->count(),
            'certificates_verified' => Certificate::query()->where('member_id', $member->id)->where('verification_status', Certificate::STATUS_VERIFIED)->count(),
            'journals_total' => Journal::query()->where('author_account_id', $member->account_id)->count(),
            'journals_approved' => Journal::query()->where('author_account_id', $member->account_id)->where('review_status', Journal::STATUS_APPROVED)->count(),
        ];
    }

    /** @return array<string, int> */
    public function reviewQueues(): array
    {
        return [
            'achievements_pending' => Achievement::query()->where('review_status', Achievement::STATUS_PENDING_REVIEW)->count(),
            'certificates_pending' => Certificate::query()->where('verification_status', Certificate::STATUS_PENDING_VERIFICATION)->count(),
            'journals_submitted' => Journal::query()->where('review_status', Journal::STATUS_SUBMITTED)->count(),
        ];
    }
}
