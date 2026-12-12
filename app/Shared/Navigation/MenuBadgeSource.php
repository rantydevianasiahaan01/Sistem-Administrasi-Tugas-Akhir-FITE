<?php

declare(strict_types=1);

namespace App\Shared\Navigation;

use App\Models\User;

/**
 * Sumber angka lencana menu (HTML v6 / Figma K01: "Pendaftaran 2", "Pembimbing 2"…).
 * Diimplementasikan fitur Dashboard lewat kontrak antarfitur; Menu hanya membaca angkanya.
 */
interface MenuBadgeSource
{
    /** @return array<string, int> kunci lencana (config modul1.menu.*.badge) → jumlah */
    public function counts(User $user, string $role): array;
}
