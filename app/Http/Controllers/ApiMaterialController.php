<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\FileUploadRequest;
use App\Http\Requests\MaterialRequest;
use App\Http\Requests\PublishMaterialRequest;
use App\Models\FileAsset;
use App\Models\Material;
use App\Models\MaterialAttachment;
use App\Models\MaterialCategory;
use App\Models\MaterialProgress;
use App\Services\ContentService;
use App\Services\FileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal materi — Tahap 06 (API-CONTRACTS.md §7.6, C1–C12).
 * Envelope { success, data, meta, errors } (§3.1).
 */
class ApiMaterialController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
        private readonly FileService $files,
    ) {}

    /** C1 — daftar materi (terbit + audience; pengelola melihat semua). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:material_categories,id'],
            'status' => ['nullable', 'string', 'in:'.implode(',', Material::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $this->content->visibleMaterials($request->user(), [
            'q' => $request->query('q'),
            'category_id' => $request->query('category_id') !== null ? (int) $request->query('category_id') : null,
            'status' => $request->query('status'),
        ], (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Material $material): array => $this->materialSummary($material))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** C2 — detail materi (audience diperiksa di policy). */
    public function show(Material $material): JsonResponse
    {
        $this->authorize('viewMaterial', $material);

        return response()->json([
            'success' => true,
            'data' => $this->materialDetail($material),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C3 — buat materi (draft). */
    public function store(MaterialRequest $request): JsonResponse
    {
        $material = $this->content->createMaterial($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->materialSummary($material),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** C4 — ubah materi. */
    public function update(MaterialRequest $request, Material $material): JsonResponse
    {
        $material = $this->content->updateMaterial($material, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->materialSummary($material),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C5 — terbitkan materi. */
    public function publish(PublishMaterialRequest $request, Material $material): JsonResponse
    {
        $material = $this->content->publishMaterial(
            $material,
            $request->validated('published_at'),
            $request->validated('expires_at'),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'data' => $this->materialSummary($material),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C6 — arsip materi. */
    public function archive(Request $request, Material $material): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $material = $this->content->archiveMaterial($material, $request->user(), $request->input('reason'));

        return response()->json([
            'success' => true,
            'data' => $this->materialSummary($material),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C7 — daftar kategori materi. */
    public function categories(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => MaterialCategory::query()->orderBy('name')->get()->map(fn (MaterialCategory $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'materials_count' => $category->materials()->count(),
            ])->all(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C8 — buat kategori materi. */
    public function storeCategory(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $category = $this->content->createMaterialCategory($request->input('name'), $request->input('description'));

        return response()->json([
            'success' => true,
            'data' => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug],
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** C9 — ubah kategori materi. */
    public function updateCategory(Request $request, MaterialCategory $category): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $category = $this->content->updateMaterialCategory($category, $request->only(['name', 'description']));

        return response()->json([
            'success' => true,
            'data' => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C10 — hapus kategori materi (ditolak bila masih dipakai). */
    public function destroyCategory(Request $request, MaterialCategory $category): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $this->content->deleteMaterialCategory($category, $request->user(), $request->input('reason'));

        return response()->json([
            'success' => true,
            'data' => ['deleted' => true],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C11 — lampirkan file ke materi (storage privat). */
    public function attachFile(FileUploadRequest $request, Material $material): JsonResponse
    {
        $asset = $this->files->store(
            $request->file('file'),
            $request->user(),
            'private',
            FileService::DOCUMENT_EXTENSIONS,
            'materials',
        );

        $attachment = $this->content->attachFile(
            $material,
            $asset->id,
            $request->input('label'),
            (int) ($material->attachments()->max('sort_order') ?? -1) + 1,
        );

        return response()->json([
            'success' => true,
            'data' => $this->attachmentSummary($attachment),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** C12 — daftar lampiran materi (audience diperiksa). */
    public function attachments(Material $material): JsonResponse
    {
        $this->authorize('viewMaterial', $material);

        return response()->json([
            'success' => true,
            'data' => $material->attachments()->with('fileAsset')->get()
                ->map(fn (MaterialAttachment $attachment): array => $this->attachmentSummary($attachment))->all(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** Tandai materi dibuka/selesai dibaca oleh anggota. */
    public function markProgress(Request $request, Material $material): JsonResponse
    {
        $this->authorize('viewMaterial', $material);

        $request->validate(['completed' => ['nullable', 'boolean']]);

        $progress = $this->content->markProgress($material, $request->user(), (bool) $request->input('completed', false));

        return response()->json([
            'success' => true,
            'data' => [
                'material_id' => $progress->material_id,
                'opened_at' => $progress->opened_at?->toDateTimeString(),
                'completed_at' => $progress->completed_at?->toDateTimeString(),
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function materialSummary(Material $material): array
    {
        return [
            'id' => $material->id,
            'category_id' => $material->category_id,
            'category_name' => $material->category?->name,
            'title' => $material->title,
            'slug' => $material->slug,
            'target_levels' => $material->target_levels ?? [],
            'is_required' => $material->is_required,
            'status' => $material->status,
            'published_at' => $material->published_at?->toDateTimeString(),
            'expires_at' => $material->expires_at?->toDateTimeString(),
        ];
    }

    private function materialDetail(Material $material): array
    {
        $data = $this->materialSummary($material);
        $data['body'] = $material->body;
        $data['attachments'] = $material->attachments()->with('fileAsset')->get()
            ->map(fn (MaterialAttachment $attachment): array => $this->attachmentSummary($attachment))->all();

        return $data;
    }

    private function attachmentSummary(MaterialAttachment $attachment): array
    {
        $asset = $attachment->fileAsset;

        return [
            'id' => $attachment->id,
            'file_asset_id' => $attachment->file_asset_id,
            'label' => $attachment->label,
            'original_name' => $asset?->original_name,
            'mime_type' => $asset?->mime_type,
            'size_bytes' => $asset?->size_bytes,
            'download_url' => $asset !== null ? route('api.files.download', ['asset' => $asset->id]) : null,
        ];
    }
}
