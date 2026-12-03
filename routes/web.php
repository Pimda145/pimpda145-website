<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Admin\AchievementController as AdminAchievementController;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\BackupController as AdminBackupController;
use App\Http\Controllers\Admin\QueueController as AdminQueueController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\BranchController as AdminBranchController;
use App\Http\Controllers\Admin\ContentController as AdminContentController;
use App\Http\Controllers\Admin\LevelController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\UktController as AdminUktController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\UktController;
use Illuminate\Support\Facades\Route;

/*
 * Routes web — Tahap 04 (fondasi) + Tahap 05 (keanggotaan & dashboard)
 * + Tahap 06 (cabang, materi, kegiatan, galeri, pengumuman)
 * + Tahap 07 (prestasi, sertifikat, jurnal).
 * Publik: beranda + login/reset. Portal/Admin: dashboard, profil sendiri,
 * dan panel Admin (A-01 s.d. A-06) — semua memeriksa permission di backend.
 */

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/cabang', [PublicController::class, 'branches'])->name('public.branches');
Route::get('/kegiatan-publik', [PublicController::class, 'activities'])->name('public.activities');
Route::get('/kegiatan-publik/{activity:slug}', [PublicController::class, 'activity'])->name('public.activities.show');
Route::get('/galeri-publik', [PublicController::class, 'gallery'])->name('public.gallery');
Route::get('/galeri-publik/{album:slug}', [PublicController::class, 'album'])->name('public.gallery.show');
Route::get('/pengumuman-publik', [PublicController::class, 'announcements'])->name('public.announcements');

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
    Route::post('/profil-saya/foto', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');

    // Foto profil dari storage privat — penayangan terotorisasi
    // (pemilik sendiri / pemegang `member.view`); tanpa foto → 404 dan
    // view menampilkan placeholder inisial.
    Route::get('/foto-profil/{member}', [ProfilePhotoController::class, 'show'])->name('profile.photo.show');

    // Portal anggota — Cabang, Materi, Kegiatan, Galeri, Pengumuman (Tahap 06).
    Route::get('/cabang-latihan', [BranchController::class, 'index'])->name('branches.index');
    Route::get('/cabang-latihan/{branch}', [BranchController::class, 'show'])->name('branches.show');

    Route::get('/materi', [MaterialController::class, 'index'])->name('materials.index');
    Route::get('/materi/{material:slug}', [MaterialController::class, 'show'])->name('materials.show');

    Route::get('/kegiatan', [ActivityController::class, 'index'])->name('activities.index');
    Route::get('/kegiatan/{activity:slug}', [ActivityController::class, 'show'])->name('activities.show');
    Route::post('/kegiatan/{activity}/daftar', [ActivityController::class, 'register'])->name('activities.register');
    Route::post('/kegiatan/{activity}/batal', [ActivityController::class, 'cancel'])->name('activities.cancel');

    Route::get('/galeri', [GalleryController::class, 'index'])->name('gallery.index');
    Route::get('/galeri/{album:slug}', [GalleryController::class, 'show'])->name('gallery.show');

    Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/pengumuman/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');

    // Prestasi, sertifikat & jurnal (Tahap 07).
    Route::get('/prestasi', [AchievementController::class, 'index'])->name('achievements.index');
    Route::get('/prestasi/baru', [AchievementController::class, 'create'])->name('achievements.create');
    Route::post('/prestasi', [AchievementController::class, 'store'])->name('achievements.store');
    Route::get('/prestasi/{achievement}', [AchievementController::class, 'show'])->name('achievements.show');
    Route::get('/prestasi/{achievement}/edit', [AchievementController::class, 'edit'])->name('achievements.edit');
    Route::patch('/prestasi/{achievement}', [AchievementController::class, 'update'])->name('achievements.update');
    Route::post('/prestasi/{achievement}/kirim', [AchievementController::class, 'submit'])->name('achievements.submit');
    Route::post('/prestasi/{achievement}/bukti', [AchievementController::class, 'attachFile'])->name('achievements.files.store');
    Route::post('/prestasi/{achievement}/bukti/{file}/putar', [AchievementController::class, 'rotateFile'])->name('achievements.files.rotate');

    Route::get('/sertifikat', [CertificateController::class, 'index'])->name('certificates.index');
    Route::get('/sertifikat/baru', [CertificateController::class, 'create'])->name('certificates.create');
    Route::post('/sertifikat', [CertificateController::class, 'store'])->name('certificates.store');
    Route::get('/sertifikat/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');
    Route::get('/sertifikat/{certificate}/edit', [CertificateController::class, 'edit'])->name('certificates.edit');
    Route::patch('/sertifikat/{certificate}', [CertificateController::class, 'update'])->name('certificates.update');

    Route::get('/jurnal', [JournalController::class, 'index'])->name('journals.index');
    Route::get('/jurnal/baru', [JournalController::class, 'create'])->name('journals.create');
    Route::post('/jurnal', [JournalController::class, 'store'])->name('journals.store');
    Route::get('/jurnal/{journal}', [JournalController::class, 'show'])->name('journals.show');
    Route::get('/jurnal/{journal}/edit', [JournalController::class, 'edit'])->name('journals.edit');
    Route::patch('/jurnal/{journal}', [JournalController::class, 'update'])->name('journals.update');
    Route::post('/jurnal/{journal}/ajukan', [JournalController::class, 'submit'])->name('journals.submit');

    // UKT — portal anggota (Tahap 08).
    Route::get('/ukt', [UktController::class, 'index'])->name('ukt.index');
    Route::get('/ukt/{event}', [UktController::class, 'show'])->name('ukt.show');
    Route::post('/ukt/{event}/daftar', [UktController::class, 'register'])->name('ukt.register');
    Route::post('/ukt/{event}/pendaftaran/{registration}/batal', [UktController::class, 'cancel'])->name('ukt.registrations.cancel');
    Route::post('/ukt/{event}/pendaftaran/{registration}/bayar', [UktController::class, 'pay'])->name('ukt.registrations.pay');
    Route::get('/ukt/{event}/hasil', [UktController::class, 'result'])->name('ukt.result');
    Route::get('/ukt/ujian/{session}', [UktController::class, 'exam'])->name('ukt.exam');
    Route::post('/ukt/ujian/{attempt}/jawaban', [UktController::class, 'saveAnswers'])->name('ukt.exam.answers');
    Route::post('/ukt/ujian/{attempt}/kirim', [UktController::class, 'submitExam'])->name('ukt.exam.submit');

    // Notifikasi in-app (Tahap 09, F-16).
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');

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
        Route::post('/anggota/{member}/foto', [AdminMemberController::class, 'updatePhoto'])->name('admin.members.photo.update');
        Route::post('/anggota/{member}/suspend', [AdminMemberController::class, 'suspend'])->name('admin.members.suspend');
        Route::post('/anggota/{member}/activate', [AdminMemberController::class, 'activate'])->name('admin.members.activate');
        Route::post('/anggota/{member}/archive', [AdminMemberController::class, 'archive'])->name('admin.members.archive');
        Route::post('/anggota/{member}/reset-password', [AdminMemberController::class, 'resetPassword'])->name('admin.members.reset-password');

        // Tingkatan & hak akses (A-06).
        Route::get('/tingkatan', [LevelController::class, 'index'])->name('admin.levels.index');
        Route::get('/tingkatan/{level}', [LevelController::class, 'show'])->name('admin.levels.show');
        Route::get('/anggota/{member}/izin', [LevelController::class, 'memberPermissions'])->name('admin.members.permissions');

        // Cabang latihan & pembinaan (Tahap 06).
        Route::get('/cabang', [AdminBranchController::class, 'index'])->name('admin.branches.index');
        Route::get('/cabang/baru', [AdminBranchController::class, 'create'])->name('admin.branches.create');
        Route::post('/cabang', [AdminBranchController::class, 'store'])->name('admin.branches.store');
        Route::get('/cabang/{branch}', [AdminBranchController::class, 'show'])->name('admin.branches.show');
        Route::get('/cabang/{branch}/edit', [AdminBranchController::class, 'edit'])->name('admin.branches.edit');
        Route::patch('/cabang/{branch}', [AdminBranchController::class, 'update'])->name('admin.branches.update');
        Route::post('/cabang/{branch}/arsip', [AdminBranchController::class, 'archive'])->name('admin.branches.archive');
        Route::post('/cabang/{branch}/roster', [AdminBranchController::class, 'addToRoster'])->name('admin.branches.roster.store');
        Route::post('/cabang/{branch}/roster/{membership}/pindah', [AdminBranchController::class, 'moveMember'])->name('admin.branches.roster.move');
        Route::post('/cabang/{branch}/roster/{membership}/hapus', [AdminBranchController::class, 'removeFromRoster'])->name('admin.branches.roster.remove');
        Route::post('/cabang/{branch}/sesi', [AdminBranchController::class, 'storeSession'])->name('admin.branches.sessions.store');
        Route::post('/cabang/{branch}/sesi/{session}/batal', [AdminBranchController::class, 'cancelSession'])->name('admin.branches.sessions.cancel');
        Route::post('/cabang/{branch}/sesi/{session}/absensi', [AdminBranchController::class, 'recordAttendance'])->name('admin.branches.sessions.attendance.store');
        Route::post('/cabang/{branch}/evaluasi', [AdminBranchController::class, 'storeEvaluation'])->name('admin.branches.evaluations.store');

        // Materi (Tahap 06).
        Route::get('/materi', [AdminContentController::class, 'materials'])->name('admin.materials.index');
        Route::get('/materi/baru', [AdminContentController::class, 'createMaterial'])->name('admin.materials.create');
        Route::post('/materi', [AdminContentController::class, 'storeMaterial'])->name('admin.materials.store');
        Route::get('/materi/{material}', [AdminContentController::class, 'showMaterial'])->name('admin.materials.show');
        Route::get('/materi/{material}/edit', [AdminContentController::class, 'editMaterial'])->name('admin.materials.edit');
        Route::patch('/materi/{material}', [AdminContentController::class, 'updateMaterial'])->name('admin.materials.update');
        Route::post('/materi/{material}/terbit', [AdminContentController::class, 'publishMaterial'])->name('admin.materials.publish');
        Route::post('/materi/{material}/arsip', [AdminContentController::class, 'archiveMaterial'])->name('admin.materials.archive');
        Route::post('/materi/{material}/lampiran', [AdminContentController::class, 'attachMaterialFile'])->name('admin.materials.attachments.store');
        Route::post('/materi/kategori', [AdminContentController::class, 'storeMaterialCategory'])->name('admin.materials.categories.store');

        // Kegiatan (Tahap 06).
        Route::get('/kegiatan', [AdminContentController::class, 'activities'])->name('admin.activities.index');
        Route::get('/kegiatan/baru', [AdminContentController::class, 'createActivity'])->name('admin.activities.create');
        Route::post('/kegiatan', [AdminContentController::class, 'storeActivity'])->name('admin.activities.store');
        Route::get('/kegiatan/{activity}', [AdminContentController::class, 'showActivity'])->name('admin.activities.show');
        Route::get('/kegiatan/{activity}/edit', [AdminContentController::class, 'editActivity'])->name('admin.activities.edit');
        Route::patch('/kegiatan/{activity}', [AdminContentController::class, 'updateActivity'])->name('admin.activities.update');
        Route::post('/kegiatan/{activity}/terbit', [AdminContentController::class, 'publishActivity'])->name('admin.activities.publish');
        Route::post('/kegiatan/{activity}/arsip', [AdminContentController::class, 'archiveActivity'])->name('admin.activities.archive');
        Route::post('/kegiatan/{activity}/absensi', [AdminContentController::class, 'recordActivityAttendance'])->name('admin.activities.attendance.store');
        Route::post('/kegiatan/kategori', [AdminContentController::class, 'storeActivityCategory'])->name('admin.activities.categories.store');

        // Pengumuman (Tahap 06).
        Route::get('/pengumuman', [AdminContentController::class, 'announcements'])->name('admin.announcements.index');
        Route::get('/pengumuman/baru', [AdminContentController::class, 'createAnnouncement'])->name('admin.announcements.create');
        Route::post('/pengumuman', [AdminContentController::class, 'storeAnnouncement'])->name('admin.announcements.store');
        Route::get('/pengumuman/{announcement}/edit', [AdminContentController::class, 'editAnnouncement'])->name('admin.announcements.edit');
        Route::patch('/pengumuman/{announcement}', [AdminContentController::class, 'updateAnnouncement'])->name('admin.announcements.update');
        Route::post('/pengumuman/{announcement}/terbit', [AdminContentController::class, 'publishAnnouncement'])->name('admin.announcements.publish');

        // Galeri (Tahap 06).
        Route::get('/galeri', [AdminContentController::class, 'gallery'])->name('admin.gallery.index');
        Route::get('/galeri/baru', [AdminContentController::class, 'createGalleryAlbum'])->name('admin.gallery.create');
        Route::post('/galeri', [AdminContentController::class, 'storeGalleryAlbum'])->name('admin.gallery.store');
        Route::get('/galeri/{album}', [AdminContentController::class, 'showGalleryAlbum'])->name('admin.gallery.show');
        Route::post('/galeri/{album}/terbit', [AdminContentController::class, 'publishGalleryAlbum'])->name('admin.gallery.publish');
        Route::post('/galeri/{album}/item', [AdminContentController::class, 'addGalleryItem'])->name('admin.gallery.items.store');
        Route::delete('/galeri/item/{item}', [AdminContentController::class, 'deleteGalleryItem'])->name('admin.gallery.items.destroy');

        // Antrean tinjauan prestasi, sertifikat & jurnal (Tahap 07).
        Route::get('/tinjauan', [AdminAchievementController::class, 'index'])->name('admin.achievements.index');
        Route::get('/tinjauan/prestasi/{achievement}', [AdminAchievementController::class, 'showAchievement'])->name('admin.achievements.show');
        Route::post('/tinjauan/prestasi/{achievement}/tinjau', [AdminAchievementController::class, 'reviewAchievement'])->name('admin.achievements.review');
        Route::get('/tinjauan/sertifikat/terbitkan', [AdminAchievementController::class, 'createCertificate'])->name('admin.certificates.issue.create');
        Route::post('/tinjauan/sertifikat/terbitkan', [AdminAchievementController::class, 'issueCertificate'])->name('admin.certificates.issue.store');
        Route::get('/tinjauan/sertifikat/{certificate}', [AdminAchievementController::class, 'showCertificate'])->name('admin.certificates.show');
        Route::post('/tinjauan/sertifikat/{certificate}/verifikasi', [AdminAchievementController::class, 'verifyCertificate'])->name('admin.certificates.verify');
        Route::post('/tinjauan/sertifikat/{certificate}/cabut', [AdminAchievementController::class, 'revokeCertificate'])->name('admin.certificates.revoke');
        Route::get('/tinjauan/jurnal/{journal}', [AdminAchievementController::class, 'showJournal'])->name('admin.journals.show');
        Route::post('/tinjauan/jurnal/{journal}/tinjau', [AdminAchievementController::class, 'reviewJournal'])->name('admin.journals.review');

        // UKT (Tahap 08).
        Route::get('/ukt', [AdminUktController::class, 'index'])->name('admin.ukt.index');
        Route::get('/ukt/baru', [AdminUktController::class, 'create'])->name('admin.ukt.create');
        Route::post('/ukt', [AdminUktController::class, 'store'])->name('admin.ukt.store');
        Route::get('/ukt/{event}', [AdminUktController::class, 'show'])->name('admin.ukt.show');
        Route::post('/ukt/{event}/terbit', [AdminUktController::class, 'publish'])->name('admin.ukt.publish');
        Route::post('/ukt/{event}/tutup-pendaftaran', [AdminUktController::class, 'closeRegistration'])->name('admin.ukt.close-registration');
        Route::post('/ukt/{event}/arsip', [AdminUktController::class, 'archive'])->name('admin.ukt.archive');
        Route::post('/ukt/{event}/penugasan', [AdminUktController::class, 'assign'])->name('admin.ukt.assignments.store');
        Route::post('/ukt/{event}/pembayaran/{payment}/verifikasi', [AdminUktController::class, 'verifyPayment'])->name('admin.ukt.payments.verify');
        Route::post('/ukt/{event}/pembayaran/{payment}/tolak', [AdminUktController::class, 'rejectPayment'])->name('admin.ukt.payments.reject');
        Route::post('/ukt/{event}/sesi', [AdminUktController::class, 'storeSession'])->name('admin.ukt.sessions.store');
        Route::post('/ukt/{event}/pendaftaran/{registration}/susun-hasil', [AdminUktController::class, 'compileResult'])->name('admin.ukt.results.compile');
        Route::post('/ukt/{event}/hasil/{result}/tinjau', [AdminUktController::class, 'reviewResult'])->name('admin.ukt.results.review');
        Route::post('/ukt/{event}/hasil/{result}/sahkan', [AdminUktController::class, 'approveResult'])->name('admin.ukt.results.approve');
        Route::post('/ukt/{event}/praktik', [AdminUktController::class, 'storePractical'])->name('admin.ukt.practical.store');
        Route::post('/ukt/ujian/{attempt}/esai', [AdminUktController::class, 'scoreEssays'])->name('admin.ukt.exam.essay-scores');
        Route::get('/ukt-bank-soal', [AdminUktController::class, 'banks'])->name('admin.ukt.banks.index');
        Route::post('/ukt-bank-soal', [AdminUktController::class, 'storeBank'])->name('admin.ukt.banks.store');
        Route::get('/ukt-bank-soal/{bank}', [AdminUktController::class, 'showBank'])->name('admin.ukt.banks.show');
        Route::post('/ukt-bank-soal/{bank}/soal', [AdminUktController::class, 'storeQuestion'])->name('admin.ukt.banks.questions.store');

        // Laporan, antrean verifikasi, pengaturan, audit, backup (Tahap 09).
        Route::get('/laporan', [AdminReportController::class, 'index'])->name('admin.reports.index');
        Route::get('/laporan/anggota', [AdminReportController::class, 'members'])->name('admin.reports.members');
        Route::get('/laporan/cabang', [AdminReportController::class, 'branches'])->name('admin.reports.branches');
        Route::get('/laporan/prestasi', [AdminReportController::class, 'achievements'])->name('admin.reports.achievements');
        Route::get('/laporan/sertifikat', [AdminReportController::class, 'certificates'])->name('admin.reports.certificates');
        Route::get('/laporan/pembayaran', [AdminReportController::class, 'payments'])->name('admin.reports.payments');
        Route::get('/laporan/ukt/{event}', [AdminReportController::class, 'ukt'])->name('admin.reports.ukt');
        Route::get('/laporan/{type}/ekspor', [AdminReportController::class, 'export'])->name('admin.reports.export');
        Route::get('/antrean', [AdminQueueController::class, 'index'])->name('admin.queues.index');
        Route::get('/pengaturan', [AdminSettingController::class, 'index'])->name('admin.settings.index');
        Route::post('/pengaturan', [AdminSettingController::class, 'update'])->name('admin.settings.update');
        Route::get('/audit-log', [AdminAuditLogController::class, 'index'])->name('admin.audit-log.index');
        Route::get('/backup', [AdminBackupController::class, 'index'])->name('admin.backups.index');
        Route::post('/backup', [AdminBackupController::class, 'store'])->name('admin.backups.store');
        Route::post('/backup/{backup}/verifikasi', [AdminBackupController::class, 'verify'])->name('admin.backups.verify');
        Route::get('/backup/{backup}/unduh', [AdminBackupController::class, 'download'])->name('admin.backups.download');
    });
});
