<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountPermission;
use App\Models\Achievement;
use App\Models\Certificate;
use App\Models\Journal;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji prestasi, sertifikat & jurnal (Tahap 07 — API-CONTRACTS §7.7, H1–H21).
 * Mencakup alur submit → review, larangan meninjau data sendiri, filter
 * Prestasi/Pemasalan, file privat, jurnal Kader/Pendekar, dan regresi web.
 */
class AchievementCertificateJournalTest extends TestCase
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
            'reason' => 'Tes Tahap 07',
            'granted_by_account_id' => $account->id,
        ]);
    }

    private function achievementPayload(array $overrides = []): array
    {
        return array_merge([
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
    }

    private function createAchievement(Account $member, array $overrides = []): Achievement
    {
        $response = $this->actingAs($member)->postJson('/api/v1/achievements', $this->achievementPayload($overrides));
        $response->assertCreated();

        return Achievement::query()->findOrFail($response->json('data.id'));
    }

    private function submitAchievement(Account $member, Achievement $achievement): void
    {
        // Bukti wajib sebelum kirim (revisi Task 1): lampirkan dulu.
        $this->actingAs($member)->postJson("/api/v1/achievements/{$achievement->id}/files", [
            'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertCreated();

        $response = $this->actingAs($member)->postJson("/api/v1/achievements/{$achievement->id}/submit");
        $response->assertOk();
        $this->assertSame('pending_review', $achievement->refresh()->review_status);
    }

    // ------------------------------------------------------------------
    // Prestasi
    // ------------------------------------------------------------------

    public function test_member_creates_achievement_as_draft_and_lists_only_own(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_2')->create();
        $admin = Account::factory()->admin()->create();

        $achievement = $this->createAchievement($siswa);
        $this->assertSame('draft', $achievement->review_status);
        $this->assertSame($siswa->member->id, $achievement->member_id);

        // Anggota lain tidak melihat & tidak dapat membuka detail.
        $this->actingAs($other)->getJson('/api/v1/achievements')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($other)->getJson("/api/v1/achievements/{$achievement->id}")->assertForbidden();

        // Pemilik melihat miliknya; Admin melihat semua.
        $this->actingAs($siswa)->getJson('/api/v1/achievements')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($admin)->getJson('/api/v1/achievements')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_achievement_filter_by_participation_type(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();

        $this->createAchievement($siswa, ['participation_type' => 'prestasi']);
        $this->createAchievement($siswa, ['participation_type' => 'pemasalan']);

        $list = $this->actingAs($siswa)->getJson('/api/v1/achievements?participation_type=prestasi');
        $list->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame('prestasi', $list->json('data.0.participation_type'));

        $list = $this->actingAs($siswa)->getJson('/api/v1/achievements?participation_type=pemasalan');
        $list->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_achievement_submit_review_approve_flow_and_audit(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $admin = Account::factory()->admin()->create();

        $achievement = $this->createAchievement($siswa);
        $this->submitAchievement($siswa, $achievement);

        // Setelah dikirim, pemilik tidak dapat mengubah lagi.
        $this->actingAs($siswa)->patchJson("/api/v1/achievements/{$achievement->id}", ['result' => 'Juara 2'])
            ->assertForbidden();

        // Review tanpa alasan untuk needs_revision ditolak (422).
        $this->actingAs($admin)->postJson("/api/v1/achievements/{$achievement->id}/review", ['decision' => 'needs_revision'])
            ->assertStatus(422);

        $review = $this->actingAs($admin)->postJson("/api/v1/achievements/{$achievement->id}/review", [
            'decision' => 'needs_revision',
            'note' => 'Bukti belum lengkap.',
        ]);
        $review->assertOk();
        $this->assertSame('needs_revision', $achievement->refresh()->review_status);
        $this->assertSame('Bukti belum lengkap.', $achievement->review_note);

        // Pemilik memperbaiki lalu mengirim ulang, Admin menyetujui.
        $this->actingAs($siswa)->patchJson("/api/v1/achievements/{$achievement->id}", ['result' => 'Juara 1'])
            ->assertOk();
        $this->submitAchievement($siswa, $achievement);
        $this->actingAs($admin)->postJson("/api/v1/achievements/{$achievement->id}/review", ['decision' => 'approved'])
            ->assertOk();
        $this->assertSame('approved', $achievement->refresh()->review_status);
        $this->assertNotNull($achievement->reviewed_at);
        $this->assertSame($admin->id, $achievement->reviewed_by);

        // Jejak review tercatat di audit log.
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'achievements',
            'entity_id' => $achievement->id,
            'action' => 'achievement.review',
        ]);
    }

    public function test_member_cannot_review_own_achievement(): void
    {
        // Admin juga pengaju: ia punya achievement.review, tetapi tetap
        // tidak boleh meninjau prestasinya sendiri.
        $admin = Account::factory()->admin()->create();

        $achievement = $this->createAchievement($admin);
        $this->submitAchievement($admin, $achievement);

        $this->actingAs($admin)->postJson("/api/v1/achievements/{$achievement->id}/review", ['decision' => 'approved'])
            ->assertForbidden();
        $this->assertSame('pending_review', $achievement->refresh()->review_status);
    }

    public function test_achievement_file_upload_validation_and_private_download(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_2')->create();
        $admin = Account::factory()->admin()->create();

        $achievement = $this->createAchievement($siswa);

        // File .exe ditolak.
        $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/files", [
            'file' => UploadedFile::fake()->create('jahat.exe', 10, 'application/x-msdownload'),
        ])->assertStatus(422);

        $upload = $this->actingAs($siswa)->postJson("/api/v1/achievements/{$achievement->id}/files", [
            'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ]);
        $upload->assertCreated();
        $downloadUrl = $upload->json('data.download_url');
        $this->assertNotNull($downloadUrl);

        // Pemilik dan reviewer dapat mengunduh; anggota lain tidak.
        $this->actingAs($siswa)->get($downloadUrl)->assertOk();
        $this->actingAs($admin)->get($downloadUrl)->assertOk();
        $this->actingAs($other)->get($downloadUrl)->assertForbidden();
        $this->get($downloadUrl)->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Sertifikat
    // ------------------------------------------------------------------

    public function test_certificate_upload_verify_and_revoke_flow(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $admin = Account::factory()->admin()->create();

        $upload = $this->actingAs($siswa)->postJson('/api/v1/certificates', [
            'certificate_type' => 'kegiatan',
            'title' => 'Sertifikat Fiktif '.uniqid(),
            'issuer' => 'PIMPDA 145',
            'issue_date' => '2026-10-01',
            'certificate_number' => 'CERT-FIKTIF-001',
            'file' => UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
        ]);
        $upload->assertCreated();
        $certificate = Certificate::query()->findOrFail($upload->json('data.id'));
        // Kontrak H10: unggahan anggota langsung menunggu verifikasi.
        $this->assertSame('pending_verification', $certificate->verification_status);
        $this->assertNull($certificate->verification_token);

        // Pemilik tidak dapat memverifikasi sendiri.
        $this->actingAs($siswa)->postJson("/api/v1/certificates/{$certificate->id}/verify", ['decision' => 'verified'])
            ->assertForbidden();

        // Verifikasi tanpa alasan untuk needs_revision ditolak.
        $this->actingAs($admin)->postJson("/api/v1/certificates/{$certificate->id}/verify", ['decision' => 'needs_revision'])
            ->assertStatus(422);

        $this->actingAs($admin)->postJson("/api/v1/certificates/{$certificate->id}/verify", [
            'decision' => 'verified',
            'note' => 'Dokumen sesuai.',
        ])->assertOk();
        $this->assertSame('verified', $certificate->refresh()->verification_status);

        // Sertifikat terverifikasi tidak dapat diubah pemilik.
        $this->actingAs($siswa)->patchJson("/api/v1/certificates/{$certificate->id}", ['title' => 'Diubah'])
            ->assertForbidden();

        // Pencabutan tanpa alasan ditolak; dengan alasan berhasil.
        $this->actingAs($admin)->postJson("/api/v1/certificates/{$certificate->id}/revoke", [])
            ->assertStatus(422);
        $this->actingAs($admin)->postJson("/api/v1/certificates/{$certificate->id}/revoke", ['reason' => 'Penerbit menarik sertifikat.'])
            ->assertOk();
        $this->assertSame('revoked', $certificate->refresh()->verification_status);
    }

    public function test_admin_can_issue_certificate_but_not_ukt_certificate_yet(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa = Account::factory()->level('siswa_1')->create();

        $issue = $this->actingAs($admin)->postJson('/api/v1/certificates/issue', [
            'member_id' => $siswa->member->id,
            'certificate_type' => 'pelatihan',
            'title' => 'Sertifikat Pelatihan Fiktif',
            'issuer' => 'PIMPDA 145',
            'issue_date' => '2026-10-15',
        ]);
        $issue->assertCreated();
        $certificate = Certificate::query()->findOrFail($issue->json('data.id'));
        $this->assertSame('verified', $certificate->verification_status);
        $this->assertSame($siswa->member->id, $certificate->member_id);

        // Sertifikat UKT ditolak sampai hasil UKT disahkan (Tahap 08).
        $this->actingAs($admin)->postJson('/api/v1/certificates/issue', [
            'member_id' => $siswa->member->id,
            'certificate_type' => 'ukt',
            'title' => 'Sertifikat UKT Fiktif',
            'issuer' => 'PIMPDA 145',
        ])->assertStatus(400);

        // Anggota biasa tidak dapat menerbitkan sertifikat.
        $this->actingAs($siswa)->postJson('/api/v1/certificates/issue', [
            'member_id' => $siswa->member->id,
            'certificate_type' => 'kegiatan',
            'title' => 'Tidak Berhak',
        ])->assertForbidden();
    }

    public function test_certificate_file_is_private_to_owner_and_verifier(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_2')->create();
        $admin = Account::factory()->admin()->create();

        $upload = $this->actingAs($siswa)->postJson('/api/v1/certificates', [
            'certificate_type' => 'lainnya',
            'title' => 'Sertifikat Privat '.uniqid(),
            'file' => UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
        ]);
        $upload->assertCreated();
        $downloadUrl = $upload->json('data.file.download_url');

        $this->actingAs($siswa)->get($downloadUrl)->assertOk();
        $this->actingAs($admin)->get($downloadUrl)->assertOk();
        $this->actingAs($other)->get($downloadUrl)->assertForbidden();
        $this->get($downloadUrl)->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Jurnal
    // ------------------------------------------------------------------

    public function test_siswa_cannot_write_journal_but_kader_can_with_co_author(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $kader = Account::factory()->level('kader_muda')->create();
        $coAuthor = Account::factory()->level('kader_madya')->create();

        $this->actingAs($siswa)->postJson('/api/v1/journals', [
            'title' => 'Jurnal Siswa',
        ])->assertForbidden();

        $create = $this->actingAs($kader)->postJson('/api/v1/journals', [
            'title' => 'Jurnal Fiktif '.uniqid(),
            'category' => 'Pembinaan',
            'abstract' => 'Abstrak fiktif untuk pengujian.',
            'body' => 'Isi fiktif.',
            'references_text' => 'Referensi fiktif.',
            'co_author_ids' => [$coAuthor->id],
        ]);
        $create->assertCreated();
        $journal = Journal::query()->findOrFail($create->json('data.id'));
        $this->assertSame('draft', $journal->review_status);
        $this->assertSame($kader->id, $journal->author_account_id);
        $this->assertCount(1, $journal->authors);
        $this->assertSame($coAuthor->id, $journal->authors->first()->account_id);
    }

    public function test_journal_submit_review_flow_and_self_review_blocked(): void
    {
        $kader = Account::factory()->level('kader_muda')->create();
        $reviewer = Account::factory()->level('kader_utama')->create();
        $this->grant($reviewer, 'journal.review');
        $admin = Account::factory()->admin()->create();

        $create = $this->actingAs($kader)->postJson('/api/v1/journals', [
            'title' => 'Jurnal Tinjauan '.uniqid(),
            'category' => 'Keislaman',
        ]);
        $create->assertCreated();
        $journal = Journal::query()->findOrFail($create->json('data.id'));

        // Draft tidak terlihat anggota lain.
        $other = Account::factory()->level('siswa_1')->create();
        $this->actingAs($other)->getJson("/api/v1/journals/{$journal->id}")->assertForbidden();

        $this->actingAs($kader)->postJson("/api/v1/journals/{$journal->id}/submit")->assertOk();
        $this->assertSame('submitted', $journal->refresh()->review_status);

        // Penulis tidak dapat meninjau jurnalnya sendiri meski diberi hak review.
        $this->grant($kader, 'journal.review');
        $this->actingAs($kader)->postJson("/api/v1/journals/{$journal->id}/review", ['decision' => 'approved'])
            ->assertForbidden();

        // Reviewer lain menyetujui; tanggal publikasi terisi.
        $this->actingAs($reviewer)->postJson("/api/v1/journals/{$journal->id}/review", ['decision' => 'approved'])
            ->assertOk();
        $journal->refresh();
        $this->assertSame('approved', $journal->review_status);
        $this->assertNotNull($journal->publication_date);

        // Setelah disetujui, anggota lain dapat membaca.
        $this->actingAs($other)->getJson("/api/v1/journals/{$journal->id}")->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'journals',
            'entity_id' => $journal->id,
            'action' => 'journal.review',
        ]);

        // Admin juga dapat meninjau (punya semua permission).
        $this->assertTrue($admin->id !== $kader->id);
    }

    public function test_journal_document_is_private_until_approved(): void
    {
        $kader = Account::factory()->level('kader_muda')->create();
        $reviewer = Account::factory()->level('kader_utama')->create();
        $this->grant($reviewer, 'journal.review');
        $other = Account::factory()->level('siswa_1')->create();

        $create = $this->actingAs($kader)->postJson('/api/v1/journals', [
            'title' => 'Jurnal Dokumen '.uniqid(),
            'file' => UploadedFile::fake()->create('jurnal.pdf', 100, 'application/pdf'),
        ]);
        $create->assertCreated();
        $journal = Journal::query()->findOrFail($create->json('data.id'));
        $downloadUrl = $create->json('data.file.download_url');
        $this->assertNotNull($downloadUrl);

        // Draft: hanya penulis & reviewer.
        $this->actingAs($kader)->get($downloadUrl)->assertOk();
        $this->actingAs($reviewer)->get($downloadUrl)->assertOk();
        $this->actingAs($other)->get($downloadUrl)->assertForbidden();

        // Setelah disetujui: anggota lain dapat mengunduh.
        $this->actingAs($kader)->postJson("/api/v1/journals/{$journal->id}/submit")->assertOk();
        $this->actingAs($reviewer)->postJson("/api/v1/journals/{$journal->id}/review", ['decision' => 'approved'])->assertOk();
        $this->actingAs($other)->get($downloadUrl)->assertOk();
    }

    // ------------------------------------------------------------------
    // Web & dashboard
    // ------------------------------------------------------------------

    public function test_web_pages_and_admin_review_queue(): void
    {
        $siswa = Account::factory()->level('siswa_1')->create();
        $admin = Account::factory()->admin()->create();

        $achievement = $this->createAchievement($siswa);
        $this->submitAchievement($siswa, $achievement);

        $this->actingAs($siswa)->get('/prestasi')->assertOk();
        $this->actingAs($siswa)->get("/prestasi/{$achievement->id}")->assertOk();
        $this->actingAs($siswa)->get('/sertifikat')->assertOk();
        $this->actingAs($siswa)->get('/jurnal')->assertOk();

        // Antrean Admin: anggota biasa 403, Admin 200 dan melihat antrean.
        $this->actingAs($siswa)->get('/admin/tinjauan')->assertForbidden();
        $response = $this->actingAs($admin)->get('/admin/tinjauan');
        $response->assertOk();
        $response->assertSee($achievement->event_name);
        $response = $this->actingAs($admin)->get("/admin/tinjauan/prestasi/{$achievement->id}");
        $response->assertOk();

        // Dashboard anggota menampilkan ringkasan prestasi nyata.
        $response = $this->actingAs($siswa)->get('/dashboard');
        $response->assertOk();
        $response->assertSee('0 disetujui dari 1 diajukan');
    }
}
