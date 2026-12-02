<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UktEventRequest;
use App\Models\Account;
use App\Models\UktEvent;
use App\Models\UktEventAssignment;
use App\Services\PermissionService;
use App\Services\UktService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal event UKT — Tahap 08 (API-CONTRACTS.md §8.1, U1–U7).
 * Envelope { success, data, meta, errors } (§3.1).
 * Delegasi pembuatan/publikasi UKT Cabang ke Kader/Pendekar menunggu
 * U-005 — rilis awal hanya Admin (`ukt.create`/`ukt.publish`).
 */
class ApiUktEventController extends Controller
{
    public function __construct(
        private readonly UktService $ukt,
        private readonly PermissionService $permissions,
    ) {}

    /** U1 — daftar event (anggota: hanya yang terbit). */
    public function index(Request $request): JsonResponse
    {
        $filters = array_merge($request->query('filter', []), [
            'event_type' => $request->query('event_type'),
            'event_status' => $request->query('event_status'),
            'q' => $request->query('q'),
        ]);

        $page = $this->ukt->visibleEvents($request->user(), $filters, (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (UktEvent $e): array => $this->summary($e))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** U2 — buat event (draft). */
    public function store(UktEventRequest $request): JsonResponse
    {
        $event = $this->ukt->createEvent($request->user(), $request->safe()->all());

        return response()->json([
            'success' => true,
            'data' => $this->detail($event),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** U3 — detail event. */
    public function show(UktEvent $event): JsonResponse
    {
        $this->authorize('viewEvent', $event);

        return response()->json([
            'success' => true,
            'data' => $this->detail($event),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U4 — ubah event; perubahan setelah dipublikasikan wajib beralasan. */
    public function update(UktEventRequest $request, UktEvent $event): JsonResponse
    {
        $data = $request->safe()->except('reason');
        $event = $this->ukt->updateEvent($event, $request->user(), $data, $request->input('reason'));

        return response()->json([
            'success' => true,
            'data' => $this->detail($event),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U5 — terbitkan event (draft → published). */
    public function publish(UktEvent $event): JsonResponse
    {
        $event = $this->ukt->publishEvent($event, request()->user());

        return response()->json([
            'success' => true,
            'data' => $this->detail($event),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U6 — tutup pendaftaran. */
    public function closeRegistration(UktEvent $event): JsonResponse
    {
        $event = $this->ukt->closeRegistration($event, request()->user());

        return response()->json([
            'success' => true,
            'data' => $this->detail($event),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** U7 — arsipkan event (alasan wajib). */
    public function archive(Request $request, UktEvent $event): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']]);

        $event = $this->ukt->archiveEvent($event, $request->user(), $request->input('reason'));

        return response()->json([
            'success' => true,
            'data' => $this->detail($event),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** Daftar penugasan peran fungsional per event. */
    public function assignments(UktEvent $event): JsonResponse
    {
        if (! $this->permissions->has(request()->user(), 'ukt.create')) {
            abort(403, 'Hanya pengelola UKT yang dapat melihat penugasan peran.');
        }

        $list = $event->assignments()->with(['account.member', 'assignedBy'])->get();

        return response()->json([
            'success' => true,
            'data' => $list->map(fn (UktEventAssignment $a): array => [
                'id' => $a->id,
                'account_id' => $a->account_id,
                'nbdts' => $a->account->nbdts,
                'name' => $a->account->member?->full_name,
                'role' => $a->role,
                'assigned_at' => $a->assigned_at?->toDateTimeString(),
            ])->all(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** Tunjuk akun sebagai penguji/reviewer/pejabat untuk event ini. */
    public function assign(Request $request, UktEvent $event): JsonResponse
    {
        $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'role' => ['required', 'string', 'in:'.implode(',', UktEventAssignment::ROLES)],
        ]);

        $account = Account::query()->findOrFail((int) $request->input('account_id'));
        $assignment = $this->ukt->assignRole($event, $account, (string) $request->input('role'), $request->user());

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $assignment->id,
                'account_id' => $assignment->account_id,
                'role' => $assignment->role,
            ],
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** Cabut penugasan peran. */
    public function unassign(Request $request, UktEvent $event, Account $account): JsonResponse
    {
        $request->validate([
            'role' => ['required', 'string', 'in:'.implode(',', UktEventAssignment::ROLES)],
        ]);

        $this->ukt->removeAssignment($event, $account, (string) $request->input('role'), $request->user());

        return response()->json([
            'success' => true,
            'data' => ['removed' => true],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** R5 — laporan UKT per event (minimal; laporan penuh Tahap 09). */
    public function report(UktEvent $event): JsonResponse
    {
        if (! $this->permissions->has(request()->user(), 'report.view')) {
            abort(403, 'Permission report.view diperlukan.');
        }

        return response()->json([
            'success' => true,
            'data' => $this->ukt->eventReport($event),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function summary(UktEvent $event): array
    {
        return [
            'id' => $event->id,
            'event_code' => $event->event_code,
            'event_type' => $event->event_type,
            'title' => $event->title,
            'branch_id' => $event->branch_id,
            'location' => $event->location,
            'starts_at' => $event->starts_at?->toDateTimeString(),
            'ends_at' => $event->ends_at?->toDateTimeString(),
            'registration_open_at' => $event->registration_open_at?->toDateTimeString(),
            'registration_close_at' => $event->registration_close_at?->toDateTimeString(),
            'fee' => $event->fee,
            'quota' => $event->quota,
            'event_status' => $event->event_status,
            'registration_open' => $event->registrationOpen(),
            'published_at' => $event->published_at?->toDateTimeString(),
        ];
    }

    private function detail(UktEvent $event): array
    {
        $event->loadMissing(['configuration', 'branch']);

        $data = $this->summary($event);
        $data['organizer_ref'] = $event->organizer_ref;
        $data['description'] = $event->description;
        $data['requirements'] = $event->requirements;
        $data['eligibility_config'] = $event->eligibility_config;
        $data['scoring_config'] = $event->scoring_config;
        $data['configuration'] = $event->configuration ? [
            'theory_weight' => $event->configuration->theory_weight,
            'practical_weight' => $event->configuration->practical_weight,
            'passing_threshold' => $event->configuration->passing_threshold,
            'remedial_policy' => $event->configuration->remedial_policy,
            'max_attempts' => $event->configuration->max_attempts,
            'theory_duration_minutes' => $event->configuration->theory_duration_minutes,
            'theory_question_count' => $event->configuration->theory_question_count,
            'question_order' => $event->configuration->question_order,
            'rubric_config' => $event->configuration->rubric_config,
            'waitlist_enabled' => $event->configuration->waitlist_enabled,
        ] : null;
        $data['branch_name'] = $event->branch?->name;

        return $data;
    }
}
