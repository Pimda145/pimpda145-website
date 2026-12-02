<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttendanceRequest;
use App\Http\Requests\BranchRequest;
use App\Http\Requests\EvaluationRequest;
use App\Http\Requests\RosterRequest;
use App\Http\Requests\TrainingSessionRequest;
use App\Models\Branch;
use App\Models\BranchMembership;
use App\Models\Member;
use App\Models\TrainingSession;
use App\Services\BranchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Panel Admin — Cabang latihan & pembinaan (Tahap 06).
 * Semua aksi memeriksa permission di backend; roster menautkan member
 * record yang sudah ada (tanpa profil duplikat).
 */
class BranchController extends Controller
{
    public function __construct(
        private readonly BranchService $branches,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Branch::class);

        $query = Branch::query()->orderBy('name');

        if ($request->query('q') !== null) {
            $query->where('name', 'like', '%'.$request->query('q').'%');
        }

        if ($request->query('status') !== null) {
            $query->where('status', $request->query('status'));
        }

        return view('admin.branches.index', [
            'branches' => $query->paginate(15),
            'statuses' => Branch::STATUSES,
            'filters' => $request->only(['q', 'status']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Branch::class);

        return view('admin.branches.create');
    }

    public function store(BranchRequest $request): RedirectResponse
    {
        $branch = $this->branches->createBranch($request->validated(), $request->user());

        return redirect()->route('admin.branches.show', $branch)->with('status', 'Cabang berhasil dibuat.');
    }

    public function show(Branch $branch): View
    {
        $this->authorize('view', $branch);

        return view('admin.branches.show', [
            'branch' => $branch,
            'roster' => $branch->activeMemberships()->with(['member.level', 'member.account'])->orderBy('start_date')->get(),
            'history' => $branch->memberships()->with(['member.level'])->orderByDesc('start_date')->limit(20)->get(),
            'sessions' => $branch->sessions()->orderByDesc('starts_at')->limit(10)->get(),
            'evaluations' => $branch->evaluations()->with(['member.level'])->orderByDesc('evaluation_date')->limit(10)->get(),
            'members' => Member::query()->with('level')->orderBy('full_name')->limit(500)->get(),
            'branches' => Branch::query()->where('status', Branch::STATUS_ACTIVE)->orderBy('name')->get(),
        ]);
    }

    public function edit(Branch $branch): View
    {
        $this->authorize('update', $branch);

        return view('admin.branches.edit', ['branch' => $branch]);
    }

    public function update(BranchRequest $request, Branch $branch): RedirectResponse
    {
        $this->branches->updateBranch($branch, $request->validated(), $request->user());

        return redirect()->route('admin.branches.show', $branch)->with('status', 'Cabang berhasil diperbarui.');
    }

    public function archive(Request $request, Branch $branch): RedirectResponse
    {
        $this->authorize('archive', Branch::class);
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $this->branches->archiveBranch($branch, $request->user(), $request->input('reason'));

        return redirect()->route('admin.branches.index')->with('status', 'Cabang diarsipkan.');
    }

    public function addToRoster(RosterRequest $request, Branch $branch): RedirectResponse
    {
        $member = Member::query()->findOrFail((int) $request->validated('member_id'));

        $this->branches->addToRoster(
            $branch,
            $member,
            $request->validated('start_date'),
            $request->validated('role') ?? BranchMembership::ROLE_MEMBER,
            $request->user(),
        );

        return redirect()->route('admin.branches.show', $branch)->with('status', 'Anggota ditambahkan ke roster cabang.');
    }

    public function moveMember(Request $request, Branch $branch, BranchMembership $membership): RedirectResponse
    {
        if ((int) $membership->branch_id !== (int) $branch->id) {
            abort(404);
        }

        $this->authorize('manageRoster', $branch);

        $request->validate([
            'target_branch_id' => ['required', 'integer', 'exists:branches,id'],
            'effective_date' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $target = Branch::query()->findOrFail((int) $request->input('target_branch_id'));
        $this->authorize('manageRoster', $target);

        $this->branches->moveMember($membership->member, $target, $request->input('effective_date'), $request->user());

        return redirect()->route('admin.branches.show', $target)->with('status', 'Anggota dipindahkan ke cabang tujuan.');
    }

    public function removeFromRoster(Request $request, Branch $branch, BranchMembership $membership): RedirectResponse
    {
        if ((int) $membership->branch_id !== (int) $branch->id) {
            abort(404);
        }

        $this->authorize('manageRoster', $branch);

        $request->validate([
            'end_date' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->branches->removeFromRoster($membership, $request->input('end_date'), $request->user(), $request->input('reason'));

        return redirect()->route('admin.branches.show', $branch)->with('status', 'Afiliasi anggota diakhiri (histori dipertahankan).');
    }

    public function storeSession(TrainingSessionRequest $request, Branch $branch): RedirectResponse
    {
        $this->branches->createSession($branch, $request->validated(), $request->user());

        return redirect()->route('admin.branches.show', $branch)->with('status', 'Sesi latihan dibuat.');
    }

    public function cancelSession(Request $request, Branch $branch, TrainingSession $session): RedirectResponse
    {
        $this->authorize('manageSession', $branch);
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $this->branches->cancelSession($session, $request->user(), $request->input('reason'));

        return redirect()->route('admin.branches.show', $branch)->with('status', 'Sesi latihan dibatalkan.');
    }

    public function recordAttendance(AttendanceRequest $request, Branch $branch, TrainingSession $session): RedirectResponse
    {
        $this->branches->recordAttendance($session, $request->validated('records'), $request->user());

        return redirect()->route('admin.branches.show', $branch)->with('status', 'Absensi tercatat.');
    }

    public function storeEvaluation(EvaluationRequest $request, Branch $branch): RedirectResponse
    {
        $data = $request->validated();
        $data['branch_id'] = $branch->id;

        $this->branches->createEvaluation($data, $request->user());

        return redirect()->route('admin.branches.show', $branch)->with('status', 'Evaluasi pembinaan disimpan.');
    }
}
