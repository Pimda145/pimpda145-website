<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Afiliasi anggota ke cabang — histori dipertahankan
 * (DATABASE-DICTIONARY.md §2.2).
 *
 * Penyimpangan kecil dari kamus yang didokumentasikan: kolom `role`
 * (member/coach/assistant_coach) ditambahkan agar pelatih dapat ditautkan
 * dengan memakai identitas anggota yang sudah ada, tanpa profil duplikat
 * (data-model §3; PHASE-06 poin 5). Pindah cabang menutup afiliasi lama
 * dan membuka yang baru dalam satu transaksi; default sementara U-012:
 * satu afiliasi aktif per anggota (ditegakkan di aplikasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 30)->default('active');
            $table->string('role', 30)->default('member');
            $table->boolean('is_primary')->default(false);
            $table->foreignId('recorded_by')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->timestamps();

            $table->index(['branch_id', 'status']);
            $table->index(['member_id', 'status']);
            $table->index('start_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_memberships');
    }
};
