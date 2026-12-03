<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\ProfilePhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penayangan foto profil dari storage privat.
 * Foto TIDAK PERNAH memakai URL publik yang mudah ditebak: setiap
 * pemuatan diperiksa di backend (ProfilePhotoService::canView —
 * pemilik sendiri atau pemegang `member.view`, mis. Admin). Tanpa foto
 * → 404; view menampilkan placeholder inisial, bukan gambar rusak.
 */
class ProfilePhotoController extends Controller
{
    public function __construct(
        private readonly ProfilePhotoService $photos,
    ) {}

    public function show(Request $request, Member $member): StreamedResponse
    {
        if (! $this->photos->canView($request->user(), $member)) {
            abort(403, 'Foto profil ini tidak dapat diakses.');
        }

        if ($member->photo_path === null || $member->photo_path === '') {
            abort(404, 'Anggota ini belum memiliki foto profil.');
        }

        if (! Storage::disk('private')->exists($member->photo_path)) {
            abort(404, 'File foto profil tidak ditemukan.');
        }

        return Storage::disk('private')->response(
            $member->photo_path,
            null,
            ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=3600'],
        );
    }
}
