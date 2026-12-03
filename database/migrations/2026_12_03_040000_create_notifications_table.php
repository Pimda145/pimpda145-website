<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Notifikasi in-app (MIGRATION-PLAN Tahap 5, 5.1;
     * DATABASE-DICTIONARY §6.1; API-CONTRACTS §8.8).
     * Kanal eksternal (email/WhatsApp/SMS) menunggu U-013 — rilis awal
     * in-app saja.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('recipient_account_id')
                ->constrained('accounts')->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('title', 255);
            $table->text('body')->nullable();
            $table->string('related_type', 100)->nullable();
            $table->string('related_id', 50)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['recipient_account_id', 'read_at']);
            $table->index('type');
            $table->index(['related_type', 'related_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
