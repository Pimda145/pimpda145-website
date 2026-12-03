<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\PermissionService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal pengaturan organisasi — Tahap 09 (REQ-OPS-01).
 * Hanya kunci allowlist yang boleh dibaca/ditulis; nilai secret
 * (rekening, nomor e-wallet) tidak pernah dikembalikan — hanya status
 * "tersimpan / belum diisi". Perubahan diaudit tanpa nilai (hanya
 * daftar kunci yang berubah).
 */
class ApiSettingController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly PermissionService $permissions,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        if (! $this->permissions->has($request->user(), 'settings.manage')) {
            abort(403, 'Permission settings.manage diperlukan.');
        }

        return response()->json([
            'success' => true,
            'data' => $this->settings->list(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        if (! $this->permissions->has($request->user(), 'settings.manage')) {
            abort(403, 'Permission settings.manage diperlukan.');
        }

        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $changed = $this->settings->update($data['settings']);

        if ($changed !== []) {
            $this->audit->log($request->user(), 'settings.update', 'system_settings', null, null, [
                'changed_keys' => $changed,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $this->settings->list(),
            'meta' => ['changed_keys' => $changed],
            'errors' => null,
        ]);
    }
}
