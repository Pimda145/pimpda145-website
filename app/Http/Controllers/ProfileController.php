<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UploadProfilePhotoRequest;
use App\Services\MemberService;
use App\Services\ProfilePhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Profil anggota sendiri (M-12, SITEMAP §3, USER-FLOWS F-05a).
 * Hanya field mandiri yang bisa diubah; NBDTS, tingkatan resmi, status,
 * dan data identitas terkunci ditegakkan di UpdateProfileRequest (backend),
 * bukan hanya disembunyikan di UI.
 */
class ProfileController extends Controller
{
    public function __construct(
        private readonly MemberService $members,
        private readonly ProfilePhotoService $photos,
    ) {}

    public function show(): View
    {
        $member = auth()->user()->member()->with(['account', 'level'])->firstOrFail();

        return view('profile.show', [
            'member' => $member,
            'rankHistories' => $member->rankHistories()
                ->with(['fromLevel', 'toLevel', 'approvedBy'])
                ->orderByDesc('effective_at')
                ->orderByDesc('id')
                ->limit(20)
                ->get(),
        ]);
    }

    public function edit(): View
    {
        $member = auth()->user()->member()->with(['account', 'level'])->firstOrFail();

        return view('profile.edit', ['member' => $member]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $member = auth()->user()->member()->firstOrFail();

        $this->members->updateProfile(
            $member,
            $request->validated(),
            auth()->user(),
            false,
            $request,
        );

        return redirect()
            ->route('profile.show')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    /** Unggah/ganti foto profil sendiri (jalur khusus, bukan `photo_path` mentah). */
    public function updatePhoto(UploadProfilePhotoRequest $request): RedirectResponse
    {
        $member = auth()->user()->member()->firstOrFail();

        $this->photos->store(
            $member,
            $request->file('photo'),
            auth()->user(),
            false,
            $request,
        );

        return redirect()
            ->route('profile.show')
            ->with('status', 'Foto profil berhasil diperbarui.');
    }
}
