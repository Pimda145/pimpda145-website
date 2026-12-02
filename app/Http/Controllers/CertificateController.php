<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CertificateRequest;
use App\Models\Certificate;
use App\Services\AchievementService;
use App\Services\FileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman anggota — Sertifikat (Tahap 07). */
class CertificateController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievements,
        private readonly FileService $files,
    ) {}

    public function index(Request $request): View
    {
        $request->validate([
            'certificate_type' => ['nullable', 'string', 'in:'.implode(',', Certificate::TYPES)],
            'verification_status' => ['nullable', 'string', 'in:'.implode(',', Certificate::STATUSES)],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $certificates = $this->achievements->visibleCertificates($request->user(), [
            'q' => $request->query('q'),
            'certificate_type' => $request->query('certificate_type'),
            'verification_status' => $request->query('verification_status'),
        ], 15);

        return view('certificates.index', [
            'certificates' => $certificates,
            'filters' => $request->only(['q', 'certificate_type', 'verification_status']),
            'canSubmit' => Gate::allows('certificate.submit.own'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('certificate.submit.own');

        return view('certificates.create');
    }

    public function store(CertificateRequest $request): RedirectResponse
    {
        $asset = $request->hasFile('file')
            ? $this->files->store($request->file('file'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'certificates')
            : null;

        $certificate = $this->achievements->createCertificate(
            $request->user(),
            $request->safe()->except('file'),
            $asset,
        );

        return redirect()->route('certificates.show', $certificate)
            ->with('status', 'Sertifikat berhasil diunggah dan menunggu verifikasi Admin.');
    }

    public function show(Certificate $certificate): View
    {
        $this->authorize('viewCertificate', $certificate);

        return view('certificates.show', ['certificate' => $certificate]);
    }

    public function edit(Certificate $certificate): View
    {
        $this->authorize('manageOwnCertificate', $certificate);

        return view('certificates.edit', ['certificate' => $certificate]);
    }

    public function update(CertificateRequest $request, Certificate $certificate): RedirectResponse
    {
        $this->authorize('manageOwnCertificate', $certificate);

        $asset = $request->hasFile('file')
            ? $this->files->store($request->file('file'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'certificates')
            : null;

        $this->achievements->updateCertificate(
            $certificate,
            $request->safe()->except('file'),
            $request->user(),
            $asset,
        );

        return redirect()->route('certificates.show', $certificate)
            ->with('status', 'Sertifikat berhasil diubah dan kembali menunggu verifikasi.');
    }
}
