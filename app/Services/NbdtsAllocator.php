<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Member;
use App\Models\MemberLevel;
use App\Models\NbdtsAllocation;
use App\Models\NbdtsCounter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Alokator NBDTS concurrency-safe (ERD.md §5, MIGRATION-PLAN.md §3.1).
 *
 * Dalam satu transaksi: kunci baris counter (`SELECT ... FOR UPDATE`) →
 * bentuk `n.145` → insert alokasi `reserved` → majukan counter → insert
 * `accounts` + `members` → alokasi menjadi `allocated` → audit → COMMIT.
 *
 * - `MAX+1` tanpa lock dilarang.
 * - Unique constraint di `nbdts_allocations.nbdts` dan `accounts.nbdts`
 *   adalah jaring pengaman kedua.
 * - Nomor yang sudah commit TIDAK PERNAH dipakai ulang, termasuk bila akun
 *   ditangguhkan/dinonaktifkan/diarsipkan (D-003).
 * - Bila transaksi gagal sebelum commit, semuanya rollback dan nomor boleh
 *   dipakai lagi hanya karena belum pernah ter-commit dan belum pernah
 *   terekspos.
 */
class NbdtsAllocator
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * Alokasikan NBDTS berikutnya dan buat akun + profil anggota.
     *
     * @param  string  $levelCode  kode klasifikasi, mis. `siswa_1`, `admin`
     * @param  string  $plainPassword  password awal (di-hash di sini; tidak pernah disimpan plaintext)
     * @param  array  $profile  field profil anggota (full_name wajib)
     */
    public function allocate(
        string $levelCode,
        string $plainPassword,
        array $profile = [],
        ?Account $actor = null,
        ?string $reason = null,
    ): Account {
        $level = MemberLevel::query()->where('code', $levelCode)->firstOrFail();

        if (empty($profile['full_name'])) {
            throw new \InvalidArgumentException('Nama lengkap anggota wajib diisi.');
        }

        return DB::transaction(function () use ($level, $plainPassword, $profile, $actor, $reason): Account {
            // Kunci baris counter — semua alokasi bersamaan antre di sini.
            // Di SQLite, lockForUpdate() diabaikan; unique constraint tetap
            // menjadi pengaman (diuji di MySQL pada tes konkurensi).
            $counter = NbdtsCounter::query()->lockForUpdate()->find(1);

            if ($counter === null) {
                // Jalur darurat bila baris counter hilang (mis. dihapus
                // manual): migrasi sudah menginisialisasi id=1, jadi jalur
                // ini normalnya tidak terpakai. Bila dua proses bersamaan
                // mencoba membuat baris yang sama, yang kalah mengambil
                // ulang baris yang dibuat proses lain — bukan gagal.
                try {
                    $counter = NbdtsCounter::query()->create(['id' => 1, 'next_number' => 1]);
                } catch (\Illuminate\Database\QueryException $e) {
                    $counter = NbdtsCounter::query()->lockForUpdate()->find(1);

                    if ($counter === null) {
                        throw $e;
                    }
                }

                $counter = NbdtsCounter::query()->lockForUpdate()->find(1);
            }

            $number = (int) $counter->next_number;
            $nbdts = $number.'.145';

            $allocation = NbdtsAllocation::query()->create([
                'nbdts' => $nbdts,
                'account_id' => null,
                'status' => NbdtsAllocation::STATUS_RESERVED,
                'allocated_at' => now(),
            ]);

            $counter->update([
                'next_number' => $number + 1,
                'updated_at' => now(),
            ]);

            $account = Account::query()->create([
                'nbdts' => $nbdts,
                'password_hash' => Hash::make($plainPassword),
                'account_status' => Account::STATUS_PENDING_ACTIVATION,
                'must_change_password' => true,
                'password_changed_at' => null,
            ]);

            $member = Member::query()->create(array_merge($profile, [
                'account_id' => $account->id,
                'current_level_id' => $level->id,
                'membership_status' => 'active',
            ]));

            $allocation->update([
                'account_id' => $account->id,
                'status' => NbdtsAllocation::STATUS_ALLOCATED,
            ]);

            $this->audit->log(
                $actor,
                'nbdts.allocate',
                'accounts',
                $account->id,
                null,
                [
                    'nbdts' => $nbdts,
                    'level_code' => $level->code,
                    'member_id' => $member->id,
                ],
                $reason,
            );

            return $account->fresh();
        });
    }

    /** Nomor urut berikutnya yang akan dialokasikan (untuk tampilan Admin). */
    public function nextNumber(): int
    {
        return (int) (NbdtsCounter::query()->find(1)?->next_number ?? 1);
    }
}
