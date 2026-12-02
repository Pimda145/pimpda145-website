<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat perubahan tingkatan — append-only.
     * Kolom `ukt_event_id` BELUM ditambahkan di sini: sesuai MIGRATION-PLAN
     * §Tahap 4 (4.9a), kolom itu dibuat setelah tabel `ukt_events` ada.
     */
    public function up(): void
    {
        Schema::create('rank_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('from_level_id')->nullable()
                ->constrained('member_levels')->restrictOnDelete();
            $table->foreignId('to_level_id')
                ->constrained('member_levels')->restrictOnDelete();
            $table->string('approval_reference', 100)->nullable();
            $table->dateTime('effective_at');
            $table->foreignId('approved_by_account_id')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rank_histories');
    }
};
