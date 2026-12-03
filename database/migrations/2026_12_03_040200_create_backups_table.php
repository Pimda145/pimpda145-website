<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catatan metadata backup database + file privat — BUKAN isi backup
     * itu sendiri (MIGRATION-PLAN Tahap 5, 5.5; DATABASE-DICTIONARY
     * §7.4). File backup disimpan di storage privat di luar web root.
     * Kolom `storage_path` adalah tambahan terhadap kamus: metadata
     * lokasi file agar backup dapat diverifikasi/diunduh Admin.
     * RPO/RTO menunggu U-015 (tanpa angka).
     */
    public function up(): void
    {
        Schema::create('backups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->string('scope', 50);
            $table->string('version', 50)->nullable();
            $table->string('storage_path', 255)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('status', 30)->default('completed');
            $table->text('failure_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
    }
};
