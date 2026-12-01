<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Common;

/**
 * Sumber daya tidak ada, atau tidak boleh diketahui keberadaannya oleh
 * pemanggil (isolasi antarkelompok, NFR-26). HTTP 404.
 */
class ResourceNotFoundException extends ContractException
{
    public static function for(string $resource, int|string $id): self
    {
        return new self("{$resource} dengan id {$id} tidak ditemukan.");
    }

    public function httpStatus(): int
    {
        return 404;
    }
}
