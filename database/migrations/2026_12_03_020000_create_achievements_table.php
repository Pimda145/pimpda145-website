<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prestasi anggota (DATABASE-DICTIONARY.md §4.1, MIGRATION-PLAN 3.1).
 * `participation_type`: prestasi | pemasalan (D-018).
 * `review_status`: draft, pending_review, approved, needs_revision,
 * rejected, archived. Pengirim tidak dapat menyetujui sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('event_name', 255);
            $table->string('organizer', 255)->nullable();
            $table->date('event_date')->nullable();
            $table->string('event_level', 100)->nullable();
            $table->string('participation_type', 30);
            $table->string('sport', 100)->nullable();
            $table->string('category', 100)->nullable();
            $table->string('class_name', 100)->nullable();
            $table->string('age_group', 100)->nullable();
            $table->string('result', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('review_status', 30)->default('draft');
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('accounts')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('member_id');
            $table->index('review_status');
            $table->index('event_date');
            $table->index('participation_type');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievements');
    }
};
