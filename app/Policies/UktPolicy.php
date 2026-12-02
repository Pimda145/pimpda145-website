<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Account;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Payment;
use App\Models\PracticalAssessment;
use App\Models\UktEvent;
use App\Models\UktRegistration;
use App\Models\UktResult;
use App\Services\PermissionService;

/**
 * Otorisasi UKT (Tahap 08, API-CONTRACTS §8.1–§8.6).
 * - Event: Admin (`ukt.create`) melihat semua; anggota hanya yang terbit.
 * - Pendaftaran/pembayaran/attempt: pemilik sendiri, atau petugas
 *   berwenang (`ukt.create` / `payment.verify`).
 * - Hasil: reviewer/approver melihat semua; peserta hanya hasil
 *   sendiri SETELAH diterbitkan.
 * - Nilai praktik: penguji/reviewer/approver.
 */
class UktPolicy
{
    public function __construct(
        private readonly PermissionService $permissions,
    ) {}

    private function ownMemberId(Account $account): ?int
    {
        return $account->member()->first()?->id;
    }

    public function viewEvent(Account $account, UktEvent $event): bool
    {
        if ($this->permissions->has($account, 'ukt.create')) {
            return true;
        }

        return $event->isPublished();
    }

    public function viewRegistration(Account $account, UktRegistration $registration): bool
    {
        if ($this->permissions->has($account, 'ukt.create')
            || $this->permissions->has($account, 'payment.verify')) {
            return true;
        }

        return (int) $registration->member_id === (int) $this->ownMemberId($account);
    }

    public function viewPayment(Account $account, Payment $payment): bool
    {
        if ($this->permissions->has($account, 'payment.verify')) {
            return true;
        }

        return (int) $payment->registration->member_id === (int) $this->ownMemberId($account);
    }

    public function viewSession(Account $account, ExamSession $session): bool
    {
        if ($this->permissions->has($account, 'ukt.create')) {
            return true;
        }

        $registration = UktRegistration::query()
            ->where('ukt_event_id', $session->ukt_event_id)
            ->where('member_id', $this->ownMemberId($account))
            ->first();

        return $registration !== null
            && $registration->registration_status === UktRegistration::STATUS_CONFIRMED;
    }

    public function viewAttempt(Account $account, ExamAttempt $attempt): bool
    {
        if ($this->permissions->has($account, 'ukt.create')) {
            return true;
        }

        return (int) $attempt->account_id === (int) $account->id;
    }

    public function viewPractical(Account $account, PracticalAssessment $assessment): bool
    {
        return $this->permissions->has($account, 'ukt.score.practical')
            || $this->permissions->has($account, 'ukt.review')
            || $this->permissions->has($account, 'ukt.approve');
    }

    public function viewResult(Account $account, UktResult $result): bool
    {
        if ($this->permissions->has($account, 'ukt.review')
            || $this->permissions->has($account, 'ukt.approve')) {
            return true;
        }

        return (int) $result->member_id === (int) $this->ownMemberId($account)
            && $result->isPublished();
    }
}
