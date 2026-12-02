<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * API JSON internal `/api/v1/auth` (API-CONTRACTS.md A1–A7).
 * Memakai guard session yang sama dengan web + CSRF (bukan token bearer).
 * Envelope response mengikuti API-CONTRACTS.md §3.1.
 */
class ApiAuthController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissions,
    ) {}

    public function me(Request $request): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();

        $member = $account->member()->with('level')->first();

        return response()->json([
            'success' => true,
            'data' => [
                'account' => [
                    'id' => $account->id,
                    'nbdts' => $account->nbdts,
                    'account_status' => $account->account_status,
                    'must_change_password' => $account->must_change_password,
                    'last_login_at' => $account->last_login_at,
                ],
                'member' => $member === null ? null : [
                    'id' => $member->id,
                    'full_name' => $member->full_name,
                    'membership_status' => $member->membership_status,
                    'level' => $member->level === null ? null : [
                        'code' => $member->level->code,
                        'name' => $member->level->name,
                        'group_name' => $member->level->group_name,
                        'melati_count' => $member->level->melati_count,
                    ],
                ],
                'effective_permissions' => $this->permissions->effectivePermissions($account)->all(),
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'data' => ['message' => 'Berhasil logout.'],
            'meta' => null,
            'errors' => null,
        ]);
    }
}
