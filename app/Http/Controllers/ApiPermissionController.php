<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreAccountOverrideRequest;
use App\Http\Requests\UpdateLevelPermissionsRequest;
use App\Models\Account;
use App\Models\AccountPermission;
use App\Models\MemberLevel;
use App\Models\Permission;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal untuk pengelolaan permission teknis (API-CONTRACTS.md
 * L5–L10). Seluruh endpoint memakai `permission.manage`.
 */
class ApiPermissionController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissions,
    ) {}

    /** L7 — daftar kunci permission §2.3 + deskripsi. */
    public function index(): JsonResponse
    {
        $permissions = Permission::query()->orderBy('group_name')->orderBy('permission_key')->get();

        return response()->json([
            'success' => true,
            'data' => $permissions->map(fn (Permission $permission): array => [
                'id' => $permission->id,
                'permission_key' => $permission->permission_key,
                'description' => $permission->description,
                'group_name' => $permission->group_name,
            ])->all(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** L5 — permission dasar satu klasifikasi. */
    public function levelPermissions(MemberLevel $level): JsonResponse
    {
        $rows = \App\Models\LevelPermission::query()
            ->where('level_id', $level->id)
            ->with('permission')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'level' => ['id' => $level->id, 'code' => $level->code, 'name' => $level->name],
                'permissions' => $rows->map(fn ($row): array => [
                    'permission_id' => $row->permission_id,
                    'permission_key' => $row->permission->permission_key,
                    'is_allowed' => $row->is_allowed,
                ])->all(),
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** L6 — ganti permission dasar satu klasifikasi (diaudit). */
    public function updateLevelPermissions(UpdateLevelPermissionsRequest $request, MemberLevel $level): JsonResponse
    {
        $data = $request->validated();

        try {
            $this->permissions->setLevelPermissions(
                $level->id,
                $data['permissions'],
                $request->user(),
                $data['reason'],
            );
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'data' => null,
                'meta' => null,
                'errors' => ['code' => 'BAD_REQUEST', 'message' => $e->getMessage()],
            ], 400);
        }

        return $this->levelPermissions($level);
    }

    /** L8 — effective permission satu akun (preview, A-06). */
    public function effective(Account $account): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'account_id' => $account->id,
                'nbdts' => $account->nbdts,
                'effective_permissions' => $this->permissions->effectivePermissions($account)->all(),
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** L9 — beri/cabut pengecualian permission per akun (diaudit). */
    public function storeOverride(StoreAccountOverrideRequest $request, Account $account): JsonResponse
    {
        $data = $request->validated();

        try {
            $override = $this->permissions->setAccountOverride(
                $account,
                $data['permission_id'],
                $data['is_granted'],
                $request->user(),
                $data['reason'],
                $data['expires_at'] ?? null,
            );
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'data' => null,
                'meta' => null,
                'errors' => ['code' => 'BAD_REQUEST', 'message' => $e->getMessage()],
            ], 400);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $override->id,
                'account_id' => $override->account_id,
                'permission_id' => $override->permission_id,
                'is_granted' => $override->is_granted,
                'reason' => $override->reason,
                'expires_at' => $override->expires_at,
            ],
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** L10 — cabut pengecualian permission per akun (diaudit). */
    public function destroyOverride(Request $request, Account $account, AccountPermission $override): JsonResponse
    {
        if ((int) $override->account_id !== (int) $account->id) {
            return response()->json([
                'success' => false,
                'data' => null,
                'meta' => null,
                'errors' => ['code' => 'FORBIDDEN', 'message' => 'Pengecualian ini bukan milik akun tersebut.'],
            ], 403);
        }

        $reason = $request->input('reason', 'Pengecualian dicabut oleh Admin.');

        $this->permissions->removeAccountOverride($override, $request->user(), $reason);

        return response()->json([
            'success' => true,
            'data' => null,
            'meta' => null,
            'errors' => null,
        ], 204);
    }
}
