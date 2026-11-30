<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Common;

/**
 * Pemanggil dikenali tetapi tidak berhak atas aksi ini. HTTP 403.
 */
class NotAuthorizedException extends ContractException
{
    public static function for(string $action): self
    {
        return new self("Tidak berhak melakukan: {$action}.");
    }

    public function httpStatus(): int
    {
        return 403;
    }
}
