<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Services\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Uji reset password: password sementara Admin (F-03 jalur Admin) dan
 * token reset mandiri (F-03 jalur token).
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    public function test_admin_issues_temporary_password_then_first_login_forces_change(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->create();

        $response = $this->actingAs($admin)->postJson(
            "/api/v1/members/{$member->id}/reset-password",
            ['reason' => 'Anggota lupa password.'],
        );

        $response->assertOk();
        $temporary = $response->json('data.temporary_password');
        $this->assertNotEmpty($temporary);
        $this->assertNotSame('password', $temporary);

        $member = $member->fresh();
        $this->assertSame(Account::STATUS_PENDING_ACTIVATION, $member->account_status);
        $this->assertTrue($member->must_change_password);

        // Keluar dari sesi Admin: rute /login memakai middleware guest,
        // jadi percobaan login berikut harus dilakukan sebagai tamu.
        $this->post('/logout');
        $this->assertGuest();

        // Password lama tidak lagi berlaku.
        $this->post('/login', ['nbdts' => $member->nbdts, 'password' => 'password'])
            ->assertSessionHasErrors('nbdts');

        // Login dengan password sementara → wajib ganti password.
        $this->post('/login', ['nbdts' => $member->nbdts, 'password' => $temporary])
            ->assertRedirect(route('password.change'));

        // Ganti password → akun aktif.
        $this->actingAs($member->fresh())->post('/ganti-password', [
            'current_password' => $temporary,
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertRedirect(route('dashboard'));

        $member = $member->fresh();
        $this->assertSame(Account::STATUS_ACTIVE, $member->account_status);
        $this->assertFalse($member->must_change_password);
        $this->assertTrue(Hash::check('PasswordBaru123', $member->password_hash));

        // Password sementara sudah tidak berlaku lagi.
        $this->post('/logout');
        $this->post('/login', ['nbdts' => $member->nbdts, 'password' => $temporary])
            ->assertSessionHasErrors('nbdts');

        // Password baru berlaku.
        $this->post('/login', ['nbdts' => $member->nbdts, 'password' => 'PasswordBaru123'])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'account.password.temporary_issue',
            'entity_id' => $member->id,
        ]);
    }

    public function test_non_admin_cannot_issue_temporary_password(): void
    {
        $siswa = Account::factory()->create();
        $member = Account::factory()->create();

        $response = $this->actingAs($siswa)->postJson(
            "/api/v1/members/{$member->id}/reset-password",
            ['reason' => 'Coba-coba.'],
        );

        $response->assertForbidden();
    }

    public function test_self_service_reset_with_valid_token(): void
    {
        $account = Account::factory()->create([
            'recovery_contact' => 'siswa@example.com',
            'recovery_contact_verified_at' => now(),
        ]);

        $token = app(PasswordResetService::class)->createToken($account);

        $reset = app(PasswordResetService::class)
            ->resetWithToken('siswa@example.com', $token, 'PasswordBaru123');

        $this->assertTrue(Hash::check('PasswordBaru123', $reset->password_hash));
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', 'siswa@example.com')->count());

        // Token tidak bisa dipakai dua kali.
        $this->expectException(\DomainException::class);
        app(PasswordResetService::class)->resetWithToken('siswa@example.com', $token, 'PasswordLain123');
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        $account = Account::factory()->create([
            'recovery_contact' => 'siswa@example.com',
            'recovery_contact_verified_at' => now(),
        ]);

        $token = app(PasswordResetService::class)->createToken($account);

        DB::table('password_reset_tokens')
            ->where('email', 'siswa@example.com')
            ->update(['created_at' => now()->subMinutes(61)]);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('kedaluwarsa');

        app(PasswordResetService::class)->resetWithToken('siswa@example.com', $token, 'PasswordBaru123');
    }

    public function test_create_token_without_verified_contact_is_rejected(): void
    {
        $account = Account::factory()->create();

        $this->expectException(\DomainException::class);

        app(PasswordResetService::class)->createToken($account);
    }

    public function test_forgot_password_response_is_generic_for_unknown_nbdts(): void
    {
        $response = $this->post('/lupa-password', ['nbdts' => '999.145']);

        $response->assertRedirect();
        $response->assertSessionHas('status');
    }
}
