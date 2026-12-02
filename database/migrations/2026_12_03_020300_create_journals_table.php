<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jurnal/penelitian Kader/Pendekar (DATABASE-DICTIONARY.md §4.4,
 * MIGRATION-PLAN 3.4). Dokumen disimpan sebagai satu `file_asset_id`
 * (privat) — tidak ada tabel `journal_files` di ERD/kamus/rencana.
 * `review_status`: draft, submitted, approved, needs_revision, archived.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('title', 255);
            $table->string('category', 100)->nullable();
            $table->text('abstract')->nullable();
            $table->text('body')->nullable();
            $table->text('references_text')->nullable();
            $table->foreignId('file_asset_id')->nullable()->constrained('file_assets')->nullOnDelete();
            $table->date('publication_date')->nullable();
            $table->string('review_status', 30)->default('draft');
            $table->foreignId('reviewer_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('author_account_id');
            $table->index('review_status');
            $table->index('category');
            $table->index('publication_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
