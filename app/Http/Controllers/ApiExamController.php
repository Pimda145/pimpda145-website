<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\EssayScoreRequest;
use App\Http\Requests\ExamSessionRequest;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\UktEvent;
use App\Services\UktService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal sesi & attempt ujian teori — Tahap 08
 * (API-CONTRACTS.md §8.5, U25–U32). Envelope { success, data, meta,
 * errors } (§3.1). Kunci jawaban tidak pernah dikirim ke peserta;
 * submit idempotent via `Idempotency-Key`.
 */
class ApiExamController extends Controller
{
    public function __construct(
        private readonly UktService $ukt,
    ) {}

    /** U25 — daftar sesi ujian event. */
    public function sessions(Request $request, UktEvent $event): JsonResponse
    {
        $page = $this->ukt->visibleSessions($event, $request->user(), (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (ExamSession $s): array => $this->sessionSummary($s))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** U26 — buat sesi ujian. */
    public function storeSession(ExamSessionRequest $request, UktEvent $event): JsonResponse
    {
        $session = $this->ukt->createSession($event, $request->user(), $request->safe()->all());

        return response()->json([
            'success' => true,
            'data' => $this->sessionSummary($session),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** U27 — detail sesi ujian. */
    public function showSession(UktEvent $event, ExamSession $session): JsonResponse
    {
        $this->authorize('viewSession', $session);

        if ((int) $session->ukt_event_id !== (int) $event->id) {
            abort(404, 'Sesi bukan milik event ini.');
        }

        return response()->json([
            'success' => true,
            'data' => $this->sessionSummary($session),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U28 — ubah sesi ujian. */
    public function updateSession(ExamSessionRequest $request, UktEvent $event, ExamSession $session): JsonResponse
    {
        if ((int) $session->ukt_event_id !== (int) $event->id) {
            abort(404, 'Sesi bukan milik event ini.');
        }

        $session = $this->ukt->updateSession($session, $request->user(), $request->safe()->all());

        return response()->json([
            'success' => true,
            'data' => $this->sessionSummary($session),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U29 — mulai attempt (resume bila masih in_progress). */
    public function start(ExamSession $session): JsonResponse
    {
        $attempt = $this->ukt->startAttempt($session, request()->user());

        return response()->json([
            'success' => true,
            'data' => $this->attemptSummary($attempt, true),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** Detail attempt milik sendiri (dengan jawaban tersimpan). */
    public function showAttempt(ExamAttempt $attempt): JsonResponse
    {
        $this->authorize('viewAttempt', $attempt);

        $data = $this->attemptSummary($attempt, true);
        $data['answers'] = $attempt->answers()->get()->map(fn ($a): array => [
            'question_id' => $a->question_id,
            'selected_option_id' => $a->selected_option_id,
            'answer_text' => $a->answer_text,
            'answered_at' => $a->answered_at?->toDateTimeString(),
        ])->all();
        $data['score'] = $attempt->score ? [
            'objective_score' => $attempt->score->objective_score,
            'essay_score' => $attempt->score->essay_score,
            'total_score' => $attempt->score->total_score,
            'status' => $attempt->score->status,
        ] : null;

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U30 — autosave jawaban (upsert per soal). */
    public function saveAnswers(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.selected_option_id' => ['nullable', 'integer'],
            'answers.*.answer_text' => ['nullable', 'string', 'max:10000'],
        ]);

        $attempt = $this->ukt->saveAnswers($attempt, $request->user(), $request->input('answers'));

        return response()->json([
            'success' => true,
            'data' => $this->attemptSummary($attempt, false),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U31 — submit attempt (Idempotency-Key wajib). */
    public function submit(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $idempotencyKey = $request->header('Idempotency-Key');

        if ($idempotencyKey === null || trim($idempotencyKey) === '') {
            abort(400, 'Header Idempotency-Key wajib diisi.');
        }

        $attempt = $this->ukt->submitAttempt($attempt, $request->user(), $idempotencyKey);

        return response()->json([
            'success' => true,
            'data' => $this->attemptSummary($attempt, false),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U32 — nilai esai manual. */
    public function scoreEssays(EssayScoreRequest $request, ExamAttempt $attempt): JsonResponse
    {
        $score = $this->ukt->scoreEssays($attempt, $request->user(), $request->input('scores'));

        return response()->json([
            'success' => true,
            'data' => [
                'exam_attempt_id' => $attempt->id,
                'objective_score' => $score->objective_score,
                'essay_score' => $score->essay_score,
                'total_score' => $score->total_score,
                'status' => $score->status,
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function sessionSummary(ExamSession $session): array
    {
        return [
            'id' => $session->id,
            'ukt_event_id' => $session->ukt_event_id,
            'question_bank_id' => $session->question_bank_id,
            'title' => $session->title,
            'starts_at' => $session->starts_at->toDateTimeString(),
            'ends_at' => $session->ends_at->toDateTimeString(),
            'duration_minutes' => $session->duration_minutes,
            'max_attempts' => $session->max_attempts,
            'shuffle_questions' => $session->shuffle_questions,
            'shuffle_options' => $session->shuffle_options,
            'status' => $session->status,
            'within_window' => $session->withinWindow(),
        ];
    }

    private function attemptSummary(ExamAttempt $attempt, bool $withQuestions): array
    {
        $attempt->loadMissing(['session', 'score']);

        $data = [
            'id' => $attempt->id,
            'exam_session_id' => $attempt->exam_session_id,
            'ukt_registration_id' => $attempt->ukt_registration_id,
            'started_at' => $attempt->started_at->toDateTimeString(),
            'ends_at' => $attempt->ends_at?->toDateTimeString(),
            'submitted_at' => $attempt->submitted_at?->toDateTimeString(),
            'status' => $attempt->status,
            'score' => $attempt->score ? [
                'objective_score' => $attempt->score->objective_score,
                'essay_score' => $attempt->score->essay_score,
                'total_score' => $attempt->score->total_score,
                'status' => $attempt->score->status,
            ] : null,
        ];

        if ($withQuestions) {
            $data['questions'] = $this->ukt->publicSnapshot($attempt);
        }

        return $data;
    }
}
