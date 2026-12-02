<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\UktEvent;
use App\Models\UktRegistration;
use App\Services\UktService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal pendaftaran UKT — Tahap 08 (API-CONTRACTS.md §8.2, U8–U11).
 * Envelope { success, data, meta, errors } (§3.1).
 */
class ApiUktRegistrationController extends Controller
{
    public function __construct(
        private readonly UktService $ukt,
    ) {}

    /** U8 — daftar peserta event. */
    public function index(Request $request, UktEvent $event): JsonResponse
    {
        $page = $this->ukt->visibleRegistrations($event, $request->user(), [
            'registration_status' => $request->query('registration_status') ?? $request->query('filter.registration_status'),
        ], (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (UktRegistration $r): array => $this->summary($r))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** U9 — daftar diri sendiri (cegah ganda + validasi eligibility backend). */
    public function store(Request $request, UktEvent $event): JsonResponse
    {
        $registration = $this->ukt->register($request->user(), $event);

        return response()->json([
            'success' => true,
            'data' => $this->summary($registration),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** U10 — detail pendaftaran. */
    public function show(UktEvent $event, UktRegistration $registration): JsonResponse
    {
        $this->authorize('viewRegistration', $registration);

        if ((int) $registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Pendaftaran bukan milik event ini.');
        }

        $registration->loadMissing(['payments', 'result']);

        $data = $this->summary($registration);
        $data['eligibility_snapshot'] = $registration->eligibility_snapshot;
        $data['payments'] = $registration->payments->map(fn ($p): array => [
            'id' => $p->id,
            'amount' => $p->amount,
            'method' => $p->method,
            'payment_status' => $p->payment_status,
            'submitted_at' => $p->submitted_at?->toDateTimeString(),
            'reviewed_at' => $p->reviewed_at?->toDateTimeString(),
            'rejection_reason' => $p->rejection_reason,
        ])->all();
        $data['result'] = $registration->result ? [
            'id' => $registration->result->id,
            'theory_score' => $registration->result->theory_score,
            'practical_score' => $registration->result->practical_score,
            'final_score' => $registration->result->final_score,
            'result_status' => $registration->result->result_status,
            'approval_status' => $registration->result->approval_status,
        ] : null;

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U11 — batalkan pendaftaran (alasan wajib; tidak bila sudah ujian/selesai). */
    public function cancel(Request $request, UktEvent $event, UktRegistration $registration): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']]);

        if ((int) $registration->ukt_event_id !== (int) $event->id) {
            abort(404, 'Pendaftaran bukan milik event ini.');
        }

        $registration = $this->ukt->cancelRegistration($registration, $request->user(), $request->input('reason'));

        return response()->json([
            'success' => true,
            'data' => $this->summary($registration),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function summary(UktRegistration $registration): array
    {
        $registration->loadMissing(['member.account', 'event']);

        return [
            'id' => $registration->id,
            'ukt_event_id' => $registration->ukt_event_id,
            'event_code' => $registration->event->event_code,
            'event_title' => $registration->event->title,
            'member_id' => $registration->member_id,
            'member_name' => $registration->member->full_name,
            'member_nbdts' => $registration->member->account->nbdts,
            'registration_status' => $registration->registration_status,
            'fee_snapshot' => $registration->fee_snapshot,
            'participant_number' => $registration->participant_number,
            'registered_at' => $registration->registered_at?->toDateTimeString(),
        ];
    }
}
