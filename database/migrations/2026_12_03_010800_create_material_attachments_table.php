<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lampiran materi (DATABASE-DICTIONARY.md §3.3). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('material_id')->constrained('materials')->cascadeOnDelete();
            $table->foreignId('file_asset_id')->constrained('file_assets')->restrictOnDelete();
            $table->string('label', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['material_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_attachments');
    }
};
