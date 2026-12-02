<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cabang latihan (DATABASE-DICTIONARY.md §2.1).
 * Pelatih/penanggung jawab memakai identitas anggota yang sudah ada —
 * tidak ada profil duplikat (data-model §3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->string('branch_code', 50)->unique();
            $table->string('name', 255);
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('contact', 255)->nullable();
            $table->text('schedule_text')->nullable();
            $table->string('status', 30)->default('active');
            $table->boolean('public_visibility')->default(false);
            $table->foreignId('created_by')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('public_visibility');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
