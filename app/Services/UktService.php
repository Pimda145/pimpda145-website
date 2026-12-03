<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\BranchMembership;
use App\Models\Certificate;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamScore;
use App\Models\ExamSession;
use App\Models\FileAsset;
use App\Models\Member;
use App\Models\MemberLevel;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PracticalAssessment;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\RankHistory;
use App\Models\UktConfiguration;
use App\Models\UktEvent;
use App\Models\UktEventAssignment;
use App\Models\UktRegistration;
use App\Models\UktResult;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Logika UKT end-to-end (Tahap 08, API-CONTRACTS §8.1–§8.6).
 *
 * Aturan inti:
 * - Biaya/bobot/ambang lulus/remedial/kuota/rekening/pejabat adalah
 *   KONFIGURASI per event — tidak ada angka/nama yang di-hard-code
 *   (U-005, U-006, U-008, U-009, U-010, U-011).
 * - Unggah bukti pembayaran TIDAK sama dengan verifikasi (U14/U15).
 * - Pemisahan tugas tiga peran (N-003) TIDAK lagi berlaku untuk kenaikan
 *   tingkat (D-021); endpoint tinjau/sahkan lama tetap ada untuk
 *   kompatibilitas, tetapi bukan gerbang kenaikan.
 * - D-021: setiap anggota terdaftar yang mengikuti ujian naik OTOMATIS
 *   ke tingkat tujuan event (atau tingkat berikutnya bila event tidak
 *   menentukan tingkat tujuan), tanpa melihat nilai dan tanpa
 *   pengesahan. Kenaikan terjadi saat ujian selesai — attempt teori
 *   diserahkan + nilai praktik dicatat bila event memakai praktik —
 *   dalam satu transaksi bersama rank history + sertifikat + publikasi
 *   hasil. Nilai tetap dicatat; sertifikat dan riwayat tetap diterbitkan.
 * - Kunci jawaban TIDAK PERNAH dikirim ke peserta; snapshot attempt
 *   yang dikirim ke klien dibersihkan di publicSnapshot().
 */
class UktService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PermissionService $permissions,
        private readonly NotificationService $notifications,
    ) {}

    private function memberOf(Account $account): Member
    {
        $member = $account->member()->first();

        if ($member === null) {
            throw new AuthorizationException('Akun ini tidak memiliki profil anggota.');
        }

        return $member;
    }

    private function requirePermission(Account $account, string $key): void
    {
        if (! $this->permissions->has($account, $key)) {
            throw new AuthorizationException("Permission {$key} diperlukan.");
        }
    }

    public function isAssigned(UktEvent $event, Account $account, string $role): bool
    {
        return UktEventAssignment::query()
            ->where('ukt_event_id', $event->id)
            ->where('account_id', $account->id)
            ->where('role', $role)
            ->exists();
    }

    private function requireAssignment(UktEvent $event, Account $account, string $role): void
    {
        if (! $this->isAssigned($event, $account, $role)) {
            throw new AuthorizationException('Akun ini tidak ditunjuk sebagai '.$role.' untuk event ini.');
        }
    }

    /** Akun yang sudah terlibat pada satu hasil (penguji/reviewer/penilai esai). */
    private function involvedAccountIds(UktResult $result): array
    {
        $ids = [];

        $assessment = PracticalAssessment::query()
            ->where('ukt_registration_id', $result->ukt_registration_id)
            ->first();

        if ($assessment !== null) {
            $ids[] = (int) $assessment->examiner_account_id;
        }

        if ($result->exam_attempt_id !== null) {
            $score = ExamScore::query()->where('exam_attempt_id', $result->exam_attempt_id)->first();

            if ($score !== null && $score->scored_by !== null) {
                $ids[] = (int) $score->scored_by;
            }
        }

        if ($result->reviewer_account_id !== null) {
            $ids[] = (int) $result->reviewer_account_id;
        }

        return array_values(array_unique($ids));
    }

    // ------------------------------------------------------------------
    // Event UKT (U1–U7)
    // ------------------------------------------------------------------

    /** @param  array<string, mixed>  $filters */
    public function visibleEvents(Account $account, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = UktEvent::query()->with(['branch', 'configuration']);

        // Anggota hanya melihat event yang dipublikasikan.
        if (! $this->permissions->has($account, 'ukt.create')) {
            $query->where('event_status', UktEvent::STATUS_PUBLISHED);
        }

        if (! empty($filters['event_type'])) {
            $query->where('event_type', $filters['event_type']);
        }

        if (! empty($filters['event_status'])) {
            $query->where('event_status', $filters['event_status']);
        }

        if (! empty($filters['q'])) {
            $q = '%'.mb_strtolower((string) $filters['q']).'%';
            $query->where(function ($inner) use ($q): void {
                $inner->whereRaw('LOWER(title) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(event_code) LIKE ?', [$q]);
            });
        }

        return $query->orderByDesc('starts_at')->orderByDesc('id')->paginate($perPage);
    }

    /** @param  array<string, mixed>  $data */
    public function createEvent(Account $actor, array $data): UktEvent
    {
        $this->requirePermission($actor, 'ukt.create');

        return DB::transaction(function () use ($actor, $data): UktEvent {
            $event = UktEvent::query()->create([
                'event_code' => $data['event_code'],
                'event_type' => $data['event_type'],
                'title' => $data['title'],
                'branch_id' => $data['branch_id'] ?? null,
                'organizer_ref' => $data['organizer_ref'] ?? null,
                'description' => $data['description'] ?? null,
                'location' => $data['location'] ?? null,
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'registration_open_at' => $data['registration_open_at'] ?? null,
                'registration_close_at' => $data['registration_close_at'] ?? null,
                'fee' => $data['fee'] ?? null,
                'quota' => $data['quota'] ?? null,
                'requirements' => $data['requirements'] ?? null,
                'eligibility_config' => $data['eligibility_config'] ?? null,
                'scoring_config' => $data['scoring_config'] ?? null,
                'event_status' => UktEvent::STATUS_DRAFT,
                'created_by' => $actor->id,
            ]);

            $this->syncConfiguration($event, $data['scoring_config'] ?? null);

            $this->audit->log($actor, 'ukt.event.create', 'ukt_events', $event->id, null, [
                'event_code' => $event->event_code,
                'event_type' => $event->event_type,
                'title' => $event->title,
            ]);

            return $event;
        });
    }

    /**
     * Sinkronkan konfigurasi kebijakan per event dari `scoring_config`.
     * Semua angka kebijakan tetap nullable (U-006 s.d. U-008, U-010).
     *
     * @param  array<string, mixed>|null  $scoring
     */
    private function syncConfiguration(UktEvent $event, ?array $scoring): void
    {
        if ($scoring === null) {
            return;
        }

        UktConfiguration::query()->updateOrCreate(
            ['ukt_event_id' => $event->id],
            [
                'theory_weight' => $scoring['theory_weight'] ?? null,
                'practical_weight' => $scoring['practical_weight'] ?? null,
                'passing_threshold' => $scoring['passing_threshold'] ?? null,
                'remedial_policy' => $scoring['remedial_policy'] ?? null,
                'max_attempts' => $scoring['max_attempts'] ?? null,
                'theory_duration_minutes' => $scoring['theory_duration_minutes'] ?? null,
                'theory_question_count' => $scoring['theory_question_count'] ?? null,
                'question_order' => $scoring['question_order'] ?? null,
                'rubric_config' => isset($scoring['rubric_config'])
                    ? (is_string($scoring['rubric_config']) ? $scoring['rubric_config'] : json_encode($scoring['rubric_config']))
                    : null,
                'waitlist_enabled' => $scoring['waitlist_enabled'] ?? false,
            ],
        );
    }

    /** @param  array<string, mixed>  $data */
    public function updateEvent(UktEvent $event, Account $actor, array $data, ?string $reason = null): UktEvent
    {
        $this->requirePermission($actor, 'ukt.create');

        // Perubahan setelah event dipublikasikan/dimulai wajib beralasan (U4).
        $started = in_array($event->event_status, [
            UktEvent::STATUS_PUBLISHED,
            UktEvent::STATUS_REGISTRATION_CLOSED,
            UktEvent::STATUS_IN_PROGRESS,
            UktEvent::STATUS_REVIEW,
            UktEvent::STATUS_COMPLETED,
        ], true);

        if ($started && ($reason === null || trim($reason) === '')) {
            abort(400, 'Perubahan event yang sudah dipublikasikan/dimulai wajib disertai alasan.');
        }

        $before = $event->only(['title', 'event_status', 'fee', 'quota', 'starts_at', 'ends_at']);

        $event->fill($data);
        $event->save();

        if (array_key_exists('scoring_config', $data)) {
            $this->syncConfiguration($event, $data['scoring_config']);
        }

        $this->audit->log($actor, 'ukt.event.update', 'ukt_events', $event->id, $before, $event->only(['title', 'event_status', 'fee', 'quota', 'starts_at', 'ends_at']), $reason);

        return $event->refresh();
    }

    public function publishEvent(UktEvent $event, Account $actor): UktEvent
    {
        $this->requirePermission($actor, 'ukt.publish');

        if ($event->event_status !== UktEvent::STATUS_DRAFT) {
            abort(400, 'Hanya event draft yang dapat dipublikasikan.');
        }

        $event->update([
            'event_status' => UktEvent::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $this->audit->log($actor, 'ukt.event.publish', 'ukt_events', $event->id, ['event_status' => 'draft'], ['event_status' => 'published']);

        return $event->refresh();
    }

    public function closeRegistration(UktEvent $event, Account $actor): UktEvent
    {
        $this->requirePermission($actor, 'ukt.publish');

        if ($event->event_status !== UktEvent::STATUS_PUBLISHED) {
            abort(400, 'Hanya event yang dipublikasikan yang dapat ditutup pendaftarannya.');
        }

        $event->update(['event_status' => UktEvent::STATUS_REGISTRATION_CLOSED]);

        $this->audit->log($actor, 'ukt.event.close_registration', 'ukt_events', $event->id, ['event_status' => 'published'], ['event_status' => 'registration_closed']);

        return $event->refresh();
    }

    public function archiveEvent(UktEvent $event, Account $actor, string $reason): UktEvent
    {
        $this->requirePermission($actor, 'ukt.create');

        if ($event->event_status === UktEvent::STATUS_ARCHIVED) {
            abort(400, 'Event sudah diarsipkan.');
        }

        $event->update(['event_status' => UktEvent::STATUS_ARCHIVED]);

        $this->audit->log($actor, 'ukt.event.archive', 'ukt_events', $event->id, ['event_status' => $event->getOriginal('event_status')], ['event_status' => 'archived'], $reason);

        return $event->refresh();
    }

    /** Penugasan peran fungsional per event (examiner/reviewer/approver). */
    public function assignRole(UktEvent $event, Account $account, string $role, Account $assignedBy): UktEventAssignment
    {
        $this->requirePermission($assignedBy, 'ukt.create');

        if (! in_array($role, UktEventAssignment::ROLES, true)) {
            abort(422, 'Peran UKT tidak dikenal.');
        }

        $assignment = UktEventAssignment::query()->updateOrCreate(
            ['ukt_event_id' => $event->id, 'account_id' => $account->id, 'role' => $role],
            ['assigned_by' => $assignedBy->id, 'assigned_at' => now()],
        );

        $this->audit->log($assignedBy, 'ukt.event.assign', 'ukt_event_assignments', $assignment->id, null, [
            'ukt_event_id' => $event->id,
            'account_id' => $account->id,
            'role' => $role,
        ]);

        return $assignment;
    }

    public function removeAssignment(UktEvent $event, Account $account, string $role, Account $actor): void
    {
        $this->requirePermission($actor, 'ukt.create');

        UktEventAssignment::query()
            ->where('ukt_event_id', $event->id)
            ->where('account_id', $account->id)
            ->where('role', $role)
            ->delete();

        $this->audit->log($actor, 'ukt.event.unassign', 'ukt_event_assignments', null, [
            'ukt_event_id' => $event->id, 'account_id' => $account->id, 'role' => $role,
        ]);
    }

    // ------------------------------------------------------------------
    // Eligibility & pendaftaran (U8–U11)
    // ------------------------------------------------------------------

    /**
     * Periksa kelayakan anggota untuk satu event.
     * Kunci `eligibility_config` yang dikenali (semuanya opsional):
     * - `min_level_code`: tingkatan minimum (dibandingkan via ordinal).
     * - `target_level_code`: tingkatan yang dituju bila lulus (info).
     * - `branch_id`: afiliasi cabang yang disyaratkan (UKT Cabang).
     * Aturan dasar: keanggotaan harus aktif. UKT Cabang: anggota harus
     * memiliki afiliasi aktif di cabang penyelenggara (N-005).
     *
     * @return array{eligible: bool, reason: ?string, snapshot: array<string, mixed>}
     */
    public function checkEligibility(UktEvent $event, Member $member): array
    {
        $config = $event->eligibility_config ?? [];
        $snapshot = [
            'event_id' => $event->id,
            'event_code' => $event->event_code,
            'event_type' => $event->event_type,
            'member_level_code' => $member->level?->code,
            'fee' => $event->fee,
            'eligibility_config' => $config,
            'checked_at' => now()->toDateTimeString(),
        ];

        if ($member->membership_status !== 'active') {
            return ['eligible' => false, 'reason' => 'Status keanggotaan tidak aktif.', 'snapshot' => $snapshot];
        }

        if (! empty($config['min_level_code'])) {
            $min = MemberLevel::query()->where('code', $config['min_level_code'])->first();

            if ($min === null) {
                return ['eligible' => false, 'reason' => 'Konfigurasi tingkatan minimum event tidak valid.', 'snapshot' => $snapshot];
            }

            if ($member->level === null || $member->level->ordinal < $min->ordinal) {
                return ['eligible' => false, 'reason' => 'Tingkatan anggota belum memenuhi syarat minimum event.', 'snapshot' => $snapshot];
            }
        }

        if ($event->event_type === UktEvent::TYPE_CABANG && $event->branch_id !== null) {
            $affiliated = BranchMembership::query()
                ->where('branch_id', $event->branch_id)
                ->where('member_id', $member->id)
                ->where('status', 'active')
                ->exists();

            if (! $affiliated) {
                return ['eligible' => false, 'reason' => 'UKT Cabang ini hanya untuk anggota cabang penyelenggara.', 'snapshot' => $snapshot];
            }
        }

        return ['eligible' => true, 'reason' => null, 'snapshot' => $snapshot];
    }

    /** Pendaftaran diri sendiri — transaksi + row lock event (kuota & ganda). */
    public function register(Account $account, UktEvent $event): UktRegistration
    {
        $this->requirePermission($account, 'ukt.register');

        $member = $this->memberOf($account);

        return DB::transaction(function () use ($account, $event, $member): UktRegistration {
            // Lock baris event: pendaftaran bersamaan diserialkan sehingga
            // kuota tidak terlampaui dan pendaftaran ganda tidak lolos.
            $locked = UktEvent::query()->lockForUpdate()->findOrFail($event->id);

            if (! $locked->registrationOpen()) {
                abort(400, 'Pendaftaran event ini tidak sedang dibuka.');
            }

            $eligibility = $this->checkEligibility($locked, $member);

            if (! $eligibility['eligible']) {
                abort(403, $eligibility['reason'] ?? 'Anggota tidak memenuhi syarat pendaftaran.');
            }

            $existing = UktRegistration::query()
                ->where('ukt_event_id', $locked->id)
                ->where('member_id', $member->id)
                ->whereIn('registration_status', UktRegistration::ACTIVE_STATUSES)
                ->first();

            if ($existing !== null) {
                abort(409, 'Anggota sudah memiliki pendaftaran aktif untuk event ini.');
            }

            if ($locked->quota !== null) {
                $count = UktRegistration::query()
                    ->where('ukt_event_id', $locked->id)
                    ->whereIn('registration_status', UktRegistration::ACTIVE_STATUSES)
                    ->count();

                if ($count >= $locked->quota) {
                    abort(409, 'Kuota pendaftaran event ini sudah penuh.');
                }
            }

            $sequence = UktRegistration::query()->where('ukt_event_id', $locked->id)->count() + 1;

            $registration = UktRegistration::query()->create([
                'ukt_event_id' => $locked->id,
                'member_id' => $member->id,
                'registration_status' => UktRegistration::STATUS_PENDING_PAYMENT,
                'eligibility_snapshot' => $eligibility['snapshot'],
                'fee_snapshot' => $locked->fee,
                'participant_number' => $locked->event_code.'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                'registered_at' => now(),
            ]);

            $this->audit->log($account, 'ukt.register', 'ukt_registrations', $registration->id, null, [
                'ukt_event_id' => $locked->id,
                'participant_number' => $registration->participant_number,
                'fee_snapshot' => $locked->fee,
            ]);

            return $registration;
        });
    }

    /** @param  array<string, mixed>  $filters */
    public function visibleRegistrations(UktEvent $event, Account $account, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = UktRegistration::query()
            ->with(['member.account', 'payments'])
            ->where('ukt_event_id', $event->id);

        if (! $this->permissions->has($account, 'ukt.create')
            && ! $this->permissions->has($account, 'payment.verify')) {
            $query->where('member_id', $this->memberOf($account)->id);
        }

        if (! empty($filters['registration_status'])) {
            $query->where('registration_status', $filters['registration_status']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function cancelRegistration(UktRegistration $registration, Account $account, string $reason): UktRegistration
    {
        $member = $this->memberOf($account);
        $isOwner = (int) $registration->member_id === (int) $member->id;

        if (! $isOwner && ! $this->permissions->has($account, 'ukt.create')) {
            throw new AuthorizationException('Hanya pemilik pendaftaran atau Admin yang dapat membatalkannya.');
        }

        if ($registration->registration_status === UktRegistration::STATUS_CANCELLED) {
            abort(400, 'Pendaftaran sudah dibatalkan.');
        }

        $attempted = ExamAttempt::query()->where('ukt_registration_id', $registration->id)->exists();

        if ($attempted || $registration->registration_status === UktRegistration::STATUS_COMPLETED) {
            abort(400, 'Pendaftaran yang sudah mengikuti ujian atau selesai tidak dapat dibatalkan.');
        }

        $before = $registration->registration_status;
        $registration->update(['registration_status' => UktRegistration::STATUS_CANCELLED]);

        $this->audit->log($account, 'ukt.registration.cancel', 'ukt_registrations', $registration->id, ['registration_status' => $before], ['registration_status' => 'cancelled'], $reason);

        return $registration->refresh();
    }

    // ------------------------------------------------------------------
    // Pembayaran manual (U12–U15)
    // ------------------------------------------------------------------

    /** @param  array<string, mixed>  $filters */
    public function visiblePayments(UktRegistration $registration, Account $account, int $perPage = 15): LengthAwarePaginator
    {
        $member = $this->memberOf($account);
        $isOwner = (int) $registration->member_id === (int) $member->id;

        if (! $isOwner && ! $this->permissions->has($account, 'payment.verify')) {
            throw new AuthorizationException('Hanya pemilik pendaftaran atau petugas verifikasi yang dapat melihat pembayaran ini.');
        }

        return $registration->payments()->orderByDesc('id')->paginate($perPage);
    }

    /**
     * Unggah bukti pembayaran. Idempotency-Key WAJIB: retry dengan key
     * yang sama mengembalikan payment yang sudah dibuat; key berbeda
     * setelah payment aktif dibuat → 409.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitPayment(UktRegistration $registration, Account $account, array $data, ?FileAsset $asset, string $idempotencyKey): Payment
    {
        $member = $this->memberOf($account);

        if ((int) $registration->member_id !== (int) $member->id) {
            throw new AuthorizationException('Hanya pemilik pendaftaran yang dapat mengunggah bukti pembayaran.');
        }

        if ($registration->registration_status === UktRegistration::STATUS_CANCELLED) {
            abort(400, 'Pendaftaran sudah dibatalkan.');
        }

        return DB::transaction(function () use ($registration, $account, $data, $asset, $idempotencyKey): Payment {
            $byKey = Payment::query()->where('idempotency_key', $idempotencyKey)->first();

            if ($byKey !== null) {
                if ((int) $byKey->ukt_registration_id !== (int) $registration->id) {
                    abort(409, 'Idempotency-Key sudah dipakai untuk pembayaran lain.');
                }

                return $byKey;
            }

            $active = Payment::query()
                ->where('ukt_registration_id', $registration->id)
                ->where('payment_status', Payment::STATUS_PENDING_VERIFICATION)
                ->first();

            if ($active !== null) {
                abort(409, 'Sudah ada pembayaran yang menunggu verifikasi untuk pendaftaran ini.');
            }

            $payment = Payment::query()->create([
                'ukt_registration_id' => $registration->id,
                'amount' => $data['amount'],
                'method' => $data['method'],
                'payer_name' => $data['payer_name'] ?? null,
                'paid_at' => $data['transfer_date'] ?? null,
                'transfer_reference' => $data['transfer_reference'] ?? null,
                'proof_file_asset_id' => $asset?->id,
                'payment_status' => Payment::STATUS_PENDING_VERIFICATION,
                'idempotency_key' => $idempotencyKey,
                'submitted_at' => now(),
            ]);

            $this->audit->log($account, 'ukt.payment.submit', 'payments', $payment->id, null, [
                'ukt_registration_id' => $registration->id,
                'amount' => $data['amount'],
                'method' => $data['method'],
                'payment_status' => 'pending_verification',
            ]);

            return $payment;
        });
    }

    /** Verifikasi pembayaran: petugas memeriksa transaksi AKTUAL, bukan hanya bukti. */
    public function verifyPayment(Payment $payment, Account $reviewer, ?string $verifiedReference = null): Payment
    {
        $this->requirePermission($reviewer, 'payment.verify');

        $registration = $payment->registration()->firstOrFail();

        if ((int) $registration->member->account_id === (int) $reviewer->id) {
            throw new AuthorizationException('Pembayar tidak dapat memverifikasi pembayarannya sendiri.');
        }

        if ($payment->isDecided()) {
            abort(400, 'Pembayaran ini sudah diputuskan.');
        }

        $payment = DB::transaction(function () use ($payment, $reviewer, $verifiedReference, $registration): Payment {
            $payment->update([
                'payment_status' => Payment::STATUS_VERIFIED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'verified_transaction_reference' => $verifiedReference,
            ]);

            $registration->update(['registration_status' => UktRegistration::STATUS_CONFIRMED]);

            $this->audit->log($reviewer, 'ukt.payment.verify', 'payments', $payment->id, ['payment_status' => 'pending_verification'], [
                'payment_status' => 'verified',
                'verified_transaction_reference' => $verifiedReference,
                'registration_status' => 'confirmed',
            ]);

            return $payment->refresh();
        });

        // Notifikasi in-app ke pembayar (Tahap 09, F-16).
        $this->notifications->sendFromTemplate(
            'payment_status',
            (int) $registration->member->account_id,
            Notification::TYPE_PAYMENT_STATUS,
            [
                'nama' => $registration->member->full_name,
                'judul' => 'Pembayaran UKT — '.$registration->event->title,
                'detail' => 'Pembayaran Anda terverifikasi; pendaftaran dikonfirmasi.',
            ],
            'Pembayaran terverifikasi: '.$registration->event->title,
            null,
            'payments',
            $payment->id,
        );

        return $payment;
    }

    public function rejectPayment(Payment $payment, Account $reviewer, string $reason): Payment
    {
        $this->requirePermission($reviewer, 'payment.verify');

        $registration = $payment->registration()->firstOrFail();

        if ((int) $registration->member->account_id === (int) $reviewer->id) {
            throw new AuthorizationException('Pembayar tidak dapat menolak pembayarannya sendiri.');
        }

        if ($payment->isDecided()) {
            abort(400, 'Pembayaran ini sudah diputuskan.');
        }

        if (trim($reason) === '') {
            abort(422, 'Alasan penolakan wajib diisi.');
        }

        $payment->update([
            'payment_status' => Payment::STATUS_REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $this->audit->log($reviewer, 'ukt.payment.reject', 'payments', $payment->id, ['payment_status' => 'pending_verification'], ['payment_status' => 'rejected'], $reason);

        $this->notifications->sendFromTemplate(
            'payment_status',
            (int) $registration->member->account_id,
            Notification::TYPE_PAYMENT_STATUS,
            [
                'nama' => $registration->member->full_name,
                'judul' => 'Pembayaran UKT — '.$registration->event->title,
                'detail' => 'Pembayaran Anda ditolak. '.$reason,
            ],
            'Pembayaran ditolak: '.$registration->event->title,
            null,
            'payments',
            $payment->id,
        );

        return $payment->refresh();
    }

    // ------------------------------------------------------------------
    // Bank soal & soal (U16–U24)
    // ------------------------------------------------------------------

    /** @param  array<string, mixed>  $filters */
    public function visibleBanks(Account $account, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $this->requirePermission($account, 'ukt.create');

        $query = QuestionBank::query()->withCount('questions');

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    /** @param  array<string, mixed>  $data */
    public function createBank(Account $actor, array $data): QuestionBank
    {
        $this->requirePermission($actor, 'ukt.create');

        $bank = QuestionBank::query()->create([
            'name' => $data['name'],
            'category' => $data['category'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'created_by' => $actor->id,
        ]);

        $this->audit->log($actor, 'ukt.bank.create', 'question_banks', $bank->id, null, [
            'name' => $bank->name, 'category' => $bank->category,
        ]);

        return $bank;
    }

    /** @param  array<string, mixed>  $data */
    public function updateBank(QuestionBank $bank, Account $actor, array $data): QuestionBank
    {
        $this->requirePermission($actor, 'ukt.create');
        $bank->fill($data);
        $bank->save();

        $this->audit->log($actor, 'ukt.bank.update', 'question_banks', $bank->id);

        return $bank->refresh();
    }

    public function archiveBank(QuestionBank $bank, Account $actor): QuestionBank
    {
        $this->requirePermission($actor, 'ukt.create');

        $used = ExamAnswer::query()
            ->whereIn('question_id', $bank->questions()->pluck('id'))
            ->exists();

        if ($used) {
            abort(409, 'Bank soal sudah dipakai dalam attempt ujian; soal tidak dihapus, bank hanya dapat dinonaktifkan.');
        }

        $bank->update(['is_active' => false]);

        $this->audit->log($actor, 'ukt.bank.archive', 'question_banks', $bank->id, ['is_active' => true], ['is_active' => false]);

        return $bank->refresh();
    }

    /**
     * Buat soal baru (versi 1). Soal pilihan tunggal wajib punya
     * minimal 2 pilihan dengan tepat 1 kunci benar.
     *
     * @param  array<string, mixed>  $data
     */
    public function createQuestion(QuestionBank $bank, Account $actor, array $data): Question
    {
        $this->requirePermission($actor, 'ukt.create');
        $this->validateQuestionPayload($data);

        return DB::transaction(function () use ($bank, $actor, $data): Question {
            $question = Question::query()->create([
                'question_bank_id' => $bank->id,
                'category' => $data['category'] ?? $bank->category,
                'question_type' => $data['question_type'],
                'question_text' => $data['question_text'],
                'version' => 1,
                'points' => $data['points'] ?? 1,
                'is_active' => true,
                'created_by' => $actor->id,
            ]);

            $this->storeOptions($question, $data['options'] ?? []);

            $this->audit->log($actor, 'ukt.question.create', 'questions', $question->id, null, [
                'question_bank_id' => $bank->id,
                'question_type' => $question->question_type,
                'version' => 1,
            ]);

            return $question;
        });
    }

    /**
     * Ubah soal → membuat VERSI BARU (baris baru, versi +1); versi lama
     * dinonaktifkan tetapi tetap tersimpan untuk snapshot attempt.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateQuestion(Question $question, Account $actor, array $data): Question
    {
        $this->requirePermission($actor, 'ukt.create');

        $merged = [
            'category' => $data['category'] ?? $question->category,
            'question_type' => $data['question_type'] ?? $question->question_type,
            'question_text' => $data['question_text'] ?? $question->question_text,
            'points' => $data['points'] ?? $question->points,
            'options' => $data['options'] ?? null,
        ];

        $this->validateQuestionPayload($merged);

        return DB::transaction(function () use ($question, $actor, $merged): Question {
            $question->update(['is_active' => false]);

            $options = $merged['options'];

            if ($options === null) {
                $options = $question->options()->orderBy('sort_order')->get()->map(fn (QuestionOption $o): array => [
                    'text' => $o->option_text,
                    'is_correct' => $o->is_correct,
                ])->all();
            }

            $next = Question::query()->create([
                'question_bank_id' => $question->question_bank_id,
                'category' => $merged['category'],
                'question_type' => $merged['question_type'],
                'question_text' => $merged['question_text'],
                'version' => $question->version + 1,
                'points' => $merged['points'],
                'is_active' => true,
                'created_by' => $actor->id,
            ]);

            $this->storeOptions($next, $options);

            $this->audit->log($actor, 'ukt.question.update', 'questions', $next->id, [
                'question_id' => $question->id, 'version' => $question->version,
            ], ['version' => $next->version]);

            return $next;
        });
    }

    public function archiveQuestion(Question $question, Account $actor): Question
    {
        $this->requirePermission($actor, 'ukt.create');

        if (ExamAnswer::query()->where('question_id', $question->id)->exists()) {
            abort(409, 'Soal sudah dipakai dalam attempt ujian; soal tidak dihapus, hanya dinonaktifkan.');
        }

        $question->update(['is_active' => false]);

        $this->audit->log($actor, 'ukt.question.archive', 'questions', $question->id, ['is_active' => true], ['is_active' => false]);

        return $question->refresh();
    }

    /** @param  array<string, mixed>  $data */
    private function validateQuestionPayload(array $data): void
    {
        if (($data['question_type'] ?? null) === Question::TYPE_SINGLE_CHOICE) {
            $options = $data['options'] ?? [];

            if (count($options) < 2) {
                abort(422, 'Soal pilihan tunggal wajib memiliki minimal 2 pilihan jawaban.');
            }

            $correct = collect($options)->where('is_correct', true)->count();

            if ($correct !== 1) {
                abort(422, 'Soal pilihan tunggal wajib memiliki tepat 1 kunci jawaban benar.');
            }
        }
    }

    /** @param  array<int, array{ text: string, is_correct?: bool }>  $options */
    private function storeOptions(Question $question, array $options): void
    {
        foreach ($options as $index => $option) {
            QuestionOption::query()->create([
                'question_id' => $question->id,
                'option_text' => $option['text'],
                'is_correct' => (bool) ($option['is_correct'] ?? false),
                'sort_order' => $index,
            ]);
        }
    }

    // ------------------------------------------------------------------
    // Sesi & attempt ujian teori (U25–U32)
    // ------------------------------------------------------------------

    /** @param  array<string, mixed>  $filters */
    public function visibleSessions(UktEvent $event, Account $account, int $perPage = 15): LengthAwarePaginator
    {
        $query = ExamSession::query()->where('ukt_event_id', $event->id);

        if (! $this->permissions->has($account, 'ukt.create')) {
            $member = $this->memberOf($account);
            $confirmed = UktRegistration::query()
                ->where('ukt_event_id', $event->id)
                ->where('member_id', $member->id)
                ->where('registration_status', UktRegistration::STATUS_CONFIRMED)
                ->exists();

            if (! $confirmed) {
                throw new AuthorizationException('Hanya peserta terkonfirmasi yang dapat melihat sesi ujian.');
            }
        }

        return $query->orderBy('starts_at')->paginate($perPage);
    }

    /** @param  array<string, mixed>  $data */
    public function createSession(UktEvent $event, Account $actor, array $data): ExamSession
    {
        $this->requirePermission($actor, 'ukt.create');

        $session = ExamSession::query()->create([
            'ukt_event_id' => $event->id,
            'question_bank_id' => $data['question_bank_id'] ?? null,
            'title' => $data['title'] ?? null,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'duration_minutes' => $data['duration_minutes'],
            'max_attempts' => $data['max_attempts'] ?? 1,
            'shuffle_questions' => $data['shuffle_questions'] ?? false,
            'shuffle_options' => $data['shuffle_options'] ?? false,
            'status' => ExamSession::STATUS_SCHEDULED,
            'created_by' => $actor->id,
        ]);

        $this->audit->log($actor, 'ukt.exam_session.create', 'exam_sessions', $session->id, null, [
            'ukt_event_id' => $event->id,
            'question_bank_id' => $session->question_bank_id,
            'duration_minutes' => $session->duration_minutes,
        ]);

        // Notifikasi jadwal ujian ke peserta terkonfirmasi (Tahap 09).
        $recipientIds = UktRegistration::query()
            ->where('ukt_event_id', $event->id)
            ->where('registration_status', UktRegistration::STATUS_CONFIRMED)
            ->with('member')
            ->get()
            ->map(fn (UktRegistration $r): int => (int) $r->member->account_id)
            ->all();
        $this->notifications->sendMany(
            $recipientIds,
            Notification::TYPE_EXAM_SCHEDULE,
            'Jadwal ujian UKT: '.$event->title,
            'Sesi ujian "'.($session->title ?? 'Ujian teori').'" dijadwalkan '.$session->starts_at->format('d-m-Y H:i').' s.d. '.$session->ends_at->format('d-m-Y H:i').'.',
            'exam_sessions',
            $session->id,
        );

        return $session;
    }

    /** @param  array<string, mixed>  $data */
    public function updateSession(ExamSession $session, Account $actor, array $data): ExamSession
    {
        $this->requirePermission($actor, 'ukt.create');

        $started = ExamAttempt::query()->where('exam_session_id', $session->id)->exists();

        $session->fill($data);
        $session->save();

        $this->audit->log($actor, 'ukt.exam_session.update', 'exam_sessions', $session->id, null, null, $started ? 'Sesi sudah memiliki attempt; perubahan dicatat.' : null);

        return $session->refresh();
    }

    /**
     * Mulai attempt: resume attempt in_progress bila ada; bila tidak,
     * buat attempt baru dengan snapshot soal. Kunci jawaban disimpan di
     * snapshot server, TIDAK dikirim ke klien.
     */
    public function startAttempt(ExamSession $session, Account $account): ExamAttempt
    {
        $member = $this->memberOf($account);

        $registration = UktRegistration::query()
            ->where('ukt_event_id', $session->ukt_event_id)
            ->where('member_id', $member->id)
            ->first();

        if ($registration === null || $registration->registration_status !== UktRegistration::STATUS_CONFIRMED) {
            throw new AuthorizationException('Hanya peserta terkonfirmasi yang dapat mengikuti ujian.');
        }

        if ($session->status === ExamSession::STATUS_DRAFT || $session->status === ExamSession::STATUS_CLOSED) {
            abort(409, 'Sesi ujian tidak sedang dibuka.');
        }

        if (! $session->withinWindow()) {
            abort(409, 'Ujian hanya dapat dimulai di dalam jadwal sesi.');
        }

        if ($session->question_bank_id === null) {
            abort(400, 'Sesi ujian belum menunjuk bank soal.');
        }

        return DB::transaction(function () use ($session, $account, $registration): ExamAttempt {
            $existing = ExamAttempt::query()
                ->where('exam_session_id', $session->id)
                ->where('ukt_registration_id', $registration->id)
                ->where('status', ExamAttempt::STATUS_IN_PROGRESS)
                ->first();

            if ($existing !== null) {
                if ($existing->isExpired()) {
                    $existing->update(['status' => ExamAttempt::STATUS_EXPIRED]);
                } else {
                    return $existing;
                }
            }

            $used = ExamAttempt::query()
                ->where('exam_session_id', $session->id)
                ->where('ukt_registration_id', $registration->id)
                ->whereIn('status', [ExamAttempt::STATUS_SUBMITTED, ExamAttempt::STATUS_GRADED])
                ->count();

            if ($used >= $session->max_attempts) {
                abort(409, 'Batas percobaan ujian sudah habis.');
            }

            $snapshot = $this->buildSnapshot($session);

            if ($snapshot === []) {
                abort(400, 'Bank soal tidak memiliki soal aktif.');
            }

            $startedAt = now();
            $endsAt = $startedAt->copy()->addMinutes($session->duration_minutes);

            if ($endsAt->gt($session->ends_at)) {
                $endsAt = $session->ends_at;
            }

            $attempt = ExamAttempt::query()->create([
                'exam_session_id' => $session->id,
                'ukt_registration_id' => $registration->id,
                'account_id' => $account->id,
                'started_at' => $startedAt,
                'ends_at' => $endsAt,
                'status' => ExamAttempt::STATUS_IN_PROGRESS,
                'question_snapshot' => $snapshot,
            ]);

            $this->audit->log($account, 'ukt.exam.start', 'exam_attempts', $attempt->id, null, [
                'exam_session_id' => $session->id,
                'question_count' => count($snapshot),
            ]);

            return $attempt;
        });
    }

    /** Bangun snapshot soal dari bank (dengan acak bila dikonfigurasi). */
    private function buildSnapshot(ExamSession $session): array
    {
        $event = $session->event()->first();
        $limit = $event?->configuration?->theory_question_count;

        $questions = Question::query()
            ->with('options')
            ->where('question_bank_id', $session->question_bank_id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($session->shuffle_questions) {
            $questions = $questions->shuffle();
        }

        if ($limit !== null && $limit > 0) {
            $questions = $questions->take((int) $limit);
        }

        return $questions->map(function (Question $question) use ($session): array {
            $options = $question->options->all();

            if ($session->shuffle_options) {
                shuffle($options);
            }

            return [
                'question_id' => $question->id,
                'version' => $question->version,
                'type' => $question->question_type,
                'category' => $question->category,
                'text' => $question->question_text,
                'points' => $question->points,
                'options' => array_map(fn (QuestionOption $o): array => [
                    'id' => $o->id,
                    'text' => $o->option_text,
                ], $options),
                // Kunci jawaban server-side saja (untuk auto-grade).
                'correct_option_id' => $question->question_type === Question::TYPE_SINGLE_CHOICE
                    ? $question->options->firstWhere('is_correct', true)?->id
                    : null,
            ];
        })->values()->all();
    }

    /** Snapshot untuk klien: kunci jawaban dan info internal dibuang. */
    public function publicSnapshot(ExamAttempt $attempt): array
    {
        $snapshot = $attempt->question_snapshot ?? [];

        return array_map(function (array $item): array {
            unset($item['correct_option_id']);

            return $item;
        }, $snapshot);
    }

    /** Autosave jawaban (upsert per soal). Tahan reload/gangguan jaringan. */
    public function saveAnswers(ExamAttempt $attempt, Account $account, array $answers): ExamAttempt
    {
        if ((int) $attempt->account_id !== (int) $account->id) {
            throw new AuthorizationException('Attempt ini milik peserta lain.');
        }

        $this->ensureAttemptActive($attempt);

        $snapshot = collect($attempt->question_snapshot ?? [])->keyBy('question_id');

        DB::transaction(function () use ($attempt, $answers, $snapshot): void {
            foreach ($answers as $answer) {
                $questionId = (int) ($answer['question_id'] ?? 0);
                $item = $snapshot->get($questionId);

                if ($item === null) {
                    abort(422, "Soal {$questionId} tidak ada pada attempt ini.");
                }

                $data = [
                    'question_id' => $questionId,
                    'question_version' => $item['version'],
                    'question_snapshot' => $item['text'],
                    'answered_at' => now(),
                ];

                if ($item['type'] === Question::TYPE_SINGLE_CHOICE) {
                    $optionId = (int) ($answer['selected_option_id'] ?? 0);
                    $valid = collect($item['options'])->contains('id', $optionId);

                    if (! $valid) {
                        abort(422, "Pilihan jawaban untuk soal {$questionId} tidak valid.");
                    }

                    $data['selected_option_id'] = $optionId;
                    $data['answer_text'] = null;
                } else {
                    $data['answer_text'] = $answer['answer_text'] ?? null;
                    $data['selected_option_id'] = null;
                }

                ExamAnswer::query()->updateOrCreate(
                    ['exam_attempt_id' => $attempt->id, 'question_id' => $questionId],
                    $data,
                );
            }
        });

        return $attempt->refresh();
    }

    private function ensureAttemptActive(ExamAttempt $attempt): void
    {
        if ($attempt->status !== ExamAttempt::STATUS_IN_PROGRESS) {
            abort(409, 'Attempt sudah diserahkan atau ditutup.');
        }

        if ($attempt->isExpired()) {
            $attempt->update(['status' => ExamAttempt::STATUS_EXPIRED]);
            abort(409, 'Waktu ujian sudah habis.');
        }
    }

    /**
     * Submit attempt — idempotent. Retry dengan key yang sama
     * mengembalikan attempt yang sama tanpa penilaian ganda.
     */
    public function submitAttempt(ExamAttempt $attempt, Account $account, string $idempotencyKey): ExamAttempt
    {
        if ((int) $attempt->account_id !== (int) $account->id) {
            throw new AuthorizationException('Attempt ini milik peserta lain.');
        }

        if ($attempt->idempotency_key !== null) {
            if ($attempt->idempotency_key !== $idempotencyKey) {
                abort(409, 'Attempt sudah diserahkan dengan Idempotency-Key yang berbeda.');
            }

            return $attempt->refresh();
        }

        if ($attempt->status !== ExamAttempt::STATUS_IN_PROGRESS) {
            abort(409, 'Attempt sudah diserahkan atau ditutup.');
        }

        if ($attempt->isExpired()) {
            $attempt->update(['status' => ExamAttempt::STATUS_EXPIRED]);
            abort(409, 'Waktu ujian sudah habis; attempt ditutup tanpa submit.');
        }

        $promoted = null;

        $attempt = DB::transaction(function () use ($attempt, $account, $idempotencyKey, &$promoted): ExamAttempt {
            $attempt->update([
                'submitted_at' => now(),
                'status' => ExamAttempt::STATUS_SUBMITTED,
                'idempotency_key' => $idempotencyKey,
            ]);

            $this->autoGrade($attempt);

            $this->audit->log($account, 'ukt.exam.submit', 'exam_attempts', $attempt->id, ['status' => 'in_progress'], ['status' => 'submitted']);

            // D-021: bila praktik sudah dicatat, penyerahan teori
            // melengkapi ujian → naik otomatis (dalam transaksi yang sama).
            $promoted = $this->maybeAutoPromote($attempt->registration()->firstOrFail(), $account);

            return $attempt->refresh();
        });

        if ($promoted !== null) {
            $this->notifyAutoPromotion($promoted);
        }

        return $attempt;
    }

    /** Auto-grade soal objektif (deterministik, dari snapshot). */
    private function autoGrade(ExamAttempt $attempt): ExamScore
    {
        $snapshot = collect($attempt->question_snapshot ?? [])->keyBy('question_id');
        $answers = $attempt->answers()->get()->keyBy('question_id');

        $objective = 0.0;
        $hasEssay = false;

        foreach ($snapshot as $questionId => $item) {
            $answer = $answers->get($questionId);

            if ($item['type'] === Question::TYPE_ESSAY) {
                $hasEssay = true;
                continue;
            }

            $correct = $answer !== null
                && $answer->selected_option_id !== null
                && (int) $answer->selected_option_id === (int) ($item['correct_option_id'] ?? 0);

            $score = $correct ? (float) $item['points'] : 0.0;
            $objective += $score;

            if ($answer !== null) {
                $answer->update(['score' => $score]);
            }
        }

        $total = $hasEssay ? null : $objective;

        return ExamScore::query()->updateOrCreate(
            ['exam_attempt_id' => $attempt->id],
            [
                'objective_score' => $objective,
                'essay_score' => null,
                'total_score' => $total,
                'status' => $hasEssay ? ExamScore::STATUS_PENDING_ESSAY : ExamScore::STATUS_GRADED,
            ],
        );
    }

    /**
     * Penilaian esai manual. Bila semua esai sudah dinilai, attempt
     * menjadi graded dan total teori terhitung.
     *
     * @param  array<int, array{ question_id: int, score: float|int, note?: string }>  $scores
     */
    public function scoreEssays(ExamAttempt $attempt, Account $scorer, array $scores): ExamScore
    {
        $this->requirePermission($scorer, 'ukt.score.essay');

        if ((int) $attempt->account_id === (int) $scorer->id) {
            throw new AuthorizationException('Peserta tidak dapat menilai ujiannya sendiri.');
        }

        if (! in_array($attempt->status, [ExamAttempt::STATUS_SUBMITTED, ExamAttempt::STATUS_GRADED], true)) {
            abort(409, 'Attempt belum diserahkan.');
        }

        $snapshot = collect($attempt->question_snapshot ?? [])->keyBy('question_id');

        return DB::transaction(function () use ($attempt, $scorer, $scores, $snapshot): ExamScore {
            foreach ($scores as $entry) {
                $questionId = (int) $entry['question_id'];
                $item = $snapshot->get($questionId);

                if ($item === null || $item['type'] !== Question::TYPE_ESSAY) {
                    abort(422, "Soal {$questionId} bukan soal esai pada attempt ini.");
                }

                $score = (float) $entry['score'];

                if ($score < 0 || $score > (float) $item['points']) {
                    abort(422, "Nilai esai soal {$questionId} di luar rentang 0–{$item['points']}.");
                }

                $answerData = [
                    'question_version' => $item['version'],
                    'question_snapshot' => $item['text'],
                    'score' => $score,
                    'answered_at' => now(),
                ];

                // Jangan menimpa jawaban esai peserta bila tidak dikirim ulang.
                if (array_key_exists('answer_text', $entry)) {
                    $answerData['answer_text'] = $entry['answer_text'];
                }

                ExamAnswer::query()->updateOrCreate(
                    ['exam_attempt_id' => $attempt->id, 'question_id' => $questionId],
                    $answerData,
                );
            }

            $scoreRecord = $attempt->score()->firstOrFail();

            $essayQuestions = $snapshot->filter(fn (array $item): bool => $item['type'] === Question::TYPE_ESSAY);
            $scoredEssays = ExamAnswer::query()
                ->where('exam_attempt_id', $attempt->id)
                ->whereIn('question_id', $essayQuestions->keys()->all())
                ->whereNotNull('score')
                ->count();

            if ($scoredEssays >= $essayQuestions->count()) {
                $essayTotal = (float) ExamAnswer::query()
                    ->where('exam_attempt_id', $attempt->id)
                    ->whereIn('question_id', $essayQuestions->keys()->all())
                    ->sum('score');

                $scoreRecord->update([
                    'essay_score' => $essayTotal,
                    'total_score' => (float) $scoreRecord->objective_score + $essayTotal,
                    'status' => ExamScore::STATUS_GRADED,
                    'scored_by' => $scorer->id,
                ]);

                $attempt->update(['status' => ExamAttempt::STATUS_GRADED]);
            }

            // Bila hasil sudah diterbitkan otomatis (D-021) sebelum esai
            // dinilai, isi nilai teori yang masih kosong dari skor akhir.
            $graded = $scoreRecord->refresh();

            if ($graded->status === ExamScore::STATUS_GRADED) {
                $existingResult = UktResult::query()->where('ukt_registration_id', $attempt->ukt_registration_id)->first();

                if ($existingResult !== null && $existingResult->theory_score === null) {
                    $event = $attempt->registration()->firstOrFail()->event()->firstOrFail();
                    $existingResult->update([
                        'theory_score' => $graded->total_score,
                        'final_score' => $this->computeFinalScore($event, $graded->total_score, $existingResult->practical_score),
                    ]);
                }
            }

            $this->audit->log($scorer, 'ukt.exam.essay_score', 'exam_attempts', $attempt->id, null, [
                'essay_scored' => count($scores),
                'status' => $scoreRecord->refresh()->status,
            ]);

            return $scoreRecord->refresh();
        });
    }

    // ------------------------------------------------------------------
    // Penilaian praktik (U33–U35)
    // ------------------------------------------------------------------

    /**
     * Catat nilai praktik. Penguji HARUS ditunjuk per event (assignment
     * examiner) + permission `ukt.score.practical`.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPractical(UktEvent $event, UktRegistration $registration, Account $examiner, array $data): PracticalAssessment
    {
        $this->requirePermission($examiner, 'ukt.score.practical');
        $this->requireAssignment($event, $examiner, UktEventAssignment::ROLE_EXAMINER);

        if ((int) $registration->ukt_event_id !== (int) $event->id) {
            abort(422, 'Pendaftaran bukan milik event ini.');
        }

        if ($registration->registration_status !== UktRegistration::STATUS_CONFIRMED
            && $registration->registration_status !== UktRegistration::STATUS_COMPLETED) {
            abort(400, 'Nilai praktik hanya untuk peserta terkonfirmasi.');
        }

        $existing = PracticalAssessment::query()
            ->where('ukt_registration_id', $registration->id)
            ->first();

        if ($existing !== null) {
            abort(409, 'Nilai praktik untuk pendaftaran ini sudah ada; gunakan koreksi (U35).');
        }

        $total = $this->sumPracticalScores($data['scores'] ?? []);

        $assessment = PracticalAssessment::query()->create([
            'ukt_registration_id' => $registration->id,
            'ukt_event_id' => $event->id,
            'examiner_account_id' => $examiner->id,
            'rubric_version' => $data['rubric_version'] ?? null,
            'assessment_date' => $data['assessment_date'] ?? now()->toDateString(),
            'scores' => $data['scores'] ?? [],
            'score' => $total,
            'notes' => $data['notes'] ?? null,
            'status' => PracticalAssessment::STATUS_RECORDED,
        ]);

        $this->audit->log($examiner, 'ukt.practical.record', 'practical_assessments', $assessment->id, null, [
            'ukt_registration_id' => $registration->id,
            'score' => $total,
            'rubric_version' => $assessment->rubric_version,
        ]);

        // D-021: bila teori sudah diserahkan, pencatatan praktik
        // melengkapi ujian → naik otomatis.
        if (($promoted = $this->maybeAutoPromote($registration, $examiner)) !== null) {
            $this->notifyAutoPromotion($promoted);
        }

        return $assessment;
    }

    /** @param  array<int, array{ category: string, score: float|int, max_score?: float|int, note?: string }>  $scores */
    private function sumPracticalScores(array $scores): float
    {
        $total = 0.0;

        foreach ($scores as $entry) {
            $total += (float) ($entry['score'] ?? 0);
        }

        return $total;
    }

    /** @param  array<string, mixed>  $data */
    public function updatePractical(PracticalAssessment $assessment, Account $actor, array $data, ?string $reason = null): PracticalAssessment
    {
        $isExaminer = (int) $assessment->examiner_account_id === (int) $actor->id
            && $this->permissions->has($actor, 'ukt.score.practical');
        $isReviewer = $this->permissions->has($actor, 'ukt.review');

        if (! $isExaminer && ! $isReviewer) {
            throw new AuthorizationException('Hanya penguji yang sama atau penanggung jawab yang dapat mengoreksi nilai praktik.');
        }

        $result = UktResult::query()->where('ukt_registration_id', $assessment->ukt_registration_id)->first();

        if ($result !== null && $result->review_status !== UktResult::REVIEW_PENDING && ($reason === null || trim($reason) === '')) {
            abort(400, 'Koreksi setelah hasil masuk review wajib disertai alasan.');
        }

        $before = ['score' => $assessment->score, 'status' => $assessment->status];

        if (array_key_exists('scores', $data)) {
            $assessment->scores = $data['scores'];
            $assessment->score = $this->sumPracticalScores($data['scores']);
        }

        if (array_key_exists('notes', $data)) {
            $assessment->notes = $data['notes'];
        }

        if (array_key_exists('rubric_version', $data)) {
            $assessment->rubric_version = $data['rubric_version'];
        }

        $assessment->save();

        $this->audit->log($actor, 'ukt.practical.update', 'practical_assessments', $assessment->id, $before, ['score' => $assessment->score], $reason);

        // Jaga kebenaran hasil yang sudah diterbitkan: skor praktik pada
        // hasil mengikuti koreksi nilai praktik (tanpa mengubah tingkatan
        // yang sudah berlaku — D-021).
        $result = UktResult::query()->where('ukt_registration_id', $assessment->ukt_registration_id)->first();

        if ($result !== null) {
            $event = UktEvent::query()->findOrFail($assessment->ukt_event_id);
            $result->update([
                'practical_score' => $assessment->score,
                'final_score' => $this->computeFinalScore($event, $result->theory_score, $assessment->score),
            ]);
        }

        return $assessment->refresh();
    }

    // ------------------------------------------------------------------
    // Kenaikan otomatis D-021: ikut ujian = naik tingkat.
    // ------------------------------------------------------------------

    /**
     * Apakah event memakai komponen praktik. Default: ya — UKT terdiri
     * atas teori + praktik langsung. Event teori saja diatur lewat
     * `eligibility_config.practical_required = false` (konfigurasi per
     * event, bukan hard-code).
     */
    public function practicalRequired(UktEvent $event): bool
    {
        return (bool) ($event->eligibility_config['practical_required'] ?? true);
    }

    /**
     * Tingkat tujuan: dari `target_level_code` event bila diisi; bila
     * tidak, tingkat aktif berikutnya setelah tingkatan anggota saat ini
     * (urut `ordinal`). Null bila anggota sudah di tingkat tertinggi.
     */
    private function resolveTargetLevel(UktEvent $event, Member $member): ?MemberLevel
    {
        $targetCode = $event->eligibility_config['target_level_code'] ?? null;

        if (is_string($targetCode) && $targetCode !== '') {
            return MemberLevel::query()->where('code', $targetCode)->first();
        }

        $current = $member->level()->first();

        if ($current === null) {
            return null;
        }

        return MemberLevel::query()->active()
            ->where('ordinal', '>', $current->ordinal)
            ->orderBy('ordinal')
            ->first();
    }

    /**
     * Pemicu kenaikan otomatis D-021. Ujian dianggap selesai bila attempt
     * teori sudah diserahkan DAN nilai praktik sudah dicatat (bila event
     * memakai praktik). Bila lengkap, susun/perbarui hasil, naikkan
     * tingkatan, catat riwayat, terbitkan sertifikat, dan publikasikan
     * hasil — semua dalam satu transaksi. Idempotent: hasil yang sudah
     * disahkan/diterbitkan dikembalikan apa adanya tanpa duplikasi
     * RankHistory/sertifikat. Nilai TIDAK menjadi gerbang apa pun.
     */
    public function maybeAutoPromote(UktRegistration $registration, ?Account $actor = null): ?UktResult
    {
        if ($registration->registration_status === UktRegistration::STATUS_CANCELLED) {
            return null;
        }

        $event = $registration->event()->firstOrFail();
        $member = $registration->member()->firstOrFail();

        $attempt = ExamAttempt::query()
            ->where('ukt_registration_id', $registration->id)
            ->whereIn('status', [ExamAttempt::STATUS_SUBMITTED, ExamAttempt::STATUS_GRADED])
            ->latest('id')
            ->first();

        if ($attempt === null) {
            return null;
        }

        $assessment = PracticalAssessment::query()
            ->where('ukt_registration_id', $registration->id)
            ->first();

        if ($this->practicalRequired($event) && $assessment === null) {
            return null;
        }

        return DB::transaction(function () use ($registration, $event, $member, $attempt, $assessment, $actor): ?UktResult {
            $existing = UktResult::query()->where('ukt_registration_id', $registration->id)->first();

            // Idempotent: sudah diterbitkan → tidak ada yang diulang.
            if ($existing !== null && $existing->isApproved()) {
                return $existing->refresh();
            }

            $theoryScore = null;

            $examScore = ExamScore::query()->where('exam_attempt_id', $attempt->id)->first();

            if ($examScore !== null && $examScore->status === ExamScore::STATUS_GRADED) {
                $theoryScore = $examScore->total_score;
            }

            $practicalScore = $assessment?->score;
            $final = $this->computeFinalScore($event, $theoryScore, $practicalScore);

            $targetLevel = $existing?->target_level_id !== null
                ? MemberLevel::query()->find($existing->target_level_id)
                : $this->resolveTargetLevel($event, $member);

            $fromLevelId = $member->current_level_id;

            $result = UktResult::query()->updateOrCreate(
                ['ukt_registration_id' => $registration->id],
                [
                    'exam_attempt_id' => $attempt->id,
                    'member_id' => $member->id,
                    'target_level_id' => $targetLevel?->id,
                    'theory_score' => $theoryScore,
                    'practical_score' => $practicalScore,
                    'final_score' => $final,
                    'result_status' => UktResult::RESULT_PUBLISHED,
                    'approval_status' => UktResult::APPROVAL_APPROVED,
                    'approved_at' => now(),
                    'approval_note' => 'Naik otomatis setelah mengikuti ujian (D-021).',
                    'published_at' => now(),
                ],
            );

            if ($attempt !== null) {
                ExamScore::query()->where('exam_attempt_id', $attempt->id)
                    ->update(['ukt_result_id' => $result->id]);
            }

            // Naik tingkat — kecuali sudah di tingkat tertinggi (atau
            // tingkat tujuan sama dengan tingkatan saat ini).
            if ($targetLevel !== null && (int) $fromLevelId !== (int) $targetLevel->id) {
                $member->update(['current_level_id' => $targetLevel->id]);

                if (! RankHistory::query()->where('approval_reference', 'UKT-RESULT-'.$result->id)->exists()) {
                    RankHistory::query()->create([
                        'member_id' => $member->id,
                        'from_level_id' => $fromLevelId,
                        'to_level_id' => $targetLevel->id,
                        'ukt_event_id' => $event->id,
                        'approval_reference' => 'UKT-RESULT-'.$result->id,
                        'effective_at' => now(),
                        'approved_by_account_id' => null,
                        'reason' => 'Kenaikan otomatis setelah mengikuti ujian UKT (D-021).',
                    ]);
                }
            }

            Certificate::query()->firstOrCreate(
                ['ukt_result_id' => $result->id],
                [
                    'member_id' => $member->id,
                    'certificate_type' => Certificate::TYPE_UKT,
                    'title' => 'Sertifikat UKT — '.$event->title,
                    'issuer' => 'PIMPDA 145 Kabupaten Serang',
                    'issue_date' => now()->toDateString(),
                    'certificate_number' => null,
                    'file_asset_id' => null,
                    'ukt_event_id' => $event->id,
                    'verification_status' => Certificate::STATUS_VERIFIED,
                    'verified_by' => null,
                    'verified_at' => now(),
                ],
            );

            $registration->update(['registration_status' => UktRegistration::STATUS_COMPLETED]);

            $this->audit->log($actor, 'ukt.result.auto_promote', 'ukt_results', $result->id, ['approval_status' => 'pending'], [
                'approval_status' => 'approved',
                'result_status' => 'published',
                'from_level_id' => $fromLevelId,
                'to_level_id' => $targetLevel?->id,
            ], 'Kenaikan otomatis D-021.');

            return $result->refresh();
        });
    }

    /** Notifikasi in-app ke anggota setelah kenaikan otomatis ter-commit. */
    private function notifyAutoPromotion(UktResult $result): void
    {
        $registration = $result->registration()->firstOrFail();
        $event = $registration->event()->firstOrFail();
        $member = $result->member()->firstOrFail();
        $promoted = RankHistory::query()->where('approval_reference', 'UKT-RESULT-'.$result->id)->exists();

        $detail = $promoted
            ? 'Selamat! Anda naik otomatis ke '.($result->targetLevel?->name ?? 'tingkat berikutnya').' setelah mengikuti ujian UKT. Sertifikat UKT telah diterbitkan.'
            : 'Anda telah mengikuti ujian UKT. Sertifikat UKT telah diterbitkan.';

        $this->notifications->sendFromTemplate(
            'ukt_result',
            (int) $member->account_id,
            Notification::TYPE_UKT_RESULT,
            [
                'nama' => $member->full_name,
                'judul' => 'Hasil UKT — '.$event->title,
                'detail' => $detail,
            ],
            'Hasil UKT: '.$event->title,
            null,
            'ukt_results',
            $result->id,
        );
    }

    // ------------------------------------------------------------------
    // Hasil, review, pengesahan (U36–U40)
    // ------------------------------------------------------------------

    /** @param  array<string, mixed>  $filters */
    public function visibleResults(UktEvent $event, Account $account, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = UktResult::query()
            ->with(['member.account', 'targetLevel', 'reviewer', 'approver'])
            ->whereHas('registration', fn ($q) => $q->where('ukt_event_id', $event->id));

        $canReview = $this->permissions->has($account, 'ukt.review')
            || $this->permissions->has($account, 'ukt.approve');

        if (! $canReview) {
            $member = $this->memberOf($account);
            $query->where('member_id', $member->id)
                ->where('result_status', UktResult::RESULT_PUBLISHED);
        }

        if (! empty($filters['result_status'])) {
            $query->where('result_status', $filters['result_status']);
        }

        if (! empty($filters['approval_status'])) {
            $query->where('approval_status', $filters['approval_status']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    /**
     * Susun hasil dari nilai teori (attempt terbaru yang sudah dinilai)
     * + nilai praktik. Nilai teori & praktik tetap terpisah.
     */
    public function compileResult(UktRegistration $registration, Account $actor): UktResult
    {
        $this->requirePermission($actor, 'ukt.review');

        $event = $registration->event()->firstOrFail();

        $existing = UktResult::query()->where('ukt_registration_id', $registration->id)->first();

        if ($existing !== null && $existing->isApproved()) {
            abort(400, 'Hasil yang sudah disahkan tidak dapat disusun ulang; gunakan koreksi (U40).');
        }

        $compiled = DB::transaction(function () use ($registration, $actor, $event, $existing): UktResult {
            $attempt = ExamAttempt::query()
                ->where('ukt_registration_id', $registration->id)
                ->whereIn('status', [ExamAttempt::STATUS_SUBMITTED, ExamAttempt::STATUS_GRADED])
                ->latest('id')
                ->first();

            $theoryScore = null;

            if ($attempt !== null) {
                $examScore = ExamScore::query()->where('exam_attempt_id', $attempt->id)->first();

                if ($examScore !== null && $examScore->status === ExamScore::STATUS_GRADED) {
                    $theoryScore = $examScore->total_score;
                }
            }

            $assessment = PracticalAssessment::query()
                ->where('ukt_registration_id', $registration->id)
                ->first();

            $practicalScore = $assessment?->score;

            $targetLevelId = $existing?->target_level_id;

            if ($targetLevelId === null) {
                $targetCode = $event->eligibility_config['target_level_code'] ?? null;

                if (is_string($targetCode)) {
                    $targetLevelId = MemberLevel::query()->where('code', $targetCode)->value('id');
                }
            }

            $final = $this->computeFinalScore($event, $theoryScore, $practicalScore);
            $complete = $theoryScore !== null && $practicalScore !== null;

            $result = UktResult::query()->updateOrCreate(
                ['ukt_registration_id' => $registration->id],
                [
                    'exam_attempt_id' => $attempt?->id,
                    'member_id' => $registration->member_id,
                    'target_level_id' => $targetLevelId,
                    'theory_score' => $theoryScore,
                    'practical_score' => $practicalScore,
                    'final_score' => $final,
                    'result_status' => $complete ? UktResult::RESULT_IN_REVIEW : UktResult::RESULT_DRAFT,
                ],
            );

            if ($attempt !== null) {
                ExamScore::query()->where('exam_attempt_id', $attempt->id)
                    ->update(['ukt_result_id' => $result->id]);
            }

            $this->audit->log($actor, 'ukt.result.compile', 'ukt_results', $result->id, null, [
                'ukt_registration_id' => $registration->id,
                'theory_score' => $theoryScore,
                'practical_score' => $practicalScore,
                'final_score' => $final,
            ]);

            return $result->refresh();
        });

        // D-021: bila ujian sudah selesai (mis. disusun setelah ujian,
        // atau ujian selesai sebelum D-021 berlaku), susun hasil juga
        // menaikkan tingkat secara otomatis.
        $promoted = $this->maybeAutoPromote($registration, $actor);

        if ($promoted !== null) {
            $this->notifyAutoPromotion($promoted);

            return $promoted;
        }

        return $compiled;
    }

    private function computeFinalScore(UktEvent $event, mixed $theory, mixed $practical): ?float
    {
        if ($theory === null || $practical === null) {
            return null;
        }

        $config = $event->configuration()->first();

        // Bobot dari konfigurasi; bila belum diputuskan (U-006),
        // final_score tetap null — ambang/bobot TIDAK dikarang.
        $theoryWeight = $config?->theory_weight ?? $event->scoring_config['theory_weight'] ?? null;
        $practicalWeight = $config?->practical_weight ?? $event->scoring_config['practical_weight'] ?? null;

        if ($theoryWeight === null || $practicalWeight === null) {
            return null;
        }

        return round((float) $theory * (float) $theoryWeight + (float) $practical * (float) $practicalWeight, 2);
    }

    /**
     * Review penanggung jawab: siap disahkan, atau dikembalikan untuk
     * koreksi (alasan wajib). N-003: reviewer bukan penguji/penilai esai.
     */
    public function reviewResult(UktResult $result, Account $reviewer, string $decision, ?string $note = null): UktResult
    {
        $this->requirePermission($reviewer, 'ukt.review');

        $event = $result->registration()->firstOrFail()->event()->firstOrFail();
        $this->requireAssignment($event, $reviewer, UktEventAssignment::ROLE_REVIEWER);

        if (in_array((int) $reviewer->id, $this->involvedAccountIds($result), true)) {
            throw new AuthorizationException('Penguji/penilai esai tidak dapat menjadi penanggung jawab pada hasil yang sama (N-003).');
        }

        if ($result->isApproved()) {
            abort(400, 'Hasil yang sudah disahkan tidak dapat ditinjau ulang; gunakan koreksi (U40).');
        }

        if ($decision === 'return_for_correction' && ($note === null || trim($note) === '')) {
            abort(422, 'Alasan pengembalian untuk koreksi wajib diisi.');
        }

        if (! in_array($decision, ['ready_for_approval', 'return_for_correction'], true)) {
            abort(422, 'Keputusan review tidak dikenal.');
        }

        $result->update([
            'review_status' => $decision === 'ready_for_approval'
                ? UktResult::REVIEW_READY
                : UktResult::REVIEW_RETURNED,
            'result_status' => $decision === 'ready_for_approval'
                ? UktResult::RESULT_READY_FOR_APPROVAL
                : UktResult::RESULT_IN_REVIEW,
            'reviewer_account_id' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        $this->audit->log($reviewer, 'ukt.result.review', 'ukt_results', $result->id, null, [
            'decision' => $decision,
            'review_status' => $result->review_status,
        ], $note);

        $member = $result->registration()->firstOrFail()->member()->firstOrFail();
        $this->notifications->sendFromTemplate(
            'ukt_result',
            (int) $member->account_id,
            Notification::TYPE_UKT_RESULT,
            [
                'nama' => $member->full_name,
                'judul' => 'Hasil UKT — '.$event->title,
                'detail' => $decision === 'ready_for_approval'
                    ? 'Hasil Anda sudah ditinjau dan siap disahkan.'
                    : 'Hasil Anda dikembalikan untuk koreksi. '.($note ?? ''),
            ],
            'Hasil UKT ditinjau: '.$event->title,
            null,
            'ukt_results',
            $result->id,
        );

        return $result->refresh();
    }

    /**
     * Pengesahan pejabat berwenang (U39) — JALUR MANUAL LAMA, dipertahankan
     * untuk kompatibilitas. Sejak D-021 pengesahan TIDAK LAGI menjadi
     * gerbang kenaikan tingkat: peserta naik otomatis saat ujian selesai
     * (maybeAutoPromote). Hasil yang sudah diterbitkan otomatis ditolak
     * di sini (400, gunakan koreksi U40 bila perlu perubahan).
     */
    public function approveResult(UktResult $result, Account $approver, string $decision, ?string $note = null, ?int $targetLevelId = null): UktResult
    {
        $this->requirePermission($approver, 'ukt.approve');

        $registration = $result->registration()->firstOrFail();
        $event = $registration->event()->firstOrFail();
        $this->requireAssignment($event, $approver, UktEventAssignment::ROLE_APPROVER);

        if (in_array((int) $approver->id, $this->involvedAccountIds($result), true)
            || (int) $result->reviewer_account_id === (int) $approver->id) {
            throw new AuthorizationException('Penguji/peninjau tidak dapat mengesahkan hasil yang sama (N-003).');
        }

        if ($result->isApproved()) {
            abort(400, 'Hasil sudah disahkan; gunakan koreksi (U40) bila perlu perubahan.');
        }

        if ($result->review_status !== UktResult::REVIEW_READY) {
            abort(400, 'Hasil hanya dapat disahkan setelah penanggung jawab menyatakan siap disahkan.');
        }

        if (! in_array($decision, ['approved', 'rejected'], true)) {
            abort(422, 'Keputusan pengesahan tidak dikenal.');
        }

        if ($decision === 'rejected' && ($note === null || trim($note) === '')) {
            abort(422, 'Alasan penolakan pengesahan wajib diisi.');
        }

        if ($decision === 'approved') {
            if ($result->theory_score === null || $result->practical_score === null) {
                abort(400, 'Nilai teori dan praktik harus lengkap sebelum pengesahan.');
            }

            if ($targetLevelId !== null) {
                $result->target_level_id = $targetLevelId;
            }
        }

        $approved = DB::transaction(function () use ($result, $approver, $decision, $note, $registration, $event): UktResult {
            if ($decision === 'rejected') {
                $result->update([
                    'approval_status' => UktResult::APPROVAL_REJECTED,
                    'result_status' => UktResult::RESULT_REJECTED,
                    'approver_account_id' => $approver->id,
                    'approved_at' => now(),
                    'approval_note' => $note,
                ]);

                $this->audit->log($approver, 'ukt.result.approve', 'ukt_results', $result->id, ['approval_status' => 'pending'], ['approval_status' => 'rejected'], $note);

                return $result->refresh();
            }

            $member = $result->member()->firstOrFail();
            $fromLevelId = $member->current_level_id;
            $certificate = null;

            if ($result->target_level_id !== null) {
                $member->update(['current_level_id' => $result->target_level_id]);

                RankHistory::query()->create([
                    'member_id' => $member->id,
                    'from_level_id' => $fromLevelId,
                    'to_level_id' => $result->target_level_id,
                    'ukt_event_id' => $event->id,
                    'approval_reference' => 'UKT-RESULT-'.$result->id,
                    'effective_at' => now(),
                    'approved_by_account_id' => $approver->id,
                    'reason' => $note ?? 'Hasil UKT disahkan.',
                ]);
            }

            $certificate = Certificate::query()->create([
                'member_id' => $member->id,
                'certificate_type' => Certificate::TYPE_UKT,
                'title' => 'Sertifikat UKT — '.$event->title,
                'issuer' => 'PIMPDA 145 Kabupaten Serang',
                'issue_date' => now()->toDateString(),
                'certificate_number' => null,
                'file_asset_id' => null,
                'ukt_event_id' => $event->id,
                'ukt_result_id' => $result->id,
                'verification_status' => Certificate::STATUS_VERIFIED,
                'verified_by' => $approver->id,
                'verified_at' => now(),
            ]);

            $result->update([
                'approval_status' => UktResult::APPROVAL_APPROVED,
                'result_status' => UktResult::RESULT_PUBLISHED,
                'approver_account_id' => $approver->id,
                'approved_at' => now(),
                'approval_note' => $note,
                'published_at' => now(),
            ]);

            $registration->update(['registration_status' => UktRegistration::STATUS_COMPLETED]);

            $this->audit->log($approver, 'ukt.result.approve', 'ukt_results', $result->id, ['approval_status' => 'pending'], [
                'approval_status' => 'approved',
                'result_status' => 'published',
                'from_level_id' => $fromLevelId,
                'to_level_id' => $result->target_level_id,
                'certificate_id' => $certificate->id,
            ], $note);

            return $result->refresh();
        });

        // Notifikasi in-app ke anggota setelah transaksi pengesahan commit.
        $member = $registration->member()->firstOrFail();
        $this->notifications->sendFromTemplate(
            'ukt_result',
            (int) $member->account_id,
            Notification::TYPE_UKT_RESULT,
            [
                'nama' => $member->full_name,
                'judul' => 'Hasil UKT — '.$event->title,
                'detail' => $decision === 'approved'
                    ? 'Hasil UKT Anda disahkan dan tingkatan diperbarui.'
                    : 'Hasil UKT Anda tidak disahkan. '.($note ?? ''),
            ],
            'Hasil UKT disahkan: '.$event->title,
            null,
            'ukt_results',
            $approved->id,
        );

        return $approved;
    }

    /**
     * Koreksi setelah pengesahan (U40): dicatat sebagai record koreksi
     * baru di `correction_history`; jejak approval awal TIDAK dihapus.
     * Koreksi hanya boleh mengubah skor/catatan — tingkatan yang sudah
     * berlaku TIDAK diubah ulang lewat jalur ini.
     *
     * @param  array<string, mixed>  $data
     */
    public function correctResult(UktResult $result, Account $actor, array $data, string $reason): UktResult
    {
        $this->requirePermission($actor, 'ukt.correct');

        if (! $result->isApproved()) {
            abort(400, 'Koreksi pasca-pengesahan hanya untuk hasil yang sudah disahkan.');
        }

        if (trim($reason) === '') {
            abort(422, 'Alasan koreksi wajib diisi.');
        }

        $before = [
            'theory_score' => $result->theory_score,
            'practical_score' => $result->practical_score,
            'final_score' => $result->final_score,
        ];

        $event = $result->registration()->firstOrFail()->event()->firstOrFail();

        if (array_key_exists('theory_score', $data)) {
            $result->theory_score = $data['theory_score'];
        }

        if (array_key_exists('practical_score', $data)) {
            $result->practical_score = $data['practical_score'];
        }

        $result->final_score = $this->computeFinalScore($event, $result->theory_score, $result->practical_score);

        if (array_key_exists('review_note', $data)) {
            $result->review_note = $data['review_note'];
        }

        $history = $result->correction_history ?? [];
        $history[] = [
            'reason' => $reason,
            'corrections' => $data,
            'corrected_by' => $actor->id,
            'corrected_at' => now()->toDateTimeString(),
        ];
        $result->correction_history = $history;
        $result->save();

        $this->audit->log($actor, 'ukt.result.correct', 'ukt_results', $result->id, $before, [
            'theory_score' => $result->theory_score,
            'practical_score' => $result->practical_score,
            'final_score' => $result->final_score,
        ], $reason);

        return $result->refresh();
    }

    // ------------------------------------------------------------------
    // Laporan UKT (R5, minimal — laporan penuh Tahap 09) & dashboard
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    public function eventReport(UktEvent $event): array
    {
        $registrations = UktRegistration::query()->where('ukt_event_id', $event->id);
        $payments = Payment::query()
            ->whereIn('ukt_registration_id', UktRegistration::query()->where('ukt_event_id', $event->id)->pluck('id'));
        $results = UktResult::query()
            ->whereIn('ukt_registration_id', UktRegistration::query()->where('ukt_event_id', $event->id)->pluck('id'));

        return [
            'ukt_event_id' => $event->id,
            'event_code' => $event->event_code,
            'title' => $event->title,
            'event_type' => $event->event_type,
            'event_status' => $event->event_status,
            'registrations_total' => (clone $registrations)->count(),
            'registrations_by_status' => (clone $registrations)->selectRaw('registration_status, COUNT(*) as total')->groupBy('registration_status')->pluck('total', 'registration_status'),
            'payments_total' => (clone $payments)->count(),
            'payments_by_status' => (clone $payments)->selectRaw('payment_status, COUNT(*) as total')->groupBy('payment_status')->pluck('total', 'payment_status'),
            'payments_verified_amount' => (string) (clone $payments)->where('payment_status', Payment::STATUS_VERIFIED)->sum('amount'),
            'results_total' => (clone $results)->count(),
            'results_by_status' => (clone $results)->selectRaw('result_status, COUNT(*) as total')->groupBy('result_status')->pluck('total', 'result_status'),
            'level_changes' => RankHistory::query()->where('ukt_event_id', $event->id)->count(),
        ];
    }

    /** @return array<string, mixed> */
    public function memberSummary(Member $member): array
    {
        $registrations = UktRegistration::query()
            ->with('event')
            ->where('member_id', $member->id)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $pendingPayments = Payment::query()
            ->whereIn('ukt_registration_id', UktRegistration::query()->where('member_id', $member->id)->pluck('id'))
            ->where('payment_status', Payment::STATUS_PENDING_VERIFICATION)
            ->count();

        $latestResult = UktResult::query()
            ->where('member_id', $member->id)
            ->where('result_status', UktResult::RESULT_PUBLISHED)
            ->latest('id')
            ->first();

        return [
            'registrations' => $registrations,
            'registrations_total' => UktRegistration::query()->where('member_id', $member->id)->count(),
            'pending_payments' => $pendingPayments,
            'latest_result' => $latestResult,
        ];
    }

    /** @return array<string, mixed> */
    public function adminQueues(): array
    {
        return [
            'payments_pending_verification' => Payment::query()->where('payment_status', Payment::STATUS_PENDING_VERIFICATION)->count(),
            'results_in_review' => UktResult::query()->where('result_status', UktResult::RESULT_IN_REVIEW)->count(),
            'results_ready_for_approval' => UktResult::query()->where('result_status', UktResult::RESULT_READY_FOR_APPROVAL)->count(),
            'events_published' => UktEvent::query()->where('event_status', UktEvent::STATUS_PUBLISHED)->count(),
        ];
    }
}
