<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Http\Requests\BranchRequest;
use App\Http\Requests\EvaluationRequest;
use App\Http\Requests\RosterRequest;
use App\Http\Requests\TrainingSessionRequest;
use App\Models\AttendanceRecord;
use App\Models\Branch;
use App\Models\BranchMembership;
use App\Models\Member;
use App\Models\MemberEvaluation;
use App\Models\TrainingSession;
use App\Services\BranchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal cabang & pembinaan — Tahap 06 (API-CONTRACTS.md §7.5, B1–B20).
 * Envelope { success, data, meta, errors } (§3.1). Otorisasi di backend
 * (BranchPolicy + BranchService record scope).
 */
class ApiBranchController extends Controller
{
    public function __construct(
        private readonly BranchService $branches,
    ) {}

    /** B1 — daftar cabang (nama/status; data record tidak ikut). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:'.implode(',', Branch::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Branch::query();

        if ($request->query('status') !== null) {
            $query->where('status', $request->query('status'));
        }

        if ($request->query('q') !== null) {
            $query->where('name', 'like', '%'.$request->query('q').'%');
        }

        $page = $query->orderBy('name')->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Branch $branch): array => $this->branchSummary($branch))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** B2 — buat cabang (Admin). */
    public function store(BranchRequest $request): JsonResponse
    {
        $branch = $this->branches->createBranch($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->branchSummary($branch),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** B3 — detail cabang. */
    public function show(Branch $branch): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->branchSummary($branch),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** B4 — ubah cabang (Admin). */
    public function update(BranchRequest $request, Branch $branch): JsonResponse
    {
        $branch = $this->branches->updateBranch($branch, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->branchSummary($branch),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** B5 — arsip cabang (Admin; histori roster dipertahankan). */
    public function archive(Request $request, Branch $branch): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $branch = $this->branches->archiveBranch($branch, $request->user(), $request->input('reason'));

        return response()->json([
            'success' => true,
            'data' => $this->branchSummary($branch),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** B6 — roster cabang (pengelola cabang / Admin). */
    public function roster(Request $request, Branch $branch): JsonResponse
    {
        $this->authorize('viewRoster', $branch);

        $page = $branch->activeMemberships()
            ->with(['member.level', 'member.account'])
            ->orderBy('start_date')
            ->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (BranchMembership $membership): array => $this->membershipSummary($membership))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** B7 — tambah anggota ke roster (menautkan member record). */
    public function addToRoster(RosterRequest $request, Branch $branch): JsonResponse
    {
        $member = Member::query()->findOrFail((int) $request->validated('member_id'));

        $membership = $this->branches->addToRoster(
            $branch,
            $member,
            $request->validated('start_date'),
            $request->validated('role') ?? BranchMembership::ROLE_MEMBER,
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'data' => $this->membershipSummary($membership),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** B8 — pindah cabang anggota. */
    public function moveMember(Request $request, Branch $branch, BranchMembership $membership): JsonResponse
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

        $moved = $this->branches->moveMember(
            $membership->member,
            $target,
            $request->input('effective_date'),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'data' => $this->membershipSummary($moved),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** B9 — akhiri afiliasi (histori dipertahankan). */
    public function removeFromRoster(Request $request, Branch $branch, BranchMembership $membership): JsonResponse
    {
        if ((int) $membership->branch_id !== (int) $branch->id) {
            abort(404);
        }

        $this->authorize('manageRoster', $branch);

        $request->validate([
            'end_date' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $membership = $this->branches->removeFromRoster(
            $membership,
            $request->input('end_date'),
            $request->user(),
            $request->input('reason'),
        );

        return response()->json([
            'success' => true,
            'data' => $this->membershipSummary($membership),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** B10 — histori afiliasi cabang (aktif + berakhir). */
    public function rosterHistory(Request $request, Branch $branch): JsonResponse
    {
        $this->authorize('viewRoster', $branch);

        $page = $branch->memberships()
            ->with(['member.level', 'member.account'])
            ->orderByDesc('start_date')
            ->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (BranchMembership $membership): array => $this->membershipSummary($membership))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** B11 — buat sesi latihan (pengelola cabang). */
    public function storeSession(TrainingSessionRequest $request, Branch $branch): JsonResponse
    {
        $session = $this->branches->createSession($branch, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->sessionSummary($session),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** B14 — daftar sesi latihan cabang. */
    public function sessions(Request $request, Branch $branch): JsonResponse
    {
        $page = $branch->sessions()
            ->orderByDesc('starts_at')
            ->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (TrainingSession $session): array => $this->sessionSummary($session))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** B12 — ubah sesi latihan. */
    public function updateSession(TrainingSessionRequest $request, Branch $branch, TrainingSession $session): JsonResponse
    {
        $session = $this->branches->updateSession($session, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->sessionSummary($session),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** B13 — batalkan sesi latihan. */
    public function cancelSession(Request $request, Branch $branch, TrainingSession $session): JsonResponse
    {
        $this->authorize('manageSession', $branch);
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $session = $this->branches->cancelSession($session, $request->user(), $request->input('reason'));

        return response()->json([
            'success' => true,
            'data' => $this->sessionSummary($session),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** B15 — catat absensi sesi. */
    public function recordAttendance(AttendanceRequest $request, Branch $branch, TrainingSession $session): JsonResponse
    {
        $records = $this->branches->recordAttendance($session, $request->validated('records'), $request->user());

        return response()->json([
            'success' => true,
            'data' => $records->map(fn (AttendanceRecord $record): array => $this->attendanceSummary($record))->all(),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** B16 — koreksi absensi (revisi tercatat di audit log). */
    public function updateAttendance(Request $request, AttendanceRecord $record): JsonResponse
    {
        $this->authorize('recordAttendance', $record->session);

        $request->validate([
            'attendance_status' => ['required', 'string', 'in:'.implode(',', AttendanceRecord::STATUSES)],
            'note' => ['nullable', 'string', 'max:500'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $record = $this->branches->updateAttendance(
            $record,
            $request->only(['attendance_status', 'note']),
            $request->user(),
            $request->input('reason'),
        );

        return response()->json([
            'success' => true,
            'data' => $this->attendanceSummary($record),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** B17 — buat evaluasi pembinaan. */
    public function storeEvaluation(EvaluationRequest $request, Branch $branch): JsonResponse
    {
        $data = $request->validated();
        $data['branch_id'] = $branch->id;

        $evaluation = $this->branches->createEvaluation($data, $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->evaluationSummary($evaluation),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** B19 — daftar evaluasi cabang (difilter visibilitas per item). */
    public function evaluations(Request $request, Branch $branch): JsonResponse
    {
        $this->authorize('viewEvaluations', $branch);

        $page = $branch->evaluations()
            ->with(['member.level', 'evaluator'])
            ->orderByDesc('evaluation_date')
            ->paginate((int) ($request->query('per_page') ?? 15));

        $visible = $page->getCollection()
            ->filter(fn (MemberEvaluation $evaluation): bool => $this->branches->canViewEvaluation($request->user(), $evaluation))
            ->values();

        return response()->json([
            'success' => true,
            'data' => $visible->map(fn (MemberEvaluation $evaluation): array => $this->evaluationSummary($evaluation))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** B18 — ubah evaluasi (penilai / Admin). */
    public function updateEvaluation(Request $request, MemberEvaluation $evaluation): JsonResponse
    {
        $this->authorize('updateEvaluation', $evaluation);

        $request->validate([
            'observation' => ['nullable', 'string', 'max:5000'],
            'follow_up' => ['nullable', 'string', 'max:5000'],
            'visibility' => ['nullable', 'string', 'in:'.implode(',', MemberEvaluation::VISIBILITIES)],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $evaluation = $this->branches->updateEvaluation(
            $evaluation,
            $request->only(['observation', 'follow_up', 'visibility']),
            $request->user(),
            $request->input('reason'),
        );

        return response()->json([
            'success' => true,
            'data' => $this->evaluationSummary($evaluation),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** B20 — ringkasan cabang (pengelola cabang / Admin). */
    public function report(Branch $branch): JsonResponse
    {
        $this->authorize('viewRoster', $branch);

        return response()->json([
            'success' => true,
            'data' => [
                'branch' => $this->branchSummary($branch),
                'active_roster' => $branch->activeMemberships()->count(),
                'coaches' => $branch->activeMemberships()->whereIn('role', [BranchMembership::ROLE_COACH, BranchMembership::ROLE_ASSISTANT_COACH])->count(),
                'sessions_total' => $branch->sessions()->count(),
                'sessions_upcoming' => $branch->sessions()->where('status', TrainingSession::STATUS_SCHEDULED)->where('starts_at', '>=', now())->count(),
                'evaluations_total' => $branch->evaluations()->count(),
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function branchSummary(Branch $branch): array
    {
        return [
            'id' => $branch->id,
            'branch_code' => $branch->branch_code,
            'name' => $branch->name,
            'address' => $branch->address,
            'contact' => $branch->contact,
            'schedule_text' => $branch->schedule_text,
            'status' => $branch->status,
            'public_visibility' => $branch->public_visibility,
            'active_roster_count' => $branch->activeMemberships()->count(),
        ];
    }

    private function membershipSummary(BranchMembership $membership): array
    {
        $member = $membership->member;

        return [
            'id' => $membership->id,
            'branch_id' => $membership->branch_id,
            'member_id' => $membership->member_id,
            'member_name' => $member?->full_name,
            'nbdts' => $member?->account?->nbdts,
            'level_name' => $member?->level?->name,
            'role' => $membership->role,
            'is_primary' => $membership->is_primary,
            'start_date' => $membership->start_date?->toDateString(),
            'end_date' => $membership->end_date?->toDateString(),
            'status' => $membership->status,
        ];
    }

    private function sessionSummary(TrainingSession $session): array
    {
        return [
            'id' => $session->id,
            'branch_id' => $session->branch_id,
            'title' => $session->title,
            'starts_at' => $session->starts_at?->toDateTimeString(),
            'ends_at' => $session->ends_at?->toDateTimeString(),
            'venue' => $session->venue,
            'status' => $session->status,
        ];
    }

    private function attendanceSummary(AttendanceRecord $record): array
    {
        return [
            'id' => $record->id,
            'training_session_id' => $record->training_session_id,
            'member_id' => $record->member_id,
            'attendance_status' => $record->attendance_status,
            'recorded_at' => $record->recorded_at?->toDateTimeString(),
            'note' => $record->note,
        ];
    }

    private function evaluationSummary(MemberEvaluation $evaluation): array
    {
        return [
            'id' => $evaluation->id,
            'member_id' => $evaluation->member_id,
            'member_name' => $evaluation->member?->full_name,
            'branch_id' => $evaluation->branch_id,
            'evaluation_date' => $evaluation->evaluation_date?->toDateString(),
            'observation' => $evaluation->observation,
            'follow_up' => $evaluation->follow_up,
            'visibility' => $evaluation->visibility,
        ];
    }
}
