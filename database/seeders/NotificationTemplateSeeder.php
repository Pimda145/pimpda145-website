<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;

/**
 * Template notifikasi in-app bawaan (N6). Placeholder yang dipakai:
 * `{nama}` (nama anggota), `{judul}` (judul entitas), `{detail}`
 * (keterangan status/alasan). Idempotent.
 */
class NotificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'template_key' => 'verification',
                'title' => 'Hasil tinjauan: {judul}',
                'body' => 'Halo {nama}, {detail}',
            ],
            [
                'template_key' => 'payment_status',
                'title' => 'Status pembayaran: {judul}',
                'body' => 'Halo {nama}, {detail}',
            ],
            [
                'template_key' => 'ukt_result',
                'title' => 'Hasil UKT: {judul}',
                'body' => 'Halo {nama}, {detail}',
            ],
            [
                'template_key' => 'ukt_schedule',
                'title' => 'Jadwal UKT: {judul}',
                'body' => 'Halo {nama}, {detail}',
            ],
            [
                'template_key' => 'exam_schedule',
                'title' => 'Jadwal ujian: {judul}',
                'body' => 'Halo {nama}, {detail}',
            ],
            [
                'template_key' => 'activity_new',
                'title' => 'Kegiatan baru: {judul}',
                'body' => 'Halo {nama}, {detail}',
            ],
            [
                'template_key' => 'material_new',
                'title' => 'Materi baru: {judul}',
                'body' => 'Halo {nama}, {detail}',
            ],
            [
                'template_key' => 'announcement',
                'title' => 'Pengumuman: {judul}',
                'body' => 'Halo {nama}, {detail}',
            ],
        ];

        foreach ($templates as $template) {
            NotificationTemplate::query()->updateOrCreate(
                ['template_key' => $template['template_key']],
                ['title' => $template['title'], 'body' => $template['body']],
            );
        }
    }
}
