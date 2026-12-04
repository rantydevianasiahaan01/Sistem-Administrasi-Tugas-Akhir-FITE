<?php

declare(strict_types=1);

namespace App\Shared\Navigation;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * Menyiapkan item menu (sidebar dan bottom navigation) untuk satu jenis akun.
 * Item yang route-nya belum ada tetap tampil, tetapi redup dan tidak bisa diklik.
 *
 * Dipindahkan dari App\Modul1\Support\Menu (branch feat/layout-modul1, S-9.2).
 */
final class Menu
{
    /**
     * Item menu siap tampil. Item grup (punya `children`) membawa anak yang juga sudah
     * diolah; grup dianggap siap bila salah satu anaknya siap, dan aktif/terbuka bila
     * salah satu anaknya halaman aktif.
     *
     * @return Collection<int, array{label: string, icon: string, route: ?string, href: string, ready: bool, current: bool, children: list<array{label: string, route: string, href: string, ready: bool, current: bool}>}>
     */
    public static function for(string $role): Collection
    {
        return collect(config("modul1.menu.$role", []))->map(function (array $item) {
            if (! empty($item['children'])) {
                $children = array_map(self::resolve(...), $item['children']);
                $first = collect($children)->firstWhere('ready', true);

                return [
                    'label' => $item['label'],
                    'icon' => $item['icon'] ?? 'folder',
                    'route' => $first['route'] ?? null,
                    'href' => $first['href'] ?? '#',
                    'ready' => $first !== null,
                    'current' => collect($children)->contains('current', true),
                    'children' => $children,
                ];
            }

            return self::resolve($item) + ['icon' => $item['icon'] ?? 'folder', 'children' => []];
        });
    }

    /**
     * Daftar datar semua tujuan menu (anak grup ikut, tanpa item grup itu sendiri).
     * Dipakai API /me (menus[]) dan bottom navigation.
     *
     * @return list<array{label: string, icon: string, route: string}>
     */
    public static function flatConfig(string $role): array
    {
        $flat = [];
        foreach (config("modul1.menu.$role", []) as $item) {
            if (! empty($item['children'])) {
                foreach ($item['children'] as $child) {
                    $flat[] = ['label' => $child['label'], 'icon' => $item['icon'] ?? 'folder', 'route' => $child['route']];
                }

                continue;
            }
            $flat[] = ['label' => $item['label'], 'icon' => $item['icon'] ?? 'folder', 'route' => $item['route']];
        }

        return $flat;
    }

    /** @param array{label: string, route: string} $item */
    private static function resolve(array $item): array
    {
        $ready = Route::has($item['route']);

        return $item + [
            'href' => $ready ? route($item['route']) : '#',
            'ready' => $ready,
            'current' => $ready && request()->routeIs(
                $item['route'],
                str_replace('.index', '.*', $item['route']),
            ),
        ];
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
