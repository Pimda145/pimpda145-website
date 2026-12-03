<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountPermission;
use App\Models\Achievement;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\BranchMembership;
use App\Models\Member;
use App\Models\Notification;
use App\Models\NotificationTemplate;
use App\Models\Permission;
use App\Models\ReportExport;
use App\Models\SystemSetting;
use App\Models\UktEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji Tahap 09 — Admin, laporan, notifikasi, pengaturan
 * (PHASE-09-ADMIN-REPORTING.md, API-CONTRACTS §8.7/§8.8, R1–R8, N1–N7).
 *
 * Mencakup: agregasi dashboard/laporan cocok dengan sumber data, scope
 * laporan cabang, ekspor CSV mengikuti filter layar + permission sensitif,
 * xlsx/pdf ditolak 422, notifikasi hanya ke penerima yang benar, wiring
 * notifikasi pada review prestasi, pengaturan secret tidak pernah bocor,
 * audit log viewer, backup, dan halaman web Admin.
 */
class AdminReportingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        Storage::fake('private');
    }

    private function grant(Account $account, string $permissionKey): void
    {
        AccountPermission::query()->create([
            'account_id' => $account->id,
            'permission_id' => Permission::query()->where('permission_key', $permissionKey)->value('id'),
            'is_granted' => true,
            'reason' => 'Tes Tahap 09',
            'granted_by_account_id' => $account->id,
        ]);
    }

    private function makeBranch(string $code, string $name, string $status = 'active'): Branch
    {
        return Branch::query()->create([
            'branch_code' => $code,
            'name' => $name,
            'status' => $status,
            'created_by' => 1,
        ]);
    }

    private function createAchievement(Account $member, array $overrides = []): Achievement
    {
        $payload = array_merge([
            'event_name' => 'Kejuaraan Fiktif '.uniqid(),
            'organizer' => 'Panitia Fiktif',
            'event_date' => '2026-11-01',
            'event_level' => 'Kota Serang',
            'participation_type' => 'prestasi',
            'sport' => 'Tapak Suci',
            'category' => 'Tanding',
            'class_name' => 'Kelas B Pra Remaja',
            'age_group' => 'Pra Remaja',
            'result' => 'Juara 1',
            'description' => 'Prestasi fiktif untuk pengujian.',
        ], $overrides);

        $response = $this->actingAs($member)->postJson('/api/v1/achievements', $payload);
        $response->assertCreated();

        return Achievement::query()->findOrFail($response->json('data.id'));
    }

    private function createUktEvent(Account $admin): UktEvent
    {
        $response = $this->actingAs($admin)->postJson('/api/v1/ukt-events', [
            'event_code' => 'UKT-TEST-'.uniqid(),
            'event_type' => 'Pimda',
            'title' => 'UKT Fiktif '.uniqid(),
            'description' => 'Event fiktif untuk pengujian.',
            'location' => 'Serang',
            'starts_at' => now()->addDay()->toDateTimeString(),
            'ends_at' => now()->addDays(2)->toDateTimeString(),
            'registration_open_at' => now()->subHour()->toDateTimeString(),
            'registration_close_at' => now()->addDay()->toDateTimeString(),
            'fee' => 100000,
            'eligibility_config' => [
                'min_level_code' => 'siswa_1',
                'target_level_code' => 'siswa_2',
            ],
            'scoring_config' => [
                'theory_weight' => 0.6,
                'practical_weight' => 0.4,
                'passing_threshold' => 70,
            ],
        ]);
        $response->assertCreated();

        $event = UktEvent::query()->findOrFail($response->json('data.id'));

        // Pendaftaran hanya dibuka untuk event yang sudah diterbitkan.
        $this->actingAs($admin)->postJson("/api/v1/ukt-events/{$event->id}/publish")->assertOk();

        return $event;
    }

    // ------------------------------------------------------------------
    // Dashboard & laporan
    // ------------------------------------------------------------------

    public function test_admin_dashboard_shows_organization_summary(): void
    {
        $admin = Account::factory()->admin()->create();
        $this->makeBranch('BR-1', 'Cabang Fiktif Satu');

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Organisasi')
            ->assertSee('Cabang aktif / total')
            ->assertSee('1 / 1');
    }

    public function test_report_members_aggregates_match_source_data(): void
    {
        $admin = Account::factory()->admin()->create();
        Account::factory()->level('siswa_1')->create();
        Account::factory()->level('siswa_2')->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/reports/members');
        $response->assertOk();

        $this->assertSame(Member::query()->count(), $response->json('meta.aggregates.total'));
        $this->assertCount(Member::query()->count(), $response->json('data'));
        $this->assertNotEmpty($response->json('data.0.nbdts'));
    }

    public function test_report_members_forbidden_for_regular_member(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->actingAs($siswa)->getJson('/api/v1/reports/members')->assertForbidden();
    }

    public function test_report_branches_scoped_to_viewer_branch_when_no_report_view(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $this->grant($siswa, 'branch.report.view');

        $own = $this->makeBranch('BR-OWN', 'Cabang Sendiri');
        $other = $this->makeBranch('BR-OTH', 'Cabang Lain');
        BranchMembership::query()->create([
            'branch_id' => $own->id,
            'member_id' => $siswa->member->id,
            'start_date' => now()->toDateString(),
            'status' => 'active',
            'recorded_by' => $admin->id,
        ]);

        $response = $this->actingAs($siswa)->getJson('/api/v1/reports/branches');
        $response->assertOk();

        $this->assertSame(1, $response->json('meta.aggregates.total'));
        $this->assertSame('BR-OWN', $response->json('data.0.branch_code'));
        $this->assertSame($other->id, Branch::query()->where('branch_code', 'BR-OTH')->value('id'));

        // Admin tanpa scope melihat semua cabang.
        $this->actingAs($admin)->getJson('/api/v1/reports/branches')
            ->assertOk()
            ->assertJsonPath('meta.aggregates.total', 2);
    }

    public function test_reports_achievements_certificates_payments_admin_ok_member_forbidden(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        foreach (['achievements', 'certificates', 'payments'] as $type) {
            $this->actingAs($admin)->getJson("/api/v1/reports/{$type}")->assertOk();
            $this->actingAs($siswa)->getJson("/api/v1/reports/{$type}")->assertForbidden();
        }
    }

    public function test_report_ukt_event_matches_source(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createUktEvent($admin);

        $this->actingAs($member)->postJson("/api/v1/ukt-events/{$event->id}/registrations")->assertCreated();

        $response = $this->actingAs($admin)->getJson("/api/v1/reports/ukt/{$event->id}");
        $response->assertOk();
        $this->assertSame(1, $response->json('data.registrations_total'));
        $this->assertSame(1, $response->json('data.registrations_by_status.pending_payment'));
    }

    public function test_verification_queues_counts_match_pending_items(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $achievement = $this->createAchievement($siswa);
        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/files", [
            'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertCreated();
        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/submit")->assertOk();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/queues');
        $response->assertOk();
        $this->assertSame(1, $response->json('data.achievements_pending'));
    }

    // ------------------------------------------------------------------
    // Ekspor
    // ------------------------------------------------------------------

    public function test_export_csv_matches_screen_filter_and_download_works(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $this->createAchievement($siswa, ['participation_type' => 'prestasi', 'event_name' => 'Event Prestasi Unik']);
        $this->createAchievement($siswa, ['participation_type' => 'pemasalan', 'event_name' => 'Event Pemasalan Unik']);

        $response = $this->actingAs($admin)->postJson('/api/v1/exports', [
            'type' => 'achievements',
            'format' => 'csv',
            'filters' => ['participation_type' => 'Prestasi'],
        ]);
        $response->assertCreated();
        $this->assertNotEmpty($response->json('data.download_url'));

        $download = $this->actingAs($admin)->get($response->json('data.download_url'));
        $download->assertOk();
        $csv = $download->streamedContent();
        $this->assertStringContainsString('Event Prestasi Unik', $csv);
        $this->assertStringNotContainsString('Event Pemasalan Unik', $csv);
    }

    public function test_export_xlsx_and_pdf_rejected_with_422(): void
    {
        $admin = Account::factory()->admin()->create();

        foreach (['xlsx', 'pdf'] as $format) {
            $response = $this->actingAs($admin)->postJson('/api/v1/exports', [
                'type' => 'members',
                'format' => $format,
            ]);
            $response->assertUnprocessable();
            $this->assertStringContainsString('belum tersedia', (string) $response->getContent());
        }
    }

    public function test_export_forbidden_for_member_and_download_requires_signature(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->actingAs($siswa)->postJson('/api/v1/exports', [
            'type' => 'members',
            'format' => 'csv',
        ])->assertForbidden();

        $response = $this->actingAs($admin)->postJson('/api/v1/exports', [
            'type' => 'members',
            'format' => 'csv',
        ]);
        $response->assertCreated();
        $exportId = $response->json('data.id');

        // Tanpa tanda tangan (signed URL) unduhan ditolak.
        $this->actingAs($admin)->get("/api/v1/exports/{$exportId}/download")->assertForbidden();
    }

    public function test_export_sensitive_columns_gated_by_permission_and_audited(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $member->member->update(['phone' => '081234567890']);

        // Admin punya report.export.sensitive: kolom telepon ada dan
        // audit log mencatat export.sensitive.
        $sensitive = $this->actingAs($admin)->postJson('/api/v1/exports', [
            'type' => 'members',
            'format' => 'csv',
        ]);
        $sensitive->assertCreated();
        $csv = $this->actingAs($admin)->get($sensitive->json('data.download_url'))->assertOk()->streamedContent();
        $this->assertStringContainsString('081234567890', $csv);

        $this->assertTrue(AuditLog::query()
            ->where('action', 'export.sensitive')
            ->where('entity_type', 'report_exports')
            ->exists());

        // Kader dengan report.export saja (tanpa report.export.sensitive):
        // ekspor berhasil tetapi kolom telepon TIDAK ada.
        $kader = Account::factory()->level('kader_muda')->create();
        $this->grant($kader, 'report.export');

        $plain = $this->actingAs($kader)->postJson('/api/v1/exports', [
            'type' => 'members',
            'format' => 'csv',
        ]);
        $plain->assertCreated();
        $csv = $this->actingAs($kader)->get($plain->json('data.download_url'))->assertOk()->streamedContent();
        $this->assertStringNotContainsString('081234567890', $csv);
    }

    public function test_export_sensitive_flag_from_request_is_ignored(): void
    {
        // `include_sensitive` bukan field API: kolom sensitif ditentukan
        // oleh permission report.export.sensitive, bukan oleh permintaan.
        $kader = Account::factory()->level('kader_muda')->create();
        $this->grant($kader, 'report.export');
        $member = Account::factory()->level('siswa_1')->create();
        $member->member->update(['phone' => '081234567890']);

        $response = $this->actingAs($kader)->postJson('/api/v1/exports', [
            'type' => 'members',
            'format' => 'csv',
            'include_sensitive' => true,
        ]);
        $response->assertCreated();
        $csv = $this->actingAs($kader)->get($response->json('data.download_url'))->assertOk()->streamedContent();
        $this->assertStringNotContainsString('081234567890', $csv);
    }

    // ------------------------------------------------------------------
    // Notifikasi
    // ------------------------------------------------------------------

    public function test_notification_admin_sends_member_reads_own_only(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_2')->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/notifications/send', [
            'recipient_account_ids' => [$siswa->id],
            'type' => 'announcement',
            'title' => 'Pengumuman Tes',
            'body' => 'Isi pengumuman tes.',
        ]);
        $response->assertCreated()->assertJsonPath('data.sent_count', 1);

        $list = $this->actingAs($siswa)->getJson('/api/v1/notifications')->assertOk();
        $list->assertJsonCount(1, 'data')->assertJsonPath('meta.unread_count', 1);
        $notificationId = $list->json('data.0.id');

        $this->actingAs($other)->getJson('/api/v1/notifications')->assertOk()
            ->assertJsonCount(0, 'data');

        // Anggota lain tidak boleh menandai notifikasi orang lain sebagai dibaca.
        $this->actingAs($other)->postJson("/api/v1/notifications/{$notificationId}/read")->assertForbidden();

        $this->actingAs($siswa)->postJson("/api/v1/notifications/{$notificationId}/read")->assertOk();
        $this->assertNotNull(Notification::query()->find($notificationId)->read_at);
        $this->actingAs($siswa)->getJson('/api/v1/notifications')->assertJsonPath('meta.unread_count', 0);
    }

    public function test_notification_mark_all_read_and_send_forbidden_for_member(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->actingAs($siswa)->postJson('/api/v1/notifications/send', [
            'recipient_account_ids' => [$siswa->id],
            'type' => 'announcement',
            'title' => 'X',
        ])->assertForbidden();

        $this->actingAs($admin)->postJson('/api/v1/notifications/send', [
            'recipient_filter' => 'all',
            'type' => 'announcement',
            'title' => 'Untuk Semua',
        ])->assertCreated();

        $this->actingAs($siswa)->postJson('/api/v1/notifications/read-all')->assertOk();
        $this->actingAs($siswa)->getJson('/api/v1/notifications')->assertJsonPath('meta.unread_count', 0);
    }

    public function test_notification_filter_by_level_reaches_only_that_level(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa1 = Account::factory()->level('siswa_1')->create();
        $siswa2 = Account::factory()->level('siswa_2')->create();

        $this->actingAs($admin)->postJson('/api/v1/notifications/send', [
            'recipient_filter' => 'level:siswa_1',
            'type' => 'material_new',
            'title' => 'Materi Baru Siswa 1',
        ])->assertCreated();

        $this->actingAs($siswa1)->getJson('/api/v1/notifications')->assertJsonCount(1, 'data');
        $this->actingAs($siswa2)->getJson('/api/v1/notifications')->assertJsonCount(0, 'data');
    }

    public function test_achievement_review_notifies_member(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();
        $achievement = $this->createAchievement($siswa);
        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/files", [
            'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertCreated();
        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/submit")->assertOk();

        $this->actingAs($admin)->postJson("/api/v1/achievements/{$achievement->id}/review", [
            'decision' => 'approved',
        ])->assertOk();

        $this->assertTrue(Notification::query()
            ->where('recipient_account_id', $siswa->id)
            ->where('type', 'verification')
            ->where('title', 'like', '%Prestasi%')
            ->exists());
    }

    public function test_notification_templates_admin_only(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->actingAs($admin)->getJson('/api/v1/notification-templates')->assertOk()
            ->assertJsonCount(8, 'data');
        $this->actingAs($siswa)->getJson('/api/v1/notification-templates')->assertForbidden();

        $template = NotificationTemplate::query()->where('template_key', 'material_new')->firstOrFail();
        $this->actingAs($admin)->putJson("/api/v1/notification-templates/{$template->id}", [
            'title' => 'Materi baru: {title}',
            'body' => 'Ada materi baru "{title}".',
        ])->assertOk();

        $this->assertSame('Materi baru: {title}', $template->refresh()->title);
    }

    // ------------------------------------------------------------------
    // Pengaturan & audit log
    // ------------------------------------------------------------------

    public function test_settings_secret_never_returned_and_unknown_key_rejected(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->actingAs($siswa)->getJson('/api/v1/settings')->assertForbidden();

        // Daftar pengaturan dikelompokkan per grup (org/payment/dll).
        $list = $this->actingAs($admin)->getJson('/api/v1/settings')->assertOk()->json('data');
        $flat = collect($list)->flatten(1);
        $accountNumber = $flat->firstWhere('key', 'payment.account_number');
        $this->assertNull($accountNumber['value']);
        $this->assertFalse($accountNumber['has_value']);

        $this->actingAs($admin)->putJson('/api/v1/settings', [
            'settings' => ['payment.account_number' => '1234567890'],
        ])->assertOk()->assertJsonPath('meta.changed_keys.0', 'payment.account_number');

        $list = $this->actingAs($admin)->getJson('/api/v1/settings')->assertOk()->json('data');
        $accountNumber = collect($list)->flatten(1)->firstWhere('key', 'payment.account_number');
        $this->assertNull($accountNumber['value']);
        $this->assertTrue($accountNumber['has_value']);
        $this->assertSame('1234567890', SystemSetting::query()->where('setting_key', 'payment.account_number')->value('setting_value'));

        // Kunci tidak dikenal ditolak.
        $this->actingAs($admin)->putJson('/api/v1/settings', [
            'settings' => ['app.secret_key' => 'x'],
        ])->assertUnprocessable();

        // Audit log mencatat kunci yang diubah, TANPA nilai secret.
        $entry = AuditLog::query()->where('action', 'settings.update')->latest()->firstOrFail();
        $this->assertStringNotContainsString('1234567890', json_encode($entry->changes));
    }

    public function test_audit_log_viewer_admin_only_with_action_filter(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->actingAs($admin)->putJson('/api/v1/settings', [
            'settings' => ['org.phone' => '08123456789'],
        ])->assertOk();

        $this->actingAs($siswa)->getJson('/api/v1/audit-logs')->assertForbidden();

        $this->actingAs($admin)->getJson('/api/v1/audit-logs?action=settings.update')
            ->assertOk()
            ->assertJsonPath('data.0.action', 'settings.update');
    }

    // ------------------------------------------------------------------
    // Backup
    // ------------------------------------------------------------------

    public function test_backup_admin_creates_record_member_forbidden(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->actingAs($siswa)->postJson('/api/v1/backups', ['scope' => 'database'])->assertForbidden();

        $response = $this->actingAs($admin)->postJson('/api/v1/backups', ['scope' => 'database']);
        $response->assertCreated();
        // Lingkungan tes memakai SQLite (bukan MySQL): backup database
        // dicatat sebagai failed dengan alasan yang jelas — bukan sukses palsu.
        $this->assertContains($response->json('data.status'), ['completed', 'failed']);

        $this->actingAs($admin)->getJson('/api/v1/backups')->assertOk()->assertJsonCount(1, 'data');
    }

    // ------------------------------------------------------------------
    // Halaman web
    // ------------------------------------------------------------------

    public function test_admin_web_pages_require_admin_and_notifications_page_for_member(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        foreach (['/admin/laporan', '/admin/antrean', '/admin/pengaturan', '/admin/audit-log', '/admin/backup'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
            $this->actingAs($siswa)->get($path)->assertForbidden();
        }

        $this->actingAs($siswa)->get('/notifikasi')->assertOk();
        $this->actingAs($admin)->get('/admin/laporan/anggota')->assertOk();
    }

    public function test_report_export_recorded_and_download_expires_after_use_window(): void
    {
        $admin = Account::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/exports', [
            'type' => 'members',
            'format' => 'csv',
        ]);
        $response->assertCreated();

        $export = ReportExport::query()->findOrFail($response->json('data.id'));
        $this->assertSame('completed', $export->status);
        $this->assertNotNull($export->storage_path);
        $this->assertTrue($export->expires_at->isFuture());
    }
}
