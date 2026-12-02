<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Absensi latihan per anggota per sesi (DATABASE-DICTIONARY.md §2.4).
 * Unique (training_session_id, member_id) mencegah absensi ganda;
 * koreksi dilakukan sebagai revisi tercatat (baris diperbarui + audit).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_session_id')->constrained('training_sessions')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('attendance_status', 30)->default('present');
            $table->foreignId('recorded_by')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->dateTime('recorded_at');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['training_session_id', 'member_id']);
            $table->index(['member_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
