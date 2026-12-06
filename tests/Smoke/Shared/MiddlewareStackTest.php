<?php

declare(strict_types=1);

// FR-M00-12: stack middleware (Route API §3.3) dan urutan pemeriksaan (§18.1).
// Tanpa database: pengguna dibuat di memori, route uji didaftarkan di sini.

use App\Models\User;
use App\Modules\Modul1\Modul1ServiceProvider;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Sementara: hapus baris ini setelah tests/Pest.php (S-8.1) dibuat,
// karena Pest.php akan memasang TestCase untuk seluruh folder Smoke.
uses(TestCase::class);

beforeEach(function () {
    Route::middleware(Modul1ServiceProvider::API)->prefix('api/v1')
        ->get('_uji/m1', fn () => ['data' => 'ok']);
    Route::middleware([...Modul1ServiceProvider::WEB, 'auth'])
        ->get('_uji/halaman', fn () => 'ok');
});

function akun(): User
{
    // Sengaja tanpa factory: tes ini tidak bergantung pada kolom ERD yang belum final.
    return (new User)->forceFill(['id' => 1, 'name' => 'Uji', 'username' => 'uji']);
}

describe('ForceHttps', function () {
    it('nonaktif secara bawaan (dev lokal tetap HTTP)', function () {
        $this->get('/up')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    });

    it('mengalihkan HTTP ke HTTPS saat aktif', function () {
        config(['modul1.https.force' => true]);

        $this->get('http://localhost/up?x=1')
            ->assertStatus(308)
            ->assertRedirect('https://localhost/up?x=1');
    });

    it('mengirim HSTS pada permintaan HTTPS', function () {
        config(['modul1.https.force' => true, 'modul1.https.hsts_max_age' => 600]);

        $this->get('https://localhost/up')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=600');
    });
});

describe('autentikasi', function () {
    it('API tanpa login → 401', function () {
        $this->getJson('/api/v1/_uji/m1')->assertUnauthorized();
    });

    it('web tanpa login dialihkan ke /login', function () {
        $this->get('/_uji/halaman')->assertRedirect('/login');
    });
});

describe('ability token', function () {
    it('token modul1:* boleh memakai route Modul 1', function () {
        Sanctum::actingAs(akun(), ['modul1:*']);

        $this->getJson('/api/v1/_uji/m1')->assertOk();
    });

    it('token hanya modul2:* ditolak di route Modul 1 → 403', function () {
        Sanctum::actingAs(akun(), ['modul2:*']);

        $this->getJson('/api/v1/_uji/m1')->assertForbidden();
    });
});

describe('rate limit', function () {
    it('limiter web, api, login, uploads, imports, verify terdaftar', function () {
        foreach (['web', 'api', 'login', 'uploads', 'imports', 'verify'] as $nama) {
            expect(RateLimiter::limiter($nama))->not->toBeNull("limiter $nama belum ada");
        }
    });

    it('permintaan ke-61 dalam semenit → 429 dengan Retry-After', function () {
        Sanctum::actingAs(akun(), ['modul1:*']);

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/_uji/m1')->assertOk();
        }

        $this->getJson('/api/v1/_uji/m1')->assertTooManyRequests()->assertHeader('Retry-After');
    });
});

it('CORS mengizinkan origin dari env untuk /api', function () {
    config(['cors.allowed_origins' => ['http://localhost:8000']]);

    $this->call('OPTIONS', '/api/v1/_uji/m1', server: [
        'HTTP_ORIGIN' => 'http://localhost:8000',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ])->assertHeader('Access-Control-Allow-Origin', 'http://localhost:8000');
});

describe('CSRF (FR-M00-12)', function () {
    it('grup web memasang PreventRequestForgery dan form login membawa token', function () {
        expect(app('router')->getMiddlewareGroups()['web'])
            ->toContain(PreventRequestForgery::class);
        $this->get('/login')->assertOk()->assertSee('name="_token"', false);
    });

    it('POST web tanpa token ditolak 419 bila pengecualian tes dimatikan', function () {
        Route::middleware('web')->post('_uji/csrf', fn () => 'ok');
        $mw = new class(app(), app('encrypter')) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };
        app()->instance(PreventRequestForgery::class, $mw);

        $this->post('/_uji/csrf')->assertStatus(419);
    });
});
