<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Klasifikasi keanggotaan gabungan tingkatan/jabatan (D-004, D-005):
     * 15 klasifikasi. Bukan tabel jabatan organisasi terpisah.
     */
    public function up(): void
    {
        Schema::create('member_levels', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('group_name', 30);
            $table->unsignedInteger('ordinal')->default(0);
            $table->unsignedTinyInteger('melati_count')->nullable();
            $table->string('melati_color', 30)->nullable();
            $table->string('melati_design_ref', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['group_name', 'ordinal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_levels');
    }
};
