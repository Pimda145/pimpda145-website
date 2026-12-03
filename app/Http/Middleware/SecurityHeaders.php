<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar pada setiap respons — Tahap 10 (hardening).
 *
 * - X-Frame-Options: SAMEORIGIN — cegah clickjacking via iframe luar.
 * - X-Content-Type-Options: nosniff — cegah browser menebak MIME.
 * - Referrer-Policy: no-referrer-when-downgrade — batasi kebocoran URL.
 *
 * CSP TIDAK ditambahkan di sini: layout memakai inline handler
 * (`onclick` hamburger) dan inline style, sehingga CSP tanpa
 * `unsafe-inline` akan merusak navigasi. CSP dicatat sebagai pekerjaan
 * lanjutan Tahap 11 setelah handler inline dipindah ke file JS.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer-when-downgrade');

        return $response;
    }
}
