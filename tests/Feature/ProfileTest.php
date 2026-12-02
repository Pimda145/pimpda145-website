<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\MemberLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Uji profil anggota sendiri (Tahap 05 — API-CONTRACTS M11/M12 + web M-12,
 * PERMISSION-MATRIX §3.2, USER-FLOWS F-05a).
 *
 * Inti: anggota BOLEH mengubah nama/telepon/alamat/email/sekolah/kontak
 * darurat, dan TIDAK BOLEH mengubah NBDTS, tingkatan resmi, status akun/
 * keanggotaan, tanggal/tempat lahir, data wali, atau tanggal bergabung —
 * penolakan ditegakkan di BACKEND (422), bukan hanya disembunyikan di UI.
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    public function test_member_can_view_own_profile(): void
    {
        // Tanpa login → 401 (diperiksa dulu: actingAs bertahan sepanjang test).
        $this->getJson('/api/v1/profile')->assertUnauthorized();

        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($siswa)->getJson('/api/v1/profile');
        $response->assertOk();
        $response->assertJsonPath('data.account.nbdts', $siswa->nbdts);
        $response->assertJsonPath('data.member.full_name', $siswa->member->full_name);
        $response->assertJsonPath('data.member.level.code', 'siswa_1');
        $response->assertJsonPath('data.member.level.melati_label', 'Melati 1 (cokelat)');
    }

    public function test_member_can_update_allowed_own_fields(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($siswa)->patchJson('/api/v1/profile', [
            'full_name' => 'Budi Santoso Baru',
            'phone' => '081111111111',
            'address' => 'Jl. Baru No. 9, Serang',
            'email' => 'budi.baru@example.test',
            'education_name' => 'SMPN 1 Serang',
            'emergency_contact_name' => 'Ibu Budi',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.member.full_name', 'Budi Santoso Baru');
        $response->assertJsonPath('data.member.phone', '081111111111');
        $response->assertJsonPath('data.member.address', 'Jl. Baru No. 9, Serang');
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'member.profile.update',
            'entity_id' => $siswa->member->id,
        ]);
    }

    #[DataProvider('lockedFieldProvider')]
    public function test_member_cannot_change_locked_fields_on_own_profile(string $field, mixed $value): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($siswa)->patchJson('/api/v1/profile', [$field => $value]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors($field);
    }

    public static function lockedFieldProvider(): array
    {
        return [
            'NBDTS' => ['nbdts', '99.145'],
            'tingkatan resmi (current_level_id)' => ['current_level_id', 2],
            'tingkatan resmi (level_id)' => ['level_id', 2],
            'status akun' => ['account_status', 'suspended'],
            'status keanggotaan' => ['membership_status', 'archived'],
            'tanggal lahir' => ['birth_date', '2000-01-01'],
            'tempat lahir' => ['birth_place', 'Jakarta'],
            'tanggal bergabung' => ['joined_at', '2020-01-01'],
            'nama wali' => ['guardian_name', 'Wali Baru'],
            'kontak wali' => ['guardian_contact', '081200000000'],
            'foto (belum ada upload)' => ['photo_path', 'foto.jpg'],
        ];
    }

    public function test_member_cannot_change_level_via_member_endpoint_either(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $siswa2Id = MemberLevel::query()->where('code', 'siswa_2')->value('id');

        $response = $this->actingAs($siswa)->patchJson("/api/v1/members/{$siswa->member->id}", [
            'current_level_id' => $siswa2Id,
        ]);

        $response->assertStatus(422);
        $this->assertSame('siswa_1', $siswa->member->fresh()->level->code);
    }

    public function test_member_can_update_own_phone_via_member_endpoint(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($siswa)->patchJson("/api/v1/members/{$siswa->member->id}", [
            'phone' => '081222222222',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.member.phone', '081222222222');
    }

    public function test_web_profile_pages(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->actingAs($siswa)->get('/profil-saya')
            ->assertOk()
            ->assertSee($siswa->nbdts)
            ->assertSee('Riwayat Perubahan Tingkatan Saya');

        $this->actingAs($siswa)->get('/profil-saya/edit')->assertOk();

        $response = $this->actingAs($siswa)->patch('/profil-saya', [
            'full_name' => $siswa->member->full_name,
            'phone' => '081333333333',
            'address' => 'Jl. Web No. 1',
        ]);
        $response->assertRedirect(route('profile.show'));
        $this->assertSame('081333333333', $siswa->member->fresh()->phone);

        // Percobaan mengubah NBDTS lewat form web juga ditolak backend.
        $this->actingAs($siswa)->patch('/profil-saya', [
            'full_name' => $siswa->member->full_name,
            'nbdts' => '99.145',
        ])->assertStatus(302);
        $this->assertSame($siswa->nbdts, $siswa->fresh()->nbdts);
    }

    public function test_web_profile_locked_field_attempt_redirects_with_errors(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $response = $this->actingAs($siswa)->patch('/profil-saya', [
            'full_name' => $siswa->member->full_name,
            'nbdts' => '99.145',
        ]);

        $response->assertSessionHasErrors('nbdts');
    }
}
