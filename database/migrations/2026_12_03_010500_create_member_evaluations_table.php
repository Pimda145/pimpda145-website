<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Evaluasi/perkembangan anggota oleh penilai berwenang
 * (DATABASE-DICTIONARY.md §2.5). Rubrik/skala mengikuti struktur
 * konfigurasi yang sama dengan rubrik praktik; isi resmi menunggu U-008,
 * sehingga observasi disimpan sebagai teks bebas + tindak lanjut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()
                ->constrained('branches')->nullOnDelete();
            $table->foreignId('evaluator_id')->constrained('accounts')->restrictOnDelete();
            $table->date('evaluation_date');
            $table->text('observation')->nullable();
            $table->text('follow_up')->nullable();
            $table->string('visibility', 30)->default('private');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['member_id', 'evaluation_date']);
            $table->index(['branch_id', 'evaluation_date']);
            $table->index('visibility');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_evaluations');
    }
};
