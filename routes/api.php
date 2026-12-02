<?php

use App\Http\Controllers\ApiAuthController;
use App\Http\Controllers\ApiLevelController;
use App\Http\Controllers\ApiMemberController;
use App\Http\Controllers\ApiPermissionController;
use Illuminate\Support\Facades\Route;

/*
 * API JSON internal `/api/v1` (API-CONTRACTS.md).
 * Memakai guard session web + CSRF yang sama dengan web (bukan token
 * bearer). Tidak ada API publik di rilis awal.
 * Envelope response: { success, data, meta, errors } (§3.1).
 */

Route::prefix('v1')->middleware(['auth', 'account.active'])->group(function (): void {
    // Auth (A1–A7)
    Route::get('/auth/me', [ApiAuthController::class, 'me'])->name('api.auth.me');
    Route::post('/auth/logout', [ApiAuthController::class, 'logout'])->name('api.auth.logout');

    // Profil sendiri (M11–M12) — sebelum route /members/{member} agar
    // tidak tertukar dengan binding parameter.
    Route::get('/profile', [ApiMemberController::class, 'profile'])->name('api.profile.show');
    Route::patch('/profile', [ApiMemberController::class, 'updateProfile'])->name('api.profile.update');

    // Anggota (M1–M10) — Tahap 05
    Route::get('/members', [ApiMemberController::class, 'index'])
        ->middleware('can:member.view')
        ->name('api.members.index');
    Route::post('/members', [ApiMemberController::class, 'store'])
        ->middleware('can:member.create')
        ->name('api.members.store');
    Route::post('/members/duplicate-check', [ApiMemberController::class, 'duplicateCheck'])
        ->middleware('can:member.create')
        ->name('api.members.duplicate-check');
    Route::get('/members/{member}', [ApiMemberController::class, 'show'])->name('api.members.show');
    Route::patch('/members/{member}', [ApiMemberController::class, 'update'])->name('api.members.update');
    Route::post('/members/{member}/suspend', [ApiMemberController::class, 'suspend'])->name('api.members.suspend');
    Route::post('/members/{member}/activate', [ApiMemberController::class, 'activate'])->name('api.members.activate');
    Route::post('/members/{member}/archive', [ApiMemberController::class, 'archive'])->name('api.members.archive');
    Route::get('/members/{member}/rank-history', [ApiMemberController::class, 'rankHistory'])->name('api.members.rank-history');
    Route::post('/members/{account}/reset-password', [ApiMemberController::class, 'resetPassword'])
        ->name('api.members.reset-password');

    // Klasifikasi (L1, L3 — baca saja; L2/L4 tidak diimplementasikan, D-005)
    Route::get('/levels', [ApiLevelController::class, 'index'])->name('api.levels.index');
    Route::get('/levels/{level}', [ApiLevelController::class, 'show'])->name('api.levels.show');

    // Permission teknis (L5–L10) — seluruhnya memakai `permission.manage`
    Route::get('/permissions', [ApiPermissionController::class, 'index'])
        ->middleware('can:permission.manage')
        ->name('api.permissions.index');
    Route::get('/levels/{level}/permissions', [ApiPermissionController::class, 'levelPermissions'])
        ->middleware('can:permission.manage')
        ->name('api.levels.permissions');
    Route::put('/levels/{level}/permissions', [ApiPermissionController::class, 'updateLevelPermissions'])
        ->middleware('can:permission.manage')
        ->name('api.levels.permissions.update');
    Route::get('/members/{account}/permissions/effective', [ApiPermissionController::class, 'effective'])
        ->middleware('can:permission.manage')
        ->name('api.members.permissions.effective');
    Route::post('/members/{account}/permissions/overrides', [ApiPermissionController::class, 'storeOverride'])
        ->middleware('can:permission.manage')
        ->name('api.members.permissions.overrides.store');
    Route::delete('/members/{account}/permissions/overrides/{override}', [ApiPermissionController::class, 'destroyOverride'])
        ->middleware('can:permission.manage')
        ->name('api.members.permissions.overrides.destroy');
});
