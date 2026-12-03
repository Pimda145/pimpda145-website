<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Branch;
use App\Models\Certificate;
use App\Models\Journal;
use App\Models\Payment;
use App\Models\UktResult;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman web antrean verifikasi terpadu (Tahap 09, poin 2):
 * prestasi, sertifikat, jurnal, pembayaran, hasil UKT, dan cabang
 * nonaktif yang perlu ditinjau Admin.
 */
class QueueController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.queues.index', [
            'queues' => $this->reports->verificationQueues(),
            'achievements' => Achievement::query()->with('member.account')
                ->where('review_status', Achievement::STATUS_PENDING_REVIEW)
                ->orderBy('submitted_at')->limit(10)->get(),
            'certificates' => Certificate::query()->with('member.account')
                ->where('verification_status', Certificate::STATUS_PENDING_VERIFICATION)
                ->orderByDesc('id')->limit(10)->get(),
            'journals' => Journal::query()
                ->where('review_status', Journal::STATUS_SUBMITTED)
                ->orderByDesc('id')->limit(10)->get(),
            'payments' => Payment::query()->with('registration.member.account', 'registration.event')
                ->where('payment_status', Payment::STATUS_PENDING_VERIFICATION)
                ->orderBy('submitted_at')->limit(10)->get(),
            'uktResults' => UktResult::query()->with('registration.member.account', 'registration.event')
                ->whereIn('result_status', [UktResult::RESULT_IN_REVIEW, UktResult::RESULT_READY_FOR_APPROVAL])
                ->orderByDesc('id')->limit(10)->get(),
            'inactiveBranches' => Branch::query()
                ->where('status', '!=', Branch::STATUS_ACTIVE)
                ->orderBy('name')->limit(10)->get(),
        ]);
    }
}
