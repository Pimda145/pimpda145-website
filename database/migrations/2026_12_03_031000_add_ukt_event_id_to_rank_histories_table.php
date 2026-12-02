<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom FK yang ditunda dari Tahap 1 (MIGRATION-PLAN 4.9a): riwayat
 * tingkatan menunjuk event UKT yang mendasarinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rank_histories', function (Blueprint $table): void {
            $table->foreignId('ukt_event_id')->nullable()->after('to_level_id')
                ->constrained('ukt_events')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rank_histories', function (Blueprint $table): void {
            $table->dropForeign(['ukt_event_id']);
            $table->dropColumn('ukt_event_id');
        });
    }
};
