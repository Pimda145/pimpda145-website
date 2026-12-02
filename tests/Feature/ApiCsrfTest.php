<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Uji perlindungan CSRF pada API internal (session + CSRF, API-CONTRACTS §1).
 *
 * CATATAN: Laravel sengaja menonaktifkan pemeriksaan CSRF saat test
 * berjalan (`ValidateCsrfToken::runningUnitTests()`), jadi status 419
 * TIDAK BISA diuji lewat PHPUnit. Yang diuji di sini adalah bahwa rute
 * API memakai grup `api` (yang di bootstrap/app.php diberi prepend
 * StartSession + ValidateCsrfToken) dan rute web memakai grup `web`.
 * Penolakan 419 yang sebenarnya diverifikasi lewat server HTTP sungguhan
 * — lihat docs/setup/SETUP-LOCAL.md §7 dan laporan Tahap 04 (uji curl).
 */
class ApiCsrfTest extends TestCase
{
    public function test_api_routes_use_api_middleware_group(): void
    {
        $route = Route::getRoutes()->getByName('api.auth.logout');
        $this->assertNotNull($route);

        $this->assertContains('api', $route->gatherMiddleware());
        $this->assertContains('auth', $route->gatherMiddleware());
    }

    public function test_web_login_route_uses_web_middleware_group(): void
    {
        $route = Route::getRoutes()->getByName('login.store');
        $this->assertNotNull($route);

        $this->assertContains('web', $route->gatherMiddleware());
        $this->assertContains('throttle:5,1', $route->gatherMiddleware());
    }

    public function test_csrf_check_is_skipped_only_in_unit_tests(): void
    {
        // Mendokumentasikan perilaku framework yang membuat uji 419
        // in-process tidak mungkin: app sedang berjalan dalam mode test.
        $this->assertTrue($this->app->runningUnitTests());
    }
}
