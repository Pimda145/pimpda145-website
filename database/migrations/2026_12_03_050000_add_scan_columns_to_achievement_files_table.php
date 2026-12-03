<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Versi scan bukti prestasi (revisi Task 1, 2026-12-03).
 *
 * - `scanned_file_asset_id`: FileAsset turunan "mirip scan" (berwarna)
 *   dari foto bukti; NULL untuk dokumen non-foto (PDF/dokumen tetap
 *   memakai file asli) atau bila pembuatan scan gagal.
 * - `rotation_degrees`: total rotasi manual (90/180/270) yang diterapkan
 *   pada versi scan, 0–270.
 *
 * File asli TIDAK pernah diubah/di-overwrite: ia tetap master/arsip di
 * storage privat dan tidak ditampilkan di UI normal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('achievement_files', function (Blueprint $table): void {
            $table->foreignId('scanned_file_asset_id')->nullable()->after('file_asset_id')
                ->constrained('file_assets')->nullOnDelete();
            $table->unsignedSmallInteger('rotation_degrees')->default(0)->after('scanned_file_asset_id');
        });
    }

    public function down(): void
    {
        Schema::table('achievement_files', function (Blueprint $table): void {
            $table->dropForeign(['scanned_file_asset_id']);
            $table->dropColumn(['scanned_file_asset_id', 'rotation_degrees']);
        });
    }
};
