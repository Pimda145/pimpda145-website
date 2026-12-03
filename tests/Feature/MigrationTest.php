<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Uji struktur database Tahap 04 (MIGRATION-PLAN.md Tahap 1) dan seeder
 * referensi. Berjalan di SQLite :memory:; migrasi MySQL penuh diuji
 * lewat perintah migrate:fresh pada pimpda145_test (lihat SETUP-LOCAL.md).
 */
class MigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_tables_exist_after_migration(): void
    {
        $tables = [
            'member_levels',
            'permissions',
            'accounts',
            'nbdts_counters',
            'nbdts_allocations',
            'members',
            'level_permissions',
            'account_permissions',
            'rank_histories',
            'system_settings',
            'sessions',
            'password_reset_tokens',
            'jobs',
            'failed_jobs',
            'audit_logs',
            'cache',
            'migrations',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ada.");
        }
    }

    public function test_seeders_populate_reference_data(): void
    {
        $this->seed();

        $this->assertSame(15, \App\Models\MemberLevel::query()->count());
        $this->assertSame(47, \App\Models\Permission::query()->count());
        $this->assertSame(192, \App\Models\LevelPermission::query()->count());
        // 8 teknis (SystemSettingSeeder, Tahap 04) + 11 organisasi/pembayaran
        // (OrganizationSettingSeeder, Tahap 09).
        $this->assertSame(19, \App\Models\SystemSetting::query()->count());
        // Baris counter NBDTS (id=1, next_number=1) diinisialisasi oleh
        // migrasi — bukan oleh seeder dan bukan secara lazy saat alokasi
        // pertama (perbaikan deadlock konkurensi, laporan Tahap 04).
        $this->assertSame(1, \App\Models\NbdtsCounter::query()->count());
        $this->assertSame(1, (int) \App\Models\NbdtsCounter::query()->first()->next_number);
        $this->assertSame(0, \App\Models\Account::query()->count(), 'Seeder tidak boleh membuat akun anggota.');
    }

    public function test_first_allocation_uses_counter_initialized_by_migration(): void
    {
        $this->seed();

        $this->assertSame(1, app(\App\Services\NbdtsAllocator::class)->nextNumber());

        app(\App\Services\NbdtsAllocator::class)->allocate('siswa_1', 'Rahasia123', ['full_name' => 'Siswa Pertama']);

        $this->assertSame(1, \App\Models\NbdtsCounter::query()->count());
        $this->assertSame(2, (int) \App\Models\NbdtsCounter::query()->first()->next_number);
    }
}
