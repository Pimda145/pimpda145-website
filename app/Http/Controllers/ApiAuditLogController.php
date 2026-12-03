<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal audit log viewer — Tahap 09.
 * Akses dibatasi permission `audit.view`; log bersifat append-only dan
 * tidak pernah menampilkan secret (ringkasan before/after sudah aman
 * sejak Tahap 04 — tanpa password/token/data pribadi lengkap).
 */
class ApiAuditLogController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissions,
    ) {}

    public function index(Request $request): JsonResponse
    {
        if (! $this->permissions->has($request->user(), 'audit.view')) {
            abort(403, 'Permission audit.view diperlukan.');
        }

        $request->validate([
            'filter.action' => ['nullable', 'string', 'max:100'],
            'filter.actor_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'filter.entity_type' => ['nullable', 'string', 'max:100'],
            'filter.entity_id' => ['nullable', 'integer'],
            'filter.date_from' => ['nullable', 'date'],
            'filter.date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AuditLog::query()->with('actor.member')
            ->orderByDesc('created_at')->orderByDesc('id');

        $filter = $request->query('filter', []);

        if (! empty($filter['action'])) {
            $query->where('action', 'like', '%'.$filter['action'].'%');
        }

        if (! empty($filter['actor_account_id'])) {
            $query->where('actor_account_id', (int) $filter['actor_account_id']);
        }

        if (! empty($filter['entity_type'])) {
            $query->where('entity_type', $filter['entity_type']);
        }

        if (! empty($filter['entity_id'])) {
            $query->where('entity_id', (int) $filter['entity_id']);
        }

        if (! empty($filter['date_from'])) {
            $query->whereDate('created_at', '>=', $filter['date_from']);
        }

        if (! empty($filter['date_to'])) {
            $query->whereDate('created_at', '<=', $filter['date_to']);
        }

        $page = $query->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'actor_nbdts' => $log->actor?->nbdts,
                'actor_name' => $log->actor?->member?->full_name,
                'action' => $log->action,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'before_summary' => $log->before_summary,
                'after_summary' => $log->after_summary,
                'reason' => $log->reason,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->toDateTimeString(),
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
}
