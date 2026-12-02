<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kehadiran peserta kegiatan (DATABASE-DICTIONARY.md §3.8). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('attendance_status', 30)->default('present');
            $table->foreignId('recorded_by')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->dateTime('recorded_at');
            $table->timestamps();

            $table->unique(['activity_id', 'member_id']);
            $table->index(['member_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_attendance');
    }
};
