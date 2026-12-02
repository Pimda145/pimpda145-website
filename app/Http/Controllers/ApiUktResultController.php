<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PracticalAssessmentRequest;
use App\Http\Requests\UktResultApproveRequest;
use App\Http\Requests\UktResultCorrectRequest;
use App\Http\Requests\UktResultReviewRequest;
use App\Models\PracticalAssessment;
use App\Models\UktEvent;
use App\Models\UktRegistration;
use App\Models\UktResult;
use App\Services\PermissionService;
use App\Services\UktService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal penilaian praktik & hasil UKT — Tahap 08
 * (API-CONTRACTS.md §8.6, U33–U40 + U41 susun hasil).
 * Envelope { success, data, meta, errors } (§3.1). Nilai teori dan
 * praktik disimpan terpisah; tingkatan hanya berubah lewat pengesahan
 * final dalam satu transaksi (D-013).
 */
class ApiUktResultController extends Controller
{
    public function __construct(
        private readonly UktService $ukt,
        private readonly PermissionService $permissions,
    ) {}

    /** U33 — daftar nilai praktik event. */
    public function practicalIndex(Request $request, UktEvent $event): JsonResponse
    {
        $account = $request->user();

        if (! $this->permissions->has($account, 'ukt.score.practical')
            && ! $this->permissions->has($account, 'ukt.review')
            && ! $this->permissions->has($account, 'ukt.approve')) {
            abort(403, 'Hanya penguji, penanggung jawab, atau pejabat pengesah yang dapat melihat nilai praktik.');
        }

        $query = PracticalAssessment::query()
            ->with(['registration.member', 'examiner'])
            ->where('ukt_event_id', $event->id);

        if ($request->query('registration_id') !== null) {
            $query->where('ukt_registration_id', (int) $request->query('registration_id'));
        }

        if ($request->query('examiner_id') !== null) {
            $query->where('examiner_account_id', (int) $request->query('examiner_id'));
        }

        $page = $query->orderByDesc('id')->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (PracticalAssessment $a): array => $this->practicalSummary($a))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** U34 — catat nilai praktik (penguji yang ditunjuk per event). */
    public function storePractical(PracticalAssessmentRequest $request, UktEvent $event): JsonResponse
    {
        $registration = UktRegistration::query()->findOrFail((int) $request->input('registration_id'));

        $assessment = $this->ukt->recordPractical(
            $event,
            $registration,
            $request->user(),
            $request->safe()->except('registration_id'),
        );

        return response()->json([
            'success' => true,
            'data' => $this->practicalSummary($assessment),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** U35 — koreksi nilai praktik (penguji yang sama / reviewer). */
    public function updatePractical(PracticalAssessmentRequest $request, PracticalAssessment $assessment): JsonResponse
    {
        $assessment = $this->ukt->updatePractical(
            $assessment,
            $request->user(),
            $request->safe()->except('reason'),
            $request->input('reason'),
        );

        return response()->json([
            'success' => true,
            'data' => $this->practicalSummary($assessment),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U36 — daftar hasil UKT event. */
    public function index(Request $request, UktEvent $event): JsonResponse
    {
        $page = $this->ukt->visibleResults($event, $request->user(), [
            'result_status' => $request->query('result_status') ?? $request->query('filter.status'),
            'approval_status' => $request->query('approval_status'),
        ], (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (UktResult $r): array => $this->resultSummary($r))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** U37 — detail hasil UKT. */
    public function show(UktEvent $event, UktResult $result): JsonResponse
    {
        $this->authorize('viewResult', $result);

        if ((int) $result->registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Hasil bukan milik event ini.');
        }

        $data = $this->resultSummary($result);
        $data['correction_history'] = $result->correction_history;
        $data['review_note'] = $result->review_note;
        $data['approval_note'] = $result->approval_note;

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U41 — susun hasil dari nilai teori + praktik (tambahan Tahap 08). */
    public function compile(Request $request, UktEvent $event, UktRegistration $registration): JsonResponse
    {
        if ((int) $registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Pendaftaran bukan milik event ini.');
        }

        $result = $this->ukt->compileResult($registration, $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->resultSummary($result),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** U38 — review penanggung jawab. */
    public function review(UktResultReviewRequest $request, UktEvent $event, UktResult $result): JsonResponse
    {
        if ((int) $result->registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Hasil bukan milik event ini.');
        }

        $result = $this->ukt->reviewResult($result, $request->user(), $request->input('decision'), $request->input('note'));

        return response()->json([
            'success' => true,
            'data' => $this->resultSummary($result),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U39 — pengesahan pejabat berwenang (transaksi: level + histori + sertifikat). */
    public function approve(UktResultApproveRequest $request, UktEvent $event, UktResult $result): JsonResponse
    {
        if ((int) $result->registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Hasil bukan milik event ini.');
        }

        $result = $this->ukt->approveResult(
            $result,
            $request->user(),
            $request->input('decision'),
            $request->input('note'),
            $request->input('target_level_id') !== null ? (int) $request->input('target_level_id') : null,
        );

        return response()->json([
            'success' => true,
            'data' => $this->resultSummary($result),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U40 — koreksi setelah pengesahan (jejak approval awal tetap ada). */
    public function correct(UktResultCorrectRequest $request, UktEvent $event, UktResult $result): JsonResponse
    {
        if ((int) $result->registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Hasil bukan milik event ini.');
        }

        $result = $this->ukt->correctResult(
            $result,
            $request->user(),
            $request->safe()->except('reason'),
            $request->input('reason'),
        );

        return response()->json([
            'success' => true,
            'data' => $this->resultSummary($result),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function practicalSummary(PracticalAssessment $assessment): array
    {
        $assessment->loadMissing(['registration.member', 'examiner']);

        return [
            'id' => $assessment->id,
            'ukt_registration_id' => $assessment->ukt_registration_id,
            'ukt_event_id' => $assessment->ukt_event_id,
            'member_name' => $assessment->registration->member->full_name,
            'examiner_nbdts' => $assessment->examiner->nbdts,
            'rubric_version' => $assessment->rubric_version,
            'assessment_date' => $assessment->assessment_date?->toDateString(),
            'scores' => $assessment->scores,
            'score' => $assessment->score,
            'notes' => $assessment->notes,
            'status' => $assessment->status,
        ];
    }

    private function resultSummary(UktResult $result): array
    {
        $result->loadMissing(['member.account', 'targetLevel', 'reviewer', 'approver']);

        return [
            'id' => $result->id,
            'ukt_registration_id' => $result->ukt_registration_id,
            'exam_attempt_id' => $result->exam_attempt_id,
            'member_id' => $result->member_id,
            'member_name' => $result->member->full_name,
            'member_nbdts' => $result->member->account->nbdts,
            'current_level' => $result->member->level?->name,
            'target_level_id' => $result->target_level_id,
            'target_level' => $result->targetLevel?->name,
            'theory_score' => $result->theory_score,
            'practical_score' => $result->practical_score,
            'final_score' => $result->final_score,
            'result_status' => $result->result_status,
            'review_status' => $result->review_status,
            'approval_status' => $result->approval_status,
            'reviewer_nbdts' => $result->reviewer?->nbdts,
            'approver_nbdts' => $result->approver?->nbdts,
            'reviewed_at' => $result->reviewed_at?->toDateTimeString(),
            'approved_at' => $result->approved_at?->toDateTimeString(),
            'published_at' => $result->published_at?->toDateTimeString(),
        ];
    }
}
