<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExamSessionRequest;
use App\Http\Requests\PaymentRejectRequest;
use App\Http\Requests\QuestionBankRequest;
use App\Http\Requests\QuestionRequest;
use App\Http\Requests\UktEventRequest;
use App\Http\Requests\UktResultApproveRequest;
use App\Http\Requests\UktResultReviewRequest;
use App\Models\Account;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Payment;
use App\Models\QuestionBank;
use App\Models\UktEvent;
use App\Models\UktRegistration;
use App\Models\UktResult;
use App\Services\UktService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Panel Admin — UKT (Tahap 08).
 * Kelola event, verifikasi pembayaran, sesi ujian, penugasan peran,
 * nilai praktik, review & pengesahan hasil. Semua tindakan sensitif
 * ditegakkan di UktService + policy; pemisahan tugas N-003 berlaku.
 */
class UktController extends Controller
{
    public function __construct(
        private readonly UktService $ukt,
    ) {}

    private function requirePermission(string $permissionKey): void
    {
        abort_unless(Gate::allows($permissionKey), 403);
    }

    /** Daftar event UKT + antrean Admin. */
    public function index(Request $request): View
    {
        $this->requirePermission('ukt.create');

        $events = $this->ukt->visibleEvents($request->user(), [
            'event_type' => $request->query('event_type'),
            'event_status' => $request->query('event_status'),
            'q' => $request->query('q'),
        ], 15);

        return view('admin.ukt.index', [
            'events' => $events,
            'queues' => $this->ukt->adminQueues(),
        ]);
    }

    public function create(): View
    {
        $this->requirePermission('ukt.create');

        return view('admin.ukt.create', [
            'branches' => \App\Models\Branch::query()->orderBy('name')->get(),
            'levels' => \App\Models\MemberLevel::query()->orderBy('ordinal')->get(),
        ]);
    }

    public function store(UktEventRequest $request): RedirectResponse
    {
        $event = $this->ukt->createEvent($request->user(), $request->safe()->all());

        return redirect()
            ->route('admin.ukt.show', $event)
            ->with('status', 'Event UKT dibuat sebagai draft.');
    }

    /** Detail event: peserta, pembayaran, sesi, hasil, penugasan. */
    public function show(UktEvent $event): View
    {
        $this->requirePermission('ukt.create');

        $event->loadMissing(['configuration', 'branch', 'assignments.account.member']);

        return view('admin.ukt.show', [
            'event' => $event,
            'registrations' => $this->ukt->visibleRegistrations($event, auth()->user(), [], 15),
            'pendingPayments' => Payment::query()
                ->with(['registration.member', 'proofFile'])
                ->whereIn('ukt_registration_id', UktRegistration::query()->where('ukt_event_id', $event->id)->pluck('id'))
                ->where('payment_status', Payment::STATUS_PENDING_VERIFICATION)
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'payments_page'),
            'sessions' => $this->ukt->visibleSessions($event, auth()->user(), 15),
            'results' => $this->ukt->visibleResults($event, auth()->user(), [], 15),
            'banks' => QuestionBank::query()->where('is_active', true)->orderBy('name')->get(),
            'levels' => \App\Models\MemberLevel::query()->orderBy('ordinal')->get(),
            'accounts' => Account::query()->with('member')->orderBy('nbdts')->limit(200)->get(),
        ]);
    }

    public function publish(UktEvent $event): RedirectResponse
    {
        $this->ukt->publishEvent($event, auth()->user());

        return redirect()->route('admin.ukt.show', $event)->with('status', 'Event dipublikasikan; pendaftaran dibuka.');
    }

    public function closeRegistration(UktEvent $event): RedirectResponse
    {
        $this->ukt->closeRegistration($event, auth()->user());

        return redirect()->route('admin.ukt.show', $event)->with('status', 'Pendaftaran ditutup.');
    }

    public function archive(Request $request, UktEvent $event): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']]);

        $this->ukt->archiveEvent($event, auth()->user(), $request->input('reason'));

        return redirect()->route('admin.ukt.index')->with('status', 'Event diarsipkan.');
    }

    /** Tunjuk peran fungsional (penguji/reviewer/pejabat) per event. */
    public function assign(Request $request, UktEvent $event): RedirectResponse
    {
        $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'role' => ['required', 'string', 'in:examiner,reviewer,approver'],
        ]);

        $account = Account::query()->findOrFail((int) $request->input('account_id'));
        $this->ukt->assignRole($event, $account, (string) $request->input('role'), $request->user());

        return redirect()->route('admin.ukt.show', $event)->with('status', 'Penugasan peran disimpan.');
    }

    /** Verifikasi pembayaran (petugas memeriksa transaksi aktual). */
    public function verifyPayment(Request $request, UktEvent $event, Payment $payment): RedirectResponse
    {
        $request->validate(['verified_transaction_reference' => ['nullable', 'string', 'max:255']]);

        $this->ukt->verifyPayment($payment, $request->user(), $request->input('verified_transaction_reference'));

        return redirect()->route('admin.ukt.show', $event)->with('status', 'Pembayaran terverifikasi; pendaftaran peserta dikonfirmasi.');
    }

    /** Tolak pembayaran (alasan wajib). */
    public function rejectPayment(PaymentRejectRequest $request, UktEvent $event, Payment $payment): RedirectResponse
    {
        $this->ukt->rejectPayment($payment, $request->user(), $request->input('rejection_reason'));

        return redirect()->route('admin.ukt.show', $event)->with('status', 'Pembayaran ditolak dengan alasan.');
    }

    /** Buat sesi ujian teori. */
    public function storeSession(ExamSessionRequest $request, UktEvent $event): RedirectResponse
    {
        $this->ukt->createSession($event, $request->user(), $request->safe()->all());

        return redirect()->route('admin.ukt.show', $event)->with('status', 'Sesi ujian dibuat.');
    }

    /** Susun hasil UKT dari nilai teori + praktik. */
    public function compileResult(UktEvent $event, UktRegistration $registration): RedirectResponse
    {
        if ((int) $registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Pendaftaran bukan milik event ini.');
        }

        $this->ukt->compileResult($registration, auth()->user());

        return redirect()->route('admin.ukt.show', $event)->with('status', 'Hasil UKT disusun dari nilai teori dan praktik.');
    }

    /** Review penanggung jawab. */
    public function reviewResult(UktResultReviewRequest $request, UktEvent $event, UktResult $result): RedirectResponse
    {
        if ((int) $result->registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Hasil bukan milik event ini.');
        }

        $this->ukt->reviewResult($result, $request->user(), $request->input('decision'), $request->input('note'));

        return redirect()->route('admin.ukt.show', $event)->with('status', 'Review hasil disimpan.');
    }

    /** Pengesahan pejabat berwenang. */
    public function approveResult(UktResultApproveRequest $request, UktEvent $event, UktResult $result): RedirectResponse
    {
        if ((int) $result->registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Hasil bukan milik event ini.');
        }

        $this->ukt->approveResult(
            $result,
            $request->user(),
            $request->input('decision'),
            $request->input('note'),
            $request->input('target_level_id') !== null ? (int) $request->input('target_level_id') : null,
        );

        return redirect()->route('admin.ukt.show', $event)->with('status', 'Keputusan pengesahan disimpan.');
    }

    /** Nilai esai manual (form Admin). */
    public function scoreEssays(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        $request->validate([
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'scores.*.score' => ['required', 'numeric', 'min:0'],
        ]);

        $this->ukt->scoreEssays($attempt, $request->user(), $request->input('scores'));

        return redirect()->back()->with('status', 'Nilai esai disimpan.');
    }

    /** Daftar bank soal. */
    public function banks(): View
    {
        $this->requirePermission('ukt.create');

        return view('admin.ukt.banks', [
            'banks' => QuestionBank::query()->withCount('questions')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function storeBank(QuestionBankRequest $request): RedirectResponse
    {
        $bank = $this->ukt->createBank($request->user(), $request->safe()->all());

        return redirect()->route('admin.ukt.banks.show', $bank)->with('status', 'Bank soal dibuat.');
    }

    /** Detail bank soal + form tambah soal. */
    public function showBank(QuestionBank $bank): View
    {
        $this->requirePermission('ukt.create');

        return view('admin.ukt.bank', [
            'bank' => $bank,
            'questions' => $bank->questions()->with('options')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function storeQuestion(QuestionRequest $request, QuestionBank $bank): RedirectResponse
    {
        $this->ukt->createQuestion($bank, $request->user(), $request->safe()->all());

        return redirect()->route('admin.ukt.banks.show', $bank)->with('status', 'Soal ditambahkan (versi 1).');
    }

    /** Catat nilai praktik (form Admin; penguji harus ditunjuk per event). */
    public function storePractical(Request $request, UktEvent $event): RedirectResponse
    {
        // Buang baris kategori kosong dari form web sebelum validasi.
        $scores = collect($request->input('scores', []))
            ->filter(fn ($row): bool => is_array($row) && trim((string) ($row['category'] ?? '')) !== '')
            ->values()
            ->all();
        $request->merge(['scores' => $scores]);

        $request->validate([
            'registration_id' => ['required', 'integer', 'exists:ukt_registrations,id'],
            'rubric_version' => ['nullable', 'string', 'max:100'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.category' => ['required', 'string', 'max:100'],
            'scores.*.score' => ['required', 'numeric', 'min:0'],
            'assessment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $registration = UktRegistration::query()->findOrFail((int) $request->input('registration_id'));

        $this->ukt->recordPractical($event, $registration, $request->user(), $request->safe()->except('registration_id'));

        return redirect()->route('admin.ukt.show', $event)->with('status', 'Nilai praktik dicatat.');
    }
}
