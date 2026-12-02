<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Account;
use App\Models\Branch;
use App\Models\BranchMembership;
use App\Models\MemberEvaluation;
use App\Models\TrainingSession;
use App\Services\BranchService;
use App\Services\PermissionService;

/**
 * Otorisasi per record cabang & pembinaan (Tahap 06).
 * Aturan: permission teknis + cakupan record cabang (U-004 default aman:
 * Admin seluruh cabang; Kader/Pendekar hanya cabang afiliasi aktif).
 */
class BranchPolicy
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly BranchService $branches,
    ) {}

    public function viewAny(Account $account): bool
    {
        return $this->permissions->has($account, 'branch.view');
    }

    public function view(Account $account, Branch $branch): bool
    {
        return $this->permissions->has($account, 'branch.view');
    }

    public function create(Account $account): bool
    {
        return $this->permissions->has($account, 'branch.create');
    }

    public function update(Account $account, Branch $branch): bool
    {
        return $this->permissions->has($account, 'branch.edit');
    }

    public function archive(Account $account): bool
    {
        return $this->permissions->has($account, 'branch.archive');
    }

    /** Roster/absensi/evaluasi: permission + cabang dalam cakupan. */
    public function manageRoster(Account $account, Branch $branch): bool
    {
        return $this->branches->canManageBranch($account, $branch);
    }

    /** Roster boleh dilihat pengelola cabang & Admin; bukan anggota umum. */
    public function viewRoster(Account $account, Branch $branch): bool
    {
        if ($this->permissions->has($account, 'admin.access')) {
            return true;
        }

        return $this->branches->canManageBranch($account, $branch);
    }

    public function manageSession(Account $account, Branch $branch): bool
    {
        return $this->branches->canManageBranch($account, $branch);
    }

    public function recordAttendance(Account $account, TrainingSession $session): bool
    {
        if (! $this->permissions->has($account, 'branch.attendance.record')) {
            return false;
        }

        return $this->branches->canManageBranch($account, $session->branch);
    }

    public function createEvaluation(Account $account, Branch $branch): bool
    {
        if (! $this->permissions->has($account, 'branch.evaluation.create')) {
            return false;
        }

        return $this->branches->canManageBranch($account, $branch);
    }

    public function viewEvaluation(Account $account, MemberEvaluation $evaluation): bool
    {
        return $this->branches->canViewEvaluation($account, $evaluation);
    }

    /**
     * Daftar evaluasi cabang: pengelola cabang/Admin, atau anggota yang
     * menjadi subjek/penilai salah satu evaluasi cabang itu (Siswa tidak
     * punya `branch.view`, tetapi berhak melihat evaluasinya sendiri).
     * Item tetap difilter per visibilitas di controller.
     */
    public function viewEvaluations(Account $account, Branch $branch): bool
    {
        if ($this->permissions->has($account, 'branch.view')) {
            return true;
        }

        $member = $account->member()->first();

        if ($member === null) {
            return false;
        }

        return $branch->evaluations()
            ->where(function ($query) use ($account, $member): void {
                $query->where('member_id', $member->id)
                    ->orWhere('evaluator_id', $account->id);
            })
            ->exists();
    }

    /** Ubah evaluasi: penilai atau Admin. */
    public function updateEvaluation(Account $account, MemberEvaluation $evaluation): bool
    {
        if ($this->permissions->has($account, 'admin.access')) {
            return true;
        }

        return (int) $evaluation->evaluator_id === (int) $account->id;
    }
}
