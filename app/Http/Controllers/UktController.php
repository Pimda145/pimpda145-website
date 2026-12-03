<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PaymentSubmitRequest;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\UktEvent;
use App\Models\UktRegistration;
use App\Services\FileService;
use App\Services\UktService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Portal anggota — UKT (Tahap 08).
 * Alur: lihat event terbit → daftar → unggah bukti pembayaran →
 * ikut ujian teori online → lihat hasil setelah diterbitkan.
 * Semua otorisasi ditegakkan di UktService/policy, bukan hanya di UI.
 */
class UktController extends Controller
{
    public function __construct(
        private readonly UktService $ukt,
        private readonly FileService $files,
    ) {}

    /** Daftar event UKT terbit + pendaftaran saya. */
    public function index(Request $request): View
    {
        $events = $this->ukt->visibleEvents($request->user(), [
            'event_type' => $request->query('event_type'),
            'q' => $request->query('q'),
        ], 15);

        $member = $request->user()->member()->firstOrFail();
        $summary = $this->ukt->memberSummary($member);

        return view('ukt.index', [
            'events' => $events,
            'registrations' => $summary['registrations'],
            'pendingPayments' => $summary['pending_payments'],
            'latestResult' => $summary['latest_result'],
        ]);
    }

    /** Detail event + pendaftaran & pembayaran saya. */
    public function show(UktEvent $event): View
    {
        $this->authorize('viewEvent', $event);

        $account = auth()->user();
        $member = $account->member()->firstOrFail();

        $registration = UktRegistration::query()
            ->with(['payments', 'result'])
            ->where('ukt_event_id', $event->id)
            ->where('member_id', $member->id)
            ->first();

        $eligibility = $this->ukt->checkEligibility($event, $member);
        $sessions = [];

        if ($registration !== null && $registration->registration_status === UktRegistration::STATUS_CONFIRMED) {
            $sessions = $this->ukt->visibleSessions($event, $account, 15)->items();
        }

        return view('ukt.show', [
            'event' => $event,
            'registration' => $registration,
            'eligibility' => $eligibility,
            'sessions' => $sessions,
        ]);
    }

    /** Daftar ke event (diri sendiri). */
    public function register(UktEvent $event): RedirectResponse
    {
        $registration = $this->ukt->register(auth()->user(), $event);

        return redirect()
            ->route('ukt.show', $event)
            ->with('status', 'Pendaftaran berhasil. Nomor peserta: '.$registration->participant_number.'. Silakan unggah bukti pembayaran.');
    }

    /** Batalkan pendaftaran. */
    public function cancel(Request $request, UktEvent $event, UktRegistration $registration): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']]);

        $this->ukt->cancelRegistration($registration, $request->user(), $request->input('reason'));

        return redirect()
            ->route('ukt.show', $event)
            ->with('status', 'Pendaftaran dibatalkan.');
    }

    /** Unggah bukti pembayaran manual. */
    public function pay(PaymentSubmitRequest $request, UktEvent $event, UktRegistration $registration): RedirectResponse
    {
        if ((int) $registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Pendaftaran bukan milik event ini.');
        }

        $asset = $request->hasFile('proof')
            ? $this->files->store($request->file('proof'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'ukt-payments')
            : null;

        $this->ukt->submitPayment(
            $registration,
            $request->user(),
            $request->safe()->except('proof'),
            $asset,
            (string) Str::uuid(),
        );

        return redirect()
            ->route('ukt.show', $event)
            ->with('status', 'Bukti pembayaran dikirim dan menunggu verifikasi petugas. Unggah bukti bukan berarti lunas.');
    }

    /**
     * Halaman ujian teori online (mulai/resume attempt).
     *
     * Penolakan aturan bisnis dari startAttempt() (sesi belum dibuka,
     * di luar jadwal, bank soal kosong, batas percobaan habis) adalah
     * kejadian yang diharapkan — tampilkan sebagai pesan ramah di halaman
     * event, bukan halaman exception. API tetap memakai abort() apa adanya.
     */
    public function exam(ExamSession $session): RedirectResponse|View
    {
        try {
            $attempt = $this->ukt->startAttempt($session, auth()->user());
        } catch (HttpException $e) {
            return redirect()
                ->route('ukt.show', $session->ukt_event_id)
                ->withErrors(['exam' => $e->getMessage()]);
        }

        return view('ukt.exam', [
            'session' => $session,
            'event' => $session->event,
            'attempt' => $attempt,
            'questions' => $this->ukt->publicSnapshot($attempt),
            'answers' => $attempt->answers()->get()->keyBy('question_id'),
        ]);
    }

    /** Simpan jawaban (autosave manual dari form web). */
    public function saveAnswers(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.selected_option_id' => ['nullable', 'integer'],
            'answers.*.answer_text' => ['nullable', 'string', 'max:10000'],
        ]);

        $answers = [];

        foreach ($request->input('answers') as $questionId => $answer) {
            $answers[] = array_merge(['question_id' => (int) $questionId], $answer);
        }

        try {
            $this->ukt->saveAnswers($attempt, $request->user(), $answers);
        } catch (HttpException $e) {
            // Mis. attempt sudah diserahkan/ditutup atau waktu habis:
            // kembali ke halaman ujian (yang meneruskan ke halaman event
            // dengan pesan ramah bila attempt sudah tidak dapat dilanjutkan).
            return redirect()
                ->route('ukt.exam', $attempt->session)
                ->withErrors(['exam' => $e->getMessage()]);
        }

        return redirect()
            ->route('ukt.exam', $attempt->session)
            ->with('status', 'Jawaban tersimpan.');
    }

    /** Submit attempt (idempotency key disimpan di sesi web). */
    public function submitExam(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        $key = $request->session()->get('exam_submit_key_'.$attempt->id);

        if ($key === null) {
            $key = (string) Str::uuid();
            $request->session()->put('exam_submit_key_'.$attempt->id, $key);
        }

        try {
            $this->ukt->submitAttempt($attempt, $request->user(), $key);
        } catch (HttpException $e) {
            // Mis. kirim ganda setelah attempt diserahkan atau waktu habis:
            // tampilkan sebagai pesan ramah di halaman event, bukan 409.
            return redirect()
                ->route('ukt.show', $attempt->session->ukt_event_id)
                ->withErrors(['exam' => $e->getMessage()]);
        }

        return redirect()
            ->route('ukt.show', $attempt->session->ukt_event_id)
            ->with('status', 'Ujian teori diserahkan. Soal objektif dinilai otomatis; esai menunggu penilaian manual.');
    }

    /** Hasil UKT saya untuk satu event (hanya setelah diterbitkan). */
    public function result(UktEvent $event): View
    {
        $member = auth()->user()->member()->firstOrFail();

        $result = \App\Models\UktResult::query()
            ->with(['targetLevel'])
            ->where('member_id', $member->id)
            ->whereHas('registration', fn ($q) => $q->where('ukt_event_id', $event->id))
            ->firstOrFail();

        Gate::authorize('viewResult', $result);

        return view('ukt.result', [
            'event' => $event,
            'result' => $result,
        ]);
    }
}
