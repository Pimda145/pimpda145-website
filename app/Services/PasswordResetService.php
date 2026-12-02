<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Reset password mandiri via token (F-03).
 *
 * Token acak, satu kali pakai, kedaluwarsa 60 menit, disimpan dalam bentuk
 * hash di `password_reset_tokens` (kolom `email` menyimpan kontak pemulihan
 * terverifikasi — mengikuti struktur bawaan Laravel). Token TIDAK PERNAH
 * dicatat di log. Kanal penyampaian token menunggu keputusan N-007; sampai
 * diputuskan, token hanya diteruskan lewat kanal aman yang disepakati
 * organisasi — service ini mengembalikan token ke pemanggil agar dapat
 * disampaikan, bukan menuliskannya ke log.
 *
 * Akun tanpa kontak pemulihan terverifikasi memakai jalur Admin
 * (AccountService::issueTemporaryPassword).
 */
class PasswordResetService
{
    /** Masa berlaku token reset, dalam menit. */
    public const TOKEN_EXPIRY_MINUTES = 60;

    public function __construct(
        private readonly AuditService $audit,
        private readonly AccountService $accounts,
    ) {}

    /**
     * Buat token reset untuk akun yang kontak pemulihannya terverifikasi.
     * Mengembalikan token plaintext SEKALI (untuk disampaikan ke pemilik
     * akun). Bila akun tidak punya kontak terverifikasi, lempar exception.
     */
    public function createToken(Account $account): string
    {
        if (empty($account->recovery_contact) || $account->recovery_contact_verified_at === null) {
            throw new \DomainException(
                'Akun ini belum memiliki kontak pemulihan terverifikasi. Minta Admin menerbitkan password sementara.',
            );
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $account->recovery_contact],
            ['token' => Hash::make($token), 'created_at' => now()],
        );

        return $token;
    }

    /**
     * Pakai token untuk mengganti password. Token dihapus setelah dipakai
     * (satu kali pakai); token kedaluwarsa ditolak; sesi lama diinvalidasi.
     */
    public function resetWithToken(
        string $recoveryContact,
        string $token,
        string $newPassword,
    ): Account {
        $record = DB::table('password_reset_tokens')
            ->where('email', $recoveryContact)
            ->first();

        if ($record === null || ! Hash::check($token, $record->token)) {
            throw new \DomainException('Token reset tidak valid.');
        }

        // Carbon 3 mengembalikan diff bertanda (negatif untuk waktu lampau),
        // jadi pakai diff absolut: token dibuat > 60 menit lalu = kedaluwarsa.
        if (now()->diffInMinutes($record->created_at, true) > self::TOKEN_EXPIRY_MINUTES) {
            DB::table('password_reset_tokens')->where('email', $recoveryContact)->delete();

            throw new \DomainException('Token reset sudah kedaluwarsa. Minta token baru.');
        }

        $account = Account::query()->where('recovery_contact', $recoveryContact)->firstOrFail();

        DB::transaction(function () use ($account, $newPassword, $recoveryContact): void {
            $account->update([
                'password_hash' => Hash::make($newPassword),
                'must_change_password' => false,
                'password_changed_at' => now(),
                'account_status' => $account->isPendingActivation()
                    ? Account::STATUS_ACTIVE
                    : $account->account_status,
            ]);

            DB::table('password_reset_tokens')->where('email', $recoveryContact)->delete();

            $this->audit->log(
                $account,
                'account.password.reset',
                'accounts',
                $account->id,
                null,
                ['password_changed_at' => now()->toDateTimeString()],
                'Reset password via token',
            );

            $this->accounts->invalidateSessions($account);
        });

        return $account->fresh();
    }
}
