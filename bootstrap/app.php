<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Header keamanan dasar pada setiap respons (Tahap 10).
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            // Menegakkan status akun pada setiap request terautentikasi
            // (API-CONTRACTS.md §2.2): akun ditangguhkan/nonaktif/terkunci
            // tidak dapat memakai sesi aktif; akun menunggu aktivasi hanya
            // boleh mengganti password pertama.
            'account.active' => EnsureAccountActive::class,
        ]);

        // API JSON internal memakai sesi web + CSRF yang sama dengan web
        // (bukan token bearer) — API-CONTRACTS.md §1.2.
        // URUTAN PENTING: EncryptCookies HARUS pertama — cookie sesi
        // `pimpda-145-session` terenkripsi; tanpa middleware ini
        // StartSession membaca nilai terenkripsi sebagai ID sesi sehingga
        // sesi tidak pernah ditemukan dan semua endpoint API mengembalikan
        // 401 (ditemukan saat verifikasi live-server, 2026-12-02).
        $middleware->api(prepend: [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
