<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman web audit log viewer — Tahap 09.
 * Akses dibatasi permission `audit.view` (middleware route).
 */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()->with('actor.member')
            ->orderByDesc('created_at')->orderByDesc('id');

        $filters = $request->only(['action', 'actor_account_id', 'entity_type', 'entity_id', 'date_from', 'date_to']);

        if (! empty($filters['action'])) {
            $query->where('action', 'like', '%'.$filters['action'].'%');
        }

        if (! empty($filters['actor_account_id'])) {
            $query->where('actor_account_id', (int) $filters['actor_account_id']);
        }

        if (! empty($filters['entity_type'])) {
            $query->where('entity_type', $filters['entity_type']);
        }

        if (! empty($filters['entity_id'])) {
            $query->where('entity_id', (int) $filters['entity_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return view('admin.audit-log.index', [
            'logs' => $query->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }
}
