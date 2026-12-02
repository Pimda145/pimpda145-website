<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Account;
use App\Models\Member;
use App\Services\PermissionService;

/**
 * Otorisasi per record anggota (Tahap 04 — fondasi).
 * Aturan: permission teknis + kepemilikan record (own vs orang lain).
 * Default sementara (PERMISSION-MATRIX §7 catatan 1): anggota hanya melihat
 * profil sendiri; daftar anggota lain menunggu N-001.
 */
class MemberPolicy
{
    public function __construct(
        private readonly PermissionService $permissions,
    ) {}

    public function viewAny(Account $account): bool
    {
        return $this->permissions->has($account, 'member.view');
    }

    public function view(Account $account, Member $member): bool
    {
        if ($this->permissions->has($account, 'member.view')) {
            return true;
        }

        return (int) $member->account_id === (int) $account->id;
    }

    public function create(Account $account): bool
    {
        return $this->permissions->has($account, 'member.create');
    }

    public function update(Account $account, Member $member): bool
    {
        if ($this->permissions->has($account, 'member.edit')) {
            return true;
        }

        // Anggota boleh mengedit profil sendiri, kecuali field yang dikunci
        // (NBDTS, tingkatan resmi, hasil UKT final, status pembayaran) —
        // penguncian field ditegakkan di Form Request Tahap 05.
        return $this->permissions->has($account, 'profile.edit.own')
            && (int) $member->account_id === (int) $account->id;
    }

    public function archive(Account $account): bool
    {
        return $this->permissions->has($account, 'member.archive');
    }

    public function suspend(Account $account): bool
    {
        return $this->permissions->has($account, 'member.suspend');
    }

    /** Aktivasi kembali memakai permission yang sama dengan suspend (M6). */
    public function activate(Account $account): bool
    {
        return $this->permissions->has($account, 'member.suspend');
    }

    public function duplicateCheck(Account $account): bool
    {
        return $this->permissions->has($account, 'member.create');
    }

    public function resetPassword(Account $account, ?Member $member = null): bool
    {
        return $this->permissions->has($account, 'member.reset_password');
    }
}
