<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Template judul/pesan notifikasi yang dikelola Admin
     * (MIGRATION-PLAN Tahap 5, 5.2; DATABASE-DICTIONARY §7.3;
     * API-CONTRACTS N6–N7). Hanya untuk notifikasi in-app (U-013).
     */
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('template_key', 100)->unique();
            $table->string('title', 255);
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
    }
};
