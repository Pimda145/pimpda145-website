<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('level_id')->constrained('member_levels')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->boolean('is_allowed')->default(true);
            $table->timestamps();

            $table->unique(['level_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('level_permissions');
    }
};
