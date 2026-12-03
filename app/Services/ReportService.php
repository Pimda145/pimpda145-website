<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Achievement;
use App\Models\Activity;
use App\Models\ActivityAttendance;
use App\Models\AttendanceRecord;
use App\Models\Branch;
use App\Models\BranchMembership;
use App\Models\Certificate;
use App\Models\Journal;
use App\Models\Member;
use App\Models\MemberEvaluation;
use App\Models\Payment;
use App\Models\TrainingSession;
use App\Models\UktEvent;
use App\Models\UktRegistration;
use App\Models\UktResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Laporan (R1–R6, API-CONTRACTS §8.7), agregasi dashboard Admin, antrean
 * verifikasi, dan ekspor CSV.
 *
 * Aturan: filter ekspor SAMA dengan filter tampilan (query builder yang
 * sama dipakai laporan layar dan ekspor); kolom sensitif (telepon,
 * alamat, data wali, referensi transaksi) hanya muncul bila
 * `$includeSensitive` benar (permission `report.export.sensitive`).
 * Statistik dihitung dari sumber data yang sama dengan modul asalnya —
 * bukan angka karangan.
 */
class ReportService
{
    public function __construct(
        private readonly UktService $ukt,
        private readonly PermissionService $permissions,
    ) {}

    // ------------------------------------------------------------------
    // Agregasi dashboard Admin (poin 1 prompt Tahap 09)
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    public function adminOverview(): array
    {
        return [
            'members_total' => Member::query()->count(),
            'members_active' => Member::query()->where('membership_status', 'active')->count(),
            'members_by_level' => Member::query()
                ->selectRaw('current_level_id, COUNT(*) as total')
                ->groupBy('current_level_id')->pluck('total', 'current_level_id'),
            'accounts_by_status' => Account::query()
                ->selectRaw('account_status, COUNT(*) as total')
                ->groupBy('account_status')->pluck('total', 'account_status'),
            'branches_total' => Branch::query()->count(),
            'branches_active' => Branch::query()->where('status', Branch::STATUS_ACTIVE)->count(),
            'activities_total' => Activity::query()->count(),
            'activities_published' => Activity::query()->where('status', Activity::STATUS_PUBLISHED)->count(),
            'ukt_events_total' => UktEvent::query()->count(),
            'ukt_events_published' => UktEvent::query()->where('event_status', UktEvent::STATUS_PUBLISHED)->count(),
            'ukt_registrations_total' => UktRegistration::query()->count(),
            'achievements_approved' => Achievement::query()->where('review_status', Achievement::STATUS_APPROVED)->count(),
            'certificates_verified' => Certificate::query()->where('verification_status', Certificate::STATUS_VERIFIED)->count(),
            'queues' => $this->verificationQueues(),
        ];
    }

    /** Antrean verifikasi terpadu (poin 2 prompt Tahap 09). */
    public function verificationQueues(): array
    {
        return [
            'achievements_pending' => Achievement::query()->where('review_status', Achievement::STATUS_PENDING_REVIEW)->count(),
            'certificates_pending' => Certificate::query()->where('verification_status', Certificate::STATUS_PENDING_VERIFICATION)->count(),
            'journals_submitted' => Journal::query()->where('review_status', Journal::STATUS_SUBMITTED)->count(),
            'payments_pending' => Payment::query()->where('payment_status', Payment::STATUS_PENDING_VERIFICATION)->count(),
            'ukt_results_in_review' => UktResult::query()->where('result_status', UktResult::RESULT_IN_REVIEW)->count(),
            'ukt_results_ready_for_approval' => UktResult::query()->where('result_status', UktResult::RESULT_READY_FOR_APPROVAL)->count(),
            // Cabang tidak punya alur verifikasi; yang ditampilkan adalah
            // cabang nonaktif yang perlu ditinjau Admin (arsip/aktifkan).
            'branches_inactive' => Branch::query()->where('status', '!=', Branch::STATUS_ACTIVE)->count(),
        ];
    }

    // ------------------------------------------------------------------
    // R1 — Laporan anggota
    // ------------------------------------------------------------------

    private function membersQuery(array $filters): Builder
    {
        $query = Member::query()->with(['account', 'level'])->orderBy('full_name');

        if (! empty($filters['level_id'])) {
            $query->where('current_level_id', (int) $filters['level_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('membership_status', $filters['status']);
        }

        if (! empty($filters['branch_id'])) {
            $memberIds = BranchMembership::query()
                ->where('branch_id', (int) $filters['branch_id'])
                ->where('status', BranchMembership::STATUS_ACTIVE)
                ->pluck('member_id');
            $query->whereIn('id', $memberIds);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    /** @return array<string, mixed> */
    public function membersReport(array $filters, int $perPage = 15, bool $includeSensitive = false): array
    {
        $page = $this->membersQuery($filters)->paginate($perPage);

        return [
            'aggregates' => [
                'total' => Member::query()->count(),
                'by_level' => Member::query()->selectRaw('current_level_id, COUNT(*) as total')->groupBy('current_level_id')->pluck('total', 'current_level_id'),
                'by_status' => Member::query()->selectRaw('membership_status, COUNT(*) as total')->groupBy('membership_status')->pluck('total', 'membership_status'),
            ],
            'rows' => $page->getCollection()->map(fn (Member $m): array => $this->memberRow($m, $includeSensitive))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ];
    }

    private function memberRow(Member $member, bool $includeSensitive): array
    {
        $branch = BranchMembership::query()
            ->where('member_id', $member->id)
            ->where('status', BranchMembership::STATUS_ACTIVE)
            ->with('branch')
            ->first();

        $row = [
            'nbdts' => $member->account?->nbdts,
            'full_name' => $member->full_name,
            'level' => $member->level?->name,
            'level_code' => $member->level?->code,
            'branch' => $branch?->branch?->name,
            'membership_status' => $member->membership_status,
            'account_status' => $member->account?->account_status,
            'joined_at' => $member->created_at?->toDateString(),
        ];

        if ($includeSensitive) {
            $row['phone'] = $member->phone;
            $row['address'] = $member->address;
            $row['guardian_name'] = $member->guardian_name;
            $row['guardian_contact'] = $member->guardian_contact;
            $row['emergency_contact_phone'] = $member->emergency_contact_phone;
        }

        return $row;
    }

    // ------------------------------------------------------------------
    // R2 — Laporan cabang (roster/kehadiran/evaluasi)
    // ------------------------------------------------------------------

    private function branchesQuery(array $filters, ?Account $account = null): Builder
    {
        $query = Branch::query()->orderBy('name');

        if (! empty($filters['branch_id'])) {
            $query->whereKey((int) $filters['branch_id']);
        }

        // Pemegang `branch.report.view` tanpa `report.view` hanya melihat
        // cabang tempat ia berafiliasi aktif (U-004, default sementara).
        if ($account !== null
            && ! $this->permissions->has($account, 'report.view')
            && $this->permissions->has($account, 'branch.report.view')
        ) {
            $memberId = $account->member()->first()?->id;
            $branchIds = $memberId === null ? [] : BranchMembership::query()
                ->where('member_id', $memberId)
                ->where('status', BranchMembership::STATUS_ACTIVE)
                ->pluck('branch_id');
            $query->whereIn('id', $branchIds);
        }

        return $query;
    }

    /** @return array<string, mixed> */
    public function branchesReport(array $filters, int $perPage = 15, ?Account $account = null): array
    {
        $page = $this->branchesQuery($filters, $account)->paginate($perPage);

        // Agregat memakai scope yang sama dengan baris (U-004): pemegang
        // branch.report.view tanpa report.view tidak boleh melihat total
        // global cabang lain lewat agregat.
        $scoped = $this->branchesQuery($filters, $account);
        $branchIds = (clone $scoped)->pluck('id');
        $sessionIds = TrainingSession::query()->whereIn('branch_id', $branchIds)->pluck('id');

        return [
            'aggregates' => [
                'total' => (clone $scoped)->count(),
                'active' => (clone $scoped)->where('status', Branch::STATUS_ACTIVE)->count(),
                'roster_total' => BranchMembership::query()->whereIn('branch_id', $branchIds)->where('status', BranchMembership::STATUS_ACTIVE)->count(),
                'sessions_total' => TrainingSession::query()->whereIn('branch_id', $branchIds)->count(),
                'attendance_total' => AttendanceRecord::query()->whereIn('training_session_id', $sessionIds)->count(),
                'evaluations_total' => MemberEvaluation::query()->whereIn('branch_id', $branchIds)->count(),
            ],
            'rows' => $page->getCollection()->map(fn (Branch $b): array => $this->branchRow($b))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ];
    }

    private function branchRow(Branch $branch): array
    {
        $sessionIds = TrainingSession::query()->where('branch_id', $branch->id)->pluck('id');

        return [
            'branch_code' => $branch->branch_code,
            'name' => $branch->name,
            'status' => $branch->status,
            'roster_active' => BranchMembership::query()->where('branch_id', $branch->id)->where('status', BranchMembership::STATUS_ACTIVE)->count(),
            'sessions_total' => $sessionIds->count(),
            'attendance_total' => AttendanceRecord::query()->whereIn('training_session_id', $sessionIds)->count(),
            'evaluations_total' => MemberEvaluation::query()->where('branch_id', $branch->id)->count(),
        ];
    }

    // ------------------------------------------------------------------
    // R3 — Laporan prestasi
    // ------------------------------------------------------------------

    private function achievementsQuery(array $filters): Builder
    {
        $query = Achievement::query()->with(['member.account', 'member.level'])->orderByDesc('submitted_at')->orderByDesc('id');

        if (! empty($filters['period_from'])) {
            $query->whereDate('submitted_at', '>=', $filters['period_from']);
        }

        if (! empty($filters['period_to'])) {
            $query->whereDate('submitted_at', '<=', $filters['period_to']);
        }

        if (! empty($filters['level'])) {
            $query->whereHas('member.level', fn ($q) => $q->where('code', $filters['level']));
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['result'])) {
            $query->where('result', 'like', '%'.$filters['result'].'%');
        }

        if (! empty($filters['participation_type'])) {
            // API menerima label tampilan ("Prestasi"/"Pemasalan"), sedangkan
            // kolom menyimpan kode kecil ("prestasi"/"pemasalan", D-018).
            // Normalisasi agar filter cocok di semua driver (SQLite case-sensitive).
            $query->where('participation_type', strtolower($filters['participation_type']));
        }

        return $query;
    }

    /** @return array<string, mixed> */
    public function achievementsReport(array $filters, int $perPage = 15): array
    {
        $page = $this->achievementsQuery($filters)->paginate($perPage);

        return [
            'aggregates' => [
                'total' => Achievement::query()->count(),
                'by_participation_type' => Achievement::query()->selectRaw('participation_type, COUNT(*) as total')->groupBy('participation_type')->pluck('total', 'participation_type'),
                'by_review_status' => Achievement::query()->selectRaw('review_status, COUNT(*) as total')->groupBy('review_status')->pluck('total', 'review_status'),
            ],
            'rows' => $page->getCollection()->map(fn (Achievement $a): array => [
                'nbdts' => $a->member->account?->nbdts,
                'full_name' => $a->member->full_name,
                'level' => $a->member->level?->name,
                'event_name' => $a->event_name,
                'participation_type' => $a->participation_type,
                'category' => $a->category,
                'event_level' => $a->event_level,
                'result' => $a->result,
                'review_status' => $a->review_status,
                'submitted_at' => $a->submitted_at?->toDateString(),
            ])->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ];
    }

    // ------------------------------------------------------------------
    // R4 — Laporan sertifikat
    // ------------------------------------------------------------------

    private function certificatesQuery(array $filters): Builder
    {
        $query = Certificate::query()->with(['member.account', 'member.level'])->orderByDesc('issue_date')->orderByDesc('id');

        if (! empty($filters['certificate_type'])) {
            $query->where('certificate_type', $filters['certificate_type']);
        }

        if (! empty($filters['verification_status'])) {
            $query->where('verification_status', $filters['verification_status']);
        }

        return $query;
    }

    /** @return array<string, mixed> */
    public function certificatesReport(array $filters, int $perPage = 15): array
    {
        $page = $this->certificatesQuery($filters)->paginate($perPage);

        return [
            'aggregates' => [
                'total' => Certificate::query()->count(),
                'by_type' => Certificate::query()->selectRaw('certificate_type, COUNT(*) as total')->groupBy('certificate_type')->pluck('total', 'certificate_type'),
                'by_verification_status' => Certificate::query()->selectRaw('verification_status, COUNT(*) as total')->groupBy('verification_status')->pluck('total', 'verification_status'),
            ],
            'rows' => $page->getCollection()->map(fn (Certificate $c): array => [
                'nbdts' => $c->member->account?->nbdts,
                'full_name' => $c->member->full_name,
                'certificate_type' => $c->certificate_type,
                'title' => $c->title,
                'issuer' => $c->issuer,
                'issue_date' => $c->issue_date?->toDateString(),
                'certificate_number' => $c->certificate_number,
                'verification_status' => $c->verification_status,
            ])->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ];
    }

    // ------------------------------------------------------------------
    // R6 — Laporan pembayaran
    // ------------------------------------------------------------------

    private function paymentsQuery(array $filters): Builder
    {
        $query = Payment::query()
            ->with(['registration.member.account', 'registration.event'])
            ->orderByDesc('submitted_at')->orderByDesc('id');

        if (! empty($filters['event_id'])) {
            $query->whereHas('registration', fn ($q) => $q->where('ukt_event_id', (int) $filters['event_id']));
        }

        if (! empty($filters['status'])) {
            $query->where('payment_status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('submitted_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('submitted_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    /** @return array<string, mixed> */
    public function paymentsReport(array $filters, int $perPage = 15, bool $includeSensitive = false): array
    {
        $page = $this->paymentsQuery($filters)->paginate($perPage);

        return [
            'aggregates' => [
                'total' => Payment::query()->count(),
                'by_status' => Payment::query()->selectRaw('payment_status, COUNT(*) as total')->groupBy('payment_status')->pluck('total', 'payment_status'),
                'verified_amount' => (string) Payment::query()->where('payment_status', Payment::STATUS_VERIFIED)->sum('amount'),
            ],
            'rows' => $page->getCollection()->map(fn (Payment $p): array => $this->paymentRow($p, $includeSensitive))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ];
    }

    private function paymentRow(Payment $payment, bool $includeSensitive): array
    {
        $row = [
            'nbdts' => $payment->registration?->member?->account?->nbdts,
            'full_name' => $payment->registration?->member?->full_name,
            'ukt_event' => $payment->registration?->event?->title,
            'amount' => (string) $payment->amount,
            'method' => $payment->method,
            'payment_status' => $payment->payment_status,
            'submitted_at' => $payment->submitted_at?->toDateString(),
            'reviewed_at' => $payment->reviewed_at?->toDateString(),
        ];

        // Referensi transaksi hanya untuk ekspor sensitif — bukan data
        // yang boleh tersebar di laporan biasa.
        if ($includeSensitive) {
            $row['transfer_reference'] = $payment->transfer_reference;
            $row['verified_transaction_reference'] = $payment->verified_transaction_reference;
            $row['rejection_reason'] = $payment->rejection_reason;
        }

        return $row;
    }

    // ------------------------------------------------------------------
    // R5 — Laporan UKT (delegasi ke UktService Tahap 08)
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    public function uktReport(UktEvent $event): array
    {
        return $this->ukt->eventReport($event);
    }

    // ------------------------------------------------------------------
    // Ekspor CSV — filter SAMA dengan tampilan (builder yang sama).
    // Format xlsx/pdf belum tersedia: tidak ada library ekspor di stack
    // (lihat laporan Tahap 09 §7 — butuh persetujuan pemilik).
    // ------------------------------------------------------------------

    public const EXPORTABLE_TYPES = ['members', 'branches', 'achievements', 'certificates', 'ukt', 'payments'];

    /** @return array{content: string, filename: string, row_count: int} */
    public function exportCsv(string $type, array $filters, bool $includeSensitive = false, ?Account $account = null): array
    {
        $rows = match ($type) {
            'members' => $this->membersQuery($filters)->limit(5000)->get()->map(fn (Member $m): array => $this->memberRow($m, $includeSensitive))->all(),
            'branches' => $this->branchesQuery($filters, $account)->limit(5000)->get()->map(fn (Branch $b): array => $this->branchRow($b))->all(),
            'achievements' => $this->achievementsQuery($filters)->limit(5000)->get()->map(fn (Achievement $a): array => [
                'nbdts' => $a->member->account?->nbdts,
                'full_name' => $a->member->full_name,
                'level' => $a->member->level?->name,
                'event_name' => $a->event_name,
                'participation_type' => $a->participation_type,
                'category' => $a->category,
                'event_level' => $a->event_level,
                'result' => $a->result,
                'review_status' => $a->review_status,
                'submitted_at' => $a->submitted_at?->toDateString(),
            ])->all(),
            'certificates' => $this->certificatesQuery($filters)->limit(5000)->get()->map(fn (Certificate $c): array => [
                'nbdts' => $c->member->account?->nbdts,
                'full_name' => $c->member->full_name,
                'certificate_type' => $c->certificate_type,
                'title' => $c->title,
                'issuer' => $c->issuer,
                'issue_date' => $c->issue_date?->toDateString(),
                'certificate_number' => $c->certificate_number,
                'verification_status' => $c->verification_status,
            ])->all(),
            'payments' => $this->paymentsQuery($filters)->limit(5000)->get()->map(fn (Payment $p): array => $this->paymentRow($p, $includeSensitive))->all(),
            'ukt' => UktRegistration::query()
                ->with(['member.account', 'member.level', 'event'])
                ->when(! empty($filters['event_id']), fn ($q) => $q->where('ukt_event_id', (int) $filters['event_id']))
                ->when(! empty($filters['status']), fn ($q) => $q->where('registration_status', $filters['status']))
                ->orderBy('id')->limit(5000)->get()->map(fn (UktRegistration $r): array => [
                    'nbdts' => $r->member->account?->nbdts,
                    'full_name' => $r->member->full_name,
                    'level' => $r->member->level?->name,
                    'ukt_event' => $r->event?->title,
                    'registration_status' => $r->registration_status,
                    'registered_at' => $r->created_at?->toDateString(),
                ])->all(),
            default => abort(422, 'Jenis laporan tidak dikenal.'),
        };

        $handle = fopen('php://temp', 'r+');
        if ($rows !== []) {
            fputcsv($handle, array_keys($rows[0]));
            foreach ($rows as $row) {
                fputcsv($handle, array_map(fn ($v) => $v === null ? '' : (string) $v, array_values($row)));
            }
        }
        rewind($handle);
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        return [
            'content' => $content,
            'filename' => 'laporan-'.$type.'-'.now()->format('Ymd-His').'.csv',
            'row_count' => count($rows),
        ];
    }

    /** Kehadiran latihan & kegiatan — dipakai laporan cabang/kegiatan. */
    public function attendanceSummary(?int $branchId = null): array
    {
        $sessions = TrainingSession::query();
        if ($branchId !== null) {
            $sessions->where('branch_id', $branchId);
        }
        $sessionIds = $sessions->pluck('id');

        return [
            'training_sessions' => $sessionIds->count(),
            'training_attendance' => AttendanceRecord::query()->whereIn('training_session_id', $sessionIds)->count(),
            'activity_attendance' => ActivityAttendance::query()->count(),
        ];
    }
}
