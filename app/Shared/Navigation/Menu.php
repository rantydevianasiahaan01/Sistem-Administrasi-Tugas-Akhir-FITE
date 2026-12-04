<?php

declare(strict_types=1);

namespace App\Shared\Navigation;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Menyiapkan item menu (sidebar dan bottom navigation) untuk satu jenis akun.
 * Item yang route-nya belum ada tetap tampil, tetapi redup dan tidak bisa diklik.
 * Item dengan kunci `can` ([ability, argumen]) hanya tampil bila Gate mengizinkan.
 *
 * Dipindahkan dari App\Modul1\Support\Menu (branch feat/layout-modul1, S-9.2).
 */
final class Menu
{
    /**
     * @return Collection<int, array{label: string, icon: string, route: string, href: string, ready: bool, current: bool}>
     */
    public static function for(string $role): Collection
    {
        return collect(config("modul1.menu.$role", []))
            // 'can' => [ability, argumen]: item disembunyikan bila Gate menolak (mis. Anak penguji, FR-M03-13).
            ->filter(fn (array $item) => ! isset($item['can']) || Gate::allows(...(array) $item['can']))
            ->values()
            ->map(function (array $item) {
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

    /** Inisial nama untuk avatar ("Nadia Siregar" → "NS"). */
    public static function initials(?string $name): string
    {
        return collect(explode(' ', trim((string) $name)))
            ->filter()
            ->take(2)
            ->map(fn (string $kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('');
    }
}
