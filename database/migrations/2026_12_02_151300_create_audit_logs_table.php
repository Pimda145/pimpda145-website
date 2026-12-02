<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log audit tindakan sensitif.
     *
     * Ditarik maju dari MIGRATION-PLAN Tahap 5 (5.3) ke Tahap 04 karena
     * prompt Tahap 04 mewajibkan audit untuk perubahan akun, level, dan
     * permission — audit tidak dapat diimplementasikan tanpa tabel ini.
     * Log bersifat append-only: tidak ada `updated_at`, dan tidak pernah
     * dihapus/diubah oleh pengguna.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_account_id')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->string('action', 100);
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('before_summary')->nullable();
            $table->json('after_summary')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['entity_type', 'entity_id']);
            $table->index(['actor_account_id', 'created_at']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
