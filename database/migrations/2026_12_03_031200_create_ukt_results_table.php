<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hasil UKT (MIGRATION-PLAN 4.11, ERD §4).
 * Nilai teori & praktik disimpan TERPISAH; `final_score` hanya
 * dihitung bila konfigurasi bobot event tersedia (U-006 — bila
 * bobot belum diputuskan, final_score tetap null dan hasil tidak
 * dapat disahkan sebagai lulus/tidak lulus otomatis).
 * `target_level_id` ditambahkan mengikuti kebutuhan alur pengesahan
 * (D-012/D-013): tingkatan yang akan berlaku bila hasil disahkan.
 * Bila null, pengesahan hanya menerbitkan hasil + sertifikat tanpa
 * perubahan tingkatan.
 * `result_status`: draft, in_review, ready_for_approval, approved,
 * rejected, published. `review_status`: pending, ready_for_approval,
 * returned_for_correction. `approval_status`: pending, approved,
 * rejected. `correction_history` JSON mencatat koreksi pasca-pengesahan
 * (U40) tanpa menghapus jejak approval awal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ukt_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ukt_registration_id')->unique()->constrained('ukt_registrations')->restrictOnDelete();
            $table->foreignId('exam_attempt_id')->nullable()->constrained('exam_attempts')->nullOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('target_level_id')->nullable()->constrained('member_levels')->nullOnDelete();
            $table->decimal('theory_score', 8, 2)->nullable();
            $table->decimal('practical_score', 8, 2)->nullable();
            $table->decimal('final_score', 8, 2)->nullable();
            $table->string('result_status', 30)->default('draft');
            $table->string('review_status', 30)->default('pending');
            $table->string('approval_status', 30)->default('pending');
            $table->foreignId('reviewer_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('approver_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->text('review_note')->nullable();
            $table->text('approval_note')->nullable();
            $table->json('correction_history')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'result_status']);
            $table->index('approval_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ukt_results');
    }
};
