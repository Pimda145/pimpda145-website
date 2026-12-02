<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Attempt ujian + jawaban autosave (MIGRATION-PLAN 4.8, ERD §4).
 * `question_snapshot` JSON menyimpan soal + versi + urutan + kunci
 * jawaban (kunci HANYA dipakai server untuk auto-grade, tidak pernah
 * dikirim ke klien). `idempotency_key` unique untuk submit yang aman
 * diulang (API-CONTRACTS §4.2, U31). `ends_at` disimpan agar batas
 * waktu ditegakkan backend meski sesi diubah setelah attempt dimulai.
 * `status`: in_progress, submitted, graded, expired.
 * Jawaban: satu baris per soal per attempt (upsert autosave).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_session_id')->constrained('exam_sessions')->restrictOnDelete();
            $table->foreignId('ukt_registration_id')->constrained('ukt_registrations')->restrictOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ends_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->string('status', 30)->default('in_progress');
            $table->json('question_snapshot')->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamps();

            $table->index(['exam_session_id', 'status']);
            $table->index('ukt_registration_id');
        });

        Schema::create('exam_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->unsignedInteger('question_version')->default(1);
            $table->text('question_snapshot')->nullable();
            $table->text('answer_text')->nullable();
            $table->foreignId('selected_option_id')->nullable()->constrained('question_options')->nullOnDelete();
            $table->decimal('score', 8, 2)->nullable();
            $table->dateTime('answered_at')->nullable();
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'question_id']);
            $table->index('exam_attempt_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_answers');
        Schema::dropIfExists('exam_attempts');
    }
};
