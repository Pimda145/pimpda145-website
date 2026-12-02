<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Member;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal anggota — Tahap 04 hanya menyediakan dua endpoint
 * fondasi auth (M3 baca profil + reset password Admin, F-03).
 * CRUD keanggotaan lengkap adalah scope Tahap 05.
 */
class ApiMemberController extends Controller
{
    public function __construct(
        private readonly AccountService $accounts,
    ) {}

    /** M3 — profil anggota. Policy: `member.view` atau milik sendiri. */
    public function show(Request $request, Member $member): JsonResponse
    {
        $this->authorize('view', $member);

        $account = $member->account()->with('member.level')->first();

        return response()->json([
            'success' => true,
            'data' => [
                'member' => [
                    'id' => $member->id,
                    'full_name' => $member->full_name,
                    'membership_status' => $member->membership_status,
                    'level' => $member->level === null ? null : [
                        'code' => $member->level->code,
                        'name' => $member->level->name,
                    ],
                ],
                'account' => $account === null ? null : [
                    'id' => $account->id,
                    'nbdts' => $account->nbdts,
                    'account_status' => $account->account_status,
                ],
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /**
     * Terbitkan password sementara untuk satu akun (F-03 jalur Admin).
     * Password sementara dikembalikan SEKALI di response ini agar Admin
     * dapat menyerahkannya langsung ke pemilik akun — tidak pernah dicatat
     * di log dan tidak pernah ditampilkan lagi.
     */
    public function resetPassword(Request $request, Account $account): JsonResponse
    {
        $this->authorize('resetPassword', $account->member ?? new Member(['account_id' => $account->id]));

        $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $temporary = $this->accounts->issueTemporaryPassword(
            $account,
            $request->user(),
            $request->input('reason'),
            $request,
        );

        return response()->json([
            'success' => true,
            'data' => [
                'account_id' => $account->id,
                'nbdts' => $account->nbdts,
                'temporary_password' => $temporary,
                'must_change_password' => true,
                'note' => 'Password sementara ini hanya ditampilkan sekali. Serahkan langsung ke pemilik akun; pemilik wajib menggantinya saat login pertama.',
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }
}
