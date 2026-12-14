<?php

declare(strict_types=1);

namespace App\Providers;

use App\Shared\Support\FilesystemLokal;
use App\Shared\Support\ServerLokal;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Server lokal mode cepat (composer run serve): tampilan Blade sudah dikompilasi di awal dan kode tidak
        // berubah selama server berjalan, jadi tanggal berkas Blade tidak perlu diperiksa di setiap klik.
        if (ServerLokal::modeCepat()) {
            config(['view.check_cache_timestamps' => false]);
            $this->app->singleton('files', fn () => new FilesystemLokal);
        }
    }

    public function boot(): void
    {
        // Aturan kata sandi baru (FR-M00-01 AC4, FR-M00-10): minimal 8 karakter, huruf dan angka.
        // Sama dengan halaman ganti kata sandi dan PasswordGenerator (UserManagement).
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Route API §18.2
        RateLimiter::for('web', fn (Request $r) => Limit::perMinute(240)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(20)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('imports', fn (Request $r) => Limit::perMinute(3)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('verify', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
    }
}
