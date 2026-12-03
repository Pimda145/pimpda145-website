<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

/**
 * Kunci pengaturan organisasi & pembayaran (Tahap 09).
 * Nilai yang belum diputuskan pemilik proyek (U-009 biaya/rekening,
 * alamat/telepon/email organisasi) disimpan KOSONG — tanpa nilai
 * default yang mengikat. Nomor rekening/e-wallet ditandai secret dan
 * tidak pernah ditampilkan lewat API/web. Idempotent.
 */
class OrganizationSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['setting_key' => 'org.name', 'setting_value' => 'PIMPDA 145', 'value_type' => 'string', 'is_secret' => false],
            ['setting_key' => 'org.address', 'setting_value' => null, 'value_type' => 'string', 'is_secret' => false],
            ['setting_key' => 'org.phone', 'setting_value' => null, 'value_type' => 'string', 'is_secret' => false],
            ['setting_key' => 'org.email', 'setting_value' => null, 'value_type' => 'string', 'is_secret' => false],
            ['setting_key' => 'org.description', 'setting_value' => null, 'value_type' => 'string', 'is_secret' => false],
            ['setting_key' => 'payment.bank_name', 'setting_value' => null, 'value_type' => 'string', 'is_secret' => false],
            ['setting_key' => 'payment.account_name', 'setting_value' => null, 'value_type' => 'string', 'is_secret' => false],
            ['setting_key' => 'payment.account_number', 'setting_value' => null, 'value_type' => 'string', 'is_secret' => true],
            ['setting_key' => 'payment.ewallet_provider', 'setting_value' => null, 'value_type' => 'string', 'is_secret' => false],
            ['setting_key' => 'payment.ewallet_number', 'setting_value' => null, 'value_type' => 'string', 'is_secret' => true],
            ['setting_key' => 'payment.instructions', 'setting_value' => null, 'value_type' => 'string', 'is_secret' => false],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(
                ['setting_key' => $setting['setting_key']],
                $setting,
            );
        }
    }
}
