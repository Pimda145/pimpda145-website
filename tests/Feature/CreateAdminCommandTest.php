<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Uji perintah Artisan pembuat Admin awal (F-04).
 */
class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_create_admin_allocates_first_nbdts_and_requires_password_change(): void
    {
        $this->artisan('pimpda145:create-admin')
            ->expectsQuestion('Nama lengkap Admin awal', 'Admin Pertama')
            ->expectsQuestion('Password Admin awal (tidak ditampilkan)', 'Rahasia123')
            ->expectsQuestion('Ulangi password', 'Rahasia123')
            ->expectsOutputToContain('1.145')
            ->assertExitCode(0);

        $admin = Account::query()->where('nbdts', '1.145')->firstOrFail();
        $this->assertSame('Admin Pertama', $admin->member->full_name);
        $this->assertSame('admin', $admin->member->level->code);
        $this->assertSame(Account::STATUS_PENDING_ACTIVATION, $admin->account_status);
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue(Hash::check('Rahasia123', $admin->password_hash));
    }

    public function test_create_admin_with_mismatched_password_fails_without_creating_account(): void
    {
        $this->artisan('pimpda145:create-admin')
            ->expectsQuestion('Nama lengkap Admin awal', 'Admin Pertama')
            ->expectsQuestion('Password Admin awal (tidak ditampilkan)', 'Rahasia123')
            ->expectsQuestion('Ulangi password', 'Berbeda123')
            ->assertFailed();

        $this->assertSame(0, Account::query()->count());
    }

    public function test_create_admin_with_short_password_fails(): void
    {
        $this->artisan('pimpda145:create-admin')
            ->expectsQuestion('Nama lengkap Admin awal', 'Admin Pertama')
            ->expectsQuestion('Password Admin awal (tidak ditampilkan)', 'pendek')
            ->expectsQuestion('Ulangi password', 'pendek')
            ->assertFailed();

        $this->assertSame(0, Account::query()->count());
    }
}
