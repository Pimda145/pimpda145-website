<?php

namespace App\Providers;

use App\Models\Account;
use App\Models\Member;
use App\Policies\MemberPolicy;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Gate;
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
    }
}
