<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data master saja (MIGRATION-PLAN.md §4): klasifikasi, permission
     * teknis, permission dasar per klasifikasi, dan pengaturan aman.
     * TIDAK men-seed anggota nyata, cabang, prestasi, atau data operasional.
     * Akun Admin awal dibuat via `php artisan pimpda145:create-admin`.
     */
    public function run(): void
    {
        $this->call([
            MemberLevelSeeder::class,
            PermissionSeeder::class,
            LevelPermissionSeeder::class,
            SystemSettingSeeder::class,
            OrganizationSettingSeeder::class,
            NotificationTemplateSeeder::class,
        ]);
    }
}
