<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Account;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menegakkan status akun pada setiap request terautentikasi
 * (API-CONTRACTS.md §2.2, USER-FLOWS.md F-01 jalur gagal).
 *
 * - suspended / inactive / locked → logout + redirect login.
 * - pending_activation → hanya boleh mengakses ganti password pertama
 *   dan logout; halaman lain dialihkan ke ganti password.
 * - Akun aktif → lanjut.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = Auth::user();

        if (! $account instanceof Account) {
            return $next($request);
        }

        if ($account->isBlocked()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $this->deny($request, 'Akun Anda ditangguhkan, dinonaktifkan, atau terkunci. Hubungi Admin.');
        }

        if ($account->isPendingActivation()) {
            $allowed = [
                'password.change',
                'password.change.store',
                'logout',
                'login',
            ];

            if ($request->route() !== null && ! in_array($request->route()->getName(), $allowed, true)) {
                return $this->deny(
                    $request,
                    'Anda wajib mengganti password pertama sebelum memakai portal.',
                    'password.change',
                );
            }
        }

        return $next($request);
    }

    private function deny(Request $request, string $message, ?string $redirectRoute = null): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'data' => null,
                'meta' => null,
                'errors' => [
                    'code' => 'ACCOUNT_INACTIVE',
                    'message' => $message,
                ],
            ], 403);
        }

        return redirect()
            ->route($redirectRoute ?? 'login')
            ->withErrors(['nbdts' => $message]);
    }
}
