<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Akun login. NBDTS (`n.145`) unik + permanen (D-002, D-003).
     * Password hanya sebagai hash di `password_hash` (D-016).
     *
     * Catatan: DATABASE-DICTIONARY §1.1 menetapkan status sebagai
     * VARCHAR(30) + CHECK. CHECK constraint tidak ditulis di migration ini
     * agar migration berjalan identik di MySQL dan SQLite (test); validasi
     * nilai status ditegakkan di Account::STATUSES + AccountService
     * (transisi status hanya lewat service, diaudit).
     */
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('nbdts', 20)->unique();
            $table->string('password_hash', 255);
            $table->string('account_status', 30)->default('pending_activation');
            $table->dateTime('last_login_at')->nullable();
            $table->dateTime('password_changed_at')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->string('recovery_contact', 255)->nullable();
            $table->dateTime('recovery_contact_verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('account_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
