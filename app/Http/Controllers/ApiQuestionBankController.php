<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\QuestionBankRequest;
use App\Http\Requests\QuestionRequest;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Services\UktService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal bank soal & soal UKT — Tahap 08 (API-CONTRACTS.md §8.4, U16–U24).
 * Envelope { success, data, meta, errors } (§3.1). Perubahan soal
 * membuat versi baru; kunci jawaban tidak pernah dikirim ke peserta.
 */
class ApiQuestionBankController extends Controller
{
    public function __construct(
        private readonly UktService $ukt,
    ) {}

    /** U16 — daftar bank soal. */
    public function index(Request $request): JsonResponse
    {
        $page = $this->ukt->visibleBanks($request->user(), [
            'category' => $request->query('category') ?? $request->query('filter.category'),
            'is_active' => $request->query('is_active'),
        ], (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (QuestionBank $b): array => $this->bankSummary($b))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** U17 — buat bank soal. */
    public function store(QuestionBankRequest $request): JsonResponse
    {
        $bank = $this->ukt->createBank($request->user(), $request->safe()->all());

        return response()->json([
            'success' => true,
            'data' => $this->bankSummary($bank),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** U18 — detail bank soal. */
    public function show(QuestionBank $bank): JsonResponse
    {
        $this->ukt->visibleBanks(request()->user(), [], 1);

        return response()->json([
            'success' => true,
            'data' => $this->bankSummary($bank),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U19 — ubah bank soal. */
    public function update(QuestionBankRequest $request, QuestionBank $bank): JsonResponse
    {
        $bank = $this->ukt->updateBank($bank, $request->user(), $request->safe()->all());

        return response()->json([
            'success' => true,
            'data' => $this->bankSummary($bank),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U20 — arsipkan bank soal (nonaktifkan). */
    public function destroy(QuestionBank $bank): JsonResponse
    {
        $bank = $this->ukt->archiveBank($bank, request()->user());

        return response()->json([
            'success' => true,
            'data' => $this->bankSummary($bank),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U21 — daftar soal satu bank. */
    public function questions(Request $request, QuestionBank $bank): JsonResponse
    {
        $this->ukt->visibleBanks($request->user(), [], 1);

        $query = $bank->questions()->with('options');

        if ($request->query('type') !== null) {
            $query->where('question_type', $request->query('type'));
        }

        if ($request->query('version') !== null) {
            $query->where('version', (int) $request->query('version'));
        }

        $page = $query->orderByDesc('id')->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Question $q): array => $this->questionSummary($q))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** U22 — buat soal (versi 1). */
    public function storeQuestion(QuestionRequest $request, QuestionBank $bank): JsonResponse
    {
        $question = $this->ukt->createQuestion($bank, $request->user(), $request->safe()->all());

        return response()->json([
            'success' => true,
            'data' => $this->questionSummary($question),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** U23 — ubah soal (membuat versi baru). */
    public function updateQuestion(QuestionRequest $request, QuestionBank $bank, Question $question): JsonResponse
    {
        if ((int) $question->question_bank_id !== (int) $bank->id) {
            abort(404, 'Soal bukan milik bank ini.');
        }

        $question = $this->ukt->updateQuestion($question, $request->user(), $request->safe()->all());

        return response()->json([
            'success' => true,
            'data' => $this->questionSummary($question),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U24 — arsipkan soal (nonaktifkan; versi yang dipakai attempt tetap ada). */
    public function destroyQuestion(QuestionBank $bank, Question $question): JsonResponse
    {
        if ((int) $question->question_bank_id !== (int) $bank->id) {
            abort(404, 'Soal bukan milik bank ini.');
        }

        $question = $this->ukt->archiveQuestion($question, request()->user());

        return response()->json([
            'success' => true,
            'data' => $this->questionSummary($question),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function bankSummary(QuestionBank $bank): array
    {
        return [
            'id' => $bank->id,
            'name' => $bank->name,
            'category' => $bank->category,
            'description' => $bank->description,
            'is_active' => $bank->is_active,
            'questions_count' => $bank->questions_count ?? $bank->questions()->count(),
        ];
    }

    private function questionSummary(Question $question): array
    {
        $question->loadMissing('options');

        return [
            'id' => $question->id,
            'question_bank_id' => $question->question_bank_id,
            'category' => $question->category,
            'question_type' => $question->question_type,
            'question_text' => $question->question_text,
            'version' => $question->version,
            'points' => $question->points,
            'is_active' => $question->is_active,
            'options' => $question->options->map(fn ($o): array => [
                'id' => $o->id,
                'text' => $o->option_text,
                'is_correct' => $o->is_correct,
                'sort_order' => $o->sort_order,
            ])->all(),
        ];
    }
}
