<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penulis tambahan jurnal (DATABASE-DICTIONARY.md §4.5, MIGRATION-PLAN 3.5).
 * Penulis utama tetap di `journals.author_account_id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_authors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->unsignedInteger('author_order')->default(0);
            $table->timestamps();

            $table->unique(['journal_id', 'account_id']);
            $table->index('account_id');
            $table->index('author_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_authors');
    }
};
