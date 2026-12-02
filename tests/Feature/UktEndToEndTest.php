<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountPermission;
use App\Models\Certificate;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\PracticalAssessment;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\RankHistory;
use App\Models\UktEvent;
use App\Models\UktEventAssignment;
use App\Models\UktRegistration;
use App\Models\UktResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji UKT end-to-end (Tahap 08 — API-CONTRACTS §8.1–§8.6, U1–U41, R5).
 * Mencakup event, pendaftaran (eligibility/waktu/ganda/kuota), pembayaran
 * manual vs verifikasi, bank soal, ujian teori (timing/autosave/submit
 * idempotent/esai), praktik, review/approve (N-003 + transaksi atomik
 * perubahan tingkatan), koreksi pasca-pengesahan, laporan, dan web.
 * Uji race kuota konkuren ada di UktQuotaConcurrencyTest (grup mysql).
 */
class UktEndToEndTest extends TestCase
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
            'reason' => 'Tes Tahap 08',
            'granted_by_account_id' => $account->id,
        ]);
    }

    private function assign(UktEvent $event, Account $account, string $role, Account $by): void
    {
        UktEventAssignment::query()->create([
            'ukt_event_id' => $event->id,
            'account_id' => $account->id,
            'role' => $role,
            'assigned_by' => $by->id,
            'assigned_at' => now(),
        ]);
    }

    private function eventPayload(array $overrides = []): array
    {
        return array_merge([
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
        ], $overrides);
    }

    private function createEvent(Account $admin, array $overrides = []): UktEvent
    {
        $response = $this->actingAs($admin)->postJson('/api/v1/ukt-events', $this->eventPayload($overrides));
        $response->assertCreated();

        return UktEvent::query()->findOrFail($response->json('data.id'));
    }

    private function publishEvent(Account $admin, UktEvent $event): void
    {
        $this->actingAs($admin)->postJson("/api/v1/ukt-events/{$event->id}/publish")->assertOk();
    }

    private function registerMember(Account $member, UktEvent $event): UktRegistration
    {
        $response = $this->actingAs($member)->postJson("/api/v1/ukt-events/{$event->id}/registrations");
        $response->assertCreated();

        return UktRegistration::query()->findOrFail($response->json('data.id'));
    }

    private function confirmRegistration(Account $admin, Account $member, UktEvent $event, UktRegistration $registration): void
    {
        $this->grant($admin, 'payment.verify');

        $response = $this->actingAs($member)->postJson(
            "/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/payments",
            [
                'amount' => 100000,
                'method' => 'bank_transfer',
                'payer_name' => 'Penguji Fiktif',
                'transfer_date' => now()->toDateString(),
                'transfer_reference' => 'REF-'.uniqid(),
                'proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
            ],
            ['Idempotency-Key' => 'key-'.uniqid()],
        );
        $response->assertCreated();
        $paymentId = $response->json('data.id');

        $this->actingAs($admin)->postJson("/api/v1/payments/{$paymentId}/verify", [
            'verified_transaction_reference' => 'TRX-'.uniqid(),
        ])->assertOk();

        $this->assertSame('confirmed', $registration->refresh()->registration_status);
    }

    /** Bank soal: 2 pilihan tunggal (10 poin) + 1 esai (10 poin). */
    private function createBankWithQuestions(Account $admin): QuestionBank
    {
        $response = $this->actingAs($admin)->postJson('/api/v1/question-banks', [
            'name' => 'Bank Fiktif '.uniqid(),
            'category' => 'Keislaman',
        ]);
        $response->assertCreated();
        $bank = QuestionBank::query()->findOrFail($response->json('data.id'));

        foreach (['Soal pilihan A?', 'Soal pilihan B?'] as $text) {
            $this->actingAs($admin)->postJson("/api/v1/question-banks/{$bank->id}/questions", [
                'question_type' => 'single_choice',
                'question_text' => $text,
                'points' => 10,
                'options' => [
                    ['text' => 'Jawaban benar', 'is_correct' => true],
                    ['text' => 'Jawaban salah', 'is_correct' => false],
                ],
            ])->assertCreated();
        }

        $this->actingAs($admin)->postJson("/api/v1/question-banks/{$bank->id}/questions", [
            'question_type' => 'essay',
            'question_text' => 'Jelaskan secara singkat.',
            'points' => 10,
        ])->assertCreated();

        return $bank;
    }

    private function createSession(Account $admin, UktEvent $event, QuestionBank $bank): ExamSession
    {
        $response = $this->actingAs($admin)->postJson("/api/v1/ukt-events/{$event->id}/exam-sessions", [
            'question_bank_id' => $bank->id,
            'title' => 'Teori UKT Fiktif',
            'starts_at' => now()->subHour()->toDateTimeString(),
            'ends_at' => now()->addHours(2)->toDateTimeString(),
            'duration_minutes' => 60,
            'max_attempts' => 1,
        ]);
        $response->assertCreated();

        return ExamSession::query()->findOrFail($response->json('data.id'));
    }

    /** Alur lengkap sampai attempt teori diserahkan (objektif benar semua). */
    private function submittedAttempt(Account $admin, Account $member, UktEvent $event, ?QuestionBank $bank = null, ?ExamSession $session = null): ExamAttempt
    {
        $bank ??= $this->createBankWithQuestions($admin);
        $session ??= $this->createSession($admin, $event, $bank);

        $start = $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start");
        $start->assertOk();
        $attempt = ExamAttempt::query()->findOrFail($start->json('data.id'));

        // Kunci jawaban TIDAK PERNAH dikirim ke peserta.
        $this->assertArrayNotHasKey('correct_option_id', $start->json('data.questions.0'));

        $questions = $start->json('data.questions');
        $answers = [];

        foreach ($questions as $question) {
            if ($question['type'] === 'single_choice') {
                $correct = Question::query()->findOrFail($question['question_id'])
                    ->options()->where('is_correct', true)->first();
                $answers[] = ['question_id' => $question['question_id'], 'selected_option_id' => $correct->id];
            } else {
                $answers[] = ['question_id' => $question['question_id'], 'answer_text' => 'Jawaban esai fiktif.'];
            }
        }

        // Autosave bertahan: simpan lalu baca kembali.
        $this->actingAs($member)->patchJson("/api/v1/exam-attempts/{$attempt->id}/answers", ['answers' => $answers])->assertOk();
        $detail = $this->actingAs($member)->getJson("/api/v1/exam-attempts/{$attempt->id}");
        $detail->assertOk()->assertJsonCount(count($answers), 'data.answers');

        $submit = $this->actingAs($member)->postJson(
            "/api/v1/exam-attempts/{$attempt->id}/submit",
            [],
            ['Idempotency-Key' => 'submit-'.uniqid()],
        );
        $submit->assertOk();

        return $attempt->refresh();
    }

    // ------------------------------------------------------------------
    // Event (U1–U7)
    // ------------------------------------------------------------------

    public function test_admin_creates_draft_event_and_member_sees_only_published(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();

        $event = $this->createEvent($admin);
        $this->assertSame('draft', $event->event_status);
        $this->assertSame('100000.00', (string) $event->fee);

        // Anggota: daftar kosong + detail draft 403.
        $this->actingAs($member)->getJson('/api/v1/ukt-events')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($member)->getJson("/api/v1/ukt-events/{$event->id}")->assertForbidden();

        // Anggota tidak dapat membuat event.
        $this->actingAs($member)->postJson('/api/v1/ukt-events', $this->eventPayload())->assertForbidden();

        $this->publishEvent($admin, $event);
        $this->actingAs($member)->getJson('/api/v1/ukt-events')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($member)->getJson("/api/v1/ukt-events/{$event->id}")->assertOk();
    }

    public function test_publish_twice_fails_and_update_after_publish_requires_reason(): void
    {
        $admin = Account::factory()->admin()->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);

        $this->actingAs($admin)->postJson("/api/v1/ukt-events/{$event->id}/publish")->assertStatus(400);

        $this->actingAs($admin)->patchJson("/api/v1/ukt-events/{$event->id}", [
            'title' => 'Judul Baru',
        ])->assertStatus(400);

        $this->actingAs($admin)->patchJson("/api/v1/ukt-events/{$event->id}", [
            'title' => 'Judul Baru',
            'reason' => 'Koreksi judul oleh Admin.',
        ])->assertOk();
        $this->assertSame('Judul Baru', $event->refresh()->title);
    }

    public function test_event_code_duplicate_conflicts(): void
    {
        $admin = Account::factory()->admin()->create();
        $payload = $this->eventPayload(['event_code' => 'UKT-DUP-001']);
        $this->actingAs($admin)->postJson('/api/v1/ukt-events', $payload)->assertCreated();
        $this->actingAs($admin)->postJson('/api/v1/ukt-events', $payload)->assertStatus(422);
    }

    // ------------------------------------------------------------------
    // Pendaftaran (U8–U11)
    // ------------------------------------------------------------------

    public function test_registration_success_snapshot_and_duplicate_blocked(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);

        $registration = $this->registerMember($member, $event);
        $this->assertSame('pending_payment', $registration->registration_status);
        $this->assertSame('100000.00', (string) $registration->fee_snapshot);
        $this->assertNotNull($registration->participant_number);
        $this->assertSame('siswa_1', $registration->eligibility_snapshot['member_level_code']);

        // Pendaftaran ganda aktif → 409.
        $this->actingAs($member)->postJson("/api/v1/ukt-events/{$event->id}/registrations")->assertStatus(409);
    }

    public function test_registration_outside_window_rejected_and_ineligible_level_forbidden(): void
    {
        $admin = Account::factory()->admin()->create();
        $siswa1 = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin, [
            'registration_open_at' => now()->addHour()->toDateTimeString(),
            'registration_close_at' => now()->addDays(2)->toDateTimeString(),
            'eligibility_config' => ['min_level_code' => 'siswa_3'],
        ]);
        $this->publishEvent($admin, $event);

        // Di luar periode → 400.
        $this->actingAs($siswa1)->postJson("/api/v1/ukt-events/{$event->id}/registrations")->assertStatus(400);

        // Di dalam periode tetapi tingkatan belum memenuhi syarat → 403.
        $event->update([
            'registration_open_at' => now()->subHour(),
        ]);
        $this->actingAs($siswa1)->postJson("/api/v1/ukt-events/{$event->id}/registrations")->assertForbidden();
    }

    public function test_registration_quota_full_blocks_second_member(): void
    {
        $admin = Account::factory()->admin()->create();
        $first = Account::factory()->level('siswa_1')->create();
        $second = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin, ['quota' => 1]);
        $this->publishEvent($admin, $event);

        $this->registerMember($first, $event);
        $this->actingAs($second)->postJson("/api/v1/ukt-events/{$event->id}/registrations")->assertStatus(409);
    }

    public function test_cabang_event_requires_branch_affiliation(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('kader_muda')->create();

        $branch = \App\Models\Branch::query()->create([
            'branch_code' => 'CB-TEST-1',
            'name' => 'Cabang Fiktif',
            'branch_status' => 'active',
            'created_by' => $admin->id,
        ]);

        $event = $this->createEvent($admin, [
            'event_type' => 'Cabang',
            'branch_id' => $branch->id,
        ]);
        $this->publishEvent($admin, $event);

        // Tanpa afiliasi cabang → 403.
        $this->actingAs($member)->postJson("/api/v1/ukt-events/{$event->id}/registrations")->assertForbidden();

        \App\Models\BranchMembership::query()->create([
            'branch_id' => $branch->id,
            'member_id' => $member->member->id,
            'status' => 'active',
            'start_date' => now()->toDateString(),
        ]);

        $this->registerMember($member, $event);
    }

    public function test_registration_cancel_blocked_after_exam(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);
        $this->confirmRegistration($admin, $member, $event, $registration);
        $this->submittedAttempt($admin, $member, $event);

        $this->actingAs($member)->postJson(
            "/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/cancel",
            ['reason' => 'Batal fiktif.'],
        )->assertStatus(400);
    }

    // ------------------------------------------------------------------
    // Pembayaran (U12–U15)
    // ------------------------------------------------------------------

    public function test_payment_proof_is_not_verification_and_idempotency_key_required(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);

        $payload = [
            'amount' => 100000,
            'method' => 'bank_transfer',
            'payer_name' => 'Penguji Fiktif',
            'transfer_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        ];

        // Tanpa Idempotency-Key → 400.
        $this->actingAs($member)->postJson(
            "/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/payments",
            $payload,
        )->assertStatus(400);

        // Dengan key → 201, status menunggu verifikasi; pendaftaran
        // TETAP pending_payment (bukti bukan verifikasi).
        $response = $this->actingAs($member)->postJson(
            "/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/payments",
            $payload,
            ['Idempotency-Key' => 'pay-key-1'],
        );
        $response->assertCreated();
        $this->assertSame('pending_verification', $response->json('data.payment_status'));
        $this->assertSame('pending_payment', $registration->refresh()->registration_status);

        // Retry key yang sama → payment yang sama (tanpa duplikat).
        $retry = $this->actingAs($member)->postJson(
            "/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/payments",
            $payload,
            ['Idempotency-Key' => 'pay-key-1'],
        );
        $retry->assertCreated();
        $this->assertSame($response->json('data.id'), $retry->json('data.id'));
        $this->assertSame(1, Payment::query()->where('ukt_registration_id', $registration->id)->count());

        // Key berbeda selagi payment aktif → 409.
        $this->actingAs($member)->postJson(
            "/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/payments",
            $payload,
            ['Idempotency-Key' => 'pay-key-2'],
        )->assertStatus(409);
    }

    public function test_payment_verify_confirms_registration_and_self_verify_forbidden(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);

        $response = $this->actingAs($member)->postJson(
            "/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/payments",
            [
                'amount' => 100000,
                'method' => 'e_wallet',
                'payer_name' => 'Penguji Fiktif',
                'proof' => UploadedFile::fake()->create('bukti.png', 10, 'image/png'),
            ],
            ['Idempotency-Key' => 'pay-key-verify'],
        );
        $response->assertCreated();
        $paymentId = $response->json('data.id');

        // Pembayar tidak dapat memverifikasi sendiri (meski punya permission).
        $this->grant($member, 'payment.verify');
        $this->actingAs($member)->postJson("/api/v1/payments/{$paymentId}/verify")->assertForbidden();

        // Petugas memverifikasi → pendaftaran terkonfirmasi.
        $this->grant($admin, 'payment.verify');
        $this->actingAs($admin)->postJson("/api/v1/payments/{$paymentId}/verify", [
            'verified_transaction_reference' => 'TRX-123',
        ])->assertOk();
        $this->assertSame('verified', Payment::query()->findOrFail($paymentId)->payment_status);
        $this->assertSame('confirmed', $registration->refresh()->registration_status);

        // Sudah diputuskan → 400.
        $this->actingAs($admin)->postJson("/api/v1/payments/{$paymentId}/verify")->assertStatus(400);
    }

    public function test_payment_reject_requires_reason_and_allows_new_proof(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);

        $response = $this->actingAs($member)->postJson(
            "/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/payments",
            [
                'amount' => 50000,
                'method' => 'bank_transfer',
                'proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
            ],
            ['Idempotency-Key' => 'pay-key-reject'],
        );
        $response->assertCreated();
        $paymentId = $response->json('data.id');

        $this->grant($admin, 'payment.verify');

        // Tanpa alasan → 422.
        $this->actingAs($admin)->postJson("/api/v1/payments/{$paymentId}/reject", [])
            ->assertStatus(422);

        $this->actingAs($admin)->postJson("/api/v1/payments/{$paymentId}/reject", [
            'rejection_reason' => 'Nominal tidak sesuai.',
        ])->assertOk();
        $this->assertSame('rejected', Payment::query()->findOrFail($paymentId)->payment_status);

        // Anggota dapat mengunggah bukti baru dengan key baru.
        $this->actingAs($member)->postJson(
            "/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/payments",
            [
                'amount' => 100000,
                'method' => 'bank_transfer',
                'proof' => UploadedFile::fake()->create('bukti2.pdf', 10, 'application/pdf'),
            ],
            ['Idempotency-Key' => 'pay-key-reject-2'],
        )->assertCreated();
    }

    public function test_payment_proof_file_is_private(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);

        $response = $this->actingAs($member)->postJson(
            "/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/payments",
            [
                'amount' => 100000,
                'method' => 'bank_transfer',
                'proof' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
            ],
            ['Idempotency-Key' => 'pay-key-private'],
        );
        $response->assertCreated();
        $assetId = $response->json('data.proof_file_asset_id');
        $this->assertNotNull($assetId);

        // Anggota lain 403; pemilik 200; petugas verifikasi 200.
        $this->actingAs($other)->getJson("/api/v1/files/{$assetId}")->assertForbidden();
        $this->actingAs($member)->getJson("/api/v1/files/{$assetId}")->assertOk();
        $this->grant($admin, 'payment.verify');
        $this->actingAs($admin)->getJson("/api/v1/files/{$assetId}")->assertOk();
    }

    // ------------------------------------------------------------------
    // Bank soal (U16–U24)
    // ------------------------------------------------------------------

    public function test_question_bank_validation_and_versioning(): void
    {
        $admin = Account::factory()->admin()->create();

        // Kategori di luar Keislaman/Ketapaksucian → 422.
        $this->actingAs($admin)->postJson('/api/v1/question-banks', [
            'name' => 'Bank Salah',
            'category' => 'Matematika',
        ])->assertStatus(422);

        $bank = $this->createBankWithQuestions($admin);
        $this->assertSame(3, $bank->questions()->count());

        // Pilihan tunggal dengan 1 pilihan → 422; 2 kunci → 422.
        $this->actingAs($admin)->postJson("/api/v1/question-banks/{$bank->id}/questions", [
            'question_type' => 'single_choice',
            'question_text' => 'Satu pilihan?',
            'options' => [['text' => 'Hanya satu', 'is_correct' => true]],
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson("/api/v1/question-banks/{$bank->id}/questions", [
            'question_type' => 'single_choice',
            'question_text' => 'Dua kunci?',
            'options' => [
                ['text' => 'A', 'is_correct' => true],
                ['text' => 'B', 'is_correct' => true],
            ],
        ])->assertStatus(422);

        // PATCH soal membuat versi baru; versi lama nonaktif tapi tersimpan.
        $question = $bank->questions()->first();
        $response = $this->actingAs($admin)->patchJson("/api/v1/question-banks/{$bank->id}/questions/{$question->id}", [
            'question_text' => 'Teks soal diubah.',
            'options' => [
                ['text' => 'Kunci baru', 'is_correct' => true],
                ['text' => 'Salah baru', 'is_correct' => false],
            ],
        ]);
        $response->assertOk();
        $this->assertSame(2, $response->json('data.version'));
        $this->assertFalse($question->refresh()->is_active);
        // Versi 1 dari soal yang diubah tetap tersimpan; total soal bank
        // menjadi 4 (3 versi 1 + 1 versi 2).
        $this->assertSame(4, Question::query()->where('question_bank_id', $bank->id)->count());
        $this->assertSame(1, Question::query()->where('question_bank_id', $bank->id)->where('version', 2)->count());
    }

    public function test_archive_question_used_in_attempt_fails(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);
        $this->confirmRegistration($admin, $member, $event, $registration);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);
        $start = $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start");
        $start->assertOk();

        // Simpan satu jawaban agar soal tercatat dipakai dalam attempt.
        $firstQuestion = $start->json('data.questions.0');
        $this->actingAs($member)->patchJson("/api/v1/exam-attempts/{$start->json('data.id')}/answers", [
            'answers' => [[
                'question_id' => $firstQuestion['question_id'],
                'selected_option_id' => $firstQuestion['options'][0]['id'],
            ]],
        ])->assertOk();

        $usedQuestion = $bank->questions()->first();
        $this->actingAs($admin)->deleteJson("/api/v1/question-banks/{$bank->id}/questions/{$usedQuestion->id}")->assertStatus(409);
    }

    // ------------------------------------------------------------------
    // Ujian teori (U25–U32)
    // ------------------------------------------------------------------

    public function test_exam_requires_confirmed_registration_and_open_window(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);

        // Belum terkonfirmasi pembayaran → 403.
        $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start")->assertForbidden();

        $this->confirmRegistration($admin, $member, $event, $registration);

        // Jendela sesi belum dibuka → 409.
        $session->update([
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
        ]);
        $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start")->assertStatus(409);

        // Batas attempt: max_attempts=1; setelah submit, start lagi → 409.
        $session->update([
            'starts_at' => now()->subHour(),
        ]);
        $attempt = $this->submittedAttempt($admin, $member, $event, $bank, $session);
        $this->assertSame('submitted', $attempt->status);
        $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start")->assertStatus(409);
    }

    public function test_exam_unauthorized_access_for_other_member(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $other = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);
        $this->confirmRegistration($admin, $member, $event, $registration);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);
        $start = $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start");
        $start->assertOk();
        $attemptId = $start->json('data.id');
        $firstQuestion = $start->json('data.questions.0');
        $validAnswer = isset($firstQuestion['options'])
            ? ['question_id' => $firstQuestion['question_id'], 'selected_option_id' => $firstQuestion['options'][0]['id']]
            : ['question_id' => $firstQuestion['question_id'], 'answer_text' => 'Jawaban fiktif.'];

        // Bukan peserta: tidak dapat melihat/menyimpan/menyerahkan attempt.
        $this->actingAs($other)->getJson("/api/v1/exam-attempts/{$attemptId}")->assertForbidden();
        $this->actingAs($other)->patchJson("/api/v1/exam-attempts/{$attemptId}/answers", ['answers' => [$validAnswer]])
            ->assertForbidden();
        $this->actingAs($other)->postJson("/api/v1/exam-attempts/{$attemptId}/submit", [], ['Idempotency-Key' => 'x-1'])
            ->assertForbidden();
    }

    public function test_exam_resume_in_progress_attempt_and_duplicate_submit_blocked(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);
        $this->confirmRegistration($admin, $member, $event, $registration);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);

        $first = $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start");
        $first->assertOk();
        $attemptId = $first->json('data.id');

        // Refresh: start lagi mengembalikan attempt yang sama (bukan baru).
        $second = $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start");
        $second->assertOk();
        $this->assertSame($attemptId, $second->json('data.id'));

        // Submit tanpa Idempotency-Key → 400.
        $this->actingAs($member)->postJson("/api/v1/exam-attempts/{$attemptId}/submit")->assertStatus(400);

        // Submit idempotent: key sama → hasil yang sama, tanpa attempt baru.
        $submit = $this->actingAs($member)->postJson(
            "/api/v1/exam-attempts/{$attemptId}/submit",
            [],
            ['Idempotency-Key' => 'submit-dup-1'],
        );
        $submit->assertOk();
        $retry = $this->actingAs($member)->postJson(
            "/api/v1/exam-attempts/{$attemptId}/submit",
            [],
            ['Idempotency-Key' => 'submit-dup-1'],
        );
        $retry->assertOk();
        $this->assertSame($submit->json('data.id'), $retry->json('data.id'));

        // Key berbeda setelah submit → 409.
        $this->actingAs($member)->postJson(
            "/api/v1/exam-attempts/{$attemptId}/submit",
            [],
            ['Idempotency-Key' => 'submit-dup-2'],
        )->assertStatus(409);

        // Autosave setelah submit ditolak (payload valid agar lolos validasi,
        // lalu ditolak service karena attempt sudah tidak in-progress).
        $firstQuestion = $this->actingAs($member)->getJson("/api/v1/exam-attempts/{$attemptId}")->json('data.questions.0');
        $validAnswer = isset($firstQuestion['options'])
            ? ['question_id' => $firstQuestion['question_id'], 'selected_option_id' => $firstQuestion['options'][0]['id']]
            : ['question_id' => $firstQuestion['question_id'], 'answer_text' => 'Jawaban fiktif.'];
        $this->actingAs($member)->patchJson("/api/v1/exam-attempts/{$attemptId}/answers", ['answers' => [$validAnswer]])
            ->assertStatus(409);
    }

    public function test_exam_submit_after_deadline_rejected(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);
        $this->confirmRegistration($admin, $member, $event, $registration);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);
        $start = $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start");
        $start->assertOk();
        $attempt = ExamAttempt::query()->findOrFail($start->json('data.id'));

        // Lewat batas waktu (ends_at diset ke masa lalu) → 409.
        $attempt->update(['ends_at' => now()->subMinute()]);
        $this->actingAs($member)->postJson(
            "/api/v1/exam-attempts/{$attempt->id}/submit",
            [],
            ['Idempotency-Key' => 'submit-late-1'],
        )->assertStatus(409);
        $this->assertSame('expired', $attempt->refresh()->status);
    }

    public function test_essay_scoring_grades_attempt_and_rejects_out_of_range(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);
        $this->confirmRegistration($admin, $member, $event, $registration);

        $attempt = $this->submittedAttempt($admin, $member, $event);
        $this->assertSame('submitted', $attempt->status);
        // Skor objektif (20) ada di ExamScore, status pending_essay
        // karena esai belum dinilai.
        $this->assertSame('pending_essay', $attempt->score->status);
        $this->assertSame(20.0, (float) $attempt->score->objective_score);

        $essayAnswer = $attempt->answers()->whereNotNull('answer_text')->firstOrFail();
        $scorer = Account::factory()->level('kader_muda')->create();
        $this->grant($scorer, 'ukt.score.essay');
        $this->assign($event, $scorer, 'examiner', $admin);

        // Di luar rentang poin (esai 10 poin) → 422.
        $this->actingAs($scorer)->postJson("/api/v1/exam-attempts/{$attempt->id}/essay-scores", [
            'scores' => [['question_id' => $essayAnswer->question_id, 'score' => 99]],
        ])->assertStatus(422);

        // Peserta tidak dapat menilai esai sendiri.
        $this->grant($member, 'ukt.score.essay');
        $this->actingAs($member)->postJson("/api/v1/exam-attempts/{$attempt->id}/essay-scores", [
            'scores' => [['question_id' => $essayAnswer->question_id, 'score' => 10]],
        ])->assertForbidden();

        $response = $this->actingAs($scorer)->postJson("/api/v1/exam-attempts/{$attempt->id}/essay-scores", [
            'scores' => [['question_id' => $essayAnswer->question_id, 'score' => 8, 'note' => 'Cukup baik.']],
        ]);
        $response->assertOk();

        // Setelah semua esai dinilai, attempt graded dengan total 28.
        $attempt->refresh();
        $this->assertSame('graded', $attempt->status);
        $this->assertSame(28.0, (float) $attempt->score->total_score);
    }

    // ------------------------------------------------------------------
    // Praktik + hasil (U33–U40)
    // ------------------------------------------------------------------

    public function test_practical_requires_assignment_and_is_unique_per_registration(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $examiner = Account::factory()->level('kader_muda')->create();
        $this->grant($examiner, 'ukt.score.practical');
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);
        $this->confirmRegistration($admin, $member, $event, $registration);

        $payload = [
            'registration_id' => $registration->id,
            'rubric_version' => 'rubrik-fiktif-1',
            'scores' => [
                ['category' => 'Kuda-kuda', 'score' => 8],
                ['category' => 'Jurus', 'score' => 9],
            ],
            'assessment_date' => now()->toDateString(),
        ];

        // Tanpa penugasan examiner → 403.
        $this->actingAs($examiner)->postJson("/api/v1/ukt-events/{$event->id}/practical-assessments", $payload)
            ->assertForbidden();

        $this->assign($event, $examiner, 'examiner', $admin);

        $response = $this->actingAs($examiner)->postJson("/api/v1/ukt-events/{$event->id}/practical-assessments", $payload);
        $response->assertCreated();
        $this->assertSame(17.0, (float) $response->json('data.score'));

        // Duplikat penilaian untuk pendaftaran yang sama → 409.
        $this->actingAs($examiner)->postJson("/api/v1/ukt-events/{$event->id}/practical-assessments", $payload)
            ->assertStatus(409);

        // Koreksi oleh penguji yang sama sebelum hasil masuk review:
        // alasan belum wajib (baru wajib setelah hasil masuk review —
        // diuji di test_correction_after_approval). Koreksi dengan
        // alasan tetap tercatat.
        $assessmentId = $response->json('data.id');
        $this->actingAs($examiner)->patchJson("/api/v1/practical-assessments/{$assessmentId}", [
            'scores' => [['category' => 'Kuda-kuda', 'score' => 9]],
        ])->assertOk();
        $this->actingAs($examiner)->patchJson("/api/v1/practical-assessments/{$assessmentId}", [
            'scores' => [['category' => 'Kuda-kuda', 'score' => 9]],
            'reason' => 'Koreksi nilai kuda-kuda.',
        ])->assertOk();
        $this->assertSame(9.0, (float) PracticalAssessment::query()->findOrFail($assessmentId)->score);
    }

    /** Alur lengkap: susun hasil → review → approve → level naik + sertifikat. */
    private function approvedResult(Account $admin, Account $member, UktEvent $event): array
    {
        $registration = $this->registerMember($member, $event);
        $this->confirmRegistration($admin, $member, $event, $registration);
        $attempt = $this->submittedAttempt($admin, $member, $event);

        // Nilai esai (8 dari 10) → total teori 28.
        $essayAnswer = $attempt->answers()->whereNotNull('answer_text')->firstOrFail();
        $essayer = Account::factory()->level('kader_muda')->create();
        $this->grant($essayer, 'ukt.score.essay');
        $this->assign($event, $essayer, 'examiner', $admin);
        $this->actingAs($essayer)->postJson("/api/v1/exam-attempts/{$attempt->id}/essay-scores", [
            'scores' => [['question_id' => $essayAnswer->question_id, 'score' => 8]],
        ])->assertOk();

        // Nilai praktik (17).
        $examiner = Account::factory()->level('kader_muda')->create();
        $this->grant($examiner, 'ukt.score.practical');
        $this->assign($event, $examiner, 'examiner', $admin);
        $this->actingAs($examiner)->postJson("/api/v1/ukt-events/{$event->id}/practical-assessments", [
            'registration_id' => $registration->id,
            'scores' => [
                ['category' => 'Kuda-kuda', 'score' => 8],
                ['category' => 'Jurus', 'score' => 9],
            ],
            'assessment_date' => now()->toDateString(),
        ])->assertCreated();

        // Susun hasil.
        $compile = $this->actingAs($admin)->postJson("/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/results/compile");
        $compile->assertCreated();
        $resultId = $compile->json('data.id');

        return compact('registration', 'resultId');
    }

    public function test_approval_order_enforced_and_bypass_denied(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);

        ['resultId' => $resultId] = $this->approvedResult($admin, $member, $event);
        $result = UktResult::query()->findOrFail($resultId);

        // Teori dan praktik terpisah: 28 ≠ 17; final berbobot 23.6.
        $this->assertSame(28.0, (float) $result->theory_score);
        $this->assertSame(17.0, (float) $result->practical_score);
        $this->assertSame(23.6, (float) $result->final_score);

        // Level BELUM berubah sebelum pengesahan final.
        $this->assertSame('siswa_1', $member->member->refresh()->level->code);

        $reviewer = Account::factory()->level('kader_madya')->create();
        $this->grant($reviewer, 'ukt.review');
        $this->assign($event, $reviewer, 'reviewer', $admin);

        $approver = Account::factory()->level('pendekar_muda')->create();
        $this->grant($approver, 'ukt.approve');
        $this->assign($event, $approver, 'approver', $admin);

        // Approve sebelum review → 400.
        $this->actingAs($approver)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/approve", [
            'decision' => 'approved',
        ])->assertStatus(400);

        // Reviewer tidak dapat mereview hasil yang ia periksa (N-003):
        // buat akun reviewer yang juga examiner esai — sudah teruji lewat
        // penugasan; di sini uji penolakan ganda: approver ≠ reviewer.
        $this->actingAs($reviewer)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/review", [
            'decision' => 'ready_for_approval',
        ])->assertOk();

        // Reviewer tidak dapat menyetujui hasil yang ia review (N-003).
        $this->grant($reviewer, 'ukt.approve');
        $this->actingAs($reviewer)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/approve", [
            'decision' => 'approved',
        ])->assertForbidden();
    }

    public function test_final_approval_atomically_updates_level_rank_history_and_certificate(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);

        ['resultId' => $resultId] = $this->approvedResult($admin, $member, $event);

        $reviewer = Account::factory()->level('kader_madya')->create();
        $this->grant($reviewer, 'ukt.review');
        $this->assign($event, $reviewer, 'reviewer', $admin);

        $approver = Account::factory()->level('pendekar_muda')->create();
        $this->grant($approver, 'ukt.approve');
        $this->assign($event, $approver, 'approver', $admin);

        $this->actingAs($reviewer)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/review", [
            'decision' => 'ready_for_approval',
        ])->assertOk();

        $approve = $this->actingAs($approver)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/approve", [
            'decision' => 'approved',
        ]);
        $approve->assertOk();
        $this->assertSame('published', $approve->json('data.result_status'));
        $this->assertSame('approved', $approve->json('data.approval_status'));

        $result = UktResult::query()->findOrFail($resultId);
        $this->assertSame('published', $result->result_status);
        $this->assertSame('approved', $result->approval_status);
        $this->assertNotNull($result->published_at);

        // Level berubah + riwayat tingkatan tercatat dengan ukt_event_id.
        $this->assertSame('siswa_2', $member->member->refresh()->level->code);
        $history = RankHistory::query()->where('member_id', $member->member->id)->firstOrFail();
        $this->assertSame($event->id, $history->ukt_event_id);
        $this->assertSame('UKT-RESULT-'.$resultId, $history->approval_reference);
        $this->assertSame('siswa_2', $history->toLevel->code);
        $this->assertSame('siswa_1', $history->fromLevel->code);

        // Sertifikat UKT diterbitkan & terverifikasi.
        $certificate = Certificate::query()->where('ukt_result_id', $resultId)->firstOrFail();
        $this->assertSame('ukt', $certificate->certificate_type);
        $this->assertSame('verified', $certificate->verification_status);
        $this->assertSame($approver->id, $certificate->verified_by);
        $this->assertNotNull($certificate->verified_at);

        // Pendaftaran selesai.
        $this->assertSame('completed', UktRegistration::query()->where('ukt_event_id', $event->id)->firstOrFail()->registration_status);

        // Anggota dapat melihat hasil yang diterbitkan.
        $this->actingAs($member)->getJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}")->assertOk();

        // Approve ulang → 400.
        $this->actingAs($approver)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/approve", [
            'decision' => 'approved',
        ])->assertStatus(400);
    }

    public function test_approve_requires_complete_scores(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);
        $this->confirmRegistration($admin, $member, $event, $registration);
        $this->submittedAttempt($admin, $member, $event);

        // Hanya teori (tanpa praktik): susun hasil tetap dibuat, tetapi
        // approve harus ditolak sampai skor praktik ada.
        $compile = $this->actingAs($admin)->postJson("/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/results/compile");
        $compile->assertCreated();
        $resultId = $compile->json('data.id');
        $this->assertNull(UktResult::query()->findOrFail($resultId)->practical_score);

        $reviewer = Account::factory()->level('kader_madya')->create();
        $this->grant($reviewer, 'ukt.review');
        $this->assign($event, $reviewer, 'reviewer', $admin);
        $approver = Account::factory()->level('pendekar_muda')->create();
        $this->grant($approver, 'ukt.approve');
        $this->assign($event, $approver, 'approver', $admin);

        // Penanggung jawab mengembalikan untuk koreksi → belum siap disahkan.
        $this->actingAs($reviewer)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/review", [
            'decision' => 'return_for_correction',
            'note' => 'Nilai belum lengkap.',
        ])->assertOk();
        $this->actingAs($approver)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/approve", [
            'decision' => 'approved',
        ])->assertStatus(400);

        // Penanggung jawab lain menyatakan siap (reviewer pertama kini
        // tercatat "terlibat" sehingga tidak dapat meninjau ulang hasil
        // yang sama — N-003), tetapi pengesahan tetap ditolak karena
        // skor praktik belum ada.
        $reviewer2 = Account::factory()->level('kader_madya')->create();
        $this->grant($reviewer2, 'ukt.review');
        $this->assign($event, $reviewer2, 'reviewer', $admin);
        $this->actingAs($reviewer2)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/review", [
            'decision' => 'ready_for_approval',
        ])->assertOk();
        $this->actingAs($approver)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/approve", [
            'decision' => 'approved',
        ])->assertStatus(400);
        $this->assertSame('siswa_1', $member->member->refresh()->level->code);
    }

    public function test_correction_after_approval_keeps_level_and_approval_intact(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);

        ['resultId' => $resultId] = $this->approvedResult($admin, $member, $event);

        $reviewer = Account::factory()->level('kader_madya')->create();
        $this->grant($reviewer, 'ukt.review');
        $this->assign($event, $reviewer, 'reviewer', $admin);
        $approver = Account::factory()->level('pendekar_muda')->create();
        $this->grant($approver, 'ukt.approve');
        $this->assign($event, $approver, 'approver', $admin);

        $this->actingAs($reviewer)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/review", ['decision' => 'ready_for_approval'])->assertOk();
        $this->actingAs($approver)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/approve", ['decision' => 'approved'])->assertOk();

        // Koreksi tanpa alasan → 422 (validasi FormRequest: reason wajib).
        $this->grant($approver, 'ukt.correct');
        $this->actingAs($approver)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/correct", [
            'theory_score' => 30,
        ])->assertStatus(422);

        $corrector = Account::factory()->level('pendekar_muda')->create();
        $this->grant($corrector, 'ukt.correct');
        $this->assign($event, $corrector, 'approver', $admin);

        $response = $this->actingAs($corrector)->postJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}/correct", [
            'notes' => 'Koreksi catatan pasca-pengesahan.',
            'reason' => 'Koreksi catatan hasil UKT.',
        ]);
        $response->assertOk();

        $result = UktResult::query()->findOrFail($resultId);
        $this->assertSame('published', $result->result_status);
        $this->assertSame('approved', $result->approval_status);
        $this->assertNotEmpty($result->correction_history);
        // Level dan riwayat pengesahan TIDAK berubah.
        $this->assertSame('siswa_2', $member->member->refresh()->level->code);
        $this->assertSame(1, RankHistory::query()->where('member_id', $member->member->id)->count());
    }

    public function test_unpublished_result_is_not_visible_to_member(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);

        ['resultId' => $resultId] = $this->approvedResult($admin, $member, $event);

        $this->actingAs($member)->getJson("/api/v1/ukt-events/{$event->id}/results/{$resultId}")->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Laporan (R5) + web
    // ------------------------------------------------------------------

    public function test_ukt_event_report_counts_and_member_web_pages(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->registerMember($member, $event);

        // Laporan tanpa permission → 403.
        $this->actingAs($member)->getJson("/api/v1/ukt-events/{$event->id}/report")->assertForbidden();

        $this->grant($admin, 'report.view');
        $response = $this->actingAs($admin)->getJson("/api/v1/ukt-events/{$event->id}/report");
        $response->assertOk();
        $this->assertSame(1, $response->json('data.registrations_total'));
        $this->assertSame(1, $response->json('data.registrations_by_status.pending_payment'));
        $this->assertSame(0, $response->json('data.results_total'));

        // Web anggota + Admin.
        $this->actingAs($member)->get('/ukt')->assertOk();
        $this->actingAs($member)->get("/ukt/{$event->id}")->assertOk();
        $this->actingAs($member)->get('/admin/ukt')->assertForbidden();
        $this->actingAs($admin)->get('/admin/ukt')->assertOk();
        $this->actingAs($admin)->get("/admin/ukt/{$event->id}")->assertOk();
        $this->actingAs($admin)->get('/admin/ukt-bank-soal')->assertOk();

        // Dashboard anggota menampilkan ringkasan UKT nyata.
        $this->actingAs($member)->get('/dashboard')->assertOk()->assertSee('Belum ada hasil UKT yang diterbitkan');
    }
}
