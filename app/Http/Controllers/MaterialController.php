<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialCategory;
use App\Services\ContentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman anggota — Materi (Tahap 06). */
class MaterialController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Material::class);

        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:material_categories,id'],
        ]);

        $materials = $this->content->visibleMaterials($request->user(), [
            'q' => $request->query('q'),
            'category_id' => $request->query('category_id') !== null ? (int) $request->query('category_id') : null,
        ], 15);

        return view('materials.index', [
            'materials' => $materials,
            'categories' => MaterialCategory::query()->orderBy('name')->get(),
            'filters' => $request->only(['q', 'category_id']),
        ]);
    }

    public function show(Material $material): View
    {
        $this->authorize('viewMaterial', $material);

        // Tandai materi dibuka oleh anggota (progress, bukan data sensitif).
        $this->content->markProgress($material, auth()->user(), false);

        return view('materials.show', ['material' => $material]);
    }
}
