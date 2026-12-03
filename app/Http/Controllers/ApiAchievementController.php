<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AchievementRequest;
use App\Http\Requests\AchievementReviewRequest;
use App\Models\Achievement;
use App\Models\AchievementFile;
use App\Services\AchievementService;
use App\Services\FileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal prestasi — Tahap 07 (API-CONTRACTS.md §7.7, H1–H8).
 * Envelope { success, data, meta, errors } (§3.1).
 */
class ApiAchievementController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievements,
        private readonly FileService $files,
    ) {}

    /** H1 — daftar prestasi (anggota: milik sendiri; reviewer: semua). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'member_id' => ['nullable', 'integer', 'exists:members,id'],
            'participation_type' => ['nullable', 'string', 'in:'.implode(',', Achievement::PARTICIPATION_TYPES)],
            'event_level' => ['nullable', 'string', 'max:100'],
            'result' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'review_status' => ['nullable', 'string', 'in:'.implode(',', Achievement::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $this->achievements->visibleAchievements($request->user(), [
            'q' => $request->query('q'),
            'member_id' => $request->query('member_id') !== null ? (int) $request->query('member_id') : null,
            'participation_type' => $request->query('participation_type'),
            'event_level' => $request->query('event_level'),
            'result' => $request->query('result'),
            'category' => $request->query('category'),
            'review_status' => $request->query('review_status'),
        ], (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Achievement $a): array => $this->summary($a))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** H3 — detail prestasi + riwayat review. */
    public function show(Achievement $achievement): JsonResponse
    {
        $this->authorize('viewAchievement', $achievement);

        return response()->json([
            'success' => true,
            'data' => $this->detail($achievement),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** H2 — ajukan prestasi (status awal draft). */
    public function store(AchievementRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $file = $validated['file'] ?? null;
        unset($validated['file']);

        $achievement = $this->achievements->createAchievement($request->user(), $validated);

        if ($file !== null) {
            $asset = $this->files->store($file, $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'achievements');
            $this->achievements->attachAchievementFile($achievement, $asset, $request->user());
            $achievement = $achievement->fresh();
        }

        return response()->json([
            'success' => true,
            'data' => $this->summary($achievement),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** H4 — ubah prestasi sendiri (selama draft / perlu perbaikan). */
    public function update(AchievementRequest $request, Achievement $achievement): JsonResponse
    {
        $this->authorize('manageOwnAchievement', $achievement);

        $achievement = $this->achievements->updateAchievement($achievement, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->summary($achievement),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** H5 — kirim prestasi untuk ditinjau (draft → pending_review). */
    public function submit(Request $request, Achievement $achievement): JsonResponse
    {
        $this->authorize('manageOwnAchievement', $achievement);

        $achievement = $this->achievements->submitAchievement($achievement, $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->summary($achievement),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** H6 — tinjau prestasi (approve / perlu perbaikan / tolak + alasan). */
    public function review(AchievementReviewRequest $request, Achievement $achievement): JsonResponse
    {
        $this->authorize('reviewAchievement', $achievement);

        $achievement = $this->achievements->reviewAchievement(
            $achievement,
            $request->validated('decision'),
            $request->validated('note'),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'data' => $this->summary($achievement),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** H7 — lampirkan file bukti (storage privat). */
    public function attachFile(Request $request, Achievement $achievement): JsonResponse
    {
        $this->authorize('manageOwnAchievement', $achievement);

        $request->validate([
            'file' => [
                'required', 'file',
                'max:'.FileService::MAX_DOCUMENT_KB,
                'mimes:'.implode(',', FileService::DOCUMENT_EXTENSIONS),
            ],
        ]);

        $asset = $this->files->store(
            $request->file('file'),
            $request->user(),
            'private',
            FileService::DOCUMENT_EXTENSIONS,
            'achievements',
        );

        $file = $this->achievements->attachAchievementFile($achievement, $asset, $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->fileSummary($file),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** H8 — hapus file bukti (selama draft / perlu perbaikan). */
    public function deleteFile(Request $request, Achievement $achievement, AchievementFile $file): JsonResponse
    {
        $this->authorize('manageOwnAchievement', $achievement);

        if ((int) $file->achievement_id !== (int) $achievement->id) {
            abort(404, 'File tidak ditemukan pada prestasi ini.');
        }

        $this->achievements->deleteAchievementFile($file, $request->user());

        return response()->json([
            'success' => true,
            'data' => ['deleted' => true],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /**
     * Putar versi scan bukti foto 90°/180°/270°. Otorisasi ada di
     * service (pemilik selama dapat diubah, atau reviewer).
     */
    public function rotateFile(Request $request, Achievement $achievement, AchievementFile $file): JsonResponse
    {
        if ((int) $file->achievement_id !== (int) $achievement->id) {
            abort(404, 'File tidak ditemukan pada prestasi ini.');
        }

        $request->validate([
            'degrees' => ['required', 'integer', 'in:90,180,270'],
        ]);

        $file = $this->achievements->rotateEvidence($file, $request->user(), (int) $request->input('degrees'));

        return response()->json([
            'success' => true,
            'data' => $this->fileSummary($file),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function summary(Achievement $achievement): array
    {
        return [
            'id' => $achievement->id,
            'member_id' => $achievement->member_id,
            'member_name' => $achievement->member?->full_name,
            'event_name' => $achievement->event_name,
            'organizer' => $achievement->organizer,
            'event_date' => $achievement->event_date?->toDateString(),
            'event_level' => $achievement->event_level,
            'participation_type' => $achievement->participation_type,
            'participation_label' => Achievement::PARTICIPATION_LABELS[$achievement->participation_type] ?? $achievement->participation_type,
            'sport' => $achievement->sport,
            'category' => $achievement->category,
            'class_name' => $achievement->class_name,
            'age_group' => $achievement->age_group,
            'result' => $achievement->result,
            'review_status' => $achievement->review_status,
            'submitted_at' => $achievement->submitted_at?->toDateTimeString(),
            'reviewed_at' => $achievement->reviewed_at?->toDateTimeString(),
            'review_note' => $achievement->review_note,
        ];
    }

    private function detail(Achievement $achievement): array
    {
        $data = $this->summary($achievement);
        $data['description'] = $achievement->description;
        $data['reviewed_by'] = $achievement->reviewer?->nbdts;
        $data['files'] = $achievement->files()->with('fileAsset')->get()
            ->map(fn (AchievementFile $file): array => $this->fileSummary($file))->all();

        return $data;
    }

    private function fileSummary(AchievementFile $file): array
    {
        // Yang ditampilkan/diunduh adalah VERSI SCAN bila ada (klarifikasi
        // pemilik 2026-12-03); file asli foto tidak diekspos di API.
        // Dokumen non-foto tidak punya scan, jadi memakai file asli.
        $display = $file->displayFileAsset();
        $asset = $file->fileAsset;

        return [
            'id' => $file->id,
            'file_asset_id' => $file->file_asset_id,
            'original_name' => $asset?->original_name,
            'mime_type' => $asset?->mime_type,
            'size_bytes' => $asset?->size_bytes,
            'uploaded_at' => $file->uploaded_at?->toDateTimeString(),
            'is_scan' => $file->hasScan(),
            'rotation_degrees' => (int) $file->rotation_degrees,
            'download_url' => $display !== null ? route('api.files.download', ['asset' => $display->id]) : null,
        ];
    }
}
