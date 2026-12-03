<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\MemberLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Uji akses per klasifikasi untuk SEMUA 15 level — Tahap 10 (QA).
 *
 * Menutup celah matriks TEST-STRATEGY §4: sebelumnya hanya sebagian level
 * (siswa_1/2/3, kader_muda/madya/utama/dasar, pendekar_muda/besar) yang
 * muncul sebagai akun uji; siswa_4, kader_kepala, pendekar_madya,
 * pendekar_kepala, dan pendekar_utama belum pernah dibuat sebagai akun
 * dalam tes apa pun.
 *
 * Per level: dashboard dapat dibuka (Admin dialihkan ke /admin),
 * label Melati tampil, API levels memuat 15 klasifikasi, Siswa tidak
 * dapat membuka modul cabang maupun area Admin, semua Kader/Pendekar
 * dapat membuka modul cabang (D-009).
 */
class ClassificationAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    /** @return array<int, array{string}> */
    public static function allLevelCodesProvider(): array
    {
        return [
            ['admin'],
            ['siswa_1'], ['siswa_2'], ['siswa_3'], ['siswa_4'],
            ['kader_dasar'], ['kader_muda'], ['kader_madya'], ['kader_kepala'], ['kader_utama'],
            ['pendekar_muda'], ['pendekar_madya'], ['pendekar_kepala'], ['pendekar_utama'], ['pendekar_besar'],
        ];
    }

    #[DataProvider('allLevelCodesProvider')]
    public function test_every_classification_can_open_its_dashboard(string $code): void
    {
        $account = Account::factory()->level($code)->create();
        $level = MemberLevel::query()->where('code', $code)->firstOrFail();

        $response = $this->actingAs($account)->get('/dashboard');

        if ($code === 'admin') {
            $response->assertRedirect('/admin');
            $this->actingAs($account)->get('/admin')->assertOk();
            return;
        }

        $response->assertOk();
        $response->assertSee($level->name);
        $response->assertSee($account->nbdts);
        $response->assertSee($level->melatiLabel());
    }

    #[DataProvider('allLevelCodesProvider')]
    public function test_every_classification_can_list_levels_api(string $code): void
    {
        $account = Account::factory()->level($code)->create();

        $response = $this->actingAs($account)->getJson('/api/v1/levels');

        $response->assertOk();
        $this->assertCount(15, $response->json('data'));
    }

    public function test_siswa_cannot_open_branch_module_or_admin_area(): void
    {
        foreach (['siswa_1', 'siswa_2', 'siswa_3', 'siswa_4'] as $code) {
            $siswa = Account::factory()->level($code)->create();

            $this->actingAs($siswa)->get('/cabang-latihan')->assertForbidden();
            $this->actingAs($siswa)->get('/admin')->assertForbidden();
            $this->actingAs($siswa)->get('/admin/laporan')->assertForbidden();
        }
    }

    public function test_all_kader_and_pendekar_can_open_branch_module(): void
    {
        $codes = [
            'kader_dasar', 'kader_muda', 'kader_madya', 'kader_kepala', 'kader_utama',
            'pendekar_muda', 'pendekar_madya', 'pendekar_kepala', 'pendekar_utama', 'pendekar_besar',
        ];

        foreach ($codes as $code) {
            $account = Account::factory()->level($code)->create();

            $this->actingAs($account)->get('/cabang-latihan')->assertOk();
        }
    }

    public function test_security_headers_present_on_public_page(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'no-referrer-when-downgrade');
    }
}
