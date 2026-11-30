<?php

namespace App\Modul1\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * Menyiapkan item menu (sidebar dan bottom navigation) untuk satu jenis akun.
 */
class Menu
{
    /**
     * @return Collection<int, array{label: string, icon: string, route: string, href: string, ready: bool, current: bool}>
     */
    public static function for(string $role): Collection
    {
        return collect(config("modul1.menu.$role", []))->map(function (array $item) {
            $ready = Route::has($item['route']);

            return $item + [
                'href' => $ready ? route($item['route']) : '#',
                'ready' => $ready,
                'current' => $ready && request()->routeIs(
                    $item['route'],
                    str_replace('.index', '.*', $item['route']),
                ),
            ];
        });
    }
}
