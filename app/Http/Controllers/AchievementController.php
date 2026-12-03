<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AchievementRequest;
use App\Models\Achievement;
use App\Services\AchievementService;
use App\Services\FileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman anggota — Prestasi (Tahap 07). */
class AchievementController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievements,
        private readonly FileService $files,
    ) {}

    public function index(Request $request): View
    {
        $request->validate([
            'participation_type' => ['nullable', 'string', 'in:'.implode(',', Achievement::PARTICIPATION_TYPES)],
            'review_status' => ['nullable', 'string', 'in:'.implode(',', Achievement::STATUSES)],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $achievements = $this->achievements->visibleAchievements($request->user(), [
            'q' => $request->query('q'),
            'participation_type' => $request->query('participation_type'),
            'review_status' => $request->query('review_status'),
        ], 15);

        return view('achievements.index', [
            'achievements' => $achievements,
            'filters' => $request->only(['q', 'participation_type', 'review_status']),
            'canSubmit' => Gate::allows('achievement.submit.own'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('achievement.submit.own');

        return view('achievements.create');
    }

    public function store(AchievementRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $file = $validated['file'] ?? null;
        unset($validated['file']);

        $achievement = $this->achievements->createAchievement($request->user(), $validated);

        if ($file !== null) {
            $asset = $this->files->store($file, $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'achievements');
            $this->achievements->attachAchievementFile($achievement, $asset, $request->user());
        }

        return redirect()->route('achievements.show', $achievement)
            ->with('status', 'Prestasi berhasil disimpan sebagai draft. Kirim untuk ditinjau bila sudah lengkap.');
    }

    public function show(Achievement $achievement): View
    {
        $this->authorize('viewAchievement', $achievement);

        return view('achievements.show', ['achievement' => $achievement]);
    }

    public function edit(Achievement $achievement): View
    {
        $this->authorize('manageOwnAchievement', $achievement);

        return view('achievements.edit', ['achievement' => $achievement]);
    }

    public function update(AchievementRequest $request, Achievement $achievement): RedirectResponse
    {
        $this->authorize('manageOwnAchievement', $achievement);

        $this->achievements->updateAchievement($achievement, $request->validated(), $request->user());

        return redirect()->route('achievements.show', $achievement)
            ->with('status', 'Prestasi berhasil diubah.');
    }

    public function submit(Request $request, Achievement $achievement): RedirectResponse
    {
        $this->authorize('manageOwnAchievement', $achievement);

        $this->achievements->submitAchievement($achievement, $request->user());

        return redirect()->route('achievements.show', $achievement)
            ->with('status', 'Prestasi berhasil dikirim untuk ditinjau Admin.');
    }

    public function attachFile(Request $request, Achievement $achievement): RedirectResponse
    {
        $this->authorize('manageOwnAchievement', $achievement);

        $request->validate([
            'file' => [
                'required', 'file',
                'max:'.FileService::MAX_DOCUMENT_KB,
                'mimes:'.implode(',', FileService::DOCUMENT_EXTENSIONS),
            ],
        ]);

        $asset = $this->files->store($request->file('file'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'achievements');
        $this->achievements->attachAchievementFile($achievement, $asset, $request->user());

        return redirect()->route('achievements.show', $achievement)
            ->with('status', 'Bukti berhasil dilampirkan. Foto bukti ditampilkan sebagai versi scan berwarna.');
    }

    public function rotateFile(Request $request, Achievement $achievement, \App\Models\AchievementFile $file): RedirectResponse
    {
        if ((int) $file->achievement_id !== (int) $achievement->id) {
            abort(404, 'File tidak ditemukan pada prestasi ini.');
        }

        $request->validate([
            'degrees' => ['required', 'integer', 'in:90,180,270'],
        ]);

        $this->achievements->rotateEvidence($file, $request->user(), (int) $request->input('degrees'));

        return redirect()->back(fallback: route('achievements.show', $achievement))
            ->with('status', 'Versi scan bukti berhasil diputar.');
    }
}
