<?php

use App\Http\Controllers\ApiAchievementController;
use App\Http\Controllers\ApiActivityController;
use App\Http\Controllers\ApiAnnouncementController;
use App\Http\Controllers\ApiAuthController;
use App\Http\Controllers\ApiBranchController;
use App\Http\Controllers\ApiCertificateController;
use App\Http\Controllers\ApiFileController;
use App\Http\Controllers\ApiGalleryController;
use App\Http\Controllers\ApiJournalController;
use App\Http\Controllers\ApiLevelController;
use App\Http\Controllers\ApiMaterialController;
use App\Http\Controllers\ApiMemberController;
use App\Http\Controllers\ApiPermissionController;
use App\Http\Controllers\ApiPublicController;
use Illuminate\Support\Facades\Route;

/*
 * API JSON internal `/api/v1` (API-CONTRACTS.md).
 * Memakai guard session web + CSRF yang sama dengan web (bukan token
 * bearer). Endpoint publik P1–P7 (Tahap 06) tidak memakai `auth`, hanya
 * konten terbit dan tanpa data pribadi. Envelope response:
 * { success, data, meta, errors } (§3.1).
 */

// API publik (P1–P7) — Tahap 06; rate-limited, tanpa login.
Route::prefix('v1/public')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/branches', [ApiPublicController::class, 'branches'])->name('api.public.branches');
    Route::get('/activities', [ApiPublicController::class, 'activities'])->name('api.public.activities');
    Route::get('/activities/{activity}', [ApiPublicController::class, 'activity'])->name('api.public.activities.show');
    Route::get('/gallery/albums', [ApiPublicController::class, 'albums'])->name('api.public.gallery.albums');
    Route::get('/gallery/albums/{album}', [ApiPublicController::class, 'album'])->name('api.public.gallery.albums.show');
    Route::get('/announcements', [ApiPublicController::class, 'announcements'])->name('api.public.announcements');
    Route::get('/statistics', [ApiPublicController::class, 'statistics'])->name('api.public.statistics');
});

// Unduhan file — TANPA middleware `auth`: aset publik boleh diunduh tamu,
// aset privat tetap ditolak bila tidak login / tidak berhak (diperiksa di
// ApiFileController via FileService::canDownload).
Route::prefix('v1')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/files/{asset}', [ApiFileController::class, 'download'])->name('api.files.download');
});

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

    // Cabang & pembinaan (B1–B20) — Tahap 06
    Route::get('/branches', [ApiBranchController::class, 'index'])
        ->middleware('can:branch.view')
        ->name('api.branches.index');
    Route::post('/branches', [ApiBranchController::class, 'store'])
        ->middleware('can:branch.create')
        ->name('api.branches.store');
    Route::get('/branches/{branch}', [ApiBranchController::class, 'show'])
        ->middleware('can:branch.view')
        ->name('api.branches.show');
    Route::patch('/branches/{branch}', [ApiBranchController::class, 'update'])
        ->middleware('can:branch.edit')
        ->name('api.branches.update');
    Route::post('/branches/{branch}/archive', [ApiBranchController::class, 'archive'])
        ->middleware('can:branch.archive')
        ->name('api.branches.archive');
    Route::get('/branches/{branch}/roster', [ApiBranchController::class, 'roster'])->name('api.branches.roster');
    Route::post('/branches/{branch}/roster', [ApiBranchController::class, 'addToRoster'])->name('api.branches.roster.store');
    Route::post('/branches/{branch}/roster/{membership}/move', [ApiBranchController::class, 'moveMember'])->name('api.branches.roster.move');
    Route::post('/branches/{branch}/roster/{membership}/remove', [ApiBranchController::class, 'removeFromRoster'])->name('api.branches.roster.remove');
    Route::get('/branches/{branch}/roster-history', [ApiBranchController::class, 'rosterHistory'])->name('api.branches.roster-history');
    Route::get('/branches/{branch}/sessions', [ApiBranchController::class, 'sessions'])
        ->middleware('can:branch.view')
        ->name('api.branches.sessions.index');
    Route::post('/branches/{branch}/sessions', [ApiBranchController::class, 'storeSession'])->name('api.branches.sessions.store');
    Route::patch('/branches/{branch}/sessions/{session}', [ApiBranchController::class, 'updateSession'])->name('api.branches.sessions.update');
    Route::post('/branches/{branch}/sessions/{session}/cancel', [ApiBranchController::class, 'cancelSession'])->name('api.branches.sessions.cancel');
    Route::post('/branches/{branch}/sessions/{session}/attendance', [ApiBranchController::class, 'recordAttendance'])->name('api.branches.sessions.attendance.store');
    Route::patch('/attendance/{record}', [ApiBranchController::class, 'updateAttendance'])->name('api.attendance.update');
    Route::get('/branches/{branch}/evaluations', [ApiBranchController::class, 'evaluations'])
        ->name('api.branches.evaluations.index');
    Route::post('/branches/{branch}/evaluations', [ApiBranchController::class, 'storeEvaluation'])->name('api.branches.evaluations.store');
    Route::patch('/evaluations/{evaluation}', [ApiBranchController::class, 'updateEvaluation'])->name('api.evaluations.update');
    Route::get('/branches/{branch}/report', [ApiBranchController::class, 'report'])
        ->middleware('can:branch.report.view')
        ->name('api.branches.report');

    // Materi (C1–C12) — Tahap 06
    Route::get('/materials', [ApiMaterialController::class, 'index'])
        ->middleware('can:material.view')
        ->name('api.materials.index');
    Route::get('/materials/categories', [ApiMaterialController::class, 'categories'])
        ->middleware('can:material.view')
        ->name('api.materials.categories.index');
    Route::post('/materials/categories', [ApiMaterialController::class, 'storeCategory'])
        ->middleware('can:content.create')
        ->name('api.materials.categories.store');
    Route::patch('/materials/categories/{category}', [ApiMaterialController::class, 'updateCategory'])
        ->middleware('can:content.create')
        ->name('api.materials.categories.update');
    Route::delete('/materials/categories/{category}', [ApiMaterialController::class, 'destroyCategory'])
        ->middleware('can:content.create')
        ->name('api.materials.categories.destroy');
    Route::get('/materials/{material}', [ApiMaterialController::class, 'show'])->name('api.materials.show');
    Route::post('/materials', [ApiMaterialController::class, 'store'])
        ->middleware('can:content.create')
        ->name('api.materials.store');
    Route::patch('/materials/{material}', [ApiMaterialController::class, 'update'])
        ->middleware('can:content.create')
        ->name('api.materials.update');
    Route::post('/materials/{material}/publish', [ApiMaterialController::class, 'publish'])
        ->middleware('can:content.publish')
        ->name('api.materials.publish');
    Route::post('/materials/{material}/archive', [ApiMaterialController::class, 'archive'])
        ->middleware('can:content.create')
        ->name('api.materials.archive');
    Route::get('/materials/{material}/attachments', [ApiMaterialController::class, 'attachments'])->name('api.materials.attachments.index');
    Route::post('/materials/{material}/attachments', [ApiMaterialController::class, 'attachFile'])
        ->middleware('can:content.create')
        ->name('api.materials.attachments.store');
    Route::post('/materials/{material}/progress', [ApiMaterialController::class, 'markProgress'])
        ->middleware('can:material.view')
        ->name('api.materials.progress');

    // Kegiatan (C13–C21) — Tahap 06
    Route::get('/activities', [ApiActivityController::class, 'index'])->name('api.activities.index');
    Route::get('/activities/categories', [ApiActivityController::class, 'categories'])->name('api.activities.categories.index');
    Route::post('/activities/categories', [ApiActivityController::class, 'storeCategory'])->name('api.activities.categories.store');
    Route::get('/activities/{activity}', [ApiActivityController::class, 'show'])->name('api.activities.show');
    Route::post('/activities', [ApiActivityController::class, 'store'])
        ->middleware('can:activity.manage')
        ->name('api.activities.store');
    Route::patch('/activities/{activity}', [ApiActivityController::class, 'update'])
        ->middleware('can:activity.manage')
        ->name('api.activities.update');
    Route::post('/activities/{activity}/publish', [ApiActivityController::class, 'publish'])->name('api.activities.publish');
    Route::post('/activities/{activity}/archive', [ApiActivityController::class, 'archive'])->name('api.activities.archive');
    Route::get('/activities/{activity}/registrations', [ApiActivityController::class, 'registrations'])->name('api.activities.registrations.index');
    Route::post('/activities/{activity}/register', [ApiActivityController::class, 'register'])->name('api.activities.register');
    Route::post('/activities/{activity}/registrations/{registration}/cancel', [ApiActivityController::class, 'cancelRegistration'])->name('api.activities.registrations.cancel');
    Route::post('/activities/{activity}/attendance', [ApiActivityController::class, 'recordAttendance'])->name('api.activities.attendance.store');

    // Pengumuman (C22–C27) — Tahap 06
    Route::get('/announcements', [ApiAnnouncementController::class, 'index'])->name('api.announcements.index');
    Route::get('/announcements/{announcement}', [ApiAnnouncementController::class, 'show'])->name('api.announcements.show');
    Route::post('/announcements', [ApiAnnouncementController::class, 'store'])
        ->middleware('can:announcement.manage')
        ->name('api.announcements.store');
    Route::patch('/announcements/{announcement}', [ApiAnnouncementController::class, 'update'])
        ->middleware('can:announcement.manage')
        ->name('api.announcements.update');
    Route::post('/announcements/{announcement}/publish', [ApiAnnouncementController::class, 'publish'])->name('api.announcements.publish');
    Route::post('/announcements/{announcement}/archive', [ApiAnnouncementController::class, 'archive'])->name('api.announcements.archive');

    // Galeri (C28–C35) — Tahap 06
    Route::get('/gallery/albums', [ApiGalleryController::class, 'index'])->name('api.gallery.albums.index');
    Route::get('/gallery/albums/{album}', [ApiGalleryController::class, 'show'])->name('api.gallery.albums.show');
    Route::post('/gallery/albums', [ApiGalleryController::class, 'store'])
        ->middleware('can:gallery.manage')
        ->name('api.gallery.albums.store');
    Route::patch('/gallery/albums/{album}', [ApiGalleryController::class, 'update'])
        ->middleware('can:gallery.manage')
        ->name('api.gallery.albums.update');
    Route::post('/gallery/albums/{album}/publish', [ApiGalleryController::class, 'publish'])->name('api.gallery.albums.publish');
    Route::get('/gallery/albums/{album}/items', [ApiGalleryController::class, 'items'])->name('api.gallery.albums.items.index');
    Route::post('/gallery/albums/{album}/items', [ApiGalleryController::class, 'addItem'])
        ->middleware('can:gallery.manage')
        ->name('api.gallery.albums.items.store');
    Route::delete('/gallery/items/{item}', [ApiGalleryController::class, 'destroyItem'])->name('api.gallery.items.destroy');

    // Prestasi (H1–H8) — Tahap 07
    Route::get('/achievements', [ApiAchievementController::class, 'index'])->name('api.achievements.index');
    Route::get('/achievements/{achievement}', [ApiAchievementController::class, 'show'])->name('api.achievements.show');
    Route::post('/achievements', [ApiAchievementController::class, 'store'])
        ->middleware('can:achievement.submit.own')
        ->name('api.achievements.store');
    Route::patch('/achievements/{achievement}', [ApiAchievementController::class, 'update'])->name('api.achievements.update');
    Route::post('/achievements/{achievement}/submit', [ApiAchievementController::class, 'submit'])->name('api.achievements.submit');
    Route::post('/achievements/{achievement}/review', [ApiAchievementController::class, 'review'])->name('api.achievements.review');
    Route::post('/achievements/{achievement}/files', [ApiAchievementController::class, 'attachFile'])->name('api.achievements.files.store');
    Route::delete('/achievements/{achievement}/files/{file}', [ApiAchievementController::class, 'deleteFile'])->name('api.achievements.files.destroy');

    // Sertifikat (H9–H15) — Tahap 07
    Route::get('/certificates', [ApiCertificateController::class, 'index'])->name('api.certificates.index');
    Route::get('/certificates/{certificate}', [ApiCertificateController::class, 'show'])->name('api.certificates.show');
    Route::post('/certificates', [ApiCertificateController::class, 'store'])
        ->middleware('can:certificate.submit.own')
        ->name('api.certificates.store');
    Route::patch('/certificates/{certificate}', [ApiCertificateController::class, 'update'])->name('api.certificates.update');
    Route::post('/certificates/{certificate}/verify', [ApiCertificateController::class, 'verify'])->name('api.certificates.verify');
    Route::post('/certificates/issue', [ApiCertificateController::class, 'issue'])
        ->middleware('can:certificate.issue')
        ->name('api.certificates.issue');
    Route::post('/certificates/{certificate}/revoke', [ApiCertificateController::class, 'revoke'])->name('api.certificates.revoke');

    // Jurnal/penelitian (H16–H21) — Tahap 07
    Route::get('/journals', [ApiJournalController::class, 'index'])->name('api.journals.index');
    Route::get('/journals/{journal}', [ApiJournalController::class, 'show'])->name('api.journals.show');
    Route::post('/journals', [ApiJournalController::class, 'store'])
        ->middleware('can:journal.submit')
        ->name('api.journals.store');
    Route::patch('/journals/{journal}', [ApiJournalController::class, 'update'])->name('api.journals.update');
    Route::post('/journals/{journal}/submit', [ApiJournalController::class, 'submit'])->name('api.journals.submit');
    Route::post('/journals/{journal}/review', [ApiJournalController::class, 'review'])->name('api.journals.review');
});
