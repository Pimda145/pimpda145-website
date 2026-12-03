<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UktEvent;
use App\Services\PermissionService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman web laporan Admin (Tahap 09, R1–R6).
 * Semua halaman memeriksa permission di backend; ekspor web memakai
 * builder yang sama dengan laporan layar dan API (filter identik).
 */
class ReportController extends Controller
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

    public function index(Request $request): View
    {
        $this->requireReportView($request);

        return view('admin.reports.index', [
            'overview' => $this->reports->adminOverview(),
        ]);
    }

    public function members(Request $request): View
    {
        $this->requireReportView($request);

        $filters = $request->only(['level_id', 'branch_id', 'status', 'date_from', 'date_to']);
        $data = $this->reports->membersReport($filters, 15);

        return view('admin.reports.members', [
            'rows' => $data['rows'],
            'aggregates' => $data['aggregates'],
            'meta' => $data['meta'],
            'filters' => $filters,
        ]);
    }

    public function branches(Request $request): View
    {
        $this->requireReportView($request);

        $filters = $request->only(['branch_id', 'date_from', 'date_to']);
        $data = $this->reports->branchesReport($filters, 15, $request->user());

        return view('admin.reports.branches', [
            'rows' => $data['rows'],
            'aggregates' => $data['aggregates'],
            'meta' => $data['meta'],
            'filters' => $filters,
            'attendance' => $this->reports->attendanceSummary(),
        ]);
    }

    public function achievements(Request $request): View
    {
        $this->requireReportView($request);

        $filters = $request->only(['period_from', 'period_to', 'level', 'category', 'result', 'participation_type']);
        $data = $this->reports->achievementsReport($filters, 15);

        return view('admin.reports.achievements', [
            'rows' => $data['rows'],
            'aggregates' => $data['aggregates'],
            'meta' => $data['meta'],
            'filters' => $filters,
        ]);
    }

    public function certificates(Request $request): View
    {
        $this->requireReportView($request);

        $filters = $request->only(['certificate_type', 'verification_status']);
        $data = $this->reports->certificatesReport($filters, 15);

        return view('admin.reports.certificates', [
            'rows' => $data['rows'],
            'aggregates' => $data['aggregates'],
            'meta' => $data['meta'],
            'filters' => $filters,
        ]);
    }

    public function payments(Request $request): View
    {
        $this->requireReportView($request);

        $filters = $request->only(['event_id', 'status', 'date_from', 'date_to']);
        $data = $this->reports->paymentsReport($filters, 15);

        return view('admin.reports.payments', [
            'rows' => $data['rows'],
            'aggregates' => $data['aggregates'],
            'meta' => $data['meta'],
            'filters' => $filters,
        ]);
    }

    public function ukt(Request $request, UktEvent $event): View
    {
        $this->requireReportView($request);

        return view('admin.reports.ukt', [
            'event' => $event,
            'report' => $this->reports->uktReport($event),
        ]);
    }

    /** Ekspor CSV lewat web — filter sama dengan tampilan layar. */
    public function export(Request $request, string $type): StreamedResponse
    {
        if (! $this->permissions->has($request->user(), 'report.export')) {
            abort(403, 'Permission report.export diperlukan.');
        }

        if (! in_array($type, ReportService::EXPORTABLE_TYPES, true)) {
            abort(404, 'Jenis laporan tidak dikenal.');
        }

        $includeSensitive = $this->permissions->has($request->user(), 'report.export.sensitive');
        $result = $this->reports->exportCsv($type, $request->query(), $includeSensitive, $request->user());

        return response()->streamDownload(
            fn () => print $result['content'],
            $result['filename'],
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
