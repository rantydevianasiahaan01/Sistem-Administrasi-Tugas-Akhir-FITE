<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use Illuminate\Routing\Route;

/**
 * Binding parameter route {group} (Spesifikasi Kontrak §2.5).
 * Route Modul 2 (nama berawalan api.v1.m2. / m2.) menerima GroupSummary (DTO kontrak);
 * route Modul 1 menerima model Group. Tidak ada / bukan angka = 404.
 * Didaftarkan Modul1ServiceProvider lewat kunci 'route_bindings' di bindings.php
 * (di boot provider, jadi tetap berlaku saat route di-cache).
 */
final class GroupRouteBinding
{
    public function __construct(private readonly GroupAccessGate $gate) {}

    public function bind(string $value, ?Route $route = null): Group|GroupSummary
    {
        abort_unless(ctype_digit($value), 404);

        $name = (string) $route?->getName();
        if (str_starts_with($name, 'api.v1.m2.') || str_starts_with($name, 'm2.')) {
            return $this->gate->summary((int) $value); // ResourceNotFoundException → 404
        }

        return Group::query()->findOrFail((int) $value);
    }
}
