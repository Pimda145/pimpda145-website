<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembayaran manual UKT (MIGRATION-PLAN 4.3, ERD §4).
 * `payment_status`: pending_verification, verified, rejected.
 * Unggah bukti TIDAK sama dengan verifikasi — status hanya berubah
 * lewat review petugas (U14/U15). `proof_file_asset_id` dipakai
 * sebagai pengganti `proof_storage_key` di rencana (konsisten dengan
 * pola FileService/file_assets Tahap 06–07). `idempotency_key`
 * mendukung retry upload yang aman (API-CONTRACTS §4.2, U13).
 * Nominal memakai decimal, bukan float.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ukt_registration_id')->constrained('ukt_registrations')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('method', 50);
            $table->string('payer_name', 255)->nullable();
            $table->date('paid_at')->nullable();
            $table->string('transfer_reference', 255)->nullable();
            $table->foreignId('proof_file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->string('payment_status', 30)->default('pending_verification');
            $table->foreignId('reviewed_by')->nullable()->constrained('accounts')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('verified_transaction_reference', 255)->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['ukt_registration_id', 'payment_status']);
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
