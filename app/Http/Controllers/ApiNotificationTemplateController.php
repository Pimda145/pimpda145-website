<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\NotificationTemplate;
use App\Services\AuditService;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal template notifikasi — Tahap 09 (API-CONTRACTS §8.8,
 * N6–N7). Envelope { success, data, meta, errors } (§3.1).
 */
class ApiNotificationTemplateController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly AuditService $audit,
    ) {}

    /** N6 — daftar template notifikasi (Admin). */
    public function index(Request $request): JsonResponse
    {
        if (! $this->permissions->has($request->user(), 'admin.access')) {
            abort(403, 'Permission admin.access diperlukan.');
        }

        return response()->json([
            'success' => true,
            'data' => NotificationTemplate::query()->orderBy('template_key')->get()->map(fn (NotificationTemplate $t): array => [
                'id' => $t->id,
                'template_key' => $t->template_key,
                'title' => $t->title,
                'body' => $t->body,
            ])->all(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** N7 — ubah template notifikasi (settings.manage). */
    public function update(Request $request, NotificationTemplate $template): JsonResponse
    {
        if (! $this->permissions->has($request->user(), 'settings.manage')) {
            abort(403, 'Permission settings.manage diperlukan.');
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $before = $template->only(['title', 'body']);
        $template->update($data);

        $this->audit->log($request->user(), 'notification_template.update', 'notification_templates', $template->id, $before, $template->only(['title', 'body']));

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $template->id,
                'template_key' => $template->template_key,
                'title' => $template->title,
                'body' => $template->body,
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }
}
