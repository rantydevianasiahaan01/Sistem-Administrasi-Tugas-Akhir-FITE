<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\UpdateUserPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Hanya fitur ganti kata sandi yang aktif (config/fortify.php):
        // tanpa registrasi, lupa password, verifikasi email, 2FA, dan passkey.
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);

        // TODO(Auth): setelah fitur Modul1/Auth punya view, daftarkan
        // Fortify::loginView(fn () => view('modul1-auth::login'));

        // Login 5 percobaan/menit per username + IP.
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower((string) $request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
