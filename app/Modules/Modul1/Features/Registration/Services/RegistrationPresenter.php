<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\User;
use App\Modules\Modul1\Features\Registration\Models\EligibilityRequirement;
use App\Modules\Modul1\Features\Registration\Models\RegistrationRequirementItem;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use Illuminate\Support\Facades\Gate;

/** Bentuk JSON pendaftaran (Route API v3 §6), dipakai API dan halaman Livewire. */
final class RegistrationPresenter
{
    // Kapitalisasi mengikuti Figma "PERUBAHAN · HTML v6" B03 ('Perlu Perbaikan', 'Menunggu Verifikasi').
    public const STATUS_LABELS = [
        'draft' => 'Draf', 'pending' => 'Menunggu Verifikasi', 'eligible' => 'Layak',
        'needs_fix' => 'Perlu Perbaikan', 'ineligible' => 'Tidak Layak',
    ];

    public function __construct(
        private readonly RegistrationScope $scope,
        private readonly FileAccessService $files,
    ) {}

    /** @return array<string, mixed> */
    public function present(TaRegistration $r, User $viewer): array
    {
        $r->loadMissing(['student:id,username,name,class,study_program_id', 'decider:id,name', 'items.requirement']);

        return [
            'id' => $r->id,
            'status' => $r->status,
            'status_label' => self::STATUS_LABELS[$r->status] ?? $r->status,
            'academic_period_id' => $r->academic_period_id,
            'study_program_id' => $this->scope->programOf($r),
            'submitted_at' => $r->submitted_at?->toIso8601String(),
            'decided_at' => $r->decided_at?->toIso8601String(),
            'decided_by' => $r->decider?->only(['id', 'name']),
            'decision_reason' => $r->decision_reason,
            'student' => $r->student?->only(['id', 'username', 'name', 'class']),
            'items' => $r->items->sortBy('eligibility_requirement_id')->map(fn (RegistrationRequirementItem $i) => $this->item($i, $viewer))->values()->all(),
            'history' => $r->decision_history ?? [],
            'can_edit' => $viewer->id === $r->student_id && in_array($r->status, ['draft', 'needs_fix'], true),
            'can_submit' => $viewer->id === $r->student_id && $r->status === 'draft',
            'can_resubmit' => $viewer->id === $r->student_id && $r->status === 'needs_fix',
            'can_verify' => $r->status === 'pending' && Gate::forUser($viewer)->allows('verify', $r),
        ];
    }

    /** @return array<string, mixed> */
    public function item(RegistrationRequirementItem $i, User $viewer): array
    {
        $req = $i->requirement;
        $proof = null;
        if ($i->proof_file_id !== null) {
            try {
                $meta = $this->files->metadata($i->proof_file_id, $viewer->id);
                $proof = ['file_id' => $meta->id, 'original_name' => $meta->originalName, 'size' => $meta->size];
            } catch (ContractException) {
                $proof = ['file_id' => $i->proof_file_id, 'original_name' => null, 'size' => null];
            }
        }

        return [
            'id' => $i->id,
            'eligibility_requirement_id' => $i->eligibility_requirement_id,
            'name' => $req?->name,
            'value_type' => $req?->value_type,
            'min_value' => $req?->min_value,
            'alternatives' => $req?->alternatives,
            'requires_proof' => $req?->requires_proof,
            'value' => $i->value,
            'selected_alternative' => $i->selected_alternative,
            'proof_file_id' => $i->proof_file_id,
            'proof' => $proof,
            'suggested_result' => $req !== null
                ? EligibilityRequirementService::suggest($req, $i->value, $i->selected_alternative, $i->proof_file_id !== null)
                : null,
            'check_result' => $i->check_result,
            'needs_fix' => $i->needs_fix,
        ];
    }

    /** @return array<string, mixed> */
    public static function requirement(EligibilityRequirement $r): array
    {
        return [
            'id' => $r->id,
            'name' => $r->name,
            'value_type' => $r->value_type,
            'min_value' => $r->min_value,
            'alternatives' => $r->alternatives ?? [],
            'requires_proof' => $r->requires_proof,
            'is_active' => $r->is_active,
        ];
    }
}
