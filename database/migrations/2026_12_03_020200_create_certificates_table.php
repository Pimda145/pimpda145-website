<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sertifikat anggota (DATABASE-DICTIONARY.md §4.3, MIGRATION-PLAN 3.3).
 * `certificate_number` nullable — format resmi menunggu U-017, jadi
 * TIDAK diberi unique constraint (kamus: keunikan berlaku bila format
 * resmi sudah diputuskan). `verification_token` TIDAK pernah diisi pada
 * Tahap 07 — verifikasi publik/QR belum disetujui (U-017, backlog).
 * Kolom `ukt_result_id` TIDAK dibuat di sini: tabel `ukt_results` baru
 * ada di Tahap 08; kolom itu ditambahkan bersama `ukt_event_id` di
 * Tahap 08 (MIGRATION-PLAN 4.9b).
 * `verification_status`: draft, pending_verification, verified,
 * needs_revision, rejected, revoked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('certificate_type', 50);
            $table->string('title', 255);
            $table->string('issuer', 255)->nullable();
            $table->date('issue_date')->nullable();
            $table->string('certificate_number', 100)->nullable();
            $table->foreignId('file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->string('verification_status', 30)->default('draft');
            $table->string('verification_token', 100)->nullable()->unique();
            $table->foreignId('verified_by')->nullable()->constrained('accounts')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('member_id');
            $table->index('certificate_type');
            $table->index('verification_status');
            $table->index('issue_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
