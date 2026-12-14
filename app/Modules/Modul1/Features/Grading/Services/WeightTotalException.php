<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Services;

use Illuminate\Validation\ValidationException;

/**
 * 422 untuk isian komponen penilaian (FR-M01-06 AC2; Route API v3 §5 "422 dengan selisih").
 * Selain `errors` biasa, membawa rincian tingkat yang totalnya ≠ 100% (`kind` = weight untuk bobot,
 * share untuk porsi penilai; `difference` = 100 − total) agar klien dapat menampilkan selisihnya.
 */
final class WeightTotalException extends ValidationException
{
    /** @var list<array{kind: string, path: string, parent: string|null, total: float, difference: float}> */
    public array $mismatches = [];

    /**
     * @param  array<string, string>  $messages  kunci error → pesan
     * @param  list<array{kind: string, path: string, parent: string|null, total: float, difference: float}>  $mismatches
     */
    public static function from(array $messages, array $mismatches): self
    {
        $e = self::withMessages($messages);
        $e->mismatches = $mismatches;

        return $e;
    }
}
