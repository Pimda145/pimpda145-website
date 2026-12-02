<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Metadata file terpusat (DATABASE-DICTIONARY.md §6.5).
 * Isi file disimpan di storage privat/publik dengan kunci acak;
 * tabel ini hanya menyimpan metadata, bukan isi file.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('storage_key', 255)->unique();
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('checksum', 128)->nullable();
            $table->string('visibility', 30)->default('private');
            $table->foreignId('uploaded_by')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('visibility');
            $table->index('mime_type');
            $table->index('uploaded_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_assets');
    }
};
