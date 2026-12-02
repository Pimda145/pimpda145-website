<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MemberLevel;
use Illuminate\Database\Seeder;

/**
 * 15 klasifikasi (D-005). Idempotent: dijalankan ulang tanpa duplikasi.
 * Melati Pendekar: jumlah 1–5, warna/desain NULL sampai referensi resmi
 * (D-008, U-002) — jangan mengarang lambang.
 */
class MemberLevelSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [
            ['code' => 'admin', 'name' => 'Admin', 'group_name' => 'admin', 'ordinal' => 0, 'melati_count' => null, 'melati_color' => null],
            ['code' => 'siswa_1', 'name' => 'Siswa Satu', 'group_name' => 'siswa', 'ordinal' => 1, 'melati_count' => 1, 'melati_color' => 'cokelat'],
            ['code' => 'siswa_2', 'name' => 'Siswa Dua', 'group_name' => 'siswa', 'ordinal' => 2, 'melati_count' => 2, 'melati_color' => 'cokelat'],
            ['code' => 'siswa_3', 'name' => 'Siswa Tiga', 'group_name' => 'siswa', 'ordinal' => 3, 'melati_count' => 3, 'melati_color' => 'cokelat'],
            ['code' => 'siswa_4', 'name' => 'Siswa Empat', 'group_name' => 'siswa', 'ordinal' => 4, 'melati_count' => 4, 'melati_color' => 'cokelat'],
            ['code' => 'kader_dasar', 'name' => 'Kader Dasar', 'group_name' => 'kader', 'ordinal' => 5, 'melati_count' => null, 'melati_color' => null],
            ['code' => 'kader_muda', 'name' => 'Kader Muda', 'group_name' => 'kader', 'ordinal' => 6, 'melati_count' => 1, 'melati_color' => 'merah'],
            ['code' => 'kader_madya', 'name' => 'Kader Madya', 'group_name' => 'kader', 'ordinal' => 7, 'melati_count' => 2, 'melati_color' => 'merah'],
            ['code' => 'kader_kepala', 'name' => 'Kader Kepala', 'group_name' => 'kader', 'ordinal' => 8, 'melati_count' => 3, 'melati_color' => 'merah'],
            ['code' => 'kader_utama', 'name' => 'Kader Utama', 'group_name' => 'kader', 'ordinal' => 9, 'melati_count' => 4, 'melati_color' => 'merah'],
            ['code' => 'pendekar_muda', 'name' => 'Pendekar Muda', 'group_name' => 'pendekar', 'ordinal' => 10, 'melati_count' => 1, 'melati_color' => null],
            ['code' => 'pendekar_madya', 'name' => 'Pendekar Madya', 'group_name' => 'pendekar', 'ordinal' => 11, 'melati_count' => 2, 'melati_color' => null],
            ['code' => 'pendekar_kepala', 'name' => 'Pendekar Kepala', 'group_name' => 'pendekar', 'ordinal' => 12, 'melati_count' => 3, 'melati_color' => null],
            ['code' => 'pendekar_utama', 'name' => 'Pendekar Utama', 'group_name' => 'pendekar', 'ordinal' => 13, 'melati_count' => 4, 'melati_color' => null],
            ['code' => 'pendekar_besar', 'name' => 'Pendekar Besar', 'group_name' => 'pendekar', 'ordinal' => 14, 'melati_count' => 5, 'melati_color' => null],
        ];

        foreach ($levels as $level) {
            MemberLevel::query()->updateOrCreate(
                ['code' => $level['code']],
                $level + ['is_active' => true],
            );
        }
    }
}
