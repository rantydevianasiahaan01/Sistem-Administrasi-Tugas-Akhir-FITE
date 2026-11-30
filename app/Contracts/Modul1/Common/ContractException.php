<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Common;

use RuntimeException;
use Throwable;

/**
 * Induk semua kesalahan aturan bisnis yang dilempar kontrak publik Modul 1
 * (architect.md §6.3). Pemetaan ke respons HTTP dipasang sekali di
 * bootstrap/app.php.
 */
abstract class ContractException extends RuntimeException
{
    /**
     * @param  list<Reason>  $reasons
     */
    public function __construct(
        string $message,
        public readonly array $reasons = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * Status HTTP untuk kesalahan ini.
     */
    abstract public function httpStatus(): int;
}
