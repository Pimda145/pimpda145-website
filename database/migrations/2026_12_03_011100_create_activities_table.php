<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kegiatan (DATABASE-DICTIONARY.md §3.6).
 * Pendaftaran online diaktifkan per kegiatan (`registration_enabled`,
 * U-018); kuota opsional ditegakkan di transaksi agar tidak terlampaui.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->nullable()
                ->constrained('activity_categories')->nullOnDelete();
            $table->foreignId('created_by')->nullable()
                ->constrained('accounts')->nullOnDelete();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->text('description')->nullable();
            $table->string('organizer', 255)->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('location', 255)->nullable();
            $table->string('target_audience', 255)->nullable();
            $table->text('requirements')->nullable();
            $table->string('contact_info', 255)->nullable();
            $table->boolean('registration_enabled')->default(false);
            $table->unsignedInteger('quota')->nullable();
            $table->dateTime('registration_open_at')->nullable();
            $table->dateTime('registration_close_at')->nullable();
            $table->string('status', 30)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'status']);
            $table->index(['starts_at', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
