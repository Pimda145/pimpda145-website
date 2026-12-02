<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\JournalRequest;
use App\Http\Requests\JournalReviewRequest;
use App\Models\Journal;
use App\Services\AchievementService;
use App\Services\FileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal jurnal/penelitian — Tahap 07 (API-CONTRACTS.md §7.7, H16–H21).
 * Envelope { success, data, meta, errors } (§3.1).
 * Jurnal hanya untuk Kader/Pendekar (`journal.submit`); Siswa tidak
 * memiliki permission itu (LevelPermissionSeeder).
 */
class ApiJournalController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievements,
        private readonly FileService $files,
    ) {}

    /** H16 — daftar jurnal (disetujui: semua anggota; draft: penulis/reviewer). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'review_status' => ['nullable', 'string', 'in:'.implode(',', Journal::STATUSES)],
            'author_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $this->achievements->visibleJournals($request->user(), [
            'q' => $request->query('q'),
            'category' => $request->query('category'),
            'review_status' => $request->query('review_status'),
            'author_id' => $request->query('author_id') !== null ? (int) $request->query('author_id') : null,
        ], (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Journal $j): array => $this->summary($j))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** H18 — detail jurnal (dokumen privat terlindungi). */
    public function show(Journal $journal): JsonResponse
    {
        $this->authorize('viewJournal', $journal);

        return response()->json([
            'success' => true,
            'data' => $this->detail($journal),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** H17 — tulis jurnal (status awal draft). */
    public function store(JournalRequest $request): JsonResponse
    {
        $asset = $request->hasFile('file')
            ? $this->files->store($request->file('file'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'journals')
            : null;

        $journal = $this->achievements->createJournal(
            $request->user(),
            $request->safe()->except(['file', 'co_author_ids']),
            $request->validated('co_author_ids') ?? [],
            $asset,
        );

        return response()->json([
            'success' => true,
            'data' => $this->summary($journal),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** H19 — ubah jurnal sendiri (selama draft / perlu revisi). */
    public function update(JournalRequest $request, Journal $journal): JsonResponse
    {
        $this->authorize('manageOwnJournal', $journal);

        $asset = $request->hasFile('file')
            ? $this->files->store($request->file('file'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'journals')
            : null;

        $journal = $this->achievements->updateJournal(
            $journal,
            $request->safe()->except(['file', 'co_author_ids']),
            $request->user(),
            $request->has('co_author_ids') ? ($request->validated('co_author_ids') ?? []) : null,
            $asset,
        );

        return response()->json([
            'success' => true,
            'data' => $this->summary($journal),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** H20 — ajukan jurnal untuk ditinjau (draft → submitted). */
    public function submit(Request $request, Journal $journal): JsonResponse
    {
        $this->authorize('manageOwnJournal', $journal);

        $journal = $this->achievements->submitJournal($journal, $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->summary($journal),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** H21 — tinjau jurnal (approved / perlu revisi / arsip). */
    public function review(JournalReviewRequest $request, Journal $journal): JsonResponse
    {
        $this->authorize('reviewJournal', $journal);

        $journal = $this->achievements->reviewJournal(
            $journal,
            $request->validated('decision'),
            $request->validated('note'),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'data' => $this->summary($journal),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function summary(Journal $journal): array
    {
        $asset = $journal->fileAsset;

        return [
            'id' => $journal->id,
            'author_account_id' => $journal->author_account_id,
            'author_name' => $journal->author?->member?->full_name ?? $journal->author?->nbdts,
            'title' => $journal->title,
            'category' => $journal->category,
            'publication_date' => $journal->publication_date?->toDateString(),
            'review_status' => $journal->review_status,
            'review_note' => $journal->review_note,
            'file' => $asset === null ? null : [
                'file_asset_id' => $asset->id,
                'original_name' => $asset->original_name,
                'mime_type' => $asset->mime_type,
                'size_bytes' => $asset->size_bytes,
                'download_url' => route('api.files.download', ['asset' => $asset->id]),
            ],
        ];
    }

    private function detail(Journal $journal): array
    {
        $data = $this->summary($journal);
        $data['abstract'] = $journal->abstract;
        $data['body'] = $journal->body;
        $data['references_text'] = $journal->references_text;
        $data['reviewer'] = $journal->reviewer?->nbdts;
        $data['co_authors'] = $journal->authors()->with('account.member')->get()
            ->map(fn ($a): array => [
                'account_id' => $a->account_id,
                'name' => $a->account?->member?->full_name ?? $a->account?->nbdts,
                'author_order' => $a->author_order,
            ])->all();

        return $data;
    }
}
