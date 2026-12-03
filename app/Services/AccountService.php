<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\MemberLevel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Operasi akun: ganti status, ganti password, dan penerbitan password
 * sementara oleh Admin (F-02/F-03). Semua perubahan sensitif diaudit dan
 * sesi lama diinvalidasi bila relevan.
 */
class AccountService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly NbdtsAllocator $allocator,
    ) {}

    /**
     * Buat akun anggota baru lewat allocator NBDTS.
     */
    public function createMemberAccount(
        string $levelCode,
        string $plainPassword,
        array $profile,
        ?Account $actor = null,
        ?string $reason = null,
    ): Account {
        return $this->allocator->allocate($levelCode, $plainPassword, $profile, $actor, $reason);
    }

    /**
     * Transisi status yang diizinkan dari suatu status akun.
     * Satu-satunya sumber kebenaran untuk peta transisi (USER-FLOWS.md
     * §19.1): dipakai penegakan backend di changeStatus() maupun
     * tampilan tombol aksi status di Admin, agar keduanya tidak meleset.
     *
     * @return list<string> Status tujuan yang diizinkan.
     */
    public static function allowedTransitions(string $fromStatus): array
    {
        return [
            Account::STATUS_PENDING_ACTIVATION => [Account::STATUS_ACTIVE, Account::STATUS_INACTIVE],
            Account::STATUS_ACTIVE => [Account::STATUS_SUSPENDED, Account::STATUS_INACTIVE, Account::STATUS_LOCKED],
            Account::STATUS_SUSPENDED => [Account::STATUS_ACTIVE, Account::STATUS_INACTIVE],
            Account::STATUS_LOCKED => [Account::STATUS_ACTIVE, Account::STATUS_INACTIVE],
            Account::STATUS_INACTIVE => [Account::STATUS_ACTIVE],
        ][$fromStatus] ?? [];
    }

    /**
     * Ubah status akun dalam satu transaksi + audit + invalidasi sesi.
     * Transisi yang diizinkan mengikuti USER-FLOWS.md §19.1.
     */
    public function changeStatus(
        Account $account,
        string $newStatus,
        Account $actor,
        string $reason,
        ?Request $request = null,
    ): Account {
        if (! in_array($newStatus, Account::STATUSES, true)) {
            throw new \InvalidArgumentException("Status akun tidak dikenal: {$newStatus}.");
        }

        $allowed = self::allowedTransitions($account->account_status);

        $from = $account->account_status;

        if ($from !== $newStatus && ! in_array($newStatus, $allowed, true)) {
            throw new \DomainException("Transisi status akun {$from} → {$newStatus} tidak diizinkan.");
        }

        return DB::transaction(function () use ($account, $newStatus, $actor, $reason, $request, $from): Account {
            $account->update(['account_status' => $newStatus]);

            $this->audit->log(
                $actor,
                'account.status.change',
                'accounts',
                $account->id,
                ['account_status' => $from],
                ['account_status' => $newStatus],
                $reason,
                $request,
            );

            if (in_array($newStatus, Account::BLOCKED_STATUSES, true)) {
                $this->invalidateSessions($account);
            }

            return $account->fresh();
        });
    }

    /**
     * Terbitkan password sementara oleh Admin (F-03 jalur Admin).
     * Password sementara WAJIB diganti saat login pertama; akun kembali ke
     * status menunggu aktivasi sampai diganti. Password sementara hanya
     * dikembalikan sekali ke pemanggil (penyerahan langsung oleh Admin —
     * kanal penyampaian menunggu N-007) dan TIDAK PERNAH dicatat di log.
     */
    public function issueTemporaryPassword(
        Account $account,
        Account $actor,
        string $reason,
        ?Request $request = null,
    ): string {
        $temporary = Str::password(12, letters: true, numbers: true, symbols: false, spaces: false);

        DB::transaction(function () use ($account, $actor, $reason, $request, $temporary): void {
            $account->update([
                'password_hash' => Hash::make($temporary),
                'must_change_password' => true,
                'password_changed_at' => null,
                'account_status' => Account::STATUS_PENDING_ACTIVATION,
            ]);

            $this->audit->log(
                $actor,
                'account.password.temporary_issue',
                'accounts',
                $account->id,
                null,
                ['must_change_password' => true, 'account_status' => Account::STATUS_PENDING_ACTIVATION],
                $reason,
                $request,
            );

            $this->invalidateSessions($account);
        });

        return $temporary;
    }

    /**
     * Ganti password sendiri (login pertama / ganti berkala). Bila akun
     * menunggu aktivasi dan password berhasil diganti, status menjadi aktif.
     */
    public function changePassword(
        Account $account,
        string $currentPassword,
        string $newPassword,
        ?Request $request = null,
    ): Account {
        if (! Hash::check($currentPassword, $account->password_hash)) {
            throw new \DomainException('Password saat ini salah.');
        }

        return DB::transaction(function () use ($account, $newPassword, $request): Account {
            $wasPending = $account->isPendingActivation();

            $account->update([
                'password_hash' => Hash::make($newPassword),
                'must_change_password' => false,
                'password_changed_at' => now(),
                'account_status' => $wasPending ? Account::STATUS_ACTIVE : $account->account_status,
            ]);

            $this->audit->log(
                $account,
                'account.password.change',
                'accounts',
                $account->id,
                ['must_change_password' => true],
                [
                    'must_change_password' => false,
                    'account_status' => $account->fresh()->account_status,
                ],
                null,
                $request,
            );

            $this->invalidateSessions($account, keepCurrentSessionId: $request?->session()->getId());

            return $account->fresh();
        });
    }

    /**
     * Hapus semua sesi database milik akun (dipakai saat status diblokir,
     * reset password, dan penerbitan password sementara).
     */
    public function invalidateSessions(Account $account, ?string $keepCurrentSessionId = null): void
    {
        $query = DB::table('sessions')->where('user_id', $account->id);

        if ($keepCurrentSessionId !== null) {
            $query->where('id', '!=', $keepCurrentSessionId);
        }

        $query->delete();
    }

    /** Daftar kode klasifikasi yang valid (untuk validasi/form). */
    public static function levelCodes(): array
    {
        return MemberLevel::query()->orderBy('ordinal')->pluck('code')->all();
    }
}
