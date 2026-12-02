<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\MemberLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji dashboard + navigasi per klasifikasi dan halaman tingkatan/izin
 * (Tahap 05 — M-01/A-01, A-06, SITEMAP §3/§6, WIREFRAMES §2–§3, D-015).
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    public function test_member_dashboard_shows_identity_and_honest_empty_states(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($siswa)->get('/dashboard');
        $response->assertOk();
        $response->assertSee($siswa->nbdts);
        $response->assertSee($siswa->member->full_name);
        $response->assertSee('Siswa Satu');
        $response->assertSee('Melati 1 (cokelat)');
        // State kosong yang jujur — belum ada hasil UKT, bukan data karangan.
        // Prestasi/sertifikat/jurnal sudah ada sejak Tahap 07: dashboard
        // menampilkan ringkasan nyata (0 disetujui dari 0 diajukan), bukan
        // lagi teks "modul prestasi belum tersedia". UKT sejak Tahap 08:
        // dashboard menampilkan ringkasan UKT nyata, bukan lagi teks
        // "modul UKT belum tersedia".
        $response->assertSee('Belum ada hasil UKT yang diterbitkan');
        $response->assertSee('Lihat UKT');
        $response->assertSee('0 disetujui dari 0 diajukan');
        $response->assertSee('Lihat prestasi');
        // Menu anggota: tidak ada menu Admin.
        $response->assertDontSee('Tingkatan & Hak Akses');
        $response->assertDontSee('Dashboard Admin');
    }

    public function test_kader_dashboard_shows_branch_module_note_but_not_admin_menu(): void
    {
        $kader = Account::factory()->level('kader_muda')->create();

        $response = $this->actingAs($kader)->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Kader Muda');
        $response->assertSee('Melati 1 (merah)');
        $response->assertSee('Cabang Latihan');
        $response->assertDontSee('Dashboard Admin');
    }

    public function test_pendekar_dashboard_shows_neutral_melati_placeholder(): void
    {
        $pendekar = Account::factory()->level('pendekar_besar')->create();

        $response = $this->actingAs($pendekar)->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Pendekar Besar');
        // Jumlah Melati sebagai teks; warna menunggu referensi resmi (U-002).
        $response->assertSee('Melati 5');
        $response->assertSee('menunggu referensi resmi');
    }

    public function test_admin_dashboard_redirect_and_stats(): void
    {
        $admin = Account::factory()->admin()->create();
        Account::factory()->level('siswa_1')->create();
        Account::factory()->level('siswa_2')->create();
        Account::factory()->level('kader_muda')->create();

        // /dashboard mengarahkan Admin ke /admin.
        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));

        $response = $this->actingAs($admin)->get('/admin');
        $response->assertOk();
        $response->assertViewHas('totalMembers', 4);
        $response->assertSee('Dashboard Admin');
        $response->assertSee('Anggota per Klasifikasi');
        $response->assertSee('Siswa Satu');
        $response->assertSee('Kader Muda');
        $response->assertSee('Antrean Kerja');
        $response->assertSee('Kelola anggota');
        // Menu Admin tampil.
        $response->assertSee('Tingkatan & Hak Akses');
    }

    public function test_admin_area_forbidden_for_members(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->actingAs($siswa)->get('/admin')->assertForbidden();
        $this->actingAs($siswa)->get('/admin/tingkatan')->assertForbidden();
        $this->actingAs($siswa)->get('/admin/anggota')->assertForbidden();
    }

    public function test_dashboard_requires_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/profil-saya')->assertRedirect(route('login'));
    }

    public function test_suspended_account_cannot_use_dashboard(): void
    {
        $siswa = Account::factory()->suspended()->create();

        $this->actingAs($siswa)->get('/dashboard')->assertRedirect(route('login'));
        $this->actingAs($siswa)->getJson('/api/v1/profile')->assertStatus(403);
    }

    public function test_levels_api_lists_all_classifications_with_melati_metadata(): void
    {
        // Tanpa login → 401 (diperiksa dulu: actingAs bertahan sepanjang test).
        $this->getJson('/api/v1/levels')->assertUnauthorized();

        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($siswa)->getJson('/api/v1/levels');
        $response->assertOk();
        $this->assertCount(15, $response->json('data'));

        $byCode = collect($response->json('data'))->keyBy('code');
        $this->assertSame('Melati 1 (cokelat)', $byCode['siswa_1']['melati_label']);
        $this->assertSame('Tanpa Melati', $byCode['kader_dasar']['melati_label']);
        $this->assertSame('Melati 4 (merah)', $byCode['kader_utama']['melati_label']);
        $this->assertSame(5, $byCode['pendekar_besar']['melati_count']);
        $this->assertNull($byCode['pendekar_besar']['melati_color']);

        $levelId = MemberLevel::query()->where('code', 'pendekar_muda')->value('id');
        $this->actingAs($siswa)->getJson("/api/v1/levels/{$levelId}")
            ->assertOk()
            ->assertJsonPath('data.code', 'pendekar_muda');
    }

    public function test_levels_admin_pages(): void
    {
        $admin = Account::factory()->admin()->create();
        Account::factory()->level('siswa_3')->create();

        $response = $this->actingAs($admin)->get('/admin/tingkatan');
        $response->assertOk();
        $response->assertSee('Siswa Tiga');
        $response->assertSee('Pendekar Besar');
        $response->assertSee('Melati 3 (cokelat)');

        $level = MemberLevel::query()->where('code', 'siswa_3')->firstOrFail();
        $this->actingAs($admin)->get("/admin/tingkatan/{$level->id}")
            ->assertOk()
            ->assertSee('Permission Dasar Klasifikasi Ini')
            ->assertSee('profile.edit.own');
    }

    public function test_member_permissions_page_shows_effective_permissions_and_overrides(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($admin)->get("/admin/anggota/{$siswa->member->id}/izin");
        $response->assertOk();
        $response->assertSee('Effective Permission');
        $response->assertSee('profile.edit.own');
        $response->assertSee('material.view');
        $response->assertSee('Tidak ada pengecualian per akun');

        // Anggota biasa tidak boleh melihat halaman izin anggota lain.
        $this->actingAs($siswa)->get("/admin/anggota/{$siswa->member->id}/izin")->assertForbidden();
    }

    public function test_effective_permissions_api_still_works_for_admin(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($admin)->getJson("/api/v1/members/{$siswa->id}/permissions/effective");
        $response->assertOk();
        $this->assertContains('profile.edit.own', $response->json('data.effective_permissions'));
    }
}
