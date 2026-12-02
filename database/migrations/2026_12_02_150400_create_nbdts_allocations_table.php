<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak alokasi NBDTS. Baris `allocated` tidak pernah dihapus dan
     * tidak pernah diubah statusnya (D-003).
     */
    public function up(): void
    {
        Schema::create('nbdts_allocations', function (Blueprint $table): void {
            $table->id();
            $table->string('nbdts', 20)->unique();
            $table->foreignId('account_id')->nullable()->unique()
                ->constrained('accounts')->restrictOnDelete();
            $table->string('status', 30)->default('reserved');
            $table->dateTime('allocated_at')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nbdts_allocations');
    }
};
