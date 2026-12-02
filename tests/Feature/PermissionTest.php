<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\MemberLevel;
use App\Models\Permission;
use App\Services\PermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji effective permission, Gate/Policy backend, dan anti-IDOR.
 */
class PermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    public function test_effective_permissions_follow_classification(): void
    {
        $service = app(PermissionService::class);

        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $kader = Account::factory()->level('kader_muda')->create();
        $pendekar = Account::factory()->level('pendekar_muda')->create();

        $this->assertTrue($service->has($admin, 'admin.access'));
        $this->assertTrue($service->has($admin, 'permission.manage'));
        $this->assertTrue($service->has($admin, 'member.view'));

        $this->assertTrue($service->has($siswa, 'material.view'));
        $this->assertTrue($service->has($siswa, 'ukt.register'));
        $this->assertFalse($service->has($siswa, 'branch.create'));
        $this->assertFalse($service->has($siswa, 'branch.view'));
        $this->assertFalse($service->has($siswa, 'member.view'));

        // D-009: semua Kader dan Pendekar mendapat akses modul cabang.
        $this->assertTrue($service->has($kader, 'branch.view'));
        $this->assertTrue($service->has($kader, 'branch.roster.manage'));
        $this->assertTrue($service->has($pendekar, 'branch.view'));
        $this->assertTrue($service->has($pendekar, 'branch.evaluation.view.sensitive'));
    }

    public function test_account_override_grant_and_revoke(): void
    {
        $service = app(PermissionService::class);
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $permission = Permission::query()->where('permission_key', 'branch.view')->firstOrFail();

        $this->assertFalse($service->has($siswa, 'branch.view'));

        $service->setAccountOverride($siswa, $permission->id, true, $admin, 'Ditunjuk membantu cabang.');
        $this->assertTrue($service->has($siswa, 'branch.view'));

        $service->setAccountOverride($siswa, $permission->id, false, $admin, 'Penunjukan dicabut.');
        $this->assertFalse($service->has($siswa, 'branch.view'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'permission.grant',
            'entity_id' => $siswa->id,
        ]);
    }

    public function test_expired_override_is_ignored(): void
    {
        $service = app(PermissionService::class);
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $permission = Permission::query()->where('permission_key', 'branch.view')->firstOrFail();

        $service->setAccountOverride(
            $siswa,
            $permission->id,
            true,
            $admin,
            'Pengecualian sementara.',
            now()->subHour()->toDateTimeString(),
        );

        $this->assertFalse($service->has($siswa, 'branch.view'));
    }

    public function test_permissions_api_requires_permission_manage(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $admin = Account::factory()->admin()->create();

        $this->getJson('/api/v1/permissions')->assertUnauthorized();

        $this->actingAs($siswa)->getJson('/api/v1/permissions')->assertForbidden();

        $response = $this->actingAs($admin)->getJson('/api/v1/permissions');
        $response->assertOk();
        $this->assertContains('admin.access', collect($response->json('data'))->pluck('permission_key')->all());
    }

    public function test_member_show_enforces_idor(): void
    {
        $siswaA = Account::factory()->level('siswa_1')->create();
        $siswaB = Account::factory()->level('siswa_2')->create();
        $admin = Account::factory()->admin()->create();

        // Siswa tidak boleh melihat profil anggota lain (403, bukan 404).
        $this->actingAs($siswaA)
            ->getJson("/api/v1/members/{$siswaB->member->id}")
            ->assertForbidden();

        // Profil sendiri boleh.
        $this->actingAs($siswaA)
            ->getJson("/api/v1/members/{$siswaA->member->id}")
            ->assertOk()
            ->assertJsonPath('data.member.full_name', $siswaA->member->full_name);

        // Admin boleh (member.view).
        $this->actingAs($admin)
            ->getJson("/api/v1/members/{$siswaB->member->id}")
            ->assertOk();
    }

    public function test_update_level_permissions_requires_reason_and_audit(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswaLevel = MemberLevel::query()->where('code', 'siswa_1')->firstOrFail();
        $permission = Permission::query()->where('permission_key', 'material.view')->firstOrFail();

        // Tanpa alasan → 422.
        $this->actingAs($admin)->putJson("/api/v1/levels/{$siswaLevel->id}/permissions", [
            'permissions' => [$permission->id => true],
        ])->assertStatus(422);

        // Dengan alasan → 200 dan diaudit.
        $response = $this->actingAs($admin)->putJson("/api/v1/levels/{$siswaLevel->id}/permissions", [
            'permissions' => [$permission->id => true],
            'reason' => 'Penyesuaian matriks sementara.',
        ]);
        $response->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'permission.level.update',
            'entity_id' => $siswaLevel->id,
        ]);
    }

    public function test_last_admin_cannot_be_locked_out(): void
    {
        $admin = Account::factory()->admin()->create();
        $adminLevel = MemberLevel::query()->where('code', 'admin')->firstOrFail();

        $manage = Permission::query()->where('permission_key', 'permission.manage')->firstOrFail();
        $access = Permission::query()->where('permission_key', 'admin.access')->firstOrFail();

        $response = $this->actingAs($admin)->putJson("/api/v1/levels/{$adminLevel->id}/permissions", [
            'permissions' => [
                $manage->id => false,
                $access->id => false,
            ],
            'reason' => 'Uji penguncian.',
        ]);

        $response->assertStatus(400);
    }

    public function test_auth_me_returns_effective_permissions(): void
    {
        $admin = Account::factory()->admin()->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/auth/me');

        $response->assertOk();
        $response->assertJsonPath('data.account.nbdts', $admin->nbdts);
        $response->assertJsonPath('data.member.level.code', 'admin');
        $this->assertContains('admin.access', $response->json('data.effective_permissions'));
    }
}
