<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use Illuminate\Routing\Route;

/**
 * Binding parameter route {group} (Spesifikasi Kontrak §2.5, diperluas untuk R2).
 * - Route Modul 2 (nama berawalan api.v1.m2. / m2.) → GroupSummary (DTO kontrak).
 * - Route yang ditangani fitur Modul 1 LAIN (controller di luar Features\Grouping, mis.
 *   Titles) → GroupSummary juga, karena model Group privat milik Grouping.
 * - Route Grouping sendiri (dan closure) → model Group.
 * Tidak ada / bukan angka = 404. Didaftarkan lewat kunci 'route_bindings' di bindings.php.
 */
final class GroupRouteBinding
{
    private const OWNER_NAMESPACE = 'App\\Modules\\Modul1\\Features\\Grouping\\';

    public function __construct(private readonly GroupAccessGate $gate) {}

    public function bind(string $value, ?Route $route = null): Group|GroupSummary
    {
        abort_unless(ctype_digit($value), 404);

        if ($this->wantsSummary($route)) {
            return $this->gate->summary((int) $value); // ResourceNotFoundException → 404
        }

        return Group::query()->findOrFail((int) $value);
    }

    private function wantsSummary(?Route $route): bool
    {
        $name = (string) $route?->getName();
        if (str_starts_with($name, 'api.v1.m2.') || str_starts_with($name, 'm2.')) {
            return true;
        }
        $controller = $route?->getControllerClass();

        return $controller !== null && ! str_starts_with($controller, self::OWNER_NAMESPACE);
    }
}
