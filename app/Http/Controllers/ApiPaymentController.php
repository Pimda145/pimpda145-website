<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRejectRequest;
use App\Http\Requests\PaymentSubmitRequest;
use App\Models\Payment;
use App\Models\UktEvent;
use App\Models\UktRegistration;
use App\Services\FileService;
use App\Services\UktService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal pembayaran manual UKT — Tahap 08 (API-CONTRACTS.md §8.3, U12–U15).
 * Unggah bukti TIDAK sama dengan verifikasi. Envelope { success, data,
 * meta, errors } (§3.1). Header `Idempotency-Key` wajib untuk U13 (§4.2).
 */
class ApiPaymentController extends Controller
{
    public function __construct(
        private readonly UktService $ukt,
        private readonly FileService $files,
    ) {}

    /** U12 — daftar pembayaran satu pendaftaran. */
    public function index(Request $request, UktEvent $event, UktRegistration $registration): JsonResponse
    {
        if ((int) $registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Pendaftaran bukan milik event ini.');
        }

        $page = $this->ukt->visiblePayments($registration, $request->user(), (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Payment $p): array => $this->summary($p))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** U13 — unggah bukti pembayaran (Idempotency-Key wajib). */
    public function store(PaymentSubmitRequest $request, UktEvent $event, UktRegistration $registration): JsonResponse
    {
        if ((int) $registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Pendaftaran bukan milik event ini.');
        }

        $idempotencyKey = $request->header('Idempotency-Key');

        if ($idempotencyKey === null || trim($idempotencyKey) === '') {
            abort(400, 'Header Idempotency-Key wajib diisi.');
        }

        $asset = $request->hasFile('proof')
            ? $this->files->store($request->file('proof'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'ukt-payments')
            : null;

        $payment = $this->ukt->submitPayment(
            $registration,
            $request->user(),
            $request->safe()->except('proof'),
            $asset,
            $idempotencyKey,
        );

        return response()->json([
            'success' => true,
            'data' => $this->summary($payment),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** U14 — verifikasi pembayaran (petugas memeriksa transaksi aktual). */
    public function verify(Request $request, Payment $payment): JsonResponse
    {
        $request->validate([
            'verified_transaction_reference' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = $this->ukt->verifyPayment($payment, $request->user(), $request->input('verified_transaction_reference'));

        return response()->json([
            'success' => true,
            'data' => $this->summary($payment),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U15 — tolak pembayaran (alasan wajib). */
    public function reject(PaymentRejectRequest $request, Payment $payment): JsonResponse
    {
        $payment = $this->ukt->rejectPayment($payment, $request->user(), $request->input('rejection_reason'));

        return response()->json([
            'success' => true,
            'data' => $this->summary($payment),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function summary(Payment $payment): array
    {
        $payment->loadMissing(['registration.member', 'reviewer']);

        return [
            'id' => $payment->id,
            'ukt_registration_id' => $payment->ukt_registration_id,
            'amount' => $payment->amount,
            'method' => $payment->method,
            'payer_name' => $payment->payer_name,
            'paid_at' => $payment->paid_at?->toDateString(),
            'transfer_reference' => $payment->transfer_reference,
            'proof_file_asset_id' => $payment->proof_file_asset_id,
            'proof_download_url' => $payment->proof_file_asset_id !== null
                ? route('api.files.download', ['asset' => $payment->proof_file_asset_id])
                : null,
            'payment_status' => $payment->payment_status,
            'reviewed_by' => $payment->reviewer?->nbdts,
            'reviewed_at' => $payment->reviewed_at?->toDateTimeString(),
            'rejection_reason' => $payment->rejection_reason,
            'verified_transaction_reference' => $payment->verified_transaction_reference,
            'submitted_at' => $payment->submitted_at?->toDateTimeString(),
        ];
    }
}
