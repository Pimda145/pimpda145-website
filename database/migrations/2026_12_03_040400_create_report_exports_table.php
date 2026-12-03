<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catatan ekspor laporan (R7/R8, API-CONTRACTS §8.7).
     *
     * TAMBAHAN di luar MIGRATION-PLAN Tahap 5: kontrak R7/R8
     * mensyaratkan ekspor tercatat dengan ID, status, dan tautan unduh
     * sementara — rencana migrasi tidak menyediakan tabel untuk itu.
     * Tabel ini hanya menyimpan metadata ekspor (bukan isi laporan);
     * file CSV disimpan di storage privat dengan URL unduh bertanda
     * tangan yang kedaluwarsa. Ekspor sensitif diaudit (`export.sensitive`).
     */
    public function up(): void
    {
        Schema::create('report_exports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('requested_by')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->string('type', 50);
            $table->string('format', 10)->default('csv');
            $table->json('filters')->nullable();
            $table->string('status', 30)->default('completed');
            $table->string('storage_path', 255)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedInteger('row_count')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['requested_by', 'created_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_exports');
    }
};
