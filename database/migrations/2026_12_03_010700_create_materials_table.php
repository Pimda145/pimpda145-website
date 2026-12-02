<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Materi pembelajaran (DATABASE-DICTIONARY.md §3.2).
 * `target_levels` menyimpan daftar kode klasifikasi (JSON array);
 * kosong berarti seluruh anggota aktif. Hanya status `published`
 * (dan dalam masa berlaku) yang tampil sesuai audience.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->nullable()
                ->constrained('material_categories')->nullOnDelete();
            $table->foreignId('author_account_id')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->text('body')->nullable();
            $table->json('target_levels')->nullable();
            $table->boolean('is_required')->default(false);
            $table->string('status', 30)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'status']);
            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
