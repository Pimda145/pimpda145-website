<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountPermission;
use App\Models\LevelPermission;
use App\Models\Member;
use App\Models\MemberLevel;
use App\Services\PermissionService;
use Illuminate\View\View;

/**
 * Panel Admin — Tingkatan & Hak Akses (SITEMAP A-06).
 * Daftar 15 klasifikasi + metadata Melati, permission dasar per
 * klasifikasi, dan tampilan effective permission + riwayat override per
 * anggota (pakai PermissionService / ApiPermissionController yang sudah
 * ada untuk perubahan; halaman ini hanya tampilan).
 */
class LevelController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissions,
    ) {}

    /** A-06 — daftar klasifikasi + jumlah anggota per klasifikasi. */
    public function index(): View
    {
        $this->authorize('permission.manage');

        $levels = MemberLevel::query()
            ->orderBy('ordinal')
            ->withCount('members')
            ->get();

        return view('admin.levels.index', ['levels' => $levels]);
    }

    /** A-06 — detail klasifikasi + permission dasar. */
    public function show(MemberLevel $level): View
    {
        $this->authorize('permission.manage');

        $level->loadCount('members');

        $basePermissions = LevelPermission::query()
            ->where('level_id', $level->id)
            ->with('permission')
            ->orderBy('permission_id')
            ->get();

        return view('admin.levels.show', [
            'level' => $level,
            'basePermissions' => $basePermissions,
        ]);
    }

    /** A-06 — effective permission + riwayat override satu anggota. */
    public function memberPermissions(Member $member): View
    {
        $this->authorize('permission.manage');

        $member->loadMissing(['account', 'level']);
        $account = $member->account()->firstOrFail();

        $overrides = AccountPermission::query()
            ->where('account_id', $account->id)
            ->with(['permission', 'grantedBy.member'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $overrideAudit = \App\Models\AuditLog::query()
            ->where('entity_type', 'accounts')
            ->where('entity_id', $account->id)
            ->whereIn('action', ['permission.grant', 'permission.revoke', 'permission.override.remove'])
            ->with('actor.member')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('admin.members.permissions', [
            'member' => $member,
            'account' => $account,
            'effectivePermissions' => $this->permissions->effectivePermissions($account)->all(),
            'overrides' => $overrides,
            'overrideAudit' => $overrideAudit,
        ]);
    }
}
