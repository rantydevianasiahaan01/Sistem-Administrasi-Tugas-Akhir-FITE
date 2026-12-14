<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Closure;

/**
 * Memo baca per request. Pembaca kontrak yang sering dipanggil berulang dalam satu halaman (ringkasan kelompok, hak
 * akses, periode) menyimpan hasilnya di sini. Seluruh isi dikosongkan otomatis setiap kali ada query tulis
 * (INSERT/UPDATE/DELETE) atau transaksi dibatalkan, sehingga data yang dibaca setelah perubahan selalu segar.
 */
final class RequestMemo
{
    /** @var array<string, mixed> */
    private array $items = [];

    /**
     * @template T
     *
     * @param  Closure(): T  $resolve
     * @return T
     */
    public function remember(string $key, Closure $resolve): mixed
    {
        if (array_key_exists($key, $this->items)) {
            return $this->items[$key];
        }

        return $this->items[$key] = $resolve();
    }

    /** Tandai id kelompok yang sedang didaftar halaman ini (diisi pembaca daftar kelompok). @param list<int> $ids */
    public function listGroups(array $ids): void
    {
        $this->items['groups.listed'] = array_values(array_unique([...($this->items['groups.listed'] ?? []), ...$ids]));
    }

    /**
     * Nilai per kelompok dengan pemuatan berkelompok: bila kelompok ini termasuk daftar yang sedang ditampilkan,
     * nilai semua kelompok di daftar itu dimuat dalam satu panggilan $load (menghindari N+1 di halaman daftar).
     *
     * @template T
     *
     * @param  Closure(list<int>): array<int, T>  $load  peta id → nilai; id yang tidak ada memakai $default
     * @param  T  $default
     * @return T
     */
    public function perGroup(string $namespace, int $groupId, Closure $load, mixed $default = null): mixed
    {
        $key = "$namespace.$groupId";
        if (array_key_exists($key, $this->items)) {
            return $this->items[$key];
        }
        $listed = $this->items['groups.listed'] ?? [];
        $ids = in_array($groupId, $listed, true)
            ? array_values(array_filter($listed, fn (int $id) => ! array_key_exists("$namespace.$id", $this->items)))
            : [$groupId];
        $values = $load($ids);
        foreach ($ids as $id) {
            $this->items["$namespace.$id"] = $values[$id] ?? $default;
        }

        return $this->items[$key];
    }

    public function flush(): void
    {
        $this->items = [];
    }

    /** Query yang mengubah data (dipakai pendengar DB untuk mengosongkan memo). */
    public static function isWrite(string $sql): bool
    {
        return preg_match('/^\s*(insert|update|delete|truncate|merge|alter|create|drop|with\b[\s\S]*\b(insert|update|delete)\b)/i', $sql) === 1;
    }
}
