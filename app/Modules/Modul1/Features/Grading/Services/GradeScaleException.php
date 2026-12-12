<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Services;

use Illuminate\Validation\ValidationException;

/**
 * 422 untuk skala nilai (FR-M01-07 AC1–AC2; Route API v3 §5 "Tumpang tindih/celah 0–100 = 422").
 * Selain `errors` biasa, membawa rincian masalah cakupan agar klien dapat menandai rentangnya:
 * `type` = start (tidak mulai dari 0) | end (tidak berakhir di 100) | gap (celah) | overlap (tumpang tindih),
 * `letters` = huruf yang terlibat, `from`/`to` = rentang nilai yang bermasalah.
 */
final class GradeScaleException extends ValidationException
{
    /** @var list<array{type: string, letters: list<string>, from: float, to: float}> */
    public array $issues = [];

    /**
     * @param  array<string, list<string>>  $messages
     * @param  list<array{type: string, letters: list<string>, from: float, to: float}>  $issues
     */
    public static function from(array $messages, array $issues): self
    {
        $e = self::withMessages($messages);
        $e->issues = $issues;

        return $e;
    }
}
