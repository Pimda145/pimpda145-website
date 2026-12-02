<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pendaftaran anggota pada kegiatan (DATABASE-DICTIONARY.md §3.7).
 * Unique (activity_id, member_id): satu baris pendaftaran per anggota
 * per kegiatan; pendaftaran ulang setelah pembatalan mengaktifkan kembali
 * baris yang sama (jejak pembatalan tercatat di audit log).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('status', 30)->default('registered');
            $table->dateTime('registered_at');
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['activity_id', 'member_id']);
            $table->index(['member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_registrations');
    }
};
