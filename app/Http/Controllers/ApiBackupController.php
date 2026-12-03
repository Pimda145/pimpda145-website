<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Backup;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * API JSON internal backup — Tahap 09 (REQ-OPS-03).
 * Backup dibuat dari database + file privat lingkungan saat ini dan
 * disimpan di storage privat. Restore TIDAK disediakan lewat API/UI
 * (destruktif) — prosedur restore CLI ada di docs/admin/ADMIN-GUIDE.md.
 */
class ApiBackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backups,
        private readonly PermissionService $permissions,
        private readonly AuditService $audit,
    ) {}

    private function requireBackupManage(Request $request): void
    {
        if (! $this->permissions->has($request->user(), 'backup.manage')) {
            abort(403, 'Permission backup.manage diperlukan.');
        }
    }

    public function index(Request $request): JsonResponse
    {
        $this->requireBackupManage($request);

        $page = Backup::query()->with('creator.member')
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Backup $b): array => $this->summary($b))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->requireBackupManage($request);

        $data = $request->validate([
            'scope' => ['required', 'string', 'in:'.implode(',', Backup::SCOPES)],
        ]);

        $backup = $this->backups->createBackup($request->user(), $data['scope']);

        $this->audit->log($request->user(), 'backup.create', 'backups', $backup->id, null, [
            'scope' => $backup->scope,
            'status' => $backup->status,
            'size_bytes' => $backup->size_bytes,
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->summary($backup),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    public function show(Request $request, Backup $backup): JsonResponse
    {
        $this->requireBackupManage($request);

        return response()->json([
            'success' => true,
            'data' => array_merge($this->summary($backup), [
                'download_url' => $backup->isUsable()
                    ? URL::temporarySignedRoute('api.backups.download', now()->addHours(1), ['backup' => $backup->id])
                    : null,
            ]),
            'meta' => null,
            'errors' => null,
        ]);
    }

    public function verify(Request $request, Backup $backup): JsonResponse
    {
        $this->requireBackupManage($request);

        $backup = $this->backups->verify($backup);

        $this->audit->log($request->user(), 'backup.verify', 'backups', $backup->id, null, [
            'status' => $backup->status,
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->summary($backup),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** Unduh file backup — hanya lewat URL bertanda tangan + backup.manage. */
    public function download(Request $request, Backup $backup): StreamedResponse
    {
        $this->requireBackupManage($request);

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

    private function summary(Backup $backup): array
    {
        return [
            'id' => $backup->id,
            'scope' => $backup->scope,
            'version' => $backup->version,
            'size_bytes' => $backup->size_bytes,
            'status' => $backup->status,
            'failure_reason' => $backup->failure_reason,
            'verified_at' => $backup->verified_at?->toDateTimeString(),
            'created_by_nbdts' => $backup->creator?->nbdts,
            'created_at' => $backup->created_at?->toDateTimeString(),
        ];
    }
}
