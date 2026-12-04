<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Registration\Models\EligibilityRequirement;
use App\Modules\Modul1\Features\Registration\Models\RegistrationRequirementItem;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pendaftaran TA oleh mahasiswa (FR-M02-01…04): satu pendaftaran per periode aktif prodinya,
 * isian per syarat kelayakan + bukti, simpan draf, ajukan, ajukan ulang setelah "Perlu perbaikan".
 * Keputusan tetap di RegistrationVerificationService (Koordinator TA).
 */
final class RegistrationSubmissionService
{
    public const PROOF_RULE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    public const PROOF_MAX_MB = 5;

    /** Urutan nilai huruf dari terbaik (dipakai saran hasil cek). */
    public const LETTERS = ['A', 'AB', 'B', 'BC', 'C', 'D', 'E'];

    public function __construct(
        private readonly PeriodReader $periods,
        private readonly FileStorageService $files,
        private readonly Container $app,
    ) {}

    /** Pendaftaran mahasiswa untuk periode aktif prodinya; dibuat sebagai draf bila belum ada. */
    public function currentFor(User $student, bool $create = true): ?TaRegistration
    {
        if ($student->account_type !== AccountType::Student || $student->study_program_id === null) {
            return null;
        }
        $period = $this->periods->activePeriod($student->study_program_id);
        if ($period === null) {
            return null;
        }

        $registration = TaRegistration::query()->where('student_id', $student->id)->where('academic_period_id', $period->id)->first();
        if ($registration === null && $create) {
            $registration = DB::transaction(function () use ($student, $period) {
                $r = TaRegistration::query()->create(['student_id' => $student->id, 'academic_period_id' => $period->id, 'status' => 'draft']);
                $this->syncItems($r, $student->study_program_id);

                return $r;
            });
        } elseif ($registration !== null && $registration->status === 'draft') {
            $this->syncItems($registration, $student->study_program_id); // syarat baru dari Koordinator ikut muncul
        }

        return $registration?->load('items.requirement');
    }

    public function isEditable(TaRegistration $r): bool
    {
        return in_array($r->status, ['draft', 'needs_fix'], true);
    }

    /**
     * Simpan isian (draf). $input per eligibility_requirement_id: value, selected_alternative, proof (UploadedFile|null).
     *
     * @param  array<int, array{value?: ?string, selected_alternative?: ?string, proof?: ?UploadedFile}>  $input
     */
    public function save(TaRegistration $r, User $student, array $input): TaRegistration
    {
        $this->assertOwnerEditable($r, $student);

        foreach ($input as $requirementId => $values) {
            $proof = $values['proof'] ?? null;
            if ($proof instanceof UploadedFile) {
                try {
                    $this->files->validate($proof, new FileRule(self::PROOF_RULE_EXTENSIONS, self::PROOF_MAX_MB));
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(["items.$requirementId.proof" => $e->validator->errors()->first()]);
                }
            }
        }

        DB::transaction(function () use ($r, $student, $input) {
            $items = $r->items()->get()->keyBy('eligibility_requirement_id');
            foreach ($input as $requirementId => $values) {
                /** @var RegistrationRequirementItem|null $item */
                $item = $items[(int) $requirementId] ?? null;
                if ($item === null) {
                    continue;
                }
                $data = [
                    'value' => isset($values['value']) && trim((string) $values['value']) !== '' ? mb_strtoupper(trim((string) $values['value'])) : null,
                    'selected_alternative' => $values['selected_alternative'] ?? null ?: null,
                ];
                if (($values['proof'] ?? null) instanceof UploadedFile) {
                    $data['proof_file_id'] = $this->files->store($values['proof'], new FileStoreRequest(
                        uploadedBy: $student->id,
                        kind: 'bukti_syarat',
                        rule: new FileRule(self::PROOF_RULE_EXTENSIONS, self::PROOF_MAX_MB),
                        ownerUserId: $student->id,
                    ))->id;
                }
                $item->forceFill($data)->save();
            }
        });

        return $r->refresh()->load('items.requirement');
    }

    /** Ajukan (draf) atau ajukan ulang (setelah Perlu perbaikan). Semua isian wajib lengkap. */
    public function submit(TaRegistration $r, User $student): TaRegistration
    {
        $this->assertOwnerEditable($r, $student);
        $r->load('items.requirement');

        $errors = [];
        foreach ($r->items as $item) {
            $req = $item->requirement;
            $key = "items.{$req->id}";
            if ($req->alternatives && ! $item->selected_alternative) {
                $errors["$key.selected_alternative"] = "Pilih jenis {$req->name}.";
            }
            if ($req->value_type !== 'file_only') {
                if ($item->value === null) {
                    $errors["$key.value"] = "Isi nilai {$req->name}.";
                } elseif ($req->value_type === 'number' && ! is_numeric(str_replace(',', '.', $item->value))) {
                    $errors["$key.value"] = "{$req->name} harus berupa angka.";
                } elseif ($req->value_type === 'letter' && ! in_array($item->value, self::LETTERS, true)) {
                    $errors["$key.value"] = "{$req->name} harus berupa huruf (A, AB, B, BC, C, D, E).";
                }
            }
            if ($req->requires_proof && $item->proof_file_id === null) {
                $errors["$key.proof"] = "Unggah bukti {$req->name}.";
            }
        }
        if ($r->items->isEmpty()) {
            $errors['items'] = 'Koordinator TA belum menetapkan syarat kelayakan untuk periode ini.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $resubmit = $r->status === 'needs_fix';
        DB::transaction(function () use ($r, $student, $resubmit) {
            $history = $r->decision_history ?? [];
            $history[] = [
                'event' => $resubmit ? 'resubmitted' : 'submitted',
                'by' => $student->id,
                'by_name' => $student->name,
                'at' => now()->toIso8601String(),
            ];
            $r->items()->update(['needs_fix' => false, 'check_result' => null]);
            $r->forceFill(['status' => 'pending', 'submitted_at' => now(), 'decision_history' => $history])->save();
        });

        DB::afterCommit(fn () => $this->notifyCoordinator($r, $student, $resubmit));

        return $r->refresh()->load('items.requirement');
    }

    /** Saran hasil cek untuk Koordinator (tidak mengikat): met bila isian memenuhi nilai minimum. */
    public static function suggestion(EligibilityRequirement $req, RegistrationRequirementItem $item): ?string
    {
        if ($req->min_value === null || $item->value === null) {
            return null;
        }
        if ($req->value_type === 'number' && is_numeric(str_replace(',', '.', $item->value)) && is_numeric($req->min_value)) {
            return (float) str_replace(',', '.', $item->value) >= (float) $req->min_value ? 'met' : 'not_met';
        }
        if ($req->value_type === 'letter') {
            $have = array_search($item->value, self::LETTERS, true);
            $need = array_search(mb_strtoupper($req->min_value), self::LETTERS, true);

            return $have === false || $need === false ? null : ($have <= $need ? 'met' : 'not_met');
        }

        return null;
    }

    private function syncItems(TaRegistration $r, int $programId): void
    {
        $existing = $r->items()->pluck('eligibility_requirement_id')->all();
        EligibilityRequirement::query()
            ->where('study_program_id', $programId)->where('academic_period_id', $r->academic_period_id)->where('is_active', true)
            ->whereNotIn('id', $existing ?: [0])
            ->get()
            ->each(fn (EligibilityRequirement $req) => $r->items()->create(['eligibility_requirement_id' => $req->id]));
    }

    private function assertOwnerEditable(TaRegistration $r, User $student): void
    {
        if ($r->student_id !== $student->id) {
            throw new RuleViolationException('Pendaftaran ini bukan milik Anda.');
        }
        if (! $this->isEditable($r)) {
            throw new RuleViolationException('Pendaftaran tidak dapat diubah (status: '.$r->status.').');
        }
    }

    private function notifyCoordinator(TaRegistration $r, User $student, bool $resubmit): void
    {
        if (! $this->app->bound(NotificationService::class)) {
            return;
        }
        $coordinators = User::query()->where('account_type', AccountType::Coordinator->value)
            ->where('study_program_id', $student->study_program_id)->where('is_active', true)->pluck('id')->all();
        if ($coordinators === []) {
            return;
        }
        $this->app->make(NotificationService::class)->notifyMany($coordinators, new NotificationData(
            type: 'registration.submitted',
            title: $resubmit ? 'Pendaftaran TA diajukan ulang' : 'Pendaftaran TA baru',
            body: "{$student->name} ({$student->username}) ".($resubmit ? 'mengajukan ulang pendaftaran setelah perbaikan.' : 'mengajukan pendaftaran TA.'),
            routeName: 'm1.verifikasi.index',
            dedupeKey: 'registration.submitted.'.$r->id.'.'.count($r->decision_history ?? []),
            context: ['registration_id' => $r->id],
        ));
    }
}
