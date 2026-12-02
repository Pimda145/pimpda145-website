<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

/**
 * Seluruh kunci permission teknis (API-CONTRACTS.md §2.3).
 * Idempotent: dijalankan ulang tanpa duplikasi.
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $descriptions = [
            'admin.access' => 'Mengakses panel Admin',
            'member.create' => 'Membuat akun anggota baru',
            'member.view' => 'Melihat daftar dan profil anggota',
            'member.edit' => 'Mengubah data anggota',
            'member.archive' => 'Mengarsipkan anggota',
            'member.suspend' => 'Menangguhkan akun anggota',
            'member.reset_password' => 'Menerbitkan password sementara untuk anggota',
            'profile.edit.own' => 'Mengubah profil sendiri',
            'branch.view' => 'Melihat modul cabang latihan',
            'branch.create' => 'Membuat cabang latihan',
            'branch.edit' => 'Mengubah cabang latihan',
            'branch.archive' => 'Mengarsipkan cabang latihan',
            'branch.roster.manage' => 'Mengelola roster cabang',
            'branch.attendance.record' => 'Mencatat absensi latihan',
            'branch.evaluation.create' => 'Membuat evaluasi pembinaan',
            'branch.evaluation.view.sensitive' => 'Melihat evaluasi sensitif',
            'branch.report.view' => 'Melihat laporan cabang',
            'content.create' => 'Membuat konten/materi',
            'content.publish' => 'Menerbitkan konten',
            'material.view' => 'Membaca materi',
            'activity.manage' => 'Mengelola kegiatan',
            'gallery.manage' => 'Mengelola galeri',
            'announcement.manage' => 'Mengelola pengumuman',
            'achievement.submit.own' => 'Mengajukan prestasi sendiri',
            'achievement.review' => 'Meninjau prestasi anggota',
            'certificate.submit.own' => 'Mengunggah sertifikat sendiri',
            'certificate.verify' => 'Memverifikasi sertifikat',
            'certificate.issue' => 'Menerbitkan sertifikat',
            'certificate.revoke' => 'Mencabut sertifikat',
            'journal.submit' => 'Menulis jurnal/penelitian',
            'journal.review' => 'Meninjau jurnal/penelitian',
            'ukt.create' => 'Membuat event UKT',
            'ukt.publish' => 'Menerbitkan event UKT',
            'ukt.register' => 'Mendaftar UKT',
            'ukt.score.practical' => 'Menilai ujian praktik UKT',
            'ukt.score.essay' => 'Menilai esai ujian teori UKT',
            'ukt.review' => 'Meninjau hasil UKT',
            'ukt.approve' => 'Mengesahkan hasil UKT',
            'ukt.correct' => 'Mengoreksi hasil UKT yang sudah disahkan',
            'payment.verify' => 'Memverifikasi pembayaran',
            'report.view' => 'Melihat laporan',
            'report.export' => 'Mengekspor laporan',
            'report.export.sensitive' => 'Mengekspor laporan dengan kolom sensitif',
            'settings.manage' => 'Mengelola pengaturan organisasi',
            'permission.manage' => 'Mengelola permission teknis',
            'audit.view' => 'Melihat audit log',
            'backup.manage' => 'Mengelola backup dan restore',
        ];

        foreach (Permission::KEYS as $key) {
            Permission::query()->updateOrCreate(
                ['permission_key' => $key],
                [
                    'description' => $descriptions[$key] ?? $key,
                    'group_name' => Permission::groupOf($key),
                ],
            );
        }
    }
}
