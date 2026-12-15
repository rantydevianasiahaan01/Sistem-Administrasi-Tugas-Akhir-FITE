<?php

declare(strict_types=1);

namespace App\Providers;

use App\Shared\Support\FilesystemLokal;
use App\Shared\Support\ServerLokal;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        // TLS diakhiri reverse proxy (lihat TRUSTED_PROXIES di .env). Bila header X-Forwarded-Proto
        // tidak sampai ke aplikasi atau proxynya belum dipercaya, Laravel menganggap permintaan HTTP
        // sehingga @vite, @fluxScripts, Livewire, asset(), dan action form menghasilkan URL http.
        // Browser lalu memblokirnya sebagai mixed content saat halaman dibuka lewat https.
        // Paksa skema URL ke https; host tetap diambil dari header Host. Petunjuk X-Forwarded-Proto
        // hanya dipakai untuk memilih skema URL (tidak memberi akses), jadi aman walau proxy belum
        // terdaftar di TRUSTED_PROXIES.
        $request = $this->app->bound('request') ? $this->app->make('request') : null;
        $viaHttps = $request?->isSecure()
            || str_contains(strtolower((string) $request?->header('X-Forwarded-Proto')), 'https');

        if ($viaHttps
            || $this->app->environment('production')
            || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Aturan kata sandi baru (FR-M00-01 AC4, FR-M00-10): minimal 8 karakter, huruf dan angka.
        // Sama dengan halaman ganti kata sandi dan PasswordGenerator (UserManagement).
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Route API §18.2
        RateLimiter::for('web', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(20)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('imports', fn (Request $r) => Limit::perMinute(3)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('verify', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
    }
}
