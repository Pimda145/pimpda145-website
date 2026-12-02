<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nilai praktik langsung (MIGRATION-PLAN 4.10, ERD §4).
 * `scores` JSON: [{category, score, max_score?, note?}] — struktur
 * rubrik menunggu keputusan resmi (U-008). `score` adalah total
 * skor praktik (terpisah dari nilai teori). Satu penilaian per
 * pendaftaran; koreksi memakai PATCH (U35), bukan baris baru.
 * `status`: recorded, under_review, confirmed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practical_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ukt_registration_id')->constrained('ukt_registrations')->restrictOnDelete();
            $table->foreignId('ukt_event_id')->constrained('ukt_events')->restrictOnDelete();
            $table->foreignId('examiner_account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('rubric_version', 100)->nullable();
            $table->date('assessment_date')->nullable();
            $table->json('scores')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('recorded');
            $table->timestamps();

            $table->unique('ukt_registration_id');
            $table->index(['ukt_event_id', 'examiner_account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practical_assessments');
    }
};
