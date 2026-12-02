<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman anggota — Kegiatan (Tahap 06). */
class ActivityController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
    ) {}

    public function index(Request $request): View
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:activity_categories,id'],
            'upcoming' => ['nullable', 'boolean'],
        ]);

        $activities = $this->content->publicActivities([
            'q' => $request->query('q'),
            'category_id' => $request->query('category_id') !== null ? (int) $request->query('category_id') : null,
            'upcoming' => (bool) $request->query('upcoming'),
        ], 15);

        $myMemberId = $request->user()->member()->first()?->id;
        $myRegistrations = $myMemberId !== null
            ? $activities->getCollection()->mapWithKeys(fn (Activity $activity) => [
                $activity->id => $activity->registrations()->where('member_id', $myMemberId)->where('status', 'registered')->exists(),
            ])->all()
            : [];

        return view('activities.index', [
            'activities' => $activities,
            'myRegistrations' => $myRegistrations,
            'categories' => \App\Models\ActivityCategory::query()->orderBy('name')->get(),
            'filters' => $request->only(['q', 'category_id', 'upcoming']),
        ]);
    }

    public function show(Activity $activity): View
    {
        $this->authorize('viewActivity', $activity);

        $member = auth()->user()->member()->first();
        $registration = $member !== null
            ? $activity->registrations()->where('member_id', $member->id)->first()
            : null;

        return view('activities.show', [
            'activity' => $activity,
            'registration' => $registration,
        ]);
    }

    public function register(Activity $activity): RedirectResponse
    {
        $this->authorize('viewActivity', $activity);

        $member = auth()->user()->member()->firstOrFail();
        $this->content->registerToActivity($activity, $member->id, auth()->user());

        return redirect()->route('activities.show', $activity)->with('status', 'Pendaftaran berhasil.');
    }

    public function cancel(Activity $activity): RedirectResponse
    {
        $member = auth()->user()->member()->firstOrFail();
        $registration = $activity->registrations()->where('member_id', $member->id)->firstOrFail();

        $this->content->cancelRegistration($registration, auth()->user());

        return redirect()->route('activities.show', $activity)->with('status', 'Pendaftaran dibatalkan.');
    }
}
