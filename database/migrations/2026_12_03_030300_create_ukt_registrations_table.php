<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pendaftaran UKT (MIGRATION-PLAN 4.2, ERD §4).
 * `registration_status`: pending_payment, confirmed, cancelled,
 * completed. Pendaftaran aktif ganda dicegah di UktService dalam
 * transaksi dengan row lock pada event (MySQL tidak mendukung
 * partial unique index; lihat laporan Tahap 08 §7).
 * `eligibility_snapshot` / `fee_snapshot` menjaga histori bila event
 * berubah setelah pendaftaran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ukt_registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ukt_event_id')->constrained('ukt_events')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('registration_status', 30)->default('pending_payment');
            $table->json('eligibility_snapshot')->nullable();
            $table->decimal('fee_snapshot', 15, 2)->nullable();
            $table->string('participant_number', 50)->nullable()->unique();
            $table->dateTime('registered_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ukt_event_id', 'member_id']);
            $table->index('registration_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ukt_registrations');
    }
};
