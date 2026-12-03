<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Services\AccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji tombol aksi status akun di halaman detail anggota Admin (A-04).
 *
 * Temuan UAT-03: tombol "Tangguhkan" tampil pada akun pending_activation
 * padahal transisi itu tidak diizinkan backend, sehingga kliknya gagal.
 * Tombol yang tampil harus persis mengikuti peta transisi yang sama
 * dengan penegakan backend (AccountService::allowedTransitions).
 */
class MemberStatusButtonsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    /**
     * @return array{0: string, 1: list<string>, 2: list<string>}
     */
    public static function statusButtonCases(): array
    {
        return [
            'pending_activation menampilkan Aktifkan + Arsipkan, tanpa Tangguhkan' => [
                Account::STATUS_PENDING_ACTIVATION,
                ['Aktifkan Kembali', 'Arsipkan'],
                ['Tangguhkan'],
            ],
            // Akun sudah aktif: "Aktifkan Kembali" bukan transisi (tujuan
            // sama dengan status saat ini), jadi tidak ditampilkan.
            'active menampilkan Tangguhkan + Arsipkan, tanpa Aktifkan Kembali' => [
                Account::STATUS_ACTIVE,
                ['Tangguhkan', 'Arsipkan'],
                ['Aktifkan Kembali'],
            ],
            'suspended menampilkan Aktifkan + Arsipkan, tanpa Tangguhkan' => [
                Account::STATUS_SUSPENDED,
                ['Aktifkan Kembali', 'Arsipkan'],
                ['Tangguhkan'],
            ],
            'inactive hanya menampilkan Aktifkan Kembali' => [
                Account::STATUS_INACTIVE,
                ['Aktifkan Kembali'],
                ['Tangguhkan', 'Arsipkan'],
            ],
            'locked menampilkan Aktifkan + Arsipkan, tanpa Tangguhkan' => [
                Account::STATUS_LOCKED,
                ['Aktifkan Kembali', 'Arsipkan'],
                ['Tangguhkan'],
            ],
        ];
    }

    /**
     * @param  list<string>  $visible
     * @param  list<string>  $hidden
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('statusButtonCases')]
    public function test_detail_page_shows_only_allowed_status_buttons(
        string $status,
        array $visible,
        array $hidden,
    ): void {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->state(['account_status' => $status])->create();

        $response = $this->actingAs($admin)->get(route('admin.members.show', $member->member));

        $response->assertOk();
        foreach ($visible as $label) {
            $response->assertSee($label);
        }
        foreach ($hidden as $label) {
            $response->assertDontSee($label);
        }
    }

    public function test_allowed_transitions_match_backend_enforcement(): void
    {
        // Peta yang dipakai tombol UI harus sama dengan yang dipakai
        // changeStatus(): pending_activation tidak boleh ke suspended.
        $this->assertSame(
            [Account::STATUS_ACTIVE, Account::STATUS_INACTIVE],
            AccountService::allowedTransitions(Account::STATUS_PENDING_ACTIVATION),
        );
        $this->assertNotContains(
            Account::STATUS_SUSPENDED,
            AccountService::allowedTransitions(Account::STATUS_PENDING_ACTIVATION),
        );
        $this->assertSame([], AccountService::allowedTransitions('tidak_ada'));
    }

    public function test_web_suspend_on_pending_activation_still_rejected_by_backend(): void
    {
        $admin = Account::factory()->admin()->create();
        $pending = Account::factory()->pendingActivation()->create();

        $response = $this->actingAs($admin)->post(route('admin.members.suspend', $pending->member), [
            'reason' => 'Uji transisi lewat web.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('status');
        $this->assertSame('pending_activation', $pending->fresh()->account_status);
    }
}
