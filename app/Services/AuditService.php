<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use Illuminate\Http\Request;

/**
 * Pencatatan audit log untuk tindakan sensitif.
 *
 * Aturan: ringkasan before/after minimal dan aman — JANGAN mencatat
 * password, token, data pribadi lengkap, atau bukti transaksi.
 */
class AuditService
{
    public function log(
        ?Account $actor,
        string $action,
        string $entityType,
        ?int $entityId,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?Request $request = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'actor_account_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_summary' => $before,
            'after_summary' => $after,
            'reason' => $reason,
            'ip_address' => $request?->ip(),
            'user_agent' => $request !== null
                ? mb_substr($request->userAgent() ?? '', 0, 255)
                : null,
            'created_at' => now(),
        ]);
    }
}
