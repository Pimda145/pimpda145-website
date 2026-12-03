<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penyimpanan kunci idempotency + hasil operasi (MIGRATION-PLAN
     * Tahap 5, 5.6; DATABASE-DICTIONARY §7.5; API-CONTRACTS §4.2).
     * Dipakai bersama kolom `exam_attempts.idempotency_key` dan
     * `payments.idempotency_key` (pencarian cepat per operasi); tabel
     * ini menyimpan hasil operasi agar retry mengembalikan hasil yang
     * sama. `response_body` tidak boleh berisi secret atau data pribadi
     * lengkap.
     */
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->string('idempotency_key', 255)->unique();
            $table->foreignId('account_id')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->string('operation', 100);
            $table->text('response_body')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index('account_id');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
