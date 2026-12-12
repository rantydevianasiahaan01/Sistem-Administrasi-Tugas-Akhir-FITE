<?php

declare(strict_types=1);

// NFR-05/NFR-06: semua halaman dan API Modul 1 wajib login; header keamanan dasar terpasang.

use Illuminate\Routing\Route as RouteItem;
use Illuminate\Support\Facades\Route;

/** Route GET Modul 1 (nama m1.*) yang tidak bisa diakses tamu. @return list<RouteItem> */
function routeModul1Terlindung(): array
{
    $publik = ['m1.login', 'm1.login.store', 'm1.password.request', 'm1.password.email', 'm1.password.reset', 'm1.password.store'];

    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteItem $r) => in_array('GET', $r->methods(), true))
        ->filter(fn (RouteItem $r) => (str_starts_with((string) $r->getName(), 'm1.') || str_starts_with((string) $r->getName(), 'api.v1.m1.')) && ! in_array($r->getName(), $publik, true))
        ->values()->all();
}

it('setiap route GET Modul 1 memakai middleware auth (atau auth:sanctum)', function () {
    $tanpaAuth = collect(routeModul1Terlindung())
        ->reject(fn (RouteItem $r) => collect($r->gatherMiddleware())->contains(fn ($m) => is_string($m) && (str_starts_with($m, 'auth') || str_contains($m, 'Authenticate'))))
        ->map(fn (RouteItem $r) => $r->getName().' ('.$r->uri().')')->values()->all();

    expect($tanpaAuth)->toBe([]);
});

it('tamu yang membuka halaman Modul 1 diarahkan ke login, API mendapat 401', function () {
    $diperiksa = 0;
    foreach (routeModul1Terlindung() as $r) {
        if (str_contains($r->uri(), '{')) {
            continue;
        }
        $res = str_starts_with($r->uri(), 'api/') ? $this->getJson('/'.$r->uri()) : $this->get('/'.$r->uri());
        expect($res->getStatusCode())->toBeIn([302, 401, 403], $r->uri());
        if ($res->getStatusCode() === 302) {
            expect($res->headers->get('Location'))->toContain('/login');
        }
        $diperiksa++;
    }
    expect($diperiksa)->toBeGreaterThan(20);
});

it('header keamanan dasar terpasang di halaman', function () {
    $res = $this->get('/login')->assertOk();
    expect($res->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($res->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($res->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($res->headers->get('Permissions-Policy'))->toContain('camera=()');
});
