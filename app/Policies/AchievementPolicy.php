<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Account;
use App\Models\Achievement;
use App\Models\Certificate;
use App\Models\Journal;
use App\Services\PermissionService;

/**
 * Otorisasi prestasi, sertifikat & jurnal (Tahap 07, API-CONTRACTS §7.7).
 * - Pemilik/penulis: melihat & mengubah data sendiri (selama masih dapat
 *   diedit — status diperiksa di service).
 * - Reviewer/verifier: melihat semua + memutuskan review, TETAPI tidak
 *   boleh meninjau/memverifikasi data sendiri.
 * - Jurnal yang disetujui dapat dibaca semua anggota aktif; draft hanya
 *   penulis/reviewer/Admin.
 */
class AchievementPolicy
{
    public function __construct(
        private readonly PermissionService $permissions,
    ) {}

    private function ownMemberId(Account $account): ?int
    {
        return $account->member()->first()?->id;
    }

    // ---- Prestasi ----

    public function viewAchievement(Account $account, Achievement $achievement): bool
    {
        if ($this->permissions->has($account, 'achievement.review')) {
            return true;
        }

        return (int) $achievement->member_id === (int) $this->ownMemberId($account);
    }

    public function manageOwnAchievement(Account $account, Achievement $achievement): bool
    {
        return $this->permissions->has($account, 'achievement.submit.own')
            && (int) $achievement->member_id === (int) $this->ownMemberId($account);
    }

    public function reviewAchievement(Account $account, Achievement $achievement): bool
    {
        if (! $this->permissions->has($account, 'achievement.review')) {
            return false;
        }

        return (int) $achievement->member->account_id !== (int) $account->id;
    }

    // ---- Sertifikat ----

    public function viewCertificate(Account $account, Certificate $certificate): bool
    {
        if ($this->permissions->has($account, 'certificate.verify')) {
            return true;
        }

        return (int) $certificate->member_id === (int) $this->ownMemberId($account);
    }

    public function manageOwnCertificate(Account $account, Certificate $certificate): bool
    {
        return $this->permissions->has($account, 'certificate.submit.own')
            && (int) $certificate->member_id === (int) $this->ownMemberId($account);
    }

    public function verifyCertificate(Account $account, Certificate $certificate): bool
    {
        if (! $this->permissions->has($account, 'certificate.verify')) {
            return false;
        }

        return (int) $certificate->member->account_id !== (int) $account->id;
    }

    public function issueCertificate(Account $account, ?Certificate $certificate = null): bool
    {
        return $this->permissions->has($account, 'certificate.issue');
    }

    public function revokeCertificate(Account $account, Certificate $certificate): bool
    {
        return $this->permissions->has($account, 'certificate.revoke');
    }

    // ---- Jurnal ----

    public function viewJournal(Account $account, Journal $journal): bool
    {
        if ($this->permissions->has($account, 'admin.access')
            || $this->permissions->has($account, 'journal.review')) {
            return true;
        }

        if ($journal->isAuthor($account)) {
            return true;
        }

        return $journal->review_status === Journal::STATUS_APPROVED;
    }

    public function manageOwnJournal(Account $account, Journal $journal): bool
    {
        return $this->permissions->has($account, 'journal.submit')
            && $journal->isAuthor($account);
    }

    public function reviewJournal(Account $account, Journal $journal): bool
    {
        if (! $this->permissions->has($account, 'journal.review')) {
            return false;
        }

        return ! $journal->isAuthor($account);
    }
}
