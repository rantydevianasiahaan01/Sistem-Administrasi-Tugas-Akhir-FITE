<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Policies;

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Services\RegistrationScope;

/**
 * Verifikasi kelayakan (FR-M02-03): Koordinator prodi memutuskan; BAAF hanya melihat (AC4);
 * mahasiswa hanya melihat pendaftarannya sendiri.
 */
final class RegistrationPolicy
{
    public function __construct(private readonly RegistrationScope $scope) {}

    public function viewAny(User $actor): bool
    {
        return $actor->is_active && ($actor->isBaaf() || $actor->isCoordinator());
    }

    public function view(User $actor, TaRegistration $r): bool
    {
        if (! $actor->is_active) {
            return false;
        }
        if ($actor->isBaaf() || $actor->id === $r->student_id) {
            return true;
        }
        $program = $this->scope->programOf($r);

        return $program !== null && $actor->isCoordinatorOf($program);
    }

    /** Mendaftar TA (FR-M02-01): mahasiswa aktif yang punya prodi. */
    public function create(User $actor): bool
    {
        return $actor->is_active && $actor->account_type === AccountType::Student && $actor->study_program_id !== null;
    }

    /** Ubah draf/bukti: hanya pemilik (status diperiksa StudentRegistrationService → 409). */
    public function update(User $actor, TaRegistration $r): bool
    {
        return $actor->is_active && $actor->id === $r->student_id;
    }

    /** Ajukan/ajukan ulang: hanya pemilik. */
    public function submit(User $actor, TaRegistration $r): bool
    {
        return $this->update($actor, $r);
    }

    public function verify(User $actor, TaRegistration $r): bool
    {
        $program = $this->scope->programOf($r);

        return $program !== null && $actor->isCoordinatorOf($program);
    }
}
