<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kunci permission teknis (bukan jabatan organisasi).
 * Daftar kanonik mengikuti API-CONTRACTS.md §2.3.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §1.5
 */
class Permission extends Model
{
    protected $table = 'permissions';

    protected $fillable = [
        'permission_key',
        'description',
        'group_name',
    ];

    /**
     * Seluruh kunci permission teknis final (API-CONTRACTS.md §2.3).
     * Dipakai PermissionSeeder sebagai sumber kebenaran.
     */
    public const KEYS = [
        // Admin / sistem
        'admin.access',
        // Anggota
        'member.create',
        'member.view',
        'member.edit',
        'member.archive',
        'member.suspend',
        'member.reset_password',
        // Profil
        'profile.edit.own',
        // Cabang
        'branch.view',
        'branch.create',
        'branch.edit',
        'branch.archive',
        'branch.roster.manage',
        'branch.attendance.record',
        'branch.evaluation.create',
        'branch.evaluation.view.sensitive',
        'branch.report.view',
        // Konten
        'content.create',
        'content.publish',
        'material.view',
        'activity.manage',
        'gallery.manage',
        'announcement.manage',
        // Prestasi
        'achievement.submit.own',
        'achievement.review',
        // Sertifikat
        'certificate.submit.own',
        'certificate.verify',
        'certificate.issue',
        'certificate.revoke',
        // Jurnal
        'journal.submit',
        'journal.review',
        // UKT
        'ukt.create',
        'ukt.publish',
        'ukt.register',
        'ukt.score.practical',
        'ukt.score.essay',
        'ukt.review',
        'ukt.approve',
        'ukt.correct',
        // Pembayaran
        'payment.verify',
        // Laporan
        'report.view',
        'report.export',
        'report.export.sensitive',
        // Pengaturan
        'settings.manage',
        'permission.manage',
        'audit.view',
        'backup.manage',
    ];

    public static function groupOf(string $key): string
    {
        return explode('.', $key, 2)[0];
    }
}
