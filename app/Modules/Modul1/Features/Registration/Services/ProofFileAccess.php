<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Models\User;
use App\Modules\Modul1\Features\Registration\Models\RegistrationRequirementItem;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;

/**
 * Hak akses file bukti syarat kelayakan (registration_requirement_items.proof_file_id):
 * mahasiswa pemilik, Koordinator prodi pendaftaran, dan BAAF. Didaftarkan lewat tag modul1.file_access.
 */
final class ProofFileAccess implements FileAccessResolver
{
    public function __construct(private readonly RegistrationScope $scope) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $item = RegistrationRequirementItem::query()->where('proof_file_id', $fileId)->first(['ta_registration_id']);
        if ($item === null) {
            return null; // bukan file milik fitur Registration
        }

        $user = User::query()->find($userId);
        $registration = TaRegistration::query()->find($item->ta_registration_id);
        if ($user === null || $registration === null || ! $user->is_active) {
            return false;
        }
        if ($user->id === $registration->student_id || $user->isBaaf()) {
            return true;
        }
        $program = $this->scope->programOf($registration);

        return $program !== null && $user->isCoordinatorOf($program);
    }
}
