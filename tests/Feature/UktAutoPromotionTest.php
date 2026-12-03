<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountPermission;
use App\Models\Certificate;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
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
 * Kenaikan tingkat UKT otomatis (D-021, menggantikan D-012/D-013):
 * setiap anggota terdaftar yang mengikuti ujian naik otomatis ke tingkat
 * tujuan event (atau tingkat berikutnya), tanpa melihat nilai dan tanpa
 * pengesahan. Nilai tetap dicatat, sertifikat dan riwayat tetap diterbitkan.
 */
class UktAutoPromotionTest extends TestCase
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
            'reason' => 'Tes D-021',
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
            'event_code' => 'UKT-D21-'.uniqid(),
            'event_type' => 'Pimda',
            'title' => 'UKT D-021 Fiktif '.uniqid(),
            'description' => 'Event fiktif untuk pengujian D-021.',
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

    private function createBankWithQuestions(Account $admin): QuestionBank
    {
        $response = $this->actingAs($admin)->postJson('/api/v1/question-banks', [
            'name' => 'Bank D-021 '.uniqid(),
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
            'title' => 'Teori UKT D-021',
            'starts_at' => now()->subHour()->toDateTimeString(),
            'ends_at' => now()->addHours(2)->toDateTimeString(),
            'duration_minutes' => 60,
            'max_attempts' => 1,
        ]);
        $response->assertCreated();

        return ExamSession::query()->findOrFail($response->json('data.id'));
    }

    /** Mulai attempt dan jawab semua soal (objektif benar, esai terisi). */
    private function startAndAnswer(Account $member, ExamSession $session): ExamAttempt
    {
        $start = $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start");
        $start->assertOk();
        $attempt = ExamAttempt::query()->findOrFail($start->json('data.id'));

        $answers = [];

        foreach ($start->json('data.questions') as $question) {
            if ($question['type'] === 'single_choice') {
                $correct = Question::query()->findOrFail($question['question_id'])
                    ->options()->where('is_correct', true)->first();
                $answers[] = ['question_id' => $question['question_id'], 'selected_option_id' => $correct->id];
            } else {
                $answers[] = ['question_id' => $question['question_id'], 'answer_text' => 'Jawaban esai fiktif.'];
            }
        }

        $this->actingAs($member)->patchJson("/api/v1/exam-attempts/{$attempt->id}/answers", ['answers' => $answers])->assertOk();

        return $attempt->refresh();
    }

    private function submitAttempt(Account $member, ExamAttempt $attempt, ?string $key = null): void
    {
        $this->actingAs($member)->postJson(
            "/api/v1/exam-attempts/{$attempt->id}/submit",
            [],
            ['Idempotency-Key' => $key ?? 'submit-'.uniqid()],
        )->assertOk();
    }

    private function scoreEssay(Account $admin, ExamAttempt $attempt, float $score = 8): void
    {
        $essayAnswer = $attempt->answers()->whereNotNull('answer_text')->firstOrFail();
        $essayer = Account::factory()->level('kader_muda')->create();
        $this->grant($essayer, 'ukt.score.essay');
        $this->actingAs($essayer)->postJson("/api/v1/exam-attempts/{$attempt->id}/essay-scores", [
            'scores' => [['question_id' => $essayAnswer->question_id, 'score' => $score]],
        ])->assertOk();
    }

    private function recordPractical(Account $admin, UktEvent $event, UktRegistration $registration): PracticalAssessment
    {
        $examiner = Account::factory()->level('kader_muda')->create();
        $this->grant($examiner, 'ukt.score.practical');
        $this->assign($event, $examiner, 'examiner', $admin);

        $response = $this->actingAs($examiner)->postJson("/api/v1/ukt-events/{$event->id}/practical-assessments", [
            'registration_id' => $registration->id,
            'scores' => [
                ['category' => 'Kuda-kuda', 'score' => 8],
                ['category' => 'Jurus', 'score' => 9],
            ],
            'assessment_date' => now()->toDateString(),
        ]);
        $response->assertCreated();

        return PracticalAssessment::query()->findOrFail($response->json('data.id'));
    }

    private function confirmedRegistration(Account $admin, Account $member, UktEvent $event): UktRegistration
    {
        $registration = $this->registerMember($member, $event);
        $this->confirmRegistration($admin, $member, $event, $registration);

        return $registration;
    }

    private function assertPromoted(Account $member, UktRegistration $registration, string $expectedLevelCode): UktResult
    {
        $result = UktResult::query()->where('ukt_registration_id', $registration->id)->firstOrFail();
        $this->assertSame('published', $result->result_status);
        $this->assertSame('approved', $result->approval_status);
        $this->assertNotNull($result->published_at);
        $this->assertSame($expectedLevelCode, $member->member->refresh()->level->code);
        $this->assertSame('completed', $registration->refresh()->registration_status);

        $history = RankHistory::query()->where('member_id', $member->member->id)->firstOrFail();
        $this->assertSame($expectedLevelCode, $history->toLevel->code);
        $this->assertSame('UKT-RESULT-'.$result->id, $history->approval_reference);

        $certificate = Certificate::query()->where('ukt_result_id', $result->id)->firstOrFail();
        $this->assertSame('ukt', $certificate->certificate_type);
        $this->assertSame('verified', $certificate->verification_status);

        return $result;
    }

    public function test_theory_then_practical_promotes_to_event_target_level(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->confirmedRegistration($admin, $member, $event);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);
        $attempt = $this->startAndAnswer($member, $session);
        $this->submitAttempt($member, $attempt);

        // Teori saja belum cukup: belum naik sebelum praktik dicatat.
        $this->assertSame('siswa_1', $member->member->refresh()->level->code);
        $this->assertNull(UktResult::query()->where('ukt_registration_id', $registration->id)->first());

        $this->scoreEssay($admin, $attempt);
        $this->recordPractical($admin, $event, $registration);

        $result = $this->assertPromoted($member, $registration, 'siswa_2');
        $this->assertSame(28.0, (float) $result->theory_score);
        $this->assertSame(17.0, (float) $result->practical_score);
    }

    public function test_practical_then_theory_promotes_and_late_essay_score_is_recorded(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->confirmedRegistration($admin, $member, $event);

        // Praktik dulu, lalu teori.
        $this->recordPractical($admin, $event, $registration);
        $this->assertSame('siswa_1', $member->member->refresh()->level->code);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);
        $attempt = $this->startAndAnswer($member, $session);
        $this->submitAttempt($member, $attempt);

        // Naik meski esai belum dinilai: nilai bukan gerbang (D-021).
        $result = $this->assertPromoted($member, $registration, 'siswa_2');
        $this->assertNull($result->theory_score);

        // Esai dinilai belakangan → nilai teori tercatat pada hasil.
        $this->scoreEssay($admin, $attempt);
        $this->assertSame(28.0, (float) $result->refresh()->theory_score);
        $this->assertSame(17.0, (float) $result->refresh()->practical_score);
    }

    public function test_theory_only_event_promotes_on_submit_alone(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin, [
            'eligibility_config' => [
                'min_level_code' => 'siswa_1',
                'target_level_code' => 'siswa_2',
                'practical_required' => false,
            ],
        ]);
        $this->publishEvent($admin, $event);
        $registration = $this->confirmedRegistration($admin, $member, $event);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);
        $attempt = $this->startAndAnswer($member, $session);

        // Esai sengaja TIDAK dinilai: penyerahan saja sudah menaikkan.
        $this->submitAttempt($member, $attempt);

        $this->assertPromoted($member, $registration, 'siswa_2');
    }

    public function test_event_without_target_level_promotes_to_next_level(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_3')->create();
        $event = $this->createEvent($admin, [
            'eligibility_config' => [
                'min_level_code' => 'siswa_1',
                // Tanpa target_level_code → tingkat berikutnya (siswa_4).
            ],
        ]);
        $this->publishEvent($admin, $event);
        $registration = $this->confirmedRegistration($admin, $member, $event);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);
        $attempt = $this->startAndAnswer($member, $session);
        $this->submitAttempt($member, $attempt);
        $this->recordPractical($admin, $event, $registration);

        $result = $this->assertPromoted($member, $registration, 'siswa_4');
        $this->assertSame('siswa_4', $result->targetLevel->code);
    }

    public function test_top_level_member_gets_certificate_without_level_change(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('pendekar_besar')->create();
        $event = $this->createEvent($admin, [
            'eligibility_config' => [
                'min_level_code' => 'siswa_1',
                // Tanpa target_level_code → tidak ada tingkat berikutnya.
            ],
        ]);
        $this->publishEvent($admin, $event);
        $registration = $this->confirmedRegistration($admin, $member, $event);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);
        $attempt = $this->startAndAnswer($member, $session);
        $this->submitAttempt($member, $attempt);
        $this->recordPractical($admin, $event, $registration);

        $result = UktResult::query()->where('ukt_registration_id', $registration->id)->firstOrFail();
        $this->assertSame('published', $result->result_status);
        $this->assertSame('approved', $result->approval_status);
        $this->assertNull($result->target_level_id);

        // Tingkatan tetap, tanpa riwayat kenaikan.
        $this->assertSame('pendekar_besar', $member->member->refresh()->level->code);
        $this->assertSame(0, RankHistory::query()->where('member_id', $member->member->id)->count());

        // Sertifikat tetap diterbitkan.
        $certificate = Certificate::query()->where('ukt_result_id', $result->id)->firstOrFail();
        $this->assertSame('ukt', $certificate->certificate_type);
    }

    public function test_duplicate_triggers_do_not_duplicate_history_or_certificate(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->confirmedRegistration($admin, $member, $event);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);
        $attempt = $this->startAndAnswer($member, $session);
        $key = 'submit-'.uniqid();
        $this->submitAttempt($member, $attempt, $key);
        $this->scoreEssay($admin, $attempt);
        $this->recordPractical($admin, $event, $registration);

        $this->assertPromoted($member, $registration, 'siswa_2');
        $resultId = UktResult::query()->where('ukt_registration_id', $registration->id)->value('id');

        // Kirim ulang dengan Idempotency-Key yang sama → attempt yang
        // sama, tanpa promosi kedua.
        $this->actingAs($member)->postJson(
            "/api/v1/exam-attempts/{$attempt->id}/submit",
            [],
            ['Idempotency-Key' => $key],
        )->assertOk();

        // Susun hasil ulang atas hasil yang sudah diterbitkan → ditolak.
        $this->actingAs($admin)->postJson("/api/v1/ukt-events/{$event->id}/registrations/{$registration->id}/results/compile")
            ->assertStatus(400);

        $this->assertSame(1, RankHistory::query()->where('member_id', $member->member->id)->count());
        $this->assertSame(1, Certificate::query()->where('ukt_result_id', $resultId)->count());
        $this->assertSame(1, UktResult::query()->where('ukt_registration_id', $registration->id)->count());
    }

    public function test_registered_member_without_exam_is_not_promoted(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->confirmedRegistration($admin, $member, $event);

        $this->assertSame('siswa_1', $member->member->refresh()->level->code);
        $this->assertNull(UktResult::query()->where('ukt_registration_id', $registration->id)->first());
        $this->assertSame(0, RankHistory::query()->where('member_id', $member->member->id)->count());
        $this->assertSame(0, Certificate::query()->where('member_id', $member->member->id)->count());
        $this->assertSame('confirmed', $registration->refresh()->registration_status);
    }

    public function test_practical_correction_after_promotion_syncs_result_without_duplication(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->publishEvent($admin, $event);
        $registration = $this->confirmedRegistration($admin, $member, $event);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);
        $attempt = $this->startAndAnswer($member, $session);
        $this->submitAttempt($member, $attempt);
        $this->scoreEssay($admin, $attempt);
        $assessment = $this->recordPractical($admin, $event, $registration);

        $this->assertPromoted($member, $registration, 'siswa_2');

        // Penguji mengoreksi nilai praktik (17 → 18).
        $examiner = $assessment->examiner;
        $this->actingAs($examiner)->patchJson("/api/v1/practical-assessments/{$assessment->id}", [
            'scores' => [['category' => 'Kuda-kuda', 'score' => 9], ['category' => 'Jurus', 'score' => 9]],
        ])->assertOk();

        $result = UktResult::query()->where('ukt_registration_id', $registration->id)->firstOrFail();
        $this->assertSame(18.0, (float) $result->practical_score);
        $this->assertSame('siswa_2', $member->member->refresh()->level->code);
        $this->assertSame(1, RankHistory::query()->where('member_id', $member->member->id)->count());
        $this->assertSame(1, Certificate::query()->where('ukt_result_id', $result->id)->count());
    }
}
