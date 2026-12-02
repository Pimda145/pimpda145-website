<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use Database\Factories\AccountFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji login/logout, status akun, dan rate limit (F-01).
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_success_redirects_to_dashboard_and_sets_last_login(): void
    {
        $account = Account::factory()->create();

        $response = $this->post('/login', [
            'nbdts' => $account->nbdts,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($account);
        $this->assertNotNull($account->fresh()->last_login_at);
    }

    public function test_login_with_wrong_password_fails_with_generic_message(): void
    {
        $account = Account::factory()->create();

        $response = $this->post('/login', [
            'nbdts' => $account->nbdts,
            'password' => 'salah-salah',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('nbdts');
        $this->assertGuest();
    }

    public function test_login_with_unknown_nbdts_gives_same_generic_message(): void
    {
        $response = $this->from('/login')->post('/login', [
            'nbdts' => '999.145',
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('nbdts');
        $this->assertGuest();
    }

    public function test_login_with_invalid_nbdts_format_is_rejected_by_validation(): void
    {
        $response = $this->from('/login')->post('/login', [
            'nbdts' => 'abc',
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('nbdts');
        $this->assertGuest();
    }

    public function test_suspended_account_cannot_login(): void
    {
        $account = Account::factory()->suspended()->create();

        $response = $this->from('/login')->post('/login', [
            'nbdts' => $account->nbdts,
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_pending_activation_account_is_redirected_to_change_password(): void
    {
        $account = Account::factory()->pendingActivation()->create();

        $response = $this->post('/login', [
            'nbdts' => $account->nbdts,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('password.change'));
        $this->assertAuthenticatedAs($account);
    }

    public function test_pending_activation_account_cannot_open_dashboard(): void
    {
        $account = Account::factory()->pendingActivation()->create();

        $response = $this->actingAs($account)->get('/dashboard');

        $response->assertRedirect(route('password.change'));
    }

    public function test_suspended_account_with_active_session_is_logged_out(): void
    {
        $account = Account::factory()->create();

        $this->actingAs($account)->get('/dashboard')->assertOk();

        $account->update(['account_status' => Account::STATUS_SUSPENDED]);

        $response = $this->actingAs($account)->get('/dashboard');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_logout_invalidates_session(): void
    {
        $account = Account::factory()->create();

        $this->actingAs($account)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_dashboard_requires_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        $account = Account::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['nbdts' => $account->nbdts, 'password' => 'salah']);
        }

        $response = $this->post('/login', ['nbdts' => $account->nbdts, 'password' => 'salah']);

        $response->assertStatus(429);
    }
}
