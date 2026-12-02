<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\MemberLevel;
use Illuminate\Http\JsonResponse;

/**
 * API JSON internal klasifikasi (API-CONTRACTS.md §7.4, L1/L3 — baca saja).
 *
 * L2/L4 (tambah/ubah klasifikasi) TIDAK diimplementasikan di Tahap 05:
 * 15 klasifikasi ditetapkan keputusan D-005; menambah/mengubahnya adalah
 * keputusan produk, bukan operasi teknis rutin.
 */
class ApiLevelController extends Controller
{
    /** L1 — daftar 15 klasifikasi + metadata Melati. */
    public function index(): JsonResponse
    {
        $levels = MemberLevel::query()
            ->orderBy('ordinal')
            ->withCount('members')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $levels->map(fn (MemberLevel $level): array => $this->levelData($level))->all(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** L3 — detail satu klasifikasi. */
    public function show(MemberLevel $level): JsonResponse
    {
        $level->loadCount('members');

        return response()->json([
            'success' => true,
            'data' => $this->levelData($level),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function levelData(MemberLevel $level): array
    {
        return [
            'id' => $level->id,
            'code' => $level->code,
            'name' => $level->name,
            'group_name' => $level->group_name,
            'ordinal' => $level->ordinal,
            'melati_count' => $level->melati_count,
            'melati_color' => $level->melati_color,
            'melati_label' => $level->melatiLabel(),
            'is_active' => $level->is_active,
            'members_count' => $level->members_count ?? null,
        ];
    }
}
