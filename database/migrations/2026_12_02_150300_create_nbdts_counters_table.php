<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Counter satu baris untuk allocator NBDTS (id selalu 1).
     * Dibaca dengan `SELECT ... FOR UPDATE` selama alokasi (ERD.md §5).
     */
    public function up(): void
    {
        Schema::create('nbdts_counters', function (Blueprint $table): void {
            $table->tinyInteger('id', false, true)->primary();
            $table->unsignedBigInteger('next_number')->default(1);
            $table->timestamp('updated_at')->nullable();
        });

        // Inisialisasi baris counter (id=1) di migrasi, BUKAN secara lazy
        // saat alokasi pertama: bila 10 proses mengalokasikan bersamaan
        // pada database segar, semuanya akan mencoba INSERT id=1 dan
        // deadlock (ditemukan oleh NbdtsConcurrencyTest, 2026-12-02).
        // Dengan baris yang sudah ada, alokasi hanya mengunci baris
        // tersebut (`SELECT ... FOR UPDATE`) dan antre dengan tertib.
        DB::table('nbdts_counters')->insert([
            'id' => 1,
            'next_number' => 1,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('nbdts_counters');
    }
};
