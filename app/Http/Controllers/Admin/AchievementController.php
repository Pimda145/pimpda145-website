<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AchievementReviewRequest;
use App\Http\Requests\CertificateIssueRequest;
use App\Http\Requests\CertificateVerifyRequest;
use App\Http\Requests\JournalReviewRequest;
use App\Models\Achievement;
use App\Models\Certificate;
use App\Models\Journal;
use App\Models\Member;
use App\Services\AchievementService;
use App\Services\FileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Panel Admin — Antrean tinjauan prestasi, sertifikat & jurnal (Tahap 07).
 * Reviewer tidak dapat meninjau data sendiri (dicegah di policy + service).
 */
class AchievementController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievements,
        private readonly FileService $files,
    ) {}

    private function requirePermission(string $permissionKey): void
    {
        abort_unless(Gate::allows($permissionKey), 403);
    }

    /** Antrean review: prestasi menunggu, sertifikat menunggu, jurnal diajukan. */
    public function index(Request $request): View
    {
        $this->requirePermission('achievement.review');

        return view('admin.achievements.index', [
            'pendingAchievements' => Achievement::query()->with('member.account')
                ->where('review_status', Achievement::STATUS_PENDING_REVIEW)
                ->orderBy('submitted_at')->paginate(15, ['*'], 'achievements_page'),
            'pendingCertificates' => Certificate::query()->with('member.account')
                ->where('verification_status', Certificate::STATUS_PENDING_VERIFICATION)
                ->orderByDesc('id')->paginate(15, ['*'], 'certificates_page'),
            'submittedJournals' => Journal::query()->with('author')
                ->where('review_status', Journal::STATUS_SUBMITTED)
                ->orderByDesc('id')->paginate(15, ['*'], 'journals_page'),
            'queues' => $this->achievements->reviewQueues(),
        ]);
    }

    public function showAchievement(Achievement $achievement): View
    {
        $this->authorize('reviewAchievement', $achievement);

        return view('admin.achievements.show', ['achievement' => $achievement]);
    }

    public function reviewAchievement(AchievementReviewRequest $request, Achievement $achievement): RedirectResponse
    {
        $this->authorize('reviewAchievement', $achievement);

        $this->achievements->reviewAchievement(
            $achievement,
            $request->validated('decision'),
            $request->validated('note'),
            $request->user(),
        );

        return redirect()->route('admin.achievements.index')
            ->with('status', 'Keputusan tinjauan prestasi berhasil disimpan.');
    }

    public function showCertificate(Certificate $certificate): View
    {
        $this->authorize('verifyCertificate', $certificate);

        return view('admin.certificates.show', ['certificate' => $certificate]);
    }

    public function verifyCertificate(CertificateVerifyRequest $request, Certificate $certificate): RedirectResponse
    {
        $this->authorize('verifyCertificate', $certificate);

        $this->achievements->verifyCertificate(
            $certificate,
            $request->validated('decision'),
            $request->validated('note'),
            $request->user(),
        );

        return redirect()->route('admin.achievements.index')
            ->with('status', 'Keputusan verifikasi sertifikat berhasil disimpan.');
    }

    public function revokeCertificate(Request $request, Certificate $certificate): RedirectResponse
    {
        $this->authorize('revokeCertificate', $certificate);

        $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        $this->achievements->revokeCertificate($certificate, $request->input('reason'), $request->user());

        return redirect()->route('admin.achievements.index')
            ->with('status', 'Sertifikat berhasil dicabut.');
    }

    public function createCertificate(): View
    {
        $this->requirePermission('certificate.issue');

        return view('admin.certificates.issue', [
            'members' => Member::query()->with('account')->orderBy('full_name')->get(),
        ]);
    }

    public function issueCertificate(CertificateIssueRequest $request): RedirectResponse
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

        return redirect()->route('admin.certificates.show', $certificate)
            ->with('status', 'Sertifikat berhasil diterbitkan atas nama anggota.');
    }

    public function showJournal(Journal $journal): View
    {
        $this->authorize('reviewJournal', $journal);

        return view('admin.journals.show', ['journal' => $journal]);
    }

    public function reviewJournal(JournalReviewRequest $request, Journal $journal): RedirectResponse
    {
        $this->authorize('reviewJournal', $journal);

        $this->achievements->reviewJournal(
            $journal,
            $request->validated('decision'),
            $request->validated('note'),
            $request->user(),
        );

        return redirect()->route('admin.achievements.index')
            ->with('status', 'Keputusan tinjauan jurnal berhasil disimpan.');
    }
}
