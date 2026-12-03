<?php

namespace App\Providers;

use App\Models\Account;
use App\Models\Achievement;
use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\Certificate;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\GalleryAlbum;
use App\Models\Journal;
use App\Models\Material;
use App\Models\Member;
use App\Models\MemberEvaluation;
use App\Models\Payment;
use App\Models\PracticalAssessment;
use App\Models\TrainingSession;
use App\Models\UktEvent;
use App\Models\UktRegistration;
use App\Models\UktResult;
use App\Policies\AchievementPolicy;
use App\Policies\BranchPolicy;
use App\Policies\ContentPolicy;
use App\Policies\MemberPolicy;
use App\Policies\UktPolicy;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Member::class, MemberPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(TrainingSession::class, BranchPolicy::class);
        Gate::policy(MemberEvaluation::class, BranchPolicy::class);
        Gate::policy(Material::class, ContentPolicy::class);
        Gate::policy(Activity::class, ContentPolicy::class);
        Gate::policy(Announcement::class, ContentPolicy::class);
        Gate::policy(GalleryAlbum::class, ContentPolicy::class);
        Gate::policy(Achievement::class, AchievementPolicy::class);
        Gate::policy(Certificate::class, AchievementPolicy::class);
        Gate::policy(Journal::class, AchievementPolicy::class);
        Gate::policy(UktEvent::class, UktPolicy::class);
        Gate::policy(UktRegistration::class, UktPolicy::class);
        Gate::policy(Payment::class, UktPolicy::class);
        Gate::policy(ExamSession::class, UktPolicy::class);
        Gate::policy(ExamAttempt::class, UktPolicy::class);
        Gate::policy(PracticalAssessment::class, UktPolicy::class);
        Gate::policy(UktResult::class, UktPolicy::class);

        /**
         * Otorisasi berbasis permission teknis (API-CONTRACTS.md §2.2).
         * Ability yang namanya sama dengan kunci permission (mis.
         * `permission.manage`, `admin.access`, `payment.verify`) diperiksa
         * lewat PermissionService. Deny-by-default: bila bukan kunci
         * permission, Gate::before mengembalikan null dan pemeriksaan
         * dilanjutkan ke Policy; tanpa permission apa pun, akses ditolak.
         */
        Gate::before(function (Account $account, string $ability): ?bool {
            if (! str_contains($ability, '.')) {
                return null;
            }

            return app(PermissionService::class)->has($account, $ability) ? true : null;
        });

        /**
         * Menu sidebar dashboard (D-015, WIREFRAMES §2.2–§2.3, SITEMAP §9).
         * Menu hanya menampilkan halaman yang ada dan sesuai effective
         * permission akun — menyembunyikan menu BUKAN keamanan; setiap
         * route tetap memeriksa permission di backend.
         */
        View::composer('layouts.app', function ($view): void {
            $account = auth()->user();

            if (! $account instanceof Account) {
                $view->with('sidebarMenu', []);
                $view->with('sidebarIdentity', null);

                return;
            }

            $permissions = app(PermissionService::class);
            $member = $account->member()->with('level')->first();
            $level = $member?->level;

            $menu = [];

            $menu[] = ['type' => 'link', 'label' => 'Dashboard', 'route' => 'dashboard'];
            $menu[] = ['type' => 'link', 'label' => 'Profil Saya', 'route' => 'profile.show'];
            $menu[] = ['type' => 'link', 'label' => 'Notifikasi', 'route' => 'notifications.index'];

            if ($permissions->has($account, 'material.view')) {
                $menu[] = ['type' => 'link', 'label' => 'Materi', 'route' => 'materials.index'];
            }

            if ($permissions->has($account, 'achievement.submit.own') || $permissions->has($account, 'certificate.submit.own')) {
                $menu[] = ['type' => 'header', 'label' => 'Prestasi & Sertifikat'];
                $menu[] = ['type' => 'link', 'label' => 'Prestasi Saya', 'route' => 'achievements.index'];
                $menu[] = ['type' => 'link', 'label' => 'Sertifikat Saya', 'route' => 'certificates.index'];
            }

            if ($permissions->has($account, 'journal.submit')) {
                $menu[] = ['type' => 'link', 'label' => 'Jurnal / Penelitian', 'route' => 'journals.index'];
            }

            if ($permissions->has($account, 'ukt.register')) {
                $menu[] = ['type' => 'header', 'label' => 'UKT'];
                $menu[] = ['type' => 'link', 'label' => 'UKT Saya', 'route' => 'ukt.index'];
            }

            if ($permissions->has($account, 'branch.view')) {
                $menu[] = ['type' => 'header', 'label' => 'Cabang Latihan'];
                $menu[] = ['type' => 'link', 'label' => 'Cabang', 'route' => 'branches.index'];
                $menu[] = ['type' => 'link', 'label' => 'Kegiatan', 'route' => 'activities.index'];
                $menu[] = ['type' => 'link', 'label' => 'Galeri', 'route' => 'gallery.index'];
                $menu[] = ['type' => 'link', 'label' => 'Pengumuman', 'route' => 'announcements.index'];
            }

            if ($permissions->has($account, 'admin.access')) {
                $menu[] = ['type' => 'header', 'label' => 'Admin'];
                $menu[] = ['type' => 'link', 'label' => 'Dashboard Admin', 'route' => 'admin.dashboard'];
                $menu[] = ['type' => 'link', 'label' => 'Anggota', 'route' => 'admin.members.index'];
                $menu[] = ['type' => 'link', 'label' => 'Tingkatan & Hak Akses', 'route' => 'admin.levels.index'];
                $menu[] = ['type' => 'link', 'label' => 'Cabang', 'route' => 'admin.branches.index'];
                $menu[] = ['type' => 'link', 'label' => 'Materi', 'route' => 'admin.materials.index'];
                $menu[] = ['type' => 'link', 'label' => 'Kegiatan', 'route' => 'admin.activities.index'];
                $menu[] = ['type' => 'link', 'label' => 'Galeri', 'route' => 'admin.gallery.index'];
                $menu[] = ['type' => 'link', 'label' => 'Pengumuman', 'route' => 'admin.announcements.index'];
                $menu[] = ['type' => 'link', 'label' => 'Tinjauan Prestasi & Jurnal', 'route' => 'admin.achievements.index'];
                $menu[] = ['type' => 'link', 'label' => 'UKT', 'route' => 'admin.ukt.index'];
                $menu[] = ['type' => 'link', 'label' => 'Laporan', 'route' => 'admin.reports.index'];
                $menu[] = ['type' => 'link', 'label' => 'Antrean Verifikasi', 'route' => 'admin.queues.index'];
                $menu[] = ['type' => 'link', 'label' => 'Pengaturan', 'route' => 'admin.settings.index'];
                $menu[] = ['type' => 'link', 'label' => 'Audit Log', 'route' => 'admin.audit-log.index'];
                $menu[] = ['type' => 'link', 'label' => 'Backup', 'route' => 'admin.backups.index'];
            }

            $menu[] = ['type' => 'link', 'label' => 'Ganti Password', 'route' => 'password.change'];

            $view->with('sidebarMenu', $menu);
            $view->with('sidebarIdentity', $member === null ? null : [
                'full_name' => $member->full_name,
                'nbdts' => $account->nbdts,
                'level_name' => $level?->name ?? '—',
                'melati_label' => $level?->melatiLabel() ?? '—',
            ]);
        });
    }
}
