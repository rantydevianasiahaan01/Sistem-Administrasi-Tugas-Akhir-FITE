<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Common;

/**
 * Aturan bisnis dilanggar; membawa daftar `reasons[]`. HTTP 409.
 */
class RuleViolationException extends ContractException
{
    /**
     * @param  list<Reason>  $reasons
     */
    public static function because(array $reasons, string $message = 'Aksi ditolak oleh aturan yang berlaku.'): self
    {
        return new self($message, $reasons);
    }

    public function httpStatus(): int
    {
        return 409;
    }
}
