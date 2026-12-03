<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\UktEvent;
use App\Services\PermissionService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal laporan — Tahap 09 (API-CONTRACTS §8.7, R1–R6).
 * Envelope { success, data, meta, errors } (§3.1).
 * R5 (laporan UKT per event) sudah ada sejak Tahap 08 di
 * ApiUktEventController::report — endpoint ini mendelegasikan ke service
 * yang sama agar filternya konsisten.
 */
class ApiReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly PermissionService $permissions,
    ) {}

    private function requireReportView(Request $request): void
    {
        if (! $this->permissions->has($request->user(), 'report.view')
            && ! $this->permissions->has($request->user(), 'branch.report.view')
        ) {
            abort(403, 'Permission report.view diperlukan.');
        }
    }

    /** R1 — laporan anggota. */
    public function members(Request $request): JsonResponse
    {
        $this->requireReportView($request);

        $filters = $request->validate([
            'filter.level_id' => ['nullable', 'integer', 'exists:member_levels,id'],
            'filter.branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'filter.status' => ['nullable', 'string', 'max:50'],
            'filter.date_from' => ['nullable', 'date'],
            'filter.date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $data = $this->reports->membersReport($filters['filter'] ?? [], (int) ($filters['per_page'] ?? 15));

        return response()->json([
            'success' => true,
            'data' => $data['rows'],
            'meta' => array_merge($data['meta'], ['aggregates' => $data['aggregates']]),
            'errors' => null,
        ]);
    }

    /** R2 — laporan cabang (roster/kehadiran/evaluasi). */
    public function branches(Request $request): JsonResponse
    {
        $this->requireReportView($request);

        $filters = $request->validate([
            'filter.branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'filter.date_from' => ['nullable', 'date'],
            'filter.date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $data = $this->reports->branchesReport($filters['filter'] ?? [], (int) ($filters['per_page'] ?? 15), $request->user());

        return response()->json([
            'success' => true,
            'data' => $data['rows'],
            'meta' => array_merge($data['meta'], ['aggregates' => $data['aggregates']]),
            'errors' => null,
        ]);
    }

    /** R3 — laporan prestasi. */
    public function achievements(Request $request): JsonResponse
    {
        $this->requireReportView($request);

        $filters = $request->validate([
            'filter.period_from' => ['nullable', 'date'],
            'filter.period_to' => ['nullable', 'date'],
            'filter.level' => ['nullable', 'string', 'max:50'],
            'filter.category' => ['nullable', 'string', 'max:100'],
            'filter.result' => ['nullable', 'string', 'max:255'],
            'filter.participation_type' => ['nullable', 'string', 'in:Prestasi,Pemasalan'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $data = $this->reports->achievementsReport($filters['filter'] ?? [], (int) ($filters['per_page'] ?? 15));

        return response()->json([
            'success' => true,
            'data' => $data['rows'],
            'meta' => array_merge($data['meta'], ['aggregates' => $data['aggregates']]),
            'errors' => null,
        ]);
    }

    /** R4 — laporan sertifikat. */
    public function certificates(Request $request): JsonResponse
    {
        $this->requireReportView($request);

        $filters = $request->validate([
            'filter.certificate_type' => ['nullable', 'string', 'max:50'],
            'filter.verification_status' => ['nullable', 'string', 'max:50'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $data = $this->reports->certificatesReport($filters['filter'] ?? [], (int) ($filters['per_page'] ?? 15));

        return response()->json([
            'success' => true,
            'data' => $data['rows'],
            'meta' => array_merge($data['meta'], ['aggregates' => $data['aggregates']]),
            'errors' => null,
        ]);
    }

    /** R5 — laporan UKT per event (delegasi ke UktService Tahap 08). */
    public function ukt(Request $request, UktEvent $event): JsonResponse
    {
        $this->requireReportView($request);

        return response()->json([
            'success' => true,
            'data' => $this->reports->uktReport($event),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** R6 — laporan pembayaran. */
    public function payments(Request $request): JsonResponse
    {
        $this->requireReportView($request);

        $filters = $request->validate([
            'filter.event_id' => ['nullable', 'integer', 'exists:ukt_events,id'],
            'filter.status' => ['nullable', 'string', 'max:50'],
            'filter.date_from' => ['nullable', 'date'],
            'filter.date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $data = $this->reports->paymentsReport($filters['filter'] ?? [], (int) ($filters['per_page'] ?? 15));

        return response()->json([
            'success' => true,
            'data' => $data['rows'],
            'meta' => array_merge($data['meta'], ['aggregates' => $data['aggregates']]),
            'errors' => null,
        ]);
    }

    /** Ringkasan Admin + antrean verifikasi (dashboard Admin Tahap 09). */
    public function overview(Request $request): JsonResponse
    {
        if (! $this->permissions->has($request->user(), 'admin.access')) {
            abort(403, 'Permission admin.access diperlukan.');
        }

        return response()->json([
            'success' => true,
            'data' => $this->reports->adminOverview(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** Antrean verifikasi terpadu. */
    public function queues(Request $request): JsonResponse
    {
        if (! $this->permissions->has($request->user(), 'admin.access')) {
            abort(403, 'Permission admin.access diperlukan.');
        }

        return response()->json([
            'success' => true,
            'data' => $this->reports->verificationQueues(),
            'meta' => null,
            'errors' => null,
        ]);
    }
}
