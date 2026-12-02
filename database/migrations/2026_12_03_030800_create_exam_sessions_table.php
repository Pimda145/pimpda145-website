<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sesi ujian teori (MIGRATION-PLAN 4.7, ERD §4).
 * `question_bank_id` ditambahkan mengikuti kontrak U26 (tidak ada di
 * ERD, tetapi wajib agar sesi menunjuk bank soal). `status`: draft,
 * scheduled, open, closed. Pengaturan acak/durasi/batas attempt adalah
 * konfigurasi per sesi (U-007).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ukt_event_id')->constrained('ukt_events')->restrictOnDelete();
            $table->foreignId('question_bank_id')->nullable()->constrained('question_banks')->nullOnDelete();
            $table->string('title', 255)->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('duration_minutes');
            $table->unsignedInteger('max_attempts')->default(1);
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('shuffle_options')->default(false);
            $table->string('status', 30)->default('scheduled');
            $table->foreignId('created_by')->nullable()->constrained('accounts')->nullOnDelete();
            $table->timestamps();

            $table->index(['ukt_event_id', 'status']);
            $table->index('starts_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_sessions');
    }
};
