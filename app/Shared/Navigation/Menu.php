<?php

declare(strict_types=1);

namespace App\Shared\Navigation;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\AccountType;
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
     * Item menu siap tampil. Item grup (punya `children`) membawa anak yang juga sudah
     * diolah; grup dianggap siap bila salah satu anaknya siap, dan aktif/terbuka bila
     * salah satu anaknya halaman aktif.
     *
     * @return Collection<int, array{label: string, icon: string, route: ?string, href: string, ready: bool, current: bool, children: list<array{label: string, route: string, href: string, ready: bool, current: bool}>}>
     */
    public static function for(string $role): Collection
    {
        $badges = self::badges($role);
        $angka = fn (array $i) => (int) ($badges[$i['badge'] ?? ''] ?? 0);

        return collect(config("modul1.menu.$role", []))
            // 'can' => [ability, argumen]: item disembunyikan bila Gate menolak (mis. Anak penguji, FR-M03-13).
            ->filter(self::allowed(...))
            ->values()
            ->map(function (array $item) use ($angka, $badges) {
                if (! empty($item['children'])) {
                    $children = array_map(fn ($c) => self::resolve($c) + ['count' => $angka($c)], array_values(array_filter($item['children'], self::allowed(...))));
                    if ($children === []) {
                        return null; // semua anak disembunyikan Gate
                    }
                    // Satu anak saja yang aktif: bila halaman yang dibuka cocok persis dengan rute salah satu anak
                    // (mis. /kelulusan/surat = m2.graduation.letters), anak lain yang hanya cocok lewat pola
                    // "*.index → *.*" (Verifikasi Artefak = m2.graduation.index) tidak ikut disorot.
                    $persis = collect($children)->contains(fn ($c) => $c['ready'] && request()->routeIs($c['route']));
                    if ($persis) {
                        $children = array_map(fn ($c) => ['current' => $c['current'] && request()->routeIs($c['route'])] + $c, $children);
                    }
                    // Grup tetap aktif bila halaman anaknya sedang dibuka, walau anak itu tampil tergembok.
                    // 'active' => pola rute: grup ikut terbuka di halaman lain miliknya yang tidak punya submenu sendiri
                    // (mis. halaman ruang kelompok di luar tab).
                    $current = collect($children)->contains('current', true)
                        || (isset($item['active']) && $children[0]['ready'] && request()->routeIs(...(array) $item['active']));
                    // 'lock' => kunci lencana: anak tampil redup + gembok selama sumber lencana memberi angka > 0
                    // (mis. Kelulusan & Surat sebelum surat terbit). Rute tetap terdaftar dan menampilkan halaman terkuncinya.
                    $children = array_map(fn ($c) => isset($c['lock']) && $c['ready'] && ($badges[$c['lock']] ?? 0) > 0
                        ? ['ready' => false, 'current' => false] + $c
                        : $c, $children);
                    $first = collect($children)->firstWhere('ready', true);
                    $kunci = collect($children)->every(fn ($c) => ($c['locked_reason'] ?? null) === 'kelompok');

                    return [
                        'label' => $item['label'],
                        'icon' => $item['icon'] ?? 'folder',
                        'route' => $first['route'] ?? null,
                        'href' => $first['href'] ?? '#',
                        'ready' => $first !== null,
                        'current' => $current,
                        'children' => $children,
                        // Grup menjumlahkan lencana anaknya (HTML v6: "Kelompok 9").
                        'count' => $kunci ? 0 : array_sum(array_column($children, 'count')),
                    ] + ($kunci ? ['locked_reason' => 'kelompok'] : []);
                }

                return self::resolve($item) + ['icon' => $item['icon'] ?? 'folder', 'children' => [], 'count' => $angka($item)];
            })
            ->filter()
            ->values();
    }

    /** Kunci lencana di sidebar: rute untuk item biasa dan anak grup, "grup:<label>" untuk item grup. */
    public static function lencanaKey(array $item): string
    {
        return ! empty($item['children']) ? 'grup:'.$item['label'] : (string) ($item['route'] ?? $item['label']);
    }

    /**
     * Angka lencana terbaru per kunci (lihat lencanaKey), untuk menyegarkan sidebar tanpa memuat ulang halaman.
     *
     * @return array<string, int>
     */
    public static function lencana(string $role): array
    {
        $peta = [];
        foreach (self::for($role) as $item) {
            $peta[self::lencanaKey($item)] = (int) ($item['count'] ?? 0);
            foreach ($item['children'] as $child) {
                $peta[self::lencanaKey($child)] = $child['ready'] ? (int) ($child['count'] ?? 0) : 0;
            }
        }

        return $peta;
    }

    /** @return array<string, int> angka lencana menu peran ini (MenuBadgeSource), sekali per request */
    private static function badges(string $role): array
    {
        $user = auth()->user();
        if ($user === null || ! app()->bound(MenuBadgeSource::class)) {
            return [];
        }
        $key = 'menu.badges.'.$role.'.'.$user->getAuthIdentifier();
        $attrs = request()->attributes;
        if (! $attrs->has($key)) {
            $attrs->set($key, app(MenuBadgeSource::class)->counts($user, $role));
        }

        return $attrs->get($key);
    }

    /** @param array<string, mixed> $item */
    private static function allowed(array $item): bool
    {
        return ! isset($item['can']) || Gate::allows(...(array) $item['can']);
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
                // Grup yang punya rute sendiri (Kelompok TA mahasiswa) tetap satu tujuan; anak 'ruang' butuh {group}
                // sehingga tidak dapat dijadikan tujuan datar.
                if (isset($item['route'])) {
                    $flat[] = ['label' => $item['label'], 'icon' => $item['icon'] ?? 'folder', 'route' => $item['route']];
                }
                foreach ($item['children'] as $child) {
                    if (! empty($child['ruang'])) {
                        continue;
                    }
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
        // 'requires' => 'kelompok': mahasiswa baru boleh membuka setelah Layak dan dipetakan ke kelompok
        // (Figma GABUNGAN M-01: "Tersedia setelah status Layak dan dipetakan ke kelompok").
        if (($item['requires'] ?? null) === 'kelompok' && ! self::sudahBerkelompok()) {
            return $item + ['href' => '#', 'ready' => false, 'current' => false, 'locked_reason' => 'kelompok'];
        }

        $ready = Route::has($item['route']);

        // Submenu Kelompok TA mahasiswa (HTML v6): tab ruang kelompoknya sendiri. 'tahap_c' terkunci sampai
        // pembimbing dipublikasikan, sama seperti tab di halaman (x-modul1.ruang-kelompok).
        if (! empty($item['ruang'])) {
            $group = self::kelompokMahasiswa();
            if (! $ready || $group === null || (! empty($item['tahap_c']) && ! $group->supervisorsPublished)) {
                return $item + ['href' => '#', 'ready' => false, 'current' => false];
            }

            return $item + [
                'href' => route($item['route'], ['group' => $group->id]),
                'ready' => true,
                'current' => request()->routeIs($item['route'], $item['route'].'.*'),
            ];
        }

        // "Kelompok TA" mahasiswa langsung ke ruang kelompoknya: tanpa redirect /kelompok-saya,
        // sehingga pindah halaman tetap lewat wire:navigate (tidak memuat ulang seluruh halaman).
        if ($ready && $item['route'] === 'm1.kelompok.index' && Route::has('m1.groups.workspace')) {
            $group = self::kelompokMahasiswa();
            if ($group !== null) {
                return $item + [
                    'href' => route('m1.groups.workspace', ['group' => $group->id]),
                    'ready' => true,
                    'current' => request()->routeIs('m1.kelompok.*', 'm1.groups.*'),
                ];
            }
        }

        return $item + [
            'href' => $ready ? route($item['route']) : '#',
            'ready' => $ready,
            'current' => $ready && request()->routeIs(
                $item['route'],
                str_replace('.index', '.*', $item['route']),
            ),
        ];
    }

    /** Kelompok TA terbaru mahasiswa yang login (null bila bukan mahasiswa / belum berkelompok). Dihitung sekali per request. */
    private static function kelompokMahasiswa(): ?GroupSummary
    {
        $key = 'menu.kelompok.'.(int) auth()->id();
        $attrs = request()->attributes;
        if (! $attrs->has($key)) {
            $groups = auth()->user()?->account_type === AccountType::Student ? app(GroupAccessGate::class)->summariesFor((int) auth()->id()) : [];
            $attrs->set($key, collect($groups)->sortByDesc(fn ($g) => $g->periodId)->first());
        }

        return $attrs->get($key);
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

    /** Pengguna masuk ke minimal satu kelompok TA (kontrak publik Groups). Dihitung sekali per request. */
    public static function sudahBerkelompok(): bool
    {
        $id = (int) auth()->id();
        if ($id === 0) {
            return false;
        }

        // Disimpan pada atribut request (bukan variabel static) agar tidak terbawa ke request lain
        // dalam proses yang sama (mis. antar-tes ketika id pengguna dipakai ulang setelah rollback).
        $attributes = request()->attributes;
        $key = "menu.sudah_berkelompok.{$id}";
        if (! $attributes->has($key)) {
            $attributes->set($key, app(GroupAccessGate::class)->summariesFor($id) !== []);
        }

        return (bool) $attributes->get($key);
    }
}
