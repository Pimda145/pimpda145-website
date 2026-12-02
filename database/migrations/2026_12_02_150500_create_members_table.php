<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Profil anggota. Satu profil per akun; NBDTS tidak diduplikasi di
     * tabel ini — dibaca lewat join ke `accounts`.
     */
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->unique()
                ->constrained('accounts')->restrictOnDelete();
            $table->foreignId('current_level_id')
                ->constrained('member_levels')->restrictOnDelete();
            $table->string('full_name', 255);
            $table->string('photo_path', 255)->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('education_name', 255)->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('membership_status', 30)->default('active');
            $table->date('joined_at')->nullable();
            $table->string('emergency_contact_name', 255)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('guardian_name', 255)->nullable();
            $table->string('guardian_contact', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['current_level_id', 'membership_status']);
            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
