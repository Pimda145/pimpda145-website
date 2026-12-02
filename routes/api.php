<?php

use App\Http\Controllers\ApiAuthController;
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

    // Anggota — fondasi Tahap 04 (M3 + reset password Admin)
    Route::get('/members/{member}', [ApiMemberController::class, 'show'])->name('api.members.show');
    Route::post('/members/{account}/reset-password', [ApiMemberController::class, 'resetPassword'])
        ->name('api.members.reset-password');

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
