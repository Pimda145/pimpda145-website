<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Member;
use App\Models\MemberLevel;
use App\Models\RankHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji Admin CRUD anggota, pencarian, status akun, dan duplikasi
 * (Tahap 05 — API-CONTRACTS M1, M2, M4–M7, M9, M10 + web A-02–A-04).
 */
class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    private function createPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Budi Santoso',
            'level_code' => 'siswa_1',
            'birth_place' => 'Serang',
            'birth_date' => '2010-05-01',
            'education_name' => 'SDN 1 Serang',
            'address' => 'Jl. Merdeka No. 1, Serang',
            'phone' => '081234567890',
            'email' => 'budi@example.test',
            'joined_at' => '2026-01-10',
            'emergency_contact_name' => 'Ayah Budi',
            'emergency_contact_phone' => '081298765432',
        ], $overrides);
    }

    public function test_admin_can_list_and_search_members(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_2')->create();
        $kader = Account::factory()->level('kader_muda')->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/members');
        $response->assertOk();
        $this->assertSame(3, $response->json('meta.total'));

        // Cari berdasarkan nama.
        $response = $this->actingAs($admin)->getJson('/api/v1/members?q='.$siswa->member->full_name);
        $response->assertOk();
        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame($siswa->member->full_name, $response->json('data.0.full_name'));

        // Cari berdasarkan NBDTS.
        $response = $this->actingAs($admin)->getJson('/api/v1/members?q='.$kader->nbdts);
        $response->assertOk();
        $this->assertSame(1, $response->json('meta.total'));

        // Filter tingkatan.
        $siswa2Level = MemberLevel::query()->where('code', 'siswa_2')->firstOrFail();
        $response = $this->actingAs($admin)->getJson("/api/v1/members?level_id={$siswa2Level->id}");
        $response->assertOk();
        $this->assertSame(1, $response->json('meta.total'));

        // Filter status akun.
        $response = $this->actingAs($admin)->getJson('/api/v1/members?status=active');
        $response->assertOk();
        $this->assertSame(3, $response->json('meta.total'));

        // Pagination.
        $response = $this->actingAs($admin)->getJson('/api/v1/members?per_page=2&page=2');
        $response->assertOk();
        $this->assertSame(2, $response->json('meta.per_page'));
        $this->assertSame(2, $response->json('meta.current_page'));
    }

    public function test_member_list_requires_member_view_permission(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->getJson('/api/v1/members')->assertUnauthorized();
        $this->actingAs($siswa)->getJson('/api/v1/members')->assertForbidden();
    }

    public function test_admin_can_create_member_with_automatic_nbdts(): void
    {
        $admin = Account::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/members', $this->createPayload());

        $response->assertCreated();
        $response->assertJsonPath('data.account.nbdts', '1.145');
        $response->assertJsonPath('data.account.account_status', 'pending_activation');
        $response->assertJsonPath('data.member.full_name', 'Budi Santoso');
        $response->assertJsonPath('data.member.level.code', 'siswa_1');
        $this->assertNotEmpty($response->json('data.temporary_password'));

        $this->assertDatabaseHas('accounts', ['nbdts' => '1.145', 'account_status' => 'pending_activation']);
        $this->assertDatabaseHas('members', ['full_name' => 'Budi Santoso']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'nbdts.allocate', 'entity_type' => 'accounts']);
    }

    public function test_create_member_validation_fails_without_name_or_level(): void
    {
        $admin = Account::factory()->admin()->create();

        $this->actingAs($admin)->postJson('/api/v1/members', $this->createPayload(['full_name' => '']))
            ->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/v1/members', $this->createPayload(['level_code' => 'tidak_ada']))
            ->assertStatus(422);
    }

    public function test_create_member_duplicate_warning_and_confirmation(): void
    {
        $admin = Account::factory()->admin()->create();

        $this->actingAs($admin)->postJson('/api/v1/members', $this->createPayload())->assertCreated();

        // Nama + tanggal lahir sama → 409 dengan kandidat.
        $response = $this->actingAs($admin)->postJson('/api/v1/members', $this->createPayload([
            'phone' => '089999999999',
        ]));
        $response->assertStatus(409);
        $response->assertJsonPath('errors.code', 'DUPLICATE_WARNING');
        $this->assertCount(1, $response->json('data.candidates'));
        $this->assertSame('Budi Santoso', $response->json('data.candidates.0.full_name'));

        // Admin mengonfirmasi bukan duplikat → 201, NBDTS berikutnya.
        $response = $this->actingAs($admin)->postJson('/api/v1/members', $this->createPayload([
            'phone' => '089999999999',
            'confirm_duplicate' => true,
        ]));
        $response->assertCreated();
        $response->assertJsonPath('data.account.nbdts', '2.145');
    }

    public function test_duplicate_check_endpoint(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->actingAs($siswa)->postJson('/api/v1/members/duplicate-check', [
            'full_name' => 'Siapa Saja',
        ])->assertForbidden();

        $this->actingAs($admin)->postJson('/api/v1/members/duplicate-check', [
            'full_name' => $siswa->member->full_name,
            'phone' => $siswa->member->phone,
        ])->assertOk()->assertJsonPath('data.candidates.0.full_name', $siswa->member->full_name);
    }

    public function test_admin_can_update_member_but_not_nbdts_or_level(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($admin)->patchJson("/api/v1/members/{$siswa->member->id}", [
            'phone' => '081111111111',
            'address' => 'Jl. Baru No. 9',
        ]);
        $response->assertOk();
        $response->assertJsonPath('data.member.phone', '081111111111');
        $response->assertJsonPath('data.member.address', 'Jl. Baru No. 9');
        $this->assertDatabaseHas('audit_logs', ['action' => 'member.profile.update', 'entity_id' => $siswa->member->id]);

        // NBDTS tidak pernah berubah.
        $this->actingAs($admin)->patchJson("/api/v1/members/{$siswa->member->id}", [
            'nbdts' => '99.145',
        ])->assertStatus(422);
        $this->assertSame($siswa->nbdts, $siswa->fresh()->nbdts);

        // Tingkatan resmi tidak diubah manual (D-013).
        $this->actingAs($admin)->patchJson("/api/v1/members/{$siswa->member->id}", [
            'current_level_id' => MemberLevel::query()->where('code', 'siswa_2')->value('id'),
        ])->assertStatus(422);
        $this->assertSame('siswa_1', $siswa->member->fresh()->level->code);
    }

    public function test_member_cannot_update_other_member(): void
    {
        $siswaA = Account::factory()->level('siswa_1')->create();
        $siswaB = Account::factory()->level('siswa_2')->create();

        $this->actingAs($siswaA)->patchJson("/api/v1/members/{$siswaB->member->id}", [
            'phone' => '081111111111',
        ])->assertForbidden();
    }

    public function test_admin_suspend_activate_archive_flow(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $memberId = $siswa->member->id;

        // Suspend.
        $response = $this->actingAs($admin)->postJson("/api/v1/members/{$memberId}/suspend", [
            'reason' => 'Pelanggaran tata tertib sementara.',
        ]);
        $response->assertOk();
        $response->assertJsonPath('data.account.account_status', 'suspended');
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.status.change', 'entity_id' => $siswa->id]);

        // Suspend tanpa alasan → 422.
        $this->actingAs($admin)->postJson("/api/v1/members/{$memberId}/suspend", [])
            ->assertStatus(422);

        // Activate kembali.
        $response = $this->actingAs($admin)->postJson("/api/v1/members/{$memberId}/activate", [
            'reason' => 'Masa penangguhan selesai.',
        ]);
        $response->assertOk();
        $response->assertJsonPath('data.account.account_status', 'active');

        // Archive.
        $response = $this->actingAs($admin)->postJson("/api/v1/members/{$memberId}/archive", [
            'reason' => 'Pindah domisili, arsip.',
        ]);
        $response->assertOk();
        $response->assertJsonPath('data.account.account_status', 'inactive');
        $response->assertJsonPath('data.member.membership_status', 'inactive');
        // NBDTS tidak dipakai ulang / tidak berubah.
        $this->assertSame($siswa->nbdts, $siswa->fresh()->nbdts);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $admin = Account::factory()->admin()->create();
        $pending = Account::factory()->pendingActivation()->create();

        // pending_activation → suspended tidak diizinkan.
        $this->actingAs($admin)->postJson("/api/v1/members/{$pending->member->id}/suspend", [
            'reason' => 'Uji transisi.',
        ])->assertStatus(400);

        $this->assertSame('pending_activation', $pending->fresh()->account_status);
    }

    public function test_status_actions_require_admin_permission(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_2')->create();

        $this->actingAs($siswa)->postJson("/api/v1/members/{$other->member->id}/suspend", [
            'reason' => 'Bukan Admin.',
        ])->assertForbidden();
    }

    public function test_rank_history_endpoint(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_2')->create();

        $siswa2 = MemberLevel::query()->where('code', 'siswa_2')->firstOrFail();

        RankHistory::query()->create([
            'member_id' => $siswa->member->id,
            'from_level_id' => $siswa->member->current_level_id,
            'to_level_id' => $siswa2->id,
            'approval_reference' => 'UKT-2026-001',
            'effective_at' => now(),
            'approved_by_account_id' => $admin->id,
            'reason' => 'Lulus UKT.',
        ]);

        // Anggota lain tidak boleh melihat.
        $this->actingAs($other)->getJson("/api/v1/members/{$siswa->member->id}/rank-history")
            ->assertForbidden();

        // Pemilik boleh.
        $response = $this->actingAs($siswa)->getJson("/api/v1/members/{$siswa->member->id}/rank-history");
        $response->assertOk();
        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame('UKT-2026-001', $response->json('data.0.approval_reference'));

        // Admin boleh.
        $this->actingAs($admin)->getJson("/api/v1/members/{$siswa->member->id}/rank-history")
            ->assertOk();
    }

    public function test_web_admin_member_pages(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        // Daftar + detail untuk Admin.
        $this->actingAs($admin)->get('/admin/anggota')->assertOk()->assertSee($siswa->member->full_name);
        $this->actingAs($admin)->get("/admin/anggota/{$siswa->member->id}")
            ->assertOk()
            ->assertSee($siswa->nbdts)
            ->assertSee('Riwayat Perubahan Tingkatan');
        $this->actingAs($admin)->get('/admin/anggota/baru')->assertOk();

        // Siswa tidak boleh masuk panel Admin.
        $this->actingAs($siswa)->get('/admin/anggota')->assertForbidden();
        $this->actingAs($siswa)->get("/admin/anggota/{$siswa->member->id}")->assertForbidden();

        // Buat anggota lewat web → redirect ke detail + password sementara sekali.
        $response = $this->actingAs($admin)->post('/admin/anggota', $this->createPayload());
        $response->assertRedirect();
        $response->assertSessionHas('temporary_password');
        $this->assertDatabaseHas('accounts', ['nbdts' => '1.145']);
    }

    public function test_web_admin_create_duplicate_shows_warning(): void
    {
        $admin = Account::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/anggota', $this->createPayload())->assertRedirect();

        $response = $this->actingAs($admin)->post('/admin/anggota', $this->createPayload([
            'phone' => '089999999999',
        ]));
        $response->assertRedirect();
        $response->assertSessionHas('duplicate_candidates');
        $this->assertDatabaseCount('accounts', 2); // hanya Admin + 1 anggota
    }
}
