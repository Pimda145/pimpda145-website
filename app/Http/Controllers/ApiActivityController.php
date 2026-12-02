<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ActivityRequest;
use App\Models\Activity;
use App\Models\ActivityAttendance;
use App\Models\ActivityCategory;
use App\Models\ActivityRegistration;
use App\Models\AttendanceRecord;
use App\Models\Member;
use App\Services\ContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal kegiatan — Tahap 06 (API-CONTRACTS.md §7.6, C13–C21).
 * Envelope { success, data, meta, errors } (§3.1).
 */
class ApiActivityController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
    ) {}

    /** C13 — daftar kegiatan (pengelola: semua; anggota: terbit saja). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:activity_categories,id'],
            'status' => ['nullable', 'string', 'in:'.implode(',', Activity::STATUSES)],
            'upcoming' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $isManager = $request->user()->can('activity.manage');

        if ($isManager) {
            $query = Activity::query()->with('category');

            if ($request->query('status') !== null) {
                $query->where('status', $request->query('status'));
            }

            if ($request->query('q') !== null) {
                $query->where('title', 'like', '%'.$request->query('q').'%');
            }

            if ($request->query('category_id') !== null) {
                $query->where('category_id', $request->query('category_id'));
            }

            $page = $query->orderByDesc('starts_at')->paginate((int) ($request->query('per_page') ?? 15));
        } else {
            $page = $this->content->publicActivities([
                'q' => $request->query('q'),
                'category_id' => $request->query('category_id') !== null ? (int) $request->query('category_id') : null,
                'upcoming' => (bool) $request->query('upcoming'),
            ], (int) ($request->query('per_page') ?? 15));
        }

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Activity $activity): array => $this->activitySummary($activity))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** C14 — detail kegiatan. */
    public function show(Activity $activity): JsonResponse
    {
        $this->authorize('viewActivity', $activity);

        return response()->json([
            'success' => true,
            'data' => $this->activityDetail($activity),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C15 — buat kegiatan (draft). */
    public function store(ActivityRequest $request): JsonResponse
    {
        $activity = $this->content->createActivity($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->activitySummary($activity),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** C16 — ubah kegiatan. */
    public function update(ActivityRequest $request, Activity $activity): JsonResponse
    {
        $activity = $this->content->updateActivity($activity, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->activitySummary($activity),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C17 — terbitkan kegiatan. */
    public function publish(Request $request, Activity $activity): JsonResponse
    {
        $this->authorize('manageActivity', $activity);

        $activity = $this->content->publishActivity($activity, $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->activitySummary($activity),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C18 — arsip kegiatan. */
    public function archive(Request $request, Activity $activity): JsonResponse
    {
        $this->authorize('manageActivity', $activity);
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $activity = $this->content->archiveActivity($activity, $request->user(), $request->input('reason'));

        return response()->json([
            'success' => true,
            'data' => $this->activitySummary($activity),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C19 — daftar ke kegiatan (diri sendiri, atau pengelola untuk anggota lain). */
    public function register(Request $request, Activity $activity): JsonResponse
    {
        $request->validate([
            'member_id' => ['nullable', 'integer', 'exists:members,id'],
        ]);

        $memberId = $request->input('member_id');

        if ($memberId !== null) {
            $this->authorize('manageActivity', $activity);
        } else {
            $memberId = $request->user()->member()->firstOrFail()->id;
        }

        $registration = $this->content->registerToActivity($activity, (int) $memberId, $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->registrationSummary($registration),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** C20 — batalkan pendaftaran (diri sendiri / pengelola). */
    public function cancelRegistration(Request $request, Activity $activity, ActivityRegistration $registration): JsonResponse
    {
        $ownMemberId = $request->user()->member()->first()?->id;

        if ((int) $registration->member_id !== (int) $ownMemberId) {
            $this->authorize('manageActivity', $activity);
        }

        $registration = $this->content->cancelRegistration($registration, $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->registrationSummary($registration),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** C21 — catat kehadiran peserta kegiatan (pengelola). */
    public function recordAttendance(Request $request, Activity $activity): JsonResponse
    {
        $this->authorize('manageActivity', $activity);

        $request->validate([
            'records' => ['required', 'array', 'min:1', 'max:200'],
            'records.*.member_id' => ['required', 'integer', 'exists:members,id'],
            'records.*.attendance_status' => ['required', 'string', 'in:'.implode(',', AttendanceRecord::STATUSES)],
        ]);

        $saved = $this->content->recordActivityAttendance($activity, $request->input('records'), $request->user());

        return response()->json([
            'success' => true,
            'data' => $saved->map(fn (ActivityAttendance $attendance): array => [
                'id' => $attendance->id,
                'activity_id' => $attendance->activity_id,
                'member_id' => $attendance->member_id,
                'attendance_status' => $attendance->attendance_status,
                'recorded_at' => $attendance->recorded_at?->toDateTimeString(),
            ])->all(),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** Daftar pendaftar kegiatan (pengelola; tanpa data pribadi berlebih). */
    public function registrations(Request $request, Activity $activity): JsonResponse
    {
        $this->authorize('manageActivity', $activity);

        $page = $activity->registrations()
            ->with(['member.level', 'member.account'])
            ->orderByDesc('registered_at')
            ->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (ActivityRegistration $registration): array => $this->registrationSummary($registration))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** Kategori kegiatan: daftar. */
    public function categories(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ActivityCategory::query()->orderBy('name')->get()->map(fn (ActivityCategory $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ])->all(),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** Kategori kegiatan: buat (pengelola). */
    public function storeCategory(Request $request): JsonResponse
    {
        $this->authorize('manageActivity', $activity);
        $request->validate(['name' => ['required', 'string', 'max:255']]);

        $category = $this->content->createActivityCategory($request->input('name'));

        return response()->json([
            'success' => true,
            'data' => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug],
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    private function activitySummary(Activity $activity): array
    {
        return [
            'id' => $activity->id,
            'category_id' => $activity->category_id,
            'category_name' => $activity->category?->name,
            'title' => $activity->title,
            'slug' => $activity->slug,
            'organizer' => $activity->organizer,
            'starts_at' => $activity->starts_at?->toDateTimeString(),
            'ends_at' => $activity->ends_at?->toDateTimeString(),
            'location' => $activity->location,
            'status' => $activity->status,
            'registration_enabled' => $activity->registration_enabled,
            'quota' => $activity->quota,
            'registered_count' => $activity->registeredCount(),
            'registration_open' => $activity->registrationOpenNow(),
        ];
    }

    private function activityDetail(Activity $activity): array
    {
        $data = $this->activitySummary($activity);
        $data['description'] = $activity->description;
        $data['target_audience'] = $activity->target_audience;
        $data['requirements'] = $activity->requirements;
        $data['contact_info'] = $activity->contact_info;
        $data['registration_open_at'] = $activity->registration_open_at?->toDateTimeString();
        $data['registration_close_at'] = $activity->registration_close_at?->toDateTimeString();

        return $data;
    }

    private function registrationSummary(ActivityRegistration $registration): array
    {
        $member = $registration->member;

        return [
            'id' => $registration->id,
            'activity_id' => $registration->activity_id,
            'member_id' => $registration->member_id,
            'member_name' => $member?->full_name,
            'nbdts' => $member?->account?->nbdts,
            'status' => $registration->status,
            'registered_at' => $registration->registered_at?->toDateTimeString(),
            'cancelled_at' => $registration->cancelled_at?->toDateTimeString(),
        ];
    }
}
