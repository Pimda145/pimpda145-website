<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penugasan peran fungsional UKT per event (MIGRATION-PLAN 4.1c).
 * `role`: examiner | reviewer | approver. Penugasan memakai permission
 * teknis + penunjukan per akun/event — TANPA nama/jabatan karangan
 * (U-011, N-003). Satu akun tidak boleh merangkap peran pada hasil
 * UKT yang sama (ditegakkan di UktService, bukan di skema).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ukt_event_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ukt_event_id')->constrained('ukt_events')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('role', 30);
            $table->foreignId('assigned_by')->constrained('accounts')->restrictOnDelete();
            $table->dateTime('assigned_at')->nullable();
            $table->timestamps();

            $table->unique(['ukt_event_id', 'account_id', 'role']);
            $table->index(['ukt_event_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ukt_event_assignments');
    }
};
