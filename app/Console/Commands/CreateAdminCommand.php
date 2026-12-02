<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Account;
use App\Services\NbdtsAllocator;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Buat akun Admin awal (MIGRATION-PLAN.md §4.3, opsi 2).
 *
 * - NBDTS dialokasikan otomatis sebagai nomor berikutnya (D-002/D-003).
 * - Password diminta interaktif (tidak tampil di layar, tidak tercatat
 *   di log, tidak pernah di-hard-code).
 * - Akun dibuat dengan `must_change_password = true` sehingga password
 *   wajib diganti saat login pertama (F-02).
 * - Perintah ini TIDAK PERNAH mencetak password.
 */
class CreateAdminCommand extends Command
{
    protected $signature = 'pimpda145:create-admin
        {--name= : Nama lengkap Admin awal}';

    protected $description = 'Buat akun Admin awal PIMPDA 145 (NBDTS dialokasikan otomatis, password diminta interaktif).';

    public function handle(NbdtsAllocator $allocator): int
    {
        $existingAdmins = Account::query()
            ->where('account_status', Account::STATUS_ACTIVE)
            ->whereHas('member', fn ($query) => $query->whereHas(
                'level',
                fn ($levelQuery) => $levelQuery->where('code', 'admin'),
            ))
            ->count();

        if ($existingAdmins > 0) {
            $this->warn("Sudah ada {$existingAdmins} akun Admin aktif. Perintah ini akan membuat Admin tambahan.");
        }

        $name = $this->option('name') ?: text(
            label: 'Nama lengkap Admin awal',
            required: true,
        );

        $plainPassword = password(
            label: 'Password Admin awal (tidak ditampilkan)',
            required: true,
        );

        $confirmPassword = password(
            label: 'Ulangi password',
            required: true,
        );

        if ($plainPassword !== $confirmPassword) {
            $this->error('Konfirmasi password tidak cocok. Akun tidak dibuat.');

            return self::FAILURE;
        }

        if (mb_strlen($plainPassword) < 8) {
            $this->error('Password minimal 8 karakter. Akun tidak dibuat.');

            return self::FAILURE;
        }

        $account = $allocator->allocate('admin', $plainPassword, ['full_name' => $name]);

        $this->info("Akun Admin awal dibuat: NBDTS {$account->nbdts} ({$name}).");
        $this->info('Akun berstatus menunggu aktivasi — pemilik akun wajib mengganti password saat login pertama.');

        return self::SUCCESS;
    }
}
