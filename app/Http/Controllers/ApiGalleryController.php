<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\FileUploadRequest;
use App\Http\Requests\GalleryAlbumRequest;
use App\Models\FileAsset;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Services\ContentService;
use App\Services\FileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal galeri — Tahap 06 (API-CONTRACTS.md §7.6, C28–C35).
 * Envelope { success, data, meta, errors } (§3.1).
 */
class ApiGalleryController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
        private readonly FileService $files,
    ) {}

    /** C28 — daftar album (pengelola: semua; anggota: terbit saja). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'status' => ['nullable', 'string', 'in:'.implode(',', GalleryAlbum::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $isManager = $request->user()->can('gallery.manage');

        if ($isManager) {
            $query = GalleryAlbum::query()->with('activity');

            if ($request->query('status') !== null) {
                $query->where('status', $request->query('status'));
            }

            if ($request->query('activity_id') !== null) {
                $query->where('activity_id', $request->query('activity_id'));
            }

            $page = $query->orderByDesc('published_at')->orderByDesc('id')->paginate((int) ($request->query('per_page') ?? 15));
        } else {
            $page = $this->content->publicAlbums((int) ($request->query('per_page') ?? 15));
        }

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (GalleryAlbum $album): array => $this->albumSummary($album))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** C29 — detail album + item (draft hanya pengelola). */
    public function show(GalleryAlbum $album): JsonResponse
    {
        $this->authorize('viewGalleryAlbum', $album);

        return response()->json([
            'success' => true,
            'data' => $this->albumDetail($album),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C30 — buat album (draft). */
    public function store(GalleryAlbumRequest $request): JsonResponse
    {
        $album = $this->content->createGalleryAlbum($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->albumSummary($album),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** C31 — ubah album. */
    public function update(GalleryAlbumRequest $request, GalleryAlbum $album): JsonResponse
    {
        $album = $this->content->updateGalleryAlbum($album, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->albumSummary($album),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C32 — terbitkan album (harus punya item). */
    public function publish(Request $request, GalleryAlbum $album): JsonResponse
    {
        $this->authorize('manageGallery', $album);

        $album = $this->content->publishGalleryAlbum($album, $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->albumSummary($album),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C33 — tambah item media ke album (alt_text wajib). */
    public function addItem(FileUploadRequest $request, GalleryAlbum $album): JsonResponse
    {
        $request->validate(['alt_text' => ['required', 'string', 'max:255']]);

        $asset = $this->files->store(
            $request->file('file'),
            $request->user(),
            'public',
            array_merge(FileService::IMAGE_EXTENSIONS, FileService::VIDEO_EXTENSIONS),
            'gallery',
        );

        $item = $this->content->addGalleryItem(
            $album,
            $asset->id,
            $request->input('title'),
            $request->input('alt_text'),
        );

        return response()->json([
            'success' => true,
            'data' => $this->itemSummary($item),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** C34 — hapus item media dari album (file ikut dihapus). */
    public function destroyItem(Request $request, GalleryItem $item): JsonResponse
    {
        $this->authorize('manageGallery', $item->album);
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $asset = $item->fileAsset;
        $item->delete();

        if ($asset !== null) {
            $this->files->delete($asset, $request->user(), $request->input('reason'));
        }

        return response()->json([
            'success' => true,
            'data' => ['deleted' => true],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C35 — daftar item album. */
    public function items(GalleryAlbum $album): JsonResponse
    {
        $this->authorize('viewGalleryAlbum', $album);

        return response()->json([
            'success' => true,
            'data' => $album->items()->with('fileAsset')->get()
                ->map(fn (GalleryItem $item): array => $this->itemSummary($item))->all(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function albumSummary(GalleryAlbum $album): array
    {
        return [
            'id' => $album->id,
            'activity_id' => $album->activity_id,
            'activity_title' => $album->activity?->title,
            'title' => $album->title,
            'slug' => $album->slug,
            'description' => $album->description,
            'status' => $album->status,
            'published_at' => $album->published_at?->toDateTimeString(),
            'items_count' => $album->items()->count(),
        ];
    }

    private function albumDetail(GalleryAlbum $album): array
    {
        $data = $this->albumSummary($album);
        $data['items'] = $album->items()->with('fileAsset')->get()
            ->map(fn (GalleryItem $item): array => $this->itemSummary($item))->all();

        return $data;
    }

    private function itemSummary(GalleryItem $item): array
    {
        $asset = $item->fileAsset;

        return [
            'id' => $item->id,
            'album_id' => $item->album_id,
            'file_asset_id' => $item->file_asset_id,
            'title' => $item->title,
            'alt_text' => $item->alt_text,
            'sort_order' => $item->sort_order,
            'mime_type' => $asset?->mime_type,
            'url' => $asset !== null ? route('api.files.download', ['asset' => $asset->id]) : null,
        ];
    }
}
