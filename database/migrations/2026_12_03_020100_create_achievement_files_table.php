<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * File bukti prestasi (DATABASE-DICTIONARY.md §4.2, MIGRATION-PLAN 3.2).
 * Bukti bersifat privat; file fisik dicatat di `file_assets`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievement_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('achievement_id')->constrained('achievements')->cascadeOnDelete();
            $table->foreignId('file_asset_id')->constrained('file_assets')->restrictOnDelete();
            $table->dateTime('uploaded_at');
            $table->timestamps();

            $table->index('achievement_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievement_files');
    }
};
