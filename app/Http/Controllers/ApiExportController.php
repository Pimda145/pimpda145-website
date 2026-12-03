<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ReportExport;
use App\Services\AuditService;
use App\Services\PermissionService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * API JSON internal ekspor laporan — Tahap 09 (API-CONTRACTS §8.7,
 * R7–R8). Envelope { success, data, meta, errors } (§3.1).
 *
 * Format yang didukung saat ini: CSV. Format xlsx/pdf belum tersedia
 * karena tidak ada library ekspor di stack (maatwebsite/excel,
 * dompdf) — penambahan dependensi butuh persetujuan pemilik (lihat
 * laporan Tahap 09 §7); permintaan format itu ditolak 422 dengan
 * penjelasan, bukan dengan file palsu.
 */
class ApiExportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly PermissionService $permissions,
        private readonly AuditService $audit,
    ) {}

    /** R7 — minta ekspor laporan (filter sama dengan tampilan layar). */
    public function store(Request $request): JsonResponse
    {
        if (! $this->permissions->has($request->user(), 'report.export')) {
            abort(403, 'Permission report.export diperlukan.');
        }

        $data = $request->validate([
            'type' => ['required', 'string', 'in:'.implode(',', ReportService::EXPORTABLE_TYPES)],
            'format' => ['required', 'string', 'in:csv,xlsx,pdf'],
            'filters' => ['nullable', 'array'],
        ]);

        $includeSensitive = $this->permissions->has($request->user(), 'report.export.sensitive');

        if ($data['format'] !== 'csv') {
            abort(422, 'Format '.$data['format'].' belum tersedia — library ekspor (xlsx/pdf) belum disetujui pemilik proyek. Gunakan format csv.');
        }

        $export = ReportExport::query()->create([
            'requested_by' => $request->user()->id,
            'type' => $data['type'],
            'format' => 'csv',
            'filters' => $data['filters'] ?? [],
            'status' => ReportExport::STATUS_COMPLETED,
            'expires_at' => now()->addHours(24),
        ]);

        $result = $this->reports->exportCsv(
            $data['type'],
            $data['filters'] ?? [],
            $includeSensitive,
            $request->user(),
        );

        $path = 'exports/'.$export->id.'-'.$result['filename'];
        Storage::disk('local')->put($path, $result['content']);

        $export->update([
            'storage_path' => $path,
            'size_bytes' => strlen($result['content']),
            'row_count' => $result['row_count'],
        ]);

        if ($includeSensitive) {
            $this->audit->log($request->user(), 'export.sensitive', 'report_exports', $export->id, null, [
                'type' => $data['type'],
                'format' => 'csv',
                'row_count' => $result['row_count'],
            ]);
        } else {
            $this->audit->log($request->user(), 'export.create', 'report_exports', $export->id, null, [
                'type' => $data['type'],
                'format' => 'csv',
                'row_count' => $result['row_count'],
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $export->id,
                'type' => $export->type,
                'format' => $export->format,
                'status' => $export->status,
                'row_count' => $export->row_count,
                'download_url' => URL::temporarySignedRoute(
                    'api.exports.download',
                    now()->addHours(24),
                    ['export' => $export->id],
                ),
            ],
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** R8 — status ekspor + tautan unduh sementara. */
    public function show(Request $request, ReportExport $export): JsonResponse
    {
        $this->authorizeExport($request, $export);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $export->id,
                'type' => $export->type,
                'format' => $export->format,
                'status' => $export->status,
                'row_count' => $export->row_count,
                'size_bytes' => $export->size_bytes,
                'expires_at' => $export->expires_at?->toDateTimeString(),
                'download_url' => $export->isDownloadable()
                    ? URL::temporarySignedRoute('api.exports.download', now()->addHours(24), ['export' => $export->id])
                    : null,
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** Unduh file ekspor — hanya lewat URL bertanda tangan + pemilik/Admin. */
    public function download(Request $request, ReportExport $export): StreamedResponse
    {
        $this->authorizeExport($request, $export);

        if (! $export->isDownloadable()
            || $export->storage_path === null
            || ! Storage::disk('local')->exists($export->storage_path)
        ) {
            abort(404, 'File ekspor tidak tersedia atau sudah kedaluwarsa.');
        }

        return Storage::disk('local')->download(
            $export->storage_path,
            'laporan-'.$export->type.'-'.$export->id.'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    private function authorizeExport(Request $request, ReportExport $export): void
    {
        $account = $request->user();

        if (! $this->permissions->has($account, 'report.export')) {
            abort(403, 'Permission report.export diperlukan.');
        }

        $isOwner = (int) $export->requested_by === (int) $account->id;
        $isAdmin = $this->permissions->has($account, 'admin.access');

        if (! $isOwner && ! $isAdmin) {
            abort(403, 'Ekspor ini bukan milik Anda.');
        }
    }
}
