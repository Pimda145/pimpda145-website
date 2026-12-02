<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom FK yang ditunda dari Tahap 3 (MIGRATION-PLAN 4.9b + ERD §4):
 * sertifikat menunjuk event UKT dan hasil UKT yang mendasarinya.
 * Dibuat setelah `ukt_events` dan `ukt_results` ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->foreignId('ukt_event_id')->nullable()->after('file_asset_id')
                ->constrained('ukt_events')->nullOnDelete();
            $table->foreignId('ukt_result_id')->nullable()->after('ukt_event_id')
                ->constrained('ukt_results')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->dropForeign(['ukt_event_id']);
            $table->dropColumn('ukt_event_id');
            $table->dropForeign(['ukt_result_id']);
            $table->dropColumn('ukt_result_id');
        });
    }
};
