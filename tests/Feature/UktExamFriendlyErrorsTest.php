<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountPermission;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Permission;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\UktEvent;
use App\Models\UktRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Penolakan aturan bisnis pada halaman ujian teori web (UAT-11).
 * Aturan penolakannya BENAR dan tidak berubah (API tetap 409); yang
 * diperbaiki hanya tampilannya: pengguna web diarahkan dengan pesan
 * ramah, bukan halaman exception/debug.
 */
class UktExamFriendlyErrorsTest extends TestCase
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
            'reason' => 'Tes UAT-11',
            'granted_by_account_id' => $account->id,
        ]);
    }

    private function createEvent(Account $admin): UktEvent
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

        return UktEvent::query()->findOrFail($response->json('data.id'));
    }

    private function confirmRegistration(Account $admin, Account $member, UktEvent $event): UktRegistration
    {
        $this->actingAs($admin)->postJson("/api/v1/ukt-events/{$event->id}/publish")->assertOk();

        $response = $this->actingAs($member)->postJson("/api/v1/ukt-events/{$event->id}/registrations");
        $response->assertCreated();
        $registration = UktRegistration::query()->findOrFail($response->json('data.id'));

        $this->grant($admin, 'payment.verify');

        $payment = $this->actingAs($member)->postJson(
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
        $payment->assertCreated();

        $this->actingAs($admin)->postJson("/api/v1/payments/{$payment->json('data.id')}/verify", [
            'verified_transaction_reference' => 'TRX-'.uniqid(),
        ])->assertOk();

        $this->assertSame('confirmed', $registration->refresh()->registration_status);

        return $registration;
    }

    /** Bank soal: 2 pilihan tunggal (10 poin). */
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

    /** Siapkan event + sesi + attempt yang sudah diserahkan (max_attempts=1). */
    private function setupSubmittedAttempt(): array
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->confirmRegistration($admin, $member, $event);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);

        $start = $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start");
        $start->assertOk();
        $attempt = ExamAttempt::query()->findOrFail($start->json('data.id'));

        $answers = [];

        foreach ($start->json('data.questions') as $question) {
            $correct = Question::query()->findOrFail($question['question_id'])
                ->options()->where('is_correct', true)->first();
            $answers[] = ['question_id' => $question['question_id'], 'selected_option_id' => $correct->id];
        }

        $this->actingAs($member)->patchJson(
            "/api/v1/exam-attempts/{$attempt->id}/answers",
            ['answers' => $answers],
        )->assertOk();

        $this->actingAs($member)->postJson(
            "/api/v1/exam-attempts/{$attempt->id}/submit",
            [],
            ['Idempotency-Key' => 'submit-'.uniqid()],
        )->assertOk();

        $this->assertSame('submitted', $attempt->refresh()->status);

        return [$admin, $member, $event, $session, $attempt];
    }

    public function test_second_web_exam_attempt_redirects_with_friendly_message(): void
    {
        [$admin, $member, $event, $session, $attempt] = $this->setupSubmittedAttempt();

        $response = $this->actingAs($member)->get("/ukt/ujian/{$session->id}");

        $response->assertRedirect(route('ukt.show', $event));
        $response->assertSessionHasErrors(['exam' => 'Batas percobaan ujian sudah habis.']);

        // Tidak ada attempt baru yang dibuat.
        $this->assertSame(1, ExamAttempt::query()->count());

        // Pesan tampil di halaman event tujuan, bukan halaman exception.
        $this->followingRedirects()
            ->actingAs($member)
            ->get("/ukt/ujian/{$session->id}")
            ->assertOk()
            ->assertSee('Batas percobaan ujian sudah habis.')
            ->assertDontSee('HttpException');
    }

    public function test_first_web_exam_attempt_still_opens_exam_page(): void
    {
        $admin = Account::factory()->admin()->create();
        $member = Account::factory()->level('siswa_1')->create();
        $event = $this->createEvent($admin);
        $this->confirmRegistration($admin, $member, $event);

        $bank = $this->createBankWithQuestions($admin);
        $session = $this->createSession($admin, $event, $bank);

        $this->actingAs($member)->get("/ukt/ujian/{$session->id}")
            ->assertOk()
            ->assertSee('Soal pilihan A?');

        $this->assertSame(1, ExamAttempt::query()->count());
    }

    public function test_web_save_answers_after_submit_redirects_with_friendly_message(): void
    {
        [$admin, $member, $event, $session, $attempt] = $this->setupSubmittedAttempt();

        $question = Question::query()->where('question_bank_id', $session->question_bank_id)->firstOrFail();
        $correct = $question->options()->where('is_correct', true)->firstOrFail();

        $response = $this->actingAs($member)->post("/ukt/ujian/{$attempt->id}/jawaban", [
            'answers' => [
                $question->id => ['selected_option_id' => $correct->id],
            ],
        ]);

        $response->assertRedirect(route('ukt.exam', $session));
        $response->assertSessionHasErrors(['exam' => 'Attempt sudah diserahkan atau ditutup.']);

        $this->assertSame(1, ExamAttempt::query()->count());
        $this->assertSame('submitted', $attempt->refresh()->status);
    }

    public function test_web_second_submit_redirects_with_friendly_message(): void
    {
        [$admin, $member, $event, $session, $attempt] = $this->setupSubmittedAttempt();

        $response = $this->actingAs($member)->post("/ukt/ujian/{$attempt->id}/kirim");

        $response->assertRedirect(route('ukt.show', $event));
        $response->assertSessionHasErrors('exam');

        // Tetap satu attempt, tetap submitted.
        $this->assertSame(1, ExamAttempt::query()->count());
        $this->assertSame('submitted', $attempt->refresh()->status);
    }

    public function test_api_start_after_submit_still_returns_409(): void
    {
        [$admin, $member, $event, $session, $attempt] = $this->setupSubmittedAttempt();

        $this->actingAs($member)->postJson("/api/v1/exam-sessions/{$session->id}/start")
            ->assertStatus(409)
            ->assertJsonFragment(['message' => 'Batas percobaan ujian sudah habis.']);
    }
}
