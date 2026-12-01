<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Common;

/**
 * Satu alasan penolakan aturan bisnis.
 *
 * Dirender ke JSON sebagai { "code", "message", "student_id"? }
 * (Rancangan Route API v3 §bentuk respons).
 */
final readonly class Reason
{
    public function __construct(
        public string $code,
        public string $message,
        public ?int $studentId = null,
    ) {}
}
