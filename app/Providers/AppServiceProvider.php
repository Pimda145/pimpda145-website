<?php

namespace App\Providers;

use App\Models\Account;
use App\Models\Member;
use App\Policies\MemberPolicy;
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
            $group = $level?->group_name;

            $menu = [];

            $menu[] = ['type' => 'link', 'label' => 'Dashboard', 'route' => 'dashboard'];
            $menu[] = ['type' => 'link', 'label' => 'Profil Saya', 'route' => 'profile.show'];

            // Modul anggota lain (materi, kegiatan, prestasi, UKT) adalah
            // Tahap 06–09 — belum ada halaman yang bisa ditautkan. Untuk
            // Kader/Pendekar, modul cabang (D-009) ditandai sebagai
            // mendatang agar perbedaan klasifikasi terlihat jujur.
            if (in_array($group, ['kader', 'pendekar'], true)) {
                $menu[] = ['type' => 'header', 'label' => 'Cabang Latihan'];
                $menu[] = ['type' => 'note', 'label' => 'Modul cabang (Tahap 06) — belum tersedia.'];
            }

            if ($permissions->has($account, 'admin.access')) {
                $menu[] = ['type' => 'header', 'label' => 'Admin'];
                $menu[] = ['type' => 'link', 'label' => 'Dashboard Admin', 'route' => 'admin.dashboard'];
                $menu[] = ['type' => 'link', 'label' => 'Anggota', 'route' => 'admin.members.index'];
                $menu[] = ['type' => 'link', 'label' => 'Tingkatan & Hak Akses', 'route' => 'admin.levels.index'];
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
