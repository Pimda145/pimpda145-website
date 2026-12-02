<?php

use App\Http\Controllers\Admin\LevelController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
 * Routes web — Tahap 04 (fondasi) + Tahap 05 (keanggotaan & dashboard).
 * Publik: beranda + login/reset. Portal/Admin: dashboard, profil sendiri,
 * dan panel Admin (A-01 s.d. A-06) — semua memeriksa permission di backend.
 */

Route::get('/', function () {
    return view('home');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'requestReset'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/ganti-password', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/ganti-password', [AuthController::class, 'changePassword'])->name('password.change.store');

    // Dashboard per klasifikasi (M-01): Admin diarahkan ke /admin.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profil sendiri (M-12).
    Route::get('/profil-saya', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profil-saya/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil-saya', [ProfileController::class, 'update'])->name('profile.update');

    // Panel Admin — memerlukan `admin.access` (diperiksa backend).
    Route::prefix('admin')->middleware('can:admin.access')->group(function (): void {
        Route::get('/', [DashboardController::class, 'admin'])->name('admin.dashboard');

        // Anggota (A-02, A-03, A-04).
        Route::get('/anggota', [AdminMemberController::class, 'index'])->name('admin.members.index');
        Route::get('/anggota/baru', [AdminMemberController::class, 'create'])->name('admin.members.create');
        Route::post('/anggota', [AdminMemberController::class, 'store'])->name('admin.members.store');
        Route::get('/anggota/{member}', [AdminMemberController::class, 'show'])->name('admin.members.show');
        Route::get('/anggota/{member}/edit', [AdminMemberController::class, 'edit'])->name('admin.members.edit');
        Route::patch('/anggota/{member}', [AdminMemberController::class, 'update'])->name('admin.members.update');
        Route::post('/anggota/{member}/suspend', [AdminMemberController::class, 'suspend'])->name('admin.members.suspend');
        Route::post('/anggota/{member}/activate', [AdminMemberController::class, 'activate'])->name('admin.members.activate');
        Route::post('/anggota/{member}/archive', [AdminMemberController::class, 'archive'])->name('admin.members.archive');
        Route::post('/anggota/{member}/reset-password', [AdminMemberController::class, 'resetPassword'])->name('admin.members.reset-password');

        // Tingkatan & hak akses (A-06).
        Route::get('/tingkatan', [LevelController::class, 'index'])->name('admin.levels.index');
        Route::get('/tingkatan/{level}', [LevelController::class, 'show'])->name('admin.levels.show');
        Route::get('/anggota/{member}/izin', [LevelController::class, 'memberPermissions'])->name('admin.members.permissions');
    });
});
