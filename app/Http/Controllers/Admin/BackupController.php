<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Backup;
use App\Services\AuditService;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman web backup — Tahap 09 (REQ-OPS-03).
 * Restore TIDAK disediakan lewat UI (destruktif); prosedur restore
 * CLI didokumentasikan di halaman ini dan docs/admin/ADMIN-GUIDE.md.
 */
class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backups,
        private readonly AuditService $audit,
    ) {}

    public function index(): View
    {
        return view('admin.backups.index', [
            'backups' => Backup::query()->with('creator.member')
                ->orderByDesc('created_at')->orderByDesc('id')
                ->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'scope' => ['required', 'string', 'in:'.implode(',', Backup::SCOPES)],
        ]);

        $backup = $this->backups->createBackup($request->user(), $data['scope']);

        $this->audit->log($request->user(), 'backup.create', 'backups', $backup->id, null, [
            'scope' => $backup->scope,
            'status' => $backup->status,
            'size_bytes' => $backup->size_bytes,
        ]);

        return redirect()->route('admin.backups.index')->with('status',
            $backup->status === Backup::STATUS_COMPLETED
                ? 'Backup selesai dibuat ('.$backup->version.').'
                : 'Backup gagal: '.($backup->failure_reason ?? 'alasan tidak diketahui.'));
    }

    public function verify(Request $request, Backup $backup): RedirectResponse
    {
        $backup = $this->backups->verify($backup);

        $this->audit->log($request->user(), 'backup.verify', 'backups', $backup->id, null, [
            'status' => $backup->status,
        ]);

        return redirect()->route('admin.backups.index')->with('status',
            $backup->status === Backup::STATUS_VERIFIED
                ? 'Backup terverifikasi.'
                : 'Verifikasi backup gagal: '.($backup->failure_reason ?? 'alasan tidak diketahui.'));
    }

    public function download(Request $request, Backup $backup): StreamedResponse
    {
        if (! $backup->isUsable()
            || $backup->storage_path === null
            || ! Storage::disk('local')->exists($backup->storage_path)
        ) {
            abort(404, 'File backup tidak tersedia.');
        }

        return Storage::disk('local')->download(
            $backup->storage_path,
            $backup->version.'.'.($backup->scope === Backup::SCOPE_DATABASE ? 'sql' : 'zip'),
            ['Content-Type' => 'application/octet-stream'],
        );
    }
}
