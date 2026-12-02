<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Event UKT (DATABASE-DICTIONARY.md §4, MIGRATION-PLAN 4.1, ERD §4).
 * `event_type`: Pimda | Cabang. `fee`/`quota` nullable — konfigurasi
 * per event, TIDAK ada nilai default yang mengikat (U-009, U-010).
 * `eligibility_config` / `scoring_config` JSON nullable (U-005, U-006).
 * `event_status`: draft, published, registration_closed, in_progress,
 * review, completed, archived.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ukt_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_code', 50)->unique();
            $table->string('event_type', 20);
            $table->string('title', 255);
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('organizer_ref', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('location', 255)->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->dateTime('registration_open_at')->nullable();
            $table->dateTime('registration_close_at')->nullable();
            $table->decimal('fee', 15, 2)->nullable();
            $table->unsignedInteger('quota')->nullable();
            $table->text('requirements')->nullable();
            $table->json('eligibility_config')->nullable();
            $table->json('scoring_config')->nullable();
            $table->string('event_status', 30)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->foreignId('created_by')->constrained('accounts')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['event_type', 'event_status']);
            $table->index('registration_open_at');
            $table->index('registration_close_at');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ukt_events');
    }
};
