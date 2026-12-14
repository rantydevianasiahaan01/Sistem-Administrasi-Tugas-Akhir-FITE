<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\Timeline;

use App\Contracts\Modul1\Common\RuleViolationException;

final class WindowClosedException extends RuleViolationException
{
    public function __construct(public readonly ActivityWindow $window, string $message)
    {
        parent::__construct($message);
    }
}
