<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Konfigurasi per event UKT 1:1 (MIGRATION-PLAN 4.1b, ERD §4).
 * SEMUA kolom nullable tanpa nilai default yang mengikat — bobot,
 * ambang lulus, remedial, durasi/jumlah soal, rubrik menunggu
 * keputusan pemilik proyek (U-006 s.d. U-008, U-010).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ukt_configurations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ukt_event_id')->unique()->constrained('ukt_events')->cascadeOnDelete();
            $table->decimal('theory_weight', 5, 2)->nullable();
            $table->decimal('practical_weight', 5, 2)->nullable();
            $table->decimal('passing_threshold', 5, 2)->nullable();
            $table->string('remedial_policy', 100)->nullable();
            $table->unsignedInteger('max_attempts')->nullable();
            $table->unsignedInteger('theory_duration_minutes')->nullable();
            $table->unsignedInteger('theory_question_count')->nullable();
            $table->string('question_order', 30)->nullable();
            $table->text('rubric_config')->nullable();
            $table->boolean('waitlist_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ukt_configurations');
    }
};
