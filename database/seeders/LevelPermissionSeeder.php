<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LevelPermission;
use App\Models\MemberLevel;
use App\Models\Permission;
use Illuminate\Database\Seeder;

/**
 * Permission dasar per klasifikasi (PERMISSION-MATRIX.md §5, API-CONTRACTS
 * §2.3). Default sementara — perubahan pemegang memerlukan persetujuan
 * bila menyentuh keputusan organisasi.
 *
 * - Admin: seluruh permission.
 * - Siswa: profil sendiri, baca materi, ajukan prestasi/sertifikat, daftar UKT.
 * - Kader: set Siswa + modul cabang (D-009) + jurnal + laporan cabang.
 * - Pendekar: set Kader + evaluasi sensitif.
 *
 * Catatan: `branch.create`/`branch.edit`/`branch.archive` hanya Admin
 * sebagai default sementara — Kader/Pendekar mendapat akses modul cabang
 * (lihat/roster/absensi/evaluasi/laporan), bukan membuat/mengarsipkan
 * cabang. `journal.review` dan peran UKT (`ukt.score.*`, `ukt.review`,
 * `ukt.approve`) diberikan per akun/event oleh Admin, bukan per level.
 */
class LevelPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $siswa = [
            'profile.edit.own',
            'material.view',
            'achievement.submit.own',
            'certificate.submit.own',
            'ukt.register',
        ];

        $kader = array_merge($siswa, [
            'branch.view',
            'branch.roster.manage',
            'branch.attendance.record',
            'branch.evaluation.create',
            'branch.report.view',
            'journal.submit',
            'report.view',
        ]);

        $pendekar = array_merge($kader, [
            'branch.evaluation.view.sensitive',
        ]);

        $byGroup = [
            'admin' => Permission::KEYS,
            'siswa' => $siswa,
            'kader' => $kader,
            'pendekar' => $pendekar,
        ];

        $permissionIds = Permission::query()->pluck('id', 'permission_key');

        foreach (MemberLevel::query()->get() as $level) {
            $keys = $byGroup[$level->group_name] ?? [];

            foreach ($keys as $key) {
                LevelPermission::query()->updateOrCreate(
                    [
                        'level_id' => $level->id,
                        'permission_id' => $permissionIds[$key],
                    ],
                    ['is_allowed' => true],
                );
            }
        }
    }
}
