<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman web pengaturan organisasi — Tahap 09 (REQ-OPS-01).
 * Nilai secret tidak pernah ditampilkan; perubahan diaudit tanpa nilai.
 */
class SettingController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly AuditService $audit,
    ) {}

    public function index(): View
    {
        return view('admin.settings.index', [
            'grouped' => $this->settings->list(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
        ]);

        // Field secret yang dikosongkan di form berarti "jangan ubah"
        // (nilainya tidak pernah ditampilkan, jadi tidak bisa dibedakan
        // dari sengaja dikosongkan). Penghapusan secret dilakukan lewat API.
        foreach ($data['settings'] as $key => $value) {
            $meta = SettingsService::ALLOWLIST[$key] ?? null;

            if ($meta !== null && $meta['secret'] && ($value === null || trim($value) === '')) {
                unset($data['settings'][$key]);
            }
        }

        $changed = $this->settings->update($data['settings']);

        if ($changed !== []) {
            $this->audit->log($request->user(), 'settings.update', 'system_settings', null, null, [
                'changed_keys' => $changed,
            ]);
        }

        return redirect()->route('admin.settings.index')
            ->with('status', $changed === []
                ? 'Tidak ada pengaturan yang berubah.'
                : 'Pengaturan disimpan: '.implode(', ', $changed).'.');
    }
}
