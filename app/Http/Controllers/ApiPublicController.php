<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Services\ContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API publik — Tahap 06 (API-CONTRACTS.md §7.2, P1–P7).
 * Tanpa login; hanya konten terbit; tanpa data pribadi. Rate-limited.
 * Envelope { success, data, meta, errors } (§3.1).
 */
class ApiPublicController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
    ) {}

    /** P1 — daftar cabang publik. */
    public function branches(Request $request): JsonResponse
    {
        $page = Branch::query()
            ->visiblePublic()
            ->orderBy('name')
            ->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Branch $branch): array => [
                'branch_code' => $branch->branch_code,
                'name' => $branch->name,
                'address' => $branch->address,
                'contact' => $branch->contact,
                'schedule_text' => $branch->schedule_text,
            ])->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** P2 — daftar kegiatan publik (mendatang). */
    public function activities(Request $request): JsonResponse
    {
        $page = $this->content->publicActivities([
            'category_id' => $request->query('category_id') !== null ? (int) $request->query('category_id') : null,
            'q' => $request->query('q'),
            'upcoming' => true,
        ], (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Activity $activity): array => $this->activityPublic($activity))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** P3 — detail kegiatan publik. */
    public function activity(Activity $activity): JsonResponse
    {
        if (! $activity->isPublishedNow()) {
            abort(404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->activityPublic($activity),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** P4 — daftar album galeri publik. */
    public function albums(Request $request): JsonResponse
    {
        $page = $this->content->publicAlbums((int) ($request->query('per_page') ?? 12));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (GalleryAlbum $album): array => [
                'slug' => $album->slug,
                'title' => $album->title,
                'description' => $album->description,
                'activity_title' => $album->activity?->title,
                'published_at' => $album->published_at?->toDateTimeString(),
                'items_count' => $album->items()->count(),
            ])->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** P5 — detail album galeri publik + item (dengan alt text). */
    public function album(GalleryAlbum $album): JsonResponse
    {
        if (! $album->isPublishedNow()) {
            abort(404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'slug' => $album->slug,
                'title' => $album->title,
                'description' => $album->description,
                'activity_title' => $album->activity?->title,
                'published_at' => $album->published_at?->toDateTimeString(),
                'items' => $album->items()->with('fileAsset')->get()->map(fn (GalleryItem $item): array => [
                    'title' => $item->title,
                    'alt_text' => $item->alt_text,
                    'url' => $item->fileAsset !== null ? route('api.files.download', ['asset' => $item->fileAsset->id]) : null,
                ])->all(),
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** P6 — pengumuman publik. */
    public function announcements(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->content->publicAnnouncements(10)->map(fn (Announcement $announcement): array => [
                'title' => $announcement->title,
                'body' => $announcement->body,
                'published_at' => $announcement->published_at?->toDateTimeString(),
            ])->all(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** P7 — statistik publik (hanya hitungan, tanpa data pribadi). */
    public function statistics(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'branches_public' => Branch::query()->visiblePublic()->count(),
                'activities_upcoming' => Activity::query()
                    ->where('status', Activity::STATUS_PUBLISHED)
                    ->where('starts_at', '>=', now())
                    ->count(),
                'gallery_albums_published' => GalleryAlbum::query()->where('status', GalleryAlbum::STATUS_PUBLISHED)->count(),
                'announcements_published' => Announcement::query()->where('status', Announcement::STATUS_PUBLISHED)->count(),
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function activityPublic(Activity $activity): array
    {
        return [
            'slug' => $activity->slug,
            'title' => $activity->title,
            'description' => $activity->description,
            'organizer' => $activity->organizer,
            'starts_at' => $activity->starts_at?->toDateTimeString(),
            'ends_at' => $activity->ends_at?->toDateTimeString(),
            'location' => $activity->location,
            'target_audience' => $activity->target_audience,
            'requirements' => $activity->requirements,
            'contact_info' => $activity->contact_info,
            'registration_enabled' => $activity->registration_enabled,
            'registration_open' => $activity->registrationOpenNow(),
        ];
    }
}
