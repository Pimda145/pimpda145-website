<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Branch;
use App\Models\BranchMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji cabang latihan & pembinaan (Tahap 06 — API-CONTRACTS B1–B20).
 * Mencakup CRUD/arsip cabang, roster, pindah cabang + histori,
 * cakupan record lintas cabang (403), sesi, absensi, dan evaluasi.
 */
class BranchManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    private function createBranch(Account $admin, array $overrides = []): Branch
    {
        $response = $this->actingAs($admin)->postJson('/api/v1/branches', array_merge([
            'branch_code' => 'CAB-'.uniqid(),
            'name' => 'Cabang Latihan Fiktif',
            'address' => 'Jl. Fiktif No. 1, Serang',
            'public_visibility' => true,
        ], $overrides));

        $response->assertCreated();

        return Branch::query()->findOrFail($response->json('data.id'));
    }

    private function addToRoster(Account $admin, Branch $branch, Account $member, string $role = 'member'): BranchMembership
    {
        $response = $this->actingAs($admin)->postJson("/api/v1/branches/{$branch->id}/roster", [
            'member_id' => $member->member->id,
            'start_date' => now()->toDateString(),
            'role' => $role,
        ]);

        $response->assertCreated();

        return BranchMembership::query()->findOrFail($response->json('data.id'));
    }

    public function test_admin_can_create_and_archive_branch(): void
    {
        $admin = Account::factory()->admin()->create();

        $branch = $this->createBranch($admin, ['name' => 'Cabang A']);
        $this->assertSame('active', $branch->status);

        $response = $this->actingAs($admin)->postJson("/api/v1/branches/{$branch->id}/archive", [
            'reason' => 'Cabang digabung.',
        ]);
        $response->assertOk();
        $this->assertSame('archived', $response->json('data.status'));
    }

    public function test_kader_cannot_create_branch(): void
    {
        $kader = Account::factory()->level('kader_muda')->create();

        $response = $this->actingAs($kader)->postJson('/api/v1/branches', [
            'branch_code' => 'CAB-X',
            'name' => 'Cabang X',
        ]);

        $response->assertForbidden();
    }

    public function test_roster_links_existing_member_without_duplicate_profile(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $branch = $this->createBranch($admin);

        $membership = $this->addToRoster($admin, $branch, $member, 'coach');

        $this->assertSame($member->member->id, $membership->member_id);
        $this->assertSame('coach', $membership->role);
        // Profil pelatih memakai identitas anggota yang sama — tidak ada
        // member record baru yang dibuat.
        $this->assertSame(1, $member->member()->count());
        $this->assertSame(2, Account::query()->count());
    }

    public function test_duplicate_roster_entry_is_rejected(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $branch = $this->createBranch($admin);

        $this->addToRoster($admin, $branch, $member);

        $response = $this->actingAs($admin)->postJson("/api/v1/branches/{$branch->id}/roster", [
            'member_id' => $member->member->id,
            'start_date' => now()->toDateString(),
        ]);

        $response->assertConflict();
    }

    public function test_move_member_closes_old_affiliation_and_keeps_history(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $branchA = $this->createBranch($admin, ['branch_code' => 'CAB-A', 'name' => 'Cabang A']);
        $branchB = $this->createBranch($admin, ['branch_code' => 'CAB-B', 'name' => 'Cabang B']);

        $membership = $this->addToRoster($admin, $branchA, $member);

        $response = $this->actingAs($admin)->postJson(
            "/api/v1/branches/{$branchA->id}/roster/{$membership->id}/move",
            ['target_branch_id' => $branchB->id, 'effective_date' => now()->toDateString()],
        );
        $response->assertOk();
        $this->assertSame($branchB->id, $response->json('data.branch_id'));

        // Afiliasi lama ditutup, bukan dihapus.
        $this->assertSame('ended', $membership->fresh()->status);
        $this->assertNotNull($membership->fresh()->end_date);

        // Satu afiliasi aktif.
        $this->assertSame(1, BranchMembership::query()->where('member_id', $member->member->id)->active()->count());

        // Histori cabang lama menampilkan kedua baris (aktif lama + berakhir).
        $history = $this->actingAs($admin)->getJson("/api/v1/branches/{$branchA->id}/roster-history");
        $history->assertOk();
        $this->assertSame(1, $history->json('meta.total'));
    }

    public function test_cross_branch_roster_access_is_forbidden(): void
    {
        $admin = Account::factory()->admin()->create();
        $kaderA = Account::factory()->level('kader_muda')->create();
        $kaderB = Account::factory()->level('kader_madya')->create();
        $branchA = $this->createBranch($admin, ['branch_code' => 'CAB-A', 'name' => 'Cabang A']);
        $branchB = $this->createBranch($admin, ['branch_code' => 'CAB-B', 'name' => 'Cabang B']);

        $this->addToRoster($admin, $branchA, $kaderA, 'coach');
        $this->addToRoster($admin, $branchB, $kaderB, 'coach');

        // Kader A (pengelola cabang A) tidak boleh melihat roster cabang B.
        $response = $this->actingAs($kaderA)->getJson("/api/v1/branches/{$branchB->id}/roster");
        $response->assertForbidden();

        // Roster cabang sendiri boleh.
        $response = $this->actingAs($kaderA)->getJson("/api/v1/branches/{$branchA->id}/roster");
        $response->assertOk();
    }

    public function test_sessions_and_attendance_uniqueness(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $branch = $this->createBranch($admin);
        $this->addToRoster($admin, $branch, $member);

        $session = $this->actingAs($admin)->postJson("/api/v1/branches/{$branch->id}/sessions", [
            'title' => 'Latihan Pagi',
            'starts_at' => now()->addDay()->toDateTimeString(),
            'venue' => 'Lapangan Fiktif',
        ]);
        $session->assertCreated();
        $sessionId = $session->json('data.id');

        $attendance = $this->actingAs($admin)->postJson(
            "/api/v1/branches/{$branch->id}/sessions/{$sessionId}/attendance",
            ['records' => [['member_id' => $member->member->id, 'attendance_status' => 'present']]],
        );
        $attendance->assertCreated();

        // Absensi kedua untuk anggota/sesi yang sama ditolak (koreksi
        // memakai endpoint update, bukan duplikat).
        $duplicate = $this->actingAs($admin)->postJson(
            "/api/v1/branches/{$branch->id}/sessions/{$sessionId}/attendance",
            ['records' => [['member_id' => $member->member->id, 'attendance_status' => 'late']]],
        );
        $duplicate->assertConflict();

        // Batalkan sesi, lalu absensi ditolak.
        $cancel = $this->actingAs($admin)->postJson(
            "/api/v1/branches/{$branch->id}/sessions/{$sessionId}/cancel",
            ['reason' => 'Hujan deras.'],
        );
        $cancel->assertOk();

        $afterCancel = $this->actingAs($admin)->postJson(
            "/api/v1/branches/{$branch->id}/sessions/{$sessionId}/attendance",
            ['records' => [['member_id' => $member->member->id, 'attendance_status' => 'present']]],
        );
        $afterCancel->assertStatus(400);
    }

    public function test_private_evaluation_not_visible_to_subject_member(): void
    {
        $admin = Account::factory()->admin()->create();
        $coach = Account::factory()->level('kader_muda')->create();
        $subject = Account::factory()->level('siswa_1')->create();
        $branch = $this->createBranch($admin);
        $this->addToRoster($admin, $branch, $coach, 'coach');
        $this->addToRoster($admin, $branch, $subject);

        $evaluation = $this->actingAs($coach)->postJson("/api/v1/branches/{$branch->id}/evaluations", [
            'member_id' => $subject->member->id,
            'evaluation_date' => now()->toDateString(),
            'observation' => 'Perlu penguatan jurus dasar.',
            'visibility' => 'private',
        ]);
        $evaluation->assertCreated();

        // Anggota yang dievaluasi tidak melihat evaluasi private.
        $list = $this->actingAs($subject)->getJson("/api/v1/branches/{$branch->id}/evaluations");
        $list->assertOk();
        $this->assertSame([], $list->json('data'));

        // Admin melihatnya.
        $adminList = $this->actingAs($admin)->getJson("/api/v1/branches/{$branch->id}/evaluations");
        $adminList->assertOk();
        $this->assertCount(1, $adminList->json('data'));

        // Evaluasi visibility branch terlihat oleh anggota yang dievaluasi.
        $branchEval = $this->actingAs($coach)->postJson("/api/v1/branches/{$branch->id}/evaluations", [
            'member_id' => $subject->member->id,
            'evaluation_date' => now()->toDateString(),
            'observation' => 'Perkembangan baik.',
            'visibility' => 'branch',
        ]);
        $branchEval->assertCreated();

        $subjectList = $this->actingAs($subject)->getJson("/api/v1/branches/{$branch->id}/evaluations");
        $this->assertCount(1, $subjectList->json('data'));
        $this->assertSame('branch', $subjectList->json('data.0.visibility'));
    }

    public function test_branch_report_requires_permission(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $branch = $this->createBranch($admin);

        $this->actingAs($admin)->getJson("/api/v1/branches/{$branch->id}/report")->assertOk();
        $this->actingAs($siswa)->getJson("/api/v1/branches/{$branch->id}/report")->assertForbidden();
    }
}
