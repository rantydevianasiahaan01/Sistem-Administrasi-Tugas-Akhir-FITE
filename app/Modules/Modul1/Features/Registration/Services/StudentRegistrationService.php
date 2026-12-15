<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Registration\Models\EligibilityRequirement;
use App\Modules\Modul1\Features\Registration\Models\RegistrationRequirementItem;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Shared\Validation\ValidUploadedFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Pendaftaran TA oleh mahasiswa (FR-M02-01 draf + ajukan, FR-M02-02 bukti, FR-M02-04 ajukan ulang +
 * riwayat; Route API v3 §6).
 *
 * - Satu pendaftaran per mahasiswa per periode aktif prodinya (UNIQUE → 409). Membuat draf dan
 *   mengajukan hanya di jendela pendaftaran timeline (R7 → 409).
 * - Draf berisi satu item per syarat aktif; item disinkronkan dengan syarat aktif selama draf.
 * - Ubah isian dan bukti hanya saat `draft` atau `needs_fix`; saat `needs_fix` hanya item yang
 *   ditandai Koordinator yang boleh diubah (lainnya 422).
 * - Ajukan: 422 bila item wajib kosong (nilai, alternatif, atau bukti). Ajukan ulang: 422 bila item
 *   bertanda belum diganti (AC1). Setiap langkah dicatat di `decision_history` (AC2) dan Koordinator
 *   prodi diberi notifikasi setelah commit.
 */
final class StudentRegistrationService
{
    public function __construct(
        private readonly RegistrationScope $scope,
        private readonly RegistrationWindow $window,
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
    ) {}

    public static function evidenceRule(): FileRule
    {
        return new FileRule(['pdf', 'jpg', 'jpeg', 'png'], (int) config('modul1.registration.evidence_max_mb', 5));
    }

    /** Pendaftaran mahasiswa untuk periode aktif prodinya (null = belum ada). */
    public function current(User $student): ?TaRegistration
    {
        $period = $this->scope->activePeriodOf($student);
        if ($period === null) {
            return null;
        }
        $r = TaRegistration::query()->where('student_id', $student->id)->where('academic_period_id', $period->id)->first();
        if ($r !== null && in_array($r->status, ['draft', 'needs_fix'], true)) {
            $this->syncItems($r);
        }

        return $r;
    }

    /** FR-M02-01 AC1–AC3: membuat draf. */
    public function create(User $student): TaRegistration
    {
        $this->ensureStudent($student);
        $period = $this->scope->activePeriodOf($student)
            ?? throw RuleViolationException::because([new Reason('no_active_period', 'Prodi Anda belum punya periode aktif.')], 'Pendaftaran belum dibuka.');
        $this->window->assertOpen($period->id);

        return DB::transaction(function () use ($student, $period) {
            $exists = TaRegistration::query()->where('student_id', $student->id)->where('academic_period_id', $period->id)->lockForUpdate()->exists();
            if ($exists) {
                throw RuleViolationException::because([new Reason('registration_exists', 'Anda sudah punya pendaftaran untuk periode ini.')], 'Pendaftaran sudah ada.');
            }
            $r = TaRegistration::query()->create([
                'student_id' => $student->id, 'academic_period_id' => $period->id, 'status' => 'draft',
                'decision_history' => [['event' => 'created', 'at' => now()->toIso8601String()]],
            ]);
            $this->syncItems($r);

            return $r->load('items.requirement');
        });
    }

    /**
     * FR-M02-01 AC2: simpan draf. `items[]` = {eligibility_requirement_id, value?, selected_alternative?}.
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function saveItems(TaRegistration $r, User $student, array $items): TaRegistration
    {
        $data = Validator::make(['items' => $items], [
            'items' => ['required', 'array', 'min:1'],
            'items.*.eligibility_requirement_id' => ['required', 'integer', 'distinct'],
            'items.*.value' => ['nullable', 'string', 'max:50'],
            'items.*.selected_alternative' => ['nullable', 'string', 'max:50'],
        ], [], ['items.*.value' => 'nilai', 'items.*.selected_alternative' => 'alternatif'])->validate();

        return DB::transaction(function () use ($r, $student, $data) {
            $locked = $this->editable($r, $student);
            $existing = $locked->items()->with('requirement')->get()->keyBy('eligibility_requirement_id');
            foreach ($data['items'] as $i => $row) {
                $item = $existing->get((int) $row['eligibility_requirement_id'])
                    ?? throw ValidationException::withMessages(["items.$i.eligibility_requirement_id" => 'Syarat ini bukan bagian dari pendaftaran Anda.']);
                $this->assertItemEditable($locked, $item, "items.$i");
                $this->fillItem($item, $row, "items.$i");
                $item->save();
            }

            return $locked->load('items.requirement');
        });
    }

    /** FR-M02-02: unggah bukti satu syarat (+ nilai). Bukti lama digantikan. */
    public function attachEvidence(TaRegistration $r, User $student, int $requirementId, UploadedFile $file, ?string $value, ?string $alternative): RegistrationRequirementItem
    {
        Validator::make(['file' => $file], ['file' => ['required', new ValidUploadedFile(self::evidenceRule())]])->validate();

        return DB::transaction(function () use ($r, $student, $requirementId, $file, $value, $alternative) {
            $locked = $this->editable($r, $student);
            $item = $locked->items()->with('requirement')->where('eligibility_requirement_id', $requirementId)->first()
                ?? throw ValidationException::withMessages(['eligibility_requirement_id' => 'Syarat ini bukan bagian dari pendaftaran Anda.']);
            $this->assertItemEditable($locked, $item, 'eligibility_requirement_id');
            if ($value !== null || $alternative !== null) {
                $this->fillItem($item, ['value' => $value, 'selected_alternative' => $alternative], 'value');
            }
            $meta = $this->files->store($file, new FileStoreRequest(
                uploadedBy: $student->id, kind: 'bukti_syarat_'.$requirementId, rule: self::evidenceRule(), ownerUserId: $student->id,
            ));
            $item->proof_file_id = $meta->id;
            $item->save();

            return $item->load('requirement');
        });
    }

    /** Hapus bukti (hanya selama draf/perlu perbaikan). */
    public function removeEvidence(TaRegistration $r, User $student, RegistrationRequirementItem $item): void
    {
        DB::transaction(function () use ($r, $student, $item) {
            $locked = $this->editable($r, $student);
            abort_unless($item->ta_registration_id === $locked->id, 404);
            $this->assertItemEditable($locked, $item, 'evidence');
            $item->forceFill(['proof_file_id' => null])->save();
        });
    }

    /** FR-M02-01 AC1, FR-M02-02 AC2: draft → pending. */
    public function submit(TaRegistration $r, User $student): TaRegistration
    {
        $result = DB::transaction(function () use ($r, $student) {
            $locked = $this->lockOwn($r, $student);
            if ($locked->status !== 'draft') {
                throw RuleViolationException::because([new Reason('not_draft', 'Status saat ini: '.$locked->status.'.')], 'Hanya draf yang dapat diajukan.');
            }
            $this->window->assertOpen($locked->academic_period_id);
            $this->syncItems($locked);
            $this->assertComplete($locked);

            return $this->toPending($locked, 'submitted');
        });
        $this->notifyCoordinators($result, 'diajukan');

        return $result;
    }

    /** FR-M02-04 AC1, AC3: needs_fix → pending; item bertanda wajib sudah diganti. */
    public function resubmit(TaRegistration $r, User $student): TaRegistration
    {
        $result = DB::transaction(function () use ($r, $student) {
            $locked = $this->lockOwn($r, $student);
            if ($locked->status !== 'needs_fix') {
                throw RuleViolationException::because([new Reason('not_needs_fix', 'Status saat ini: '.(RegistrationPresenter::STATUS_LABELS[$locked->status] ?? $locked->status).'.')], 'Hanya pendaftaran berstatus Perlu perbaikan yang dapat diajukan ulang.');
            }
            $this->assertComplete($locked);

            $snapshot = collect($this->lastDecision($locked)['items'] ?? [])->keyBy('eligibility_requirement_id');
            $unchanged = [];
            foreach ($locked->items()->with('requirement')->where('needs_fix', true)->get() as $item) {
                $before = $snapshot->get($item->eligibility_requirement_id);
                $changed = $before === null || ! array_key_exists('value', $before)
                    || ($before['value'] ?? null) !== $item->value
                    || ($before['selected_alternative'] ?? null) !== $item->selected_alternative
                    || ($before['proof_file_id'] ?? null) !== $item->proof_file_id;
                if (! $changed) {
                    $unchanged[] = $item->requirement?->name ?? ('#'.$item->eligibility_requirement_id);
                }
            }
            if ($unchanged !== []) {
                throw ValidationException::withMessages(['items' => 'Item yang ditandai Koordinator belum diganti: '.implode(', ', $unchanged).'.']);
            }

            return $this->toPending($locked, 'resubmitted');
        });
        $this->notifyCoordinators($result, 'diajukan ulang');

        return $result;
    }

    /** Selaraskan item dengan syarat aktif periode (selama draf; saat needs_fix hanya menambah). */
    public function syncItems(TaRegistration $r): void
    {
        $program = $this->scope->programOf($r);
        $active = EligibilityRequirement::query()->where('academic_period_id', $r->academic_period_id)
            ->when($program !== null, fn ($q) => $q->where('study_program_id', $program))
            ->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id);
        $have = $r->items()->pluck('eligibility_requirement_id')->map(fn ($id) => (int) $id);

        foreach ($active->diff($have) as $reqId) {
            RegistrationRequirementItem::query()->create([
                'ta_registration_id' => $r->id, 'eligibility_requirement_id' => $reqId, 'needs_fix' => false,
            ]);
        }
        if ($r->status === 'draft') {
            $r->items()->whereNotIn('eligibility_requirement_id', $active->all())->delete();
        }
        $r->unsetRelation('items');
    }

    /** @return array<string, mixed>|null keputusan terakhir di riwayat */
    public function lastDecision(TaRegistration $r): ?array
    {
        return collect($r->decision_history ?? [])->last(fn ($e) => ($e['event'] ?? null) === 'decided');
    }

    private function toPending(TaRegistration $r, string $event): TaRegistration
    {
        $history = $r->decision_history ?? [];
        $history[] = ['event' => $event, 'at' => now()->toIso8601String()];
        $r->forceFill(['status' => 'pending', 'submitted_at' => now(), 'decision_history' => $history])->save();

        return $r->load('items.requirement');
    }

    private function assertComplete(TaRegistration $r): void
    {
        $errors = [];
        foreach ($r->items()->with('requirement')->get() as $item) {
            $req = $item->requirement;
            if ($req === null || ! $req->is_active && $r->status === 'draft') {
                continue;
            }
            $missing = [];
            if ($req->value_type !== 'file_only' && ($item->value === null || trim($item->value) === '')) {
                $missing[] = 'nilai';
            }
            if (! empty($req->alternatives) && ($item->selected_alternative === null || $item->selected_alternative === '')) {
                $missing[] = 'pilihan alternatif';
            }
            if ($req->requires_proof && $item->proof_file_id === null) {
                $missing[] = 'bukti';
            }
            if ($missing !== []) {
                $errors['items.'.$req->id][] = "{$req->name}: ".implode(', ', $missing).' belum diisi.';
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @param array<string, mixed> $row */
    private function fillItem(RegistrationRequirementItem $item, array $row, string $key): void
    {
        $req = $item->requirement;
        $value = isset($row['value']) && $row['value'] !== '' ? trim((string) $row['value']) : null;
        $alt = isset($row['selected_alternative']) && $row['selected_alternative'] !== '' ? trim((string) $row['selected_alternative']) : null;

        if ($req !== null && $value !== null) {
            if ($req->value_type === 'number' && ! is_numeric(str_replace(',', '.', $value))) {
                throw ValidationException::withMessages(["$key.value" => "{$req->name}: nilai harus berupa angka."]);
            }
            if ($req->value_type === 'letter') {
                $value = strtoupper($value);
                if (! in_array($value, EligibilityRequirementService::LETTERS, true)) {
                    throw ValidationException::withMessages(["$key.value" => "{$req->name}: nilai huruf harus salah satu dari ".implode(', ', EligibilityRequirementService::LETTERS).'.']);
                }
            }
            if ($req->value_type === 'file_only') {
                $value = null;
            }
        }
        if ($req !== null && $alt !== null && ! collect($req->alternatives ?? [])->pluck('name')->contains($alt)) {
            throw ValidationException::withMessages(["$key.selected_alternative" => "{$req->name}: alternatif tidak dikenal."]);
        }
        $item->value = $value;
        $item->selected_alternative = $alt;
    }

    private function editable(TaRegistration $r, User $student): TaRegistration
    {
        $locked = $this->lockOwn($r, $student);
        if (! in_array($locked->status, ['draft', 'needs_fix'], true)) {
            throw RuleViolationException::because(
                [new Reason('registration_locked', 'Status saat ini: '.$locked->status.'.')],
                'Pendaftaran hanya dapat diubah saat draf atau perlu perbaikan.',
            );
        }

        return $locked;
    }

    private function assertItemEditable(TaRegistration $r, RegistrationRequirementItem $item, string $key): void
    {
        if ($r->status === 'needs_fix' && ! $item->needs_fix) {
            throw ValidationException::withMessages([$key => 'Hanya item yang ditandai Koordinator yang dapat diubah.']);
        }
    }

    private function lockOwn(TaRegistration $r, User $student): TaRegistration
    {
        /** @var TaRegistration $locked */
        $locked = TaRegistration::query()->lockForUpdate()->findOrFail($r->id);
        if ($locked->student_id !== $student->id) {
            throw NotAuthorizedException::for('mengubah pendaftaran milik mahasiswa lain');
        }

        return $locked;
    }

    private function ensureStudent(User $user): void
    {
        if ($user->account_type !== AccountType::Student || ! $user->is_active) {
            throw NotAuthorizedException::for('mendaftar TA (khusus mahasiswa)');
        }
    }

    private function notifyCoordinators(TaRegistration $r, string $verb): void
    {
        $program = $this->scope->programOf($r);
        if ($program === null) {
            return;
        }
        $coordinators = User::query()->where('account_type', AccountType::Coordinator)->where('study_program_id', $program)
            ->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $student = User::query()->find($r->student_id, ['id', 'name', 'username']);

        $this->notifications->notifyMany($coordinators, new NotificationData(
            type: 'm1.registration_submitted',
            title: 'Pendaftaran TA menunggu verifikasi',
            body: "Pendaftaran {$student?->name} ({$student?->username}) $verb.",
            routeName: 'm1.registrations.show',
            routeParams: ['registration' => $r->id],
            dedupeKey: "m1.registration_submitted:{$r->id}:".count($r->decision_history ?? []),
            context: ['registration_id' => $r->id],
        ));
    }
}
