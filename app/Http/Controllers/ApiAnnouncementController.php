<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use App\Services\ContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal pengumuman — Tahap 06 (API-CONTRACTS.md §7.6, C22–C27).
 * Envelope { success, data, meta, errors } (§3.1).
 */
class ApiAnnouncementController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
    ) {}

    /** C22 — daftar pengumuman (pengelola: semua; anggota: terbit saja). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'string', 'in:'.implode(',', Announcement::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $isManager = $request->user()->can('announcement.manage');

        if ($isManager) {
            $query = Announcement::query();

            if ($request->query('status') !== null) {
                $query->where('status', $request->query('status'));
            }

            $page = $query->orderByDesc('published_at')->orderByDesc('id')->paginate((int) ($request->query('per_page') ?? 15));
        } else {
            $items = $this->content->publicAnnouncements((int) ($request->query('per_page') ?? 15));

            return response()->json([
                'success' => true,
                'data' => $items->map(fn (Announcement $announcement): array => $this->announcementSummary($announcement))->all(),
                'meta' => null,
                'errors' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Announcement $announcement): array => $this->announcementSummary($announcement))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** C23 — detail pengumuman (draft hanya pengelola). */
    public function show(Announcement $announcement): JsonResponse
    {
        if (! $announcement->isPublishedNow()) {
            $this->authorize('manageAnnouncement', $announcement);
        }

        return response()->json([
            'success' => true,
            'data' => $this->announcementSummary($announcement),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C24 — buat pengumuman (draft). */
    public function store(AnnouncementRequest $request): JsonResponse
    {
        $announcement = $this->content->createAnnouncement($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->announcementSummary($announcement),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** C25 — ubah pengumuman. */
    public function update(AnnouncementRequest $request, Announcement $announcement): JsonResponse
    {
        $announcement = $this->content->updateAnnouncement($announcement, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->announcementSummary($announcement),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C26 — terbitkan pengumuman. */
    public function publish(Request $request, Announcement $announcement): JsonResponse
    {
        $this->authorize('manageAnnouncement', $announcement);

        $announcement = $this->content->publishAnnouncement($announcement, $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->announcementSummary($announcement),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C27 — arsip pengumuman. */
    public function archive(Request $request, Announcement $announcement): JsonResponse
    {
        $this->authorize('manageAnnouncement', $announcement);
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $before = ['status' => $announcement->status];
        $announcement->update(['status' => Announcement::STATUS_ARCHIVED]);

        app(\App\Services\AuditService::class)->log(
            $request->user(),
            'content.announcement.archive',
            'announcements',
            $announcement->id,
            $before,
            ['status' => Announcement::STATUS_ARCHIVED],
            $request->input('reason'),
        );

        return response()->json([
            'success' => true,
            'data' => $this->announcementSummary($announcement->fresh()),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function announcementSummary(Announcement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'body' => $announcement->body,
            'status' => $announcement->status,
            'published_at' => $announcement->published_at?->toDateTimeString(),
            'expires_at' => $announcement->expires_at?->toDateTimeString(),
        ];
    }
}
