<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

/**
 * Pengaturan default yang aman. Nilai yang belum diputuskan pemilik proyek
 * (ambang penguncian akun N-006, kebijakan password N-008, bobot/ambang
 * UKT U-006, biaya U-009) disimpan KOSONG — tanpa nilai default yang
 * mengikat. Tidak ada secret di sini.
 */
class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['setting_key' => 'app.name', 'setting_value' => 'PIMPDA 145', 'value_type' => 'string'],
            ['setting_key' => 'app.timezone', 'setting_value' => 'Asia/Jakarta', 'value_type' => 'string'],
            ['setting_key' => 'app.locale', 'setting_value' => 'id', 'value_type' => 'string'],
            ['setting_key' => 'pagination.per_page', 'setting_value' => '15', 'value_type' => 'integer'],
            ['setting_key' => 'auth.password_min_length', 'setting_value' => '8', 'value_type' => 'integer'],
            ['setting_key' => 'auth.reset_token_expiry_minutes', 'setting_value' => '60', 'value_type' => 'integer'],
            // Belum diputuskan (N-006): penguncian otomatis tidak aktif.
            ['setting_key' => 'auth.account_lockout_max_attempts', 'setting_value' => null, 'value_type' => 'integer'],
            ['setting_key' => 'auth.account_lockout_duration_minutes', 'setting_value' => null, 'value_type' => 'integer'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(
                ['setting_key' => $setting['setting_key']],
                $setting + ['is_secret' => false],
            );
        }
    }
}
