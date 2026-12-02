<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soal UKT (MIGRATION-PLAN 4.5, ERD §4).
 * `question_type`: single_choice | essay. `version` bertambah setiap
 * perubahan isi soal (versi lama tetap tersimpan untuk snapshot
 * attempt yang sudah berjalan — API-CONTRACTS U23).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_bank_id')->constrained('question_banks')->restrictOnDelete();
            $table->string('category', 50);
            $table->string('question_type', 30);
            $table->text('question_text');
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('points')->default(1);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('accounts')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['question_bank_id', 'is_active']);
            $table->index('question_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
