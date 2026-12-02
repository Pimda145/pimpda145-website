<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\Account;
use App\Services\AccountService;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Autentikasi web: login/logout, ganti password pertama, reset password.
 * Alur F-01, F-02, F-03 (USER-FLOWS.md).
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly AccountService $accounts,
        private readonly PasswordResetService $resets,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $key = 'login:'.strtolower($request->validated()['nbdts']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors([
                'nbdts' => 'Terlalu banyak percobaan login. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ])->onlyInput('nbdts');
        }

        $credentials = $request->validated();

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            // Pesan generik — tidak membocorkan apakah NBDTS terdaftar.
            return back()->withErrors([
                'nbdts' => 'NBDTS atau password salah.',
            ])->onlyInput('nbdts');
        }

        /** @var Account $account */
        $account = Auth::user();

        if ($account->isBlocked()) {
            Auth::logout();
            $request->session()->invalidate();

            return back()->withErrors([
                'nbdts' => 'Akun Anda ditangguhkan, dinonaktifkan, atau terkunci. Hubungi Admin.',
            ])->onlyInput('nbdts');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $account->update(['last_login_at' => now()]);

        if ($account->isPendingActivation() || $account->must_change_password) {
            return redirect()->route('password.change')
                ->with('status', 'Anda wajib mengganti password pertama sebelum memakai portal.');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showChangePassword(): View
    {
        return view('auth.change-password');
    }

    public function changePassword(ChangePasswordRequest $request): RedirectResponse
    {
        /** @var Account $account */
        $account = $request->user();

        try {
            $this->accounts->changePassword(
                $account,
                $request->validated()['current_password'],
                $request->validated()['password'],
                $request,
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['current_password' => $e->getMessage()]);
        }

        return redirect()->route('dashboard')->with('status', 'Password berhasil diganti.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function requestReset(ForgotPasswordRequest $request): RedirectResponse
    {
        $account = Account::query()->where('nbdts', $request->validated()['nbdts'])->first();

        // Respons selalu sama — tidak membocorkan apakah NBDTS terdaftar
        // atau punya kontak pemulihan terverifikasi.
        if ($account !== null) {
            try {
                $this->resets->createToken($account);
            } catch (\DomainException) {
                // Akun tanpa kontak terverifikasi: minta Admin menerbitkan
                // password sementara. Respons tetap generik.
            }
        }

        return back()->with('status', 'Bila akun Anda memiliki kontak pemulihan terverifikasi, token reset telah diterbitkan. Bila tidak, minta Admin menerbitkan password sementara.');
    }

    public function showResetForm(Request $request): View
    {
        return view('auth.reset-password', [
            'recovery_contact' => $request->query('recovery_contact', ''),
            'token' => $request->query('token', ''),
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->resets->resetWithToken($data['recovery_contact'], $data['token'], $data['password']);
        } catch (\DomainException $e) {
            return back()->withErrors(['token' => $e->getMessage()])->onlyInput('recovery_contact');
        }

        return redirect()->route('login')->with('status', 'Password berhasil direset. Silakan login dengan password baru.');
    }
}
