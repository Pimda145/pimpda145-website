<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skor teori per attempt (MIGRATION-PLAN 4.12, ERD §4).
 * Terpisah dari nilai praktik (`practical_assessments`) dan dari
 * hasil akhir (`ukt_results`). `status`: pending_essay, graded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_attempt_id')->unique()->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('ukt_result_id')->nullable()->constrained('ukt_results')->nullOnDelete();
            $table->decimal('objective_score', 8, 2)->nullable();
            $table->decimal('essay_score', 8, 2)->nullable();
            $table->decimal('total_score', 8, 2)->nullable();
            $table->string('status', 30)->default('pending_essay');
            $table->foreignId('scored_by')->nullable()->constrained('accounts')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_scores');
    }
};
