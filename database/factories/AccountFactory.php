<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Account;
use App\Models\Member;
use App\Models\MemberLevel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Factory akun untuk test.
 *
 * NBDTS factory memakai nomor urut 900001+ agar TIDAK PERNAH bertabrakan
 * dengan nomor allocator (`1.145`, `2.145`, ...) — factory bukan jalur
 * alokasi resmi; uji alokasi memakai NbdtsAllocator secara langsung.
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        return [
            'nbdts' => $this->faker->unique()->numberBetween(900001, 999999).'.145',
            'password_hash' => Hash::make('password'),
            'account_status' => Account::STATUS_ACTIVE,
            'must_change_password' => false,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Account $account): void {
            Member::query()->create([
                'account_id' => $account->id,
                'current_level_id' => MemberLevel::query()->where('code', 'siswa_1')->value('id'),
                'full_name' => $this->faker->name(),
                'membership_status' => 'active',
            ]);
        });
    }

    public function level(string $code): static
    {
        return $this->afterCreating(function (Account $account) use ($code): void {
            $account->member()->update([
                'current_level_id' => MemberLevel::query()->where('code', $code)->value('id'),
            ]);
        });
    }

    public function admin(): static
    {
        return $this->level('admin');
    }

    public function suspended(): static
    {
        return $this->state(['account_status' => Account::STATUS_SUSPENDED]);
    }

    public function pendingActivation(): static
    {
        return $this->state([
            'account_status' => Account::STATUS_PENDING_ACTIVATION,
            'must_change_password' => true,
        ]);
    }
}
