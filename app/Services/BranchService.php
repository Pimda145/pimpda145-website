<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\AttendanceRecord;
use App\Models\Branch;
use App\Models\BranchMembership;
use App\Models\Member;
use App\Models\MemberEvaluation;
use App\Models\TrainingSession;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Logika cabang latihan & pembinaan (Tahap 06).
 *
 * Record scope (U-004 BELUM diputuskan) — default aman:
 * - Admin: seluruh cabang.
 * - Kader/Pendekar: modul cabang terbuka (D-009), tetapi data record
 *   (roster, absensi, evaluasi, data pribadi anggota) hanya untuk cabang
 *   tempat mereka memiliki afiliasi aktif. Daftar cabang (nama/status)
 *   tetap dapat dilihat semua pemegang `branch.view`.
 * - Satu afiliasi aktif per anggota (default sementara U-012): pindah
 *   cabang menutup afiliasi lama dalam satu transaksi.
 */
class BranchService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PermissionService $permissions,
    ) {}

    /**
     * ID cabang yang boleh diakses record-nya oleh akun ini.
     * null = semua cabang (Admin).
     *
     * @return Collection<int, int>|null
     */
    public function accessibleBranchIds(Account $account): ?Collection
    {
        if ($this->permissions->has($account, 'admin.access')) {
            return null;
        }

        $member = $account->member()->first();

        if ($member === null) {
            return collect();
        }

        return BranchMembership::query()
            ->where('member_id', $member->id)
            ->active()
            ->pluck('branch_id');
    }

    /** Lempar 403 bila cabang di luar cakupan record akun ini. */
    public function assertInScope(Account $account, Branch $branch): void
    {
        $ids = $this->accessibleBranchIds($account);

        if ($ids === null) {
            return;
        }

        if (! $ids->contains((int) $branch->id)) {
            throw new AuthorizationException('Cabang di luar cakupan Anda.');
        }
    }

    public function canManageBranch(Account $account, Branch $branch): bool
    {
        if (! $this->permissions->has($account, 'branch.roster.manage')) {
            return false;
        }

        $ids = $this->accessibleBranchIds($account);

        return $ids === null || $ids->contains((int) $branch->id);
    }

    public function createBranch(array $data, Account $actor): Branch
    {
        $branch = Branch::query()->create([
            'branch_code' => $data['branch_code'],
            'name' => $data['name'],
            'address' => $data['address'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'contact' => $data['contact'] ?? null,
            'schedule_text' => $data['schedule_text'] ?? null,
            'status' => Branch::STATUS_ACTIVE,
            'public_visibility' => (bool) ($data['public_visibility'] ?? false),
            'created_by' => $actor->id,
        ]);

        $this->audit->log($actor, 'branch.create', 'branches', $branch->id, null, [
            'branch_code' => $branch->branch_code,
            'name' => $branch->name,
        ]);

        return $branch;
    }

    public function updateBranch(Branch $branch, array $data, Account $actor): Branch
    {
        $before = $branch->only(['name', 'address', 'contact', 'schedule_text', 'status', 'public_visibility']);

        $branch->fill($data);
        $branch->save();

        $this->audit->log($actor, 'branch.update', 'branches', $branch->id, $before, $branch->only(array_keys($before)));

        return $branch->fresh();
    }

    public function archiveBranch(Branch $branch, Account $actor, string $reason): Branch
    {
        $before = ['status' => $branch->status];
        $branch->update(['status' => Branch::STATUS_ARCHIVED]);

        $this->audit->log($actor, 'branch.archive', 'branches', $branch->id, $before, ['status' => Branch::STATUS_ARCHIVED], $reason);

        return $branch->fresh();
    }

    /**
     * Tambahkan anggota ke roster cabang (menautkan member record yang
     * sudah ada — TIDAK membuat profil baru). Menutup afiliasi aktif lain
     * anggota tersebut (default satu afiliasi aktif, U-012).
     */
    public function addToRoster(Branch $branch, Member $member, string $startDate, string $role, Account $actor): BranchMembership
    {
        return DB::transaction(function () use ($branch, $member, $startDate, $role, $actor): BranchMembership {
            $existing = BranchMembership::query()
                ->where('member_id', $member->id)
                ->active()
                ->where('branch_id', $branch->id)
                ->first();

            if ($existing !== null) {
                abort(409, 'Anggota sudah memiliki afiliasi aktif di cabang ini.');
            }

            $this->closeActiveAffiliations($member, $startDate);

            $membership = BranchMembership::query()->create([
                'branch_id' => $branch->id,
                'member_id' => $member->id,
                'start_date' => $startDate,
                'status' => BranchMembership::STATUS_ACTIVE,
                'role' => $role,
                'is_primary' => true,
                'recorded_by' => $actor->id,
            ]);

            $this->audit->log($actor, 'branch.roster.add', 'branch_memberships', $membership->id, null, [
                'branch_id' => $branch->id,
                'member_id' => $member->id,
                'role' => $role,
            ]);

            return $membership;
        });
    }

    /** Pindah cabang (F-06): tutup afiliasi lama + buka yang baru, atomik. */
    public function moveMember(Member $member, Branch $targetBranch, string $effectiveDate, Account $actor): BranchMembership
    {
        if (! $targetBranch->isActive()) {
            abort(409, 'Cabang tujuan tidak aktif.');
        }

        return DB::transaction(function () use ($member, $targetBranch, $effectiveDate, $actor): BranchMembership {
            $this->closeActiveAffiliations($member, $effectiveDate);

            $membership = BranchMembership::query()->create([
                'branch_id' => $targetBranch->id,
                'member_id' => $member->id,
                'start_date' => $effectiveDate,
                'status' => BranchMembership::STATUS_ACTIVE,
                'role' => BranchMembership::ROLE_MEMBER,
                'is_primary' => true,
                'recorded_by' => $actor->id,
            ]);

            $this->audit->log($actor, 'branch.roster.move', 'branch_memberships', $membership->id, null, [
                'member_id' => $member->id,
                'target_branch_id' => $targetBranch->id,
                'effective_date' => $effectiveDate,
            ]);

            return $membership;
        });
    }

    /** Akhiri afiliasi (histori dipertahankan, bukan hard delete). */
    public function removeFromRoster(BranchMembership $membership, string $endDate, Account $actor, string $reason): BranchMembership
    {
        $membership->update([
            'end_date' => $endDate,
            'status' => BranchMembership::STATUS_ENDED,
            'is_primary' => false,
        ]);

        $this->audit->log($actor, 'branch.roster.remove', 'branch_memberships', $membership->id, ['status' => 'active'], ['status' => 'ended', 'end_date' => $endDate], $reason);

        return $membership->fresh();
    }

    private function closeActiveAffiliations(Member $member, string $endDate): void
    {
        BranchMembership::query()
            ->where('member_id', $member->id)
            ->active()
            ->update([
                'end_date' => $endDate,
                'status' => BranchMembership::STATUS_ENDED,
                'is_primary' => false,
            ]);
    }

    public function createSession(Branch $branch, array $data, Account $actor): TrainingSession
    {
        $session = TrainingSession::query()->create([
            'branch_id' => $branch->id,
            'title' => $data['title'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'] ?? null,
            'venue' => $data['venue'] ?? null,
            'created_by' => $actor->id,
            'status' => TrainingSession::STATUS_SCHEDULED,
        ]);

        $this->audit->log($actor, 'branch.session.create', 'training_sessions', $session->id, null, [
            'branch_id' => $branch->id,
            'title' => $session->title,
        ]);

        return $session;
    }

    public function updateSession(TrainingSession $session, array $data, Account $actor): TrainingSession
    {
        $before = $session->only(['title', 'starts_at', 'ends_at', 'venue', 'status']);
        $session->fill($data);
        $session->save();

        $this->audit->log($actor, 'branch.session.update', 'training_sessions', $session->id, $before, $session->only(array_keys($before)));

        return $session->fresh();
    }

    public function cancelSession(TrainingSession $session, Account $actor, string $reason): TrainingSession
    {
        if ($session->isCancelled()) {
            abort(400, 'Sesi sudah dibatalkan.');
        }

        $session->update(['status' => TrainingSession::STATUS_CANCELLED]);

        $this->audit->log($actor, 'branch.session.cancel', 'training_sessions', $session->id, ['status' => 'scheduled'], ['status' => 'cancelled'], $reason);

        return $session->fresh();
    }

    /**
     * Catat absensi sesi (B15): satu record per anggota/sesi.
     * Koreksi memakai updateRecord (B16) — revisi tercatat, bukan hapus.
     *
     * @param  array<int, array{member_id:int, attendance_status:string, note?:string|null}>  $records
     */
    public function recordAttendance(TrainingSession $session, array $records, Account $actor): Collection
    {
        if ($session->isCancelled()) {
            abort(400, 'Sesi sudah dibatalkan; absensi tidak dapat dicatat.');
        }

        return DB::transaction(function () use ($session, $records, $actor): Collection {
            $saved = collect();

            foreach ($records as $record) {
                $existing = AttendanceRecord::query()
                    ->where('training_session_id', $session->id)
                    ->where('member_id', $record['member_id'])
                    ->first();

                if ($existing !== null) {
                    abort(409, 'Absensi untuk anggota ini pada sesi ini sudah tercatat. Gunakan koreksi untuk mengubahnya.');
                }

                $saved->push(AttendanceRecord::query()->create([
                    'training_session_id' => $session->id,
                    'member_id' => $record['member_id'],
                    'attendance_status' => $record['attendance_status'],
                    'recorded_by' => $actor->id,
                    'recorded_at' => now(),
                    'note' => $record['note'] ?? null,
                ]));
            }

            $this->audit->log($actor, 'branch.attendance.record', 'training_sessions', $session->id, null, [
                'count' => $saved->count(),
            ]);

            return $saved;
        });
    }

    public function updateAttendance(AttendanceRecord $record, array $data, Account $actor, string $reason): AttendanceRecord
    {
        $before = $record->only(['attendance_status', 'note']);
        $record->fill($data);
        $record->recorded_by = $actor->id;
        $record->recorded_at = now();
        $record->save();

        $this->audit->log($actor, 'branch.attendance.correct', 'attendance_records', $record->id, $before, $record->only(array_keys($before)), $reason);

        return $record->fresh();
    }

    public function createEvaluation(array $data, Account $actor): MemberEvaluation
    {
        $evaluation = MemberEvaluation::query()->create([
            'member_id' => $data['member_id'],
            'branch_id' => $data['branch_id'] ?? null,
            'evaluator_id' => $actor->id,
            'evaluation_date' => $data['evaluation_date'],
            'observation' => $data['observation'] ?? null,
            'follow_up' => $data['follow_up'] ?? null,
            'visibility' => $data['visibility'] ?? MemberEvaluation::VISIBILITY_PRIVATE,
        ]);

        $this->audit->log($actor, 'branch.evaluation.create', 'member_evaluations', $evaluation->id, null, [
            'member_id' => $evaluation->member_id,
            'branch_id' => $evaluation->branch_id,
        ]);

        return $evaluation;
    }

    public function updateEvaluation(MemberEvaluation $evaluation, array $data, Account $actor, string $reason): MemberEvaluation
    {
        $before = $evaluation->only(['observation', 'follow_up', 'visibility']);
        $evaluation->fill($data);
        $evaluation->save();

        $this->audit->log($actor, 'branch.evaluation.update', 'member_evaluations', $evaluation->id, $before, $evaluation->only(array_keys($before)), $reason);

        return $evaluation->fresh();
    }

    /**
     * Apakah akun ini boleh melihat evaluasi ini?
     * - Admin / penilai: selalu.
     * - visibility admin: hanya Admin.
     * - visibility private: hanya penilai + Admin.
     * - visibility branch: anggota yang dievaluasi + pengelola cabang
     *   terkait + Admin.
     */
    public function canViewEvaluation(Account $account, MemberEvaluation $evaluation): bool
    {
        if ($this->permissions->has($account, 'admin.access')) {
            return true;
        }

        if ((int) $evaluation->evaluator_id === (int) $account->id) {
            return true;
        }

        if ($evaluation->visibility === MemberEvaluation::VISIBILITY_ADMIN
            || $evaluation->visibility === MemberEvaluation::VISIBILITY_PRIVATE) {
            return false;
        }

        // visibility branch
        $member = $account->member()->first();

        if ($member !== null && (int) $evaluation->member_id === (int) $member->id) {
            return true;
        }

        if ($evaluation->branch_id !== null) {
            $ids = $this->accessibleBranchIds($account);

            return $ids !== null && $ids->contains((int) $evaluation->branch_id);
        }

        return false;
    }
}
