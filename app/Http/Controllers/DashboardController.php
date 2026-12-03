<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\AchievementService;
use App\Services\MemberService;
use App\Services\PermissionService;
use App\Services\ReportService;
use App\Services\UktService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Dashboard per klasifikasi (M-01 / A-01, SITEMAP §3/§6, WIREFRAMES §3).
 *
 * - `/dashboard`: Admin diarahkan ke `/admin`; anggota melihat dashboard
 *   anggota dengan shell yang sama (D-015).
 * - `/admin`: statistik dari data nyata; antrean modul yang belum ada
 *   (UKT, prestasi, pembayaran, cabang) ditampilkan sebagai state kosong
 *   yang jujur — JANGAN mengarang angka.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly MemberService $members,
        private readonly PermissionService $permissions,
        private readonly AchievementService $achievements,
        private readonly UktService $ukt,
        private readonly ReportService $reports,
    ) {}

    public function index(): View|RedirectResponse
    {
        /** @var Account $account */
        $account = auth()->user();
        $member = $account->member()->with('level')->firstOrFail();

        if ($this->permissions->has($account, 'admin.access')) {
            return redirect()->route('admin.dashboard');
        }

        return view('dashboard', [
            'account' => $account,
            'member' => $member,
            'rankHistoryCount' => $member->rankHistories()->count(),
            'achievementSummary' => $this->achievements->memberSummary($member),
            'uktSummary' => $this->ukt->memberSummary($member),
        ]);
    }

    public function admin(): View
    {
        Gate::authorize('admin.access');

        $byLevel = $this->members->countsByLevel();
        $byStatus = $this->members->countsByAccountStatus();

        return view('admin.dashboard', [
            'byLevel' => $byLevel,
            'byStatus' => $byStatus,
            'totalMembers' => $byLevel->sum('total'),
            'totalAccounts' => array_sum($byStatus),
            'pendingActivation' => $byStatus[Account::STATUS_PENDING_ACTIVATION] ?? 0,
            'recentActivity' => $this->members->recentActivity(10),
            'reviewQueues' => $this->achievements->reviewQueues(),
            'uktQueues' => $this->ukt->adminQueues(),
            // Agregasi Tahap 09 — dari sumber data yang sama dengan modul asalnya.
            'overview' => $this->reports->adminOverview(),
        ]);
    }
}
