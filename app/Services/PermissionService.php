<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\AccountPermission;
use App\Models\LevelPermission;
use App\Models\Permission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Effective permission: permission dasar dari klasifikasi aktif
 * (`level_permissions`) + pengecualian per akun (`account_permissions`).
 *
 * Perhitungan deterministik dan dipakai server-side; frontend hanya
 * menampilkannya. Akun yang tidak aktif tidak memiliki permission apa pun.
 *
 * @see docs/architecture/API-CONTRACTS.md §2.2
 * @see docs/architecture/DATABASE-DICTIONARY.md §1.6–§1.7
 */
class PermissionService
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * Daftar kunci permission efektif untuk satu akun, terurut.
     */
    public function effectivePermissions(Account $account): Collection
    {
        if (! $account->isActive() && ! $account->isPendingActivation()) {
            return collect();
        }

        $member = $account->member()->first();

        if ($member === null) {
            return collect();
        }

        $base = LevelPermission::query()
            ->join('permissions', 'permissions.id', '=', 'level_permissions.permission_id')
            ->where('level_permissions.level_id', $member->current_level_id)
            ->where('level_permissions.is_allowed', true)
            ->pluck('permissions.permission_key');

        $overrides = AccountPermission::query()
            ->join('permissions', 'permissions.id', '=', 'account_permissions.permission_id')
            ->where('account_permissions.account_id', $account->id)
            ->where(function ($query): void {
                $query->whereNull('account_permissions.expires_at')
                    ->orWhere('account_permissions.expires_at', '>', now());
            })
            ->pluck('account_permissions.is_granted', 'permissions.permission_key');

        $effective = $base->diff($overrides->filter(fn (bool $granted): bool => ! $granted)->keys());

        foreach ($overrides->filter(fn (bool $granted): bool => $granted)->keys() as $key) {
            $effective->push($key);
        }

        return $effective->unique()->sort()->values();
    }

    public function has(Account $account, string $permissionKey): bool
    {
        return $this->effectivePermissions($account)->contains($permissionKey);
    }

    /**
     * Ganti seluruh permission dasar satu klasifikasi (dipakai endpoint
     * L6). Berjalan dalam satu transaksi + audit. Menolak bila perubahan
     * akan mengunci seluruh akun Admin tanpa jalur pemulihan
     * (PERMISSION-MATRIX §3.10 catatan 17).
     */
    public function setLevelPermissions(
        int $levelId,
        array $permissions,
        Account $actor,
        string $reason,
    ): void {
        DB::transaction(function () use ($levelId, $permissions, $actor, $reason): void {
            $before = LevelPermission::query()
                ->where('level_id', $levelId)
                ->pluck('is_allowed', 'permission_id')
                ->all();

            $this->assertNotLockingOutAdmins($levelId, $permissions);

            LevelPermission::query()->where('level_id', $levelId)->delete();

            foreach ($permissions as $permissionId => $isAllowed) {
                LevelPermission::query()->create([
                    'level_id' => $levelId,
                    'permission_id' => (int) $permissionId,
                    'is_allowed' => (bool) $isAllowed,
                ]);
            }

            $after = LevelPermission::query()
                ->where('level_id', $levelId)
                ->pluck('is_allowed', 'permission_id')
                ->all();

            $this->audit->log(
                $actor,
                'permission.level.update',
                'member_levels',
                $levelId,
                ['permissions' => $before],
                ['permissions' => $after],
                $reason,
            );
        });
    }

    /**
     * Beri/cabut satu pengecualian permission per akun (endpoint L9/L10).
     */
    public function setAccountOverride(
        Account $account,
        int $permissionId,
        bool $isGranted,
        Account $actor,
        string $reason,
        ?string $expiresAt = null,
    ): AccountPermission {
        $this->assertNotLockingOutAdminsForAccount($account, $permissionId, $isGranted);

        $override = AccountPermission::query()->updateOrCreate(
            ['account_id' => $account->id, 'permission_id' => $permissionId],
            [
                'is_granted' => $isGranted,
                'reason' => $reason,
                'granted_by_account_id' => $actor->id,
                'expires_at' => $expiresAt,
            ],
        );

        $this->audit->log(
            $actor,
            $isGranted ? 'permission.grant' : 'permission.revoke',
            'accounts',
            $account->id,
            null,
            [
                'permission_id' => $permissionId,
                'is_granted' => $isGranted,
                'expires_at' => $expiresAt,
            ],
            $reason,
        );

        return $override;
    }

    public function removeAccountOverride(AccountPermission $override, Account $actor, string $reason): void
    {
        $this->audit->log(
            $actor,
            'permission.override.remove',
            'account_permissions',
            $override->id,
            [
                'account_id' => $override->account_id,
                'permission_id' => $override->permission_id,
                'is_granted' => $override->is_granted,
            ],
            null,
            $reason,
        );

        $override->delete();
    }

    /**
     * Penjaga terakhir: jangan sampai tidak ada satu pun akun Admin aktif
     * yang memegang `permission.manage` / `admin.access`.
     */
    private function assertNotLockingOutAdmins(int $levelId, array $permissions): void
    {
        $adminLevel = \App\Models\MemberLevel::query()->where('code', 'admin')->first();

        if ($adminLevel === null || (int) $adminLevel->id !== $levelId) {
            return;
        }

        $manageId = Permission::query()->where('permission_key', 'permission.manage')->value('id');
        $accessId = Permission::query()->where('permission_key', 'admin.access')->value('id');

        $kept = ($permissions[$manageId] ?? false) || ($permissions[$accessId] ?? false);

        if (! $kept) {
            throw new \DomainException(
                'Perubahan ditolak: klasifikasi Admin harus tetap memegang permission.manage atau admin.access agar tidak terkunci tanpa jalur pemulihan.',
            );
        }
    }

    private function assertNotLockingOutAdminsForAccount(Account $account, int $permissionId, bool $isGranted): void
    {
        if ($isGranted) {
            return;
        }

        $key = Permission::query()->where('id', $permissionId)->value('permission_key');

        if (! in_array($key, ['permission.manage', 'admin.access'], true)) {
            return;
        }

        $member = $account->member()->first();

        if ($member === null) {
            return;
        }

        $adminLevel = \App\Models\MemberLevel::query()->where('code', 'admin')->first();

        if ($adminLevel === null || (int) $member->current_level_id !== (int) $adminLevel->id) {
            return;
        }

        $otherAdmins = Account::query()
            ->where('id', '!=', $account->id)
            ->where('account_status', Account::STATUS_ACTIVE)
            ->whereHas('member', fn ($query) => $query->where('current_level_id', $adminLevel->id))
            ->count();

        if ($otherAdmins === 0 && ! $this->has($account, $key === 'permission.manage' ? 'admin.access' : 'permission.manage')) {
            throw new \DomainException(
                'Perubahan ditolak: akun ini satu-satunya Admin aktif — pencabutan ini akan mengunci seluruh akses Admin tanpa jalur pemulihan.',
            );
        }
    }
}
