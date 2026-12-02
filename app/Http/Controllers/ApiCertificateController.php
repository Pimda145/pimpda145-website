<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CertificateIssueRequest;
use App\Http\Requests\CertificateRequest;
use App\Http\Requests\CertificateVerifyRequest;
use App\Models\Certificate;
use App\Models\Member;
use App\Services\AchievementService;
use App\Services\FileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal sertifikat — Tahap 07 (API-CONTRACTS.md §7.7, H9–H15).
 * Envelope { success, data, meta, errors } (§3.1).
 * Verifikasi publik/QR TIDAK dibangun (U-017, backlog).
 */
class ApiCertificateController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievements,
        private readonly FileService $files,
    ) {}

    /** H9 — daftar sertifikat (anggota: milik sendiri; verifier: semua). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'member_id' => ['nullable', 'integer', 'exists:members,id'],
            'certificate_type' => ['nullable', 'string', 'in:'.implode(',', Certificate::TYPES)],
            'verification_status' => ['nullable', 'string', 'in:'.implode(',', Certificate::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $this->achievements->visibleCertificates($request->user(), [
            'q' => $request->query('q'),
            'member_id' => $request->query('member_id') !== null ? (int) $request->query('member_id') : null,
            'certificate_type' => $request->query('certificate_type'),
            'verification_status' => $request->query('verification_status'),
        ], (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Certificate $c): array => $this->summary($c))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** H11 — detail sertifikat. */
    public function show(Certificate $certificate): JsonResponse
    {
        $this->authorize('viewCertificate', $certificate);

        return response()->json([
            'success' => true,
            'data' => $this->summary($certificate),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** H10 — unggah sertifikat sendiri (langsung menunggu verifikasi). */
    public function store(CertificateRequest $request): JsonResponse
    {
        $asset = $request->hasFile('file')
            ? $this->files->store($request->file('file'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'certificates')
            : null;

        $certificate = $this->achievements->createCertificate(
            $request->user(),
            $request->safe()->except('file'),
            $asset,
        );

        return response()->json([
            'success' => true,
            'data' => $this->summary($certificate),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** H12 — ubah sertifikat sendiri (selama draft / perlu perbaikan). */
    public function update(CertificateRequest $request, Certificate $certificate): JsonResponse
    {
        $this->authorize('manageOwnCertificate', $certificate);

        $asset = $request->hasFile('file')
            ? $this->files->store($request->file('file'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'certificates')
            : null;

        $certificate = $this->achievements->updateCertificate(
            $certificate,
            $request->safe()->except('file'),
            $request->user(),
            $asset,
        );

        return response()->json([
            'success' => true,
            'data' => $this->summary($certificate),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** H13 — verifikasi sertifikat (verified / perlu perbaikan / tolak). */
    public function verify(CertificateVerifyRequest $request, Certificate $certificate): JsonResponse
    {
        $this->authorize('verifyCertificate', $certificate);

        $certificate = $this->achievements->verifyCertificate(
            $certificate,
            $request->validated('decision'),
            $request->validated('note'),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'data' => $this->summary($certificate),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** H14 — terbitkan sertifikat atas nama anggota (status terverifikasi). */
    public function issue(CertificateIssueRequest $request): JsonResponse
    {
        $member = Member::query()->findOrFail($request->validated('member_id'));

        $asset = $request->hasFile('file')
            ? $this->files->store($request->file('file'), $request->user(), 'private', FileService::DOCUMENT_EXTENSIONS, 'certificates')
            : null;

        $certificate = $this->achievements->issueCertificate(
            $member,
            $request->safe()->except(['file', 'member_id']),
            $request->user(),
            $asset,
        );

        return response()->json([
            'success' => true,
            'data' => $this->summary($certificate),
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** H15 — cabut sertifikat terverifikasi (alasan wajib). */
    public function revoke(Request $request, Certificate $certificate): JsonResponse
    {
        $this->authorize('revokeCertificate', $certificate);

        $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        $certificate = $this->achievements->revokeCertificate($certificate, $request->input('reason'), $request->user());

        return response()->json([
            'success' => true,
            'data' => $this->summary($certificate),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function summary(Certificate $certificate): array
    {
        $asset = $certificate->fileAsset;

        return [
            'id' => $certificate->id,
            'member_id' => $certificate->member_id,
            'member_name' => $certificate->member?->full_name,
            'certificate_type' => $certificate->certificate_type,
            'title' => $certificate->title,
            'issuer' => $certificate->issuer,
            'issue_date' => $certificate->issue_date?->toDateString(),
            'certificate_number' => $certificate->certificate_number,
            'verification_status' => $certificate->verification_status,
            'verified_by' => $certificate->verifier?->nbdts,
            'verified_at' => $certificate->verified_at?->toDateTimeString(),
            'file' => $asset === null ? null : [
                'file_asset_id' => $asset->id,
                'original_name' => $asset->original_name,
                'mime_type' => $asset->mime_type,
                'size_bytes' => $asset->size_bytes,
                'download_url' => route('api.files.download', ['asset' => $asset->id]),
            ],
        ];
    }
}
