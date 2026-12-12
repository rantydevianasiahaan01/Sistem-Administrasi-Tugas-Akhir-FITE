<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Services;

/**
 * Kata sandi awal/sementara acak (FR-M00-03). Memenuhi kebijakan FR-M00-10 AC2:
 * minimal 8 karakter, berisi huruf dan angka. Karakter yang mirip (0/O, 1/l/I) dihindari
 * karena kata sandi diserahkan BAAF secara langsung.
 */
final class PasswordGenerator
{
    private const LETTERS = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';

    private const DIGITS = '23456789';

    public function generate(int $length = 10): string
    {
        $length = max(8, $length);
        $all = self::LETTERS.self::DIGITS;

        $chars = [
            self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)],
            self::DIGITS[random_int(0, strlen(self::DIGITS) - 1)],
        ];
        for ($i = 2; $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        // Fisher–Yates dengan random_int (kriptografis).
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
