<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Modul1\Features\Auth\Services\AccountAuthenticator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

/**
 * Fortify hanya menyediakan GET/POST /login dan POST /logout (sesi web).
 * Tanpa registrasi, lupa password, verifikasi email, 2FA, passkey, dan juga
 * tanpa PUT /user/password: ganti kata sandi lewat fitur Auth (/profil/kata-sandi,
 * PUT /api/v1/me/password) agar must_change_password dan pengakhiran sesi lain
 * berjalan di satu tempat.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('modul1-auth::login'));

        // Username peka huruf besar/kecil, akun nonaktif ditolak (FR-M00-01). Gagal = 422 di kolom username.
        Fortify::authenticateUsing(fn (Request $request) => app(AccountAuthenticator::class)->attempt(
            (string) $request->input('username'),
            (string) $request->input('password'),
        ));

        // Route API §18.2: 5 percobaan/menit per username + IP; dipakai /login, /auth/login,
        // /auth/tokens, /me/password, /profil/kata-sandi. Web mendapat pesan di form, API 429.
        // K-06 (ANALISIS-KRIPTOGRAFI): ditambah batas per akun (20/jam) tanpa memandang IP, agar tebakan kata sandi
        // dari banyak IP ke satu akun juga terbatasi. Tanpa username (ganti kata sandi) kuncinya id pengguna.
        RateLimiter::for('login', function (Request $request) {
            $username = Str::transliterate(Str::lower((string) $request->input(Fortify::username())));
            $account = $username !== '' ? 'u:'.$username : 'id:'.($request->user()?->getAuthIdentifier() ?? $request->ip());
            $response = function (Request $request, array $headers) {
                $message = 'Terlalu banyak percobaan. Coba lagi dalam '.($headers['Retry-After'] ?? 60).' detik.';

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 429, $headers);
                }

                $field = $request->has(Fortify::username()) ? Fortify::username() : 'current_password';

                return back()
                    ->withInput($request->only(Fortify::username()))
                    ->withErrors([$field => $message], $field === 'current_password' ? 'password' : 'default')
                    ->withHeaders($headers);
            };

            return [
                Limit::perMinute(5)->by($username.'|'.$request->ip())->response($response),
                Limit::perHour((int) config('modul1.login_attempts_per_account_hour', 20))->by('akun|'.$account)->response($response),
            ];
        });
    }
}
