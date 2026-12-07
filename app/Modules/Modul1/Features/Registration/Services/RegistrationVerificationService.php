<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul1\Features\Registration\Models\RegistrationRequirementItem;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Verifikasi kelayakan oleh Koordinator (FR-M02-03, UC-M02-03; T4-37).
 * - Antrean pendaftaran prodi Koordinator (BAAF: semua prodi, lihat saja).
 * - Checklist per syarat + bukti; keputusan Layak / Perlu perbaikan / Tidak layak.
 * - Bukan Layak wajib beralasan; Perlu perbaikan wajib menandai item yang harus diganti.
 * - Riwayat keputusan ditambahkan ke decision_history (FR-M02-04 AC2); mahasiswa diberi notifikasi.
 */
final class RegistrationVerificationService
{
    public function __construct(
        private readonly RegistrationScope $scope,
        private readonly Container $app,
    ) {}

    /** @param array{status?:string, period_id?:int, study_program_id?:int, search?:string, per_page?:int} $filters */
    public function queue(User $actor, array $filters): LengthAwarePaginator
    {
        $periodIds = $this->scope->periodIdsFor($actor, $filters['study_program_id'] ?? null);

        $q = TaRegistration::query()
            ->with('student:id,username,name,class,study_program_id')
            ->withCount([
                'items',
                'items as flagged_items_count' => fn ($i) => $i->where('needs_fix', true),
            ])
            ->when($periodIds !== null, fn ($q) => $q->whereIn('academic_period_id', $periodIds))
            ->when(isset($filters['period_id']), fn ($q) => $q->where('academic_period_id', $filters['period_id']))
            // 'all' = semua yang sudah diajukan (Figma K02 "Antrean kelayakan"): menunggu verifikasi di atas.
            ->when(($filters['status'] ?? 'pending') === 'all',
                fn ($q) => $q->where('status', '<>', 'draft')
                    ->when(($filters['sort'] ?? null) !== 'terbaru', fn ($o) => $o->orderByRaw("case status when 'pending' then 0 when 'needs_fix' then 1 else 2 end")),
                fn ($q) => $q->where('status', $filters['status'] ?? 'pending'))
            ->when(isset($filters['search']) && $filters['search'] !== '', function ($q) use ($filters) {
                $term = '%'.mb_strtolower($filters['search']).'%';
                $q->whereHas('student', fn ($s) => $s->whereRaw('lower(name) like ?', [$term])->orWhere('username', 'like', $term));
            })
            // API: antrean, yang lebih dulu mengajukan di atas. Halaman Koordinator (sort=terbaru): terbaru di atas (masukan 13).
            ->when(($filters['sort'] ?? null) === 'terbaru',
                fn ($q) => $q->orderByDesc('submitted_at')->orderByDesc('id'),
                fn ($q) => $q->orderBy('submitted_at')->orderBy('id'));

        return $q->paginate(min((int) ($filters['per_page'] ?? 20), 100));
    }

    public function load(TaRegistration $r): TaRegistration
    {
        return $r->load(['student:id,username,name,class,study_program_id', 'decider:id,name', 'items.requirement']);
    }

    /**
     * @param  'eligible'|'needs_fix'|'ineligible'  $decision
     * @param  list<array{eligibility_requirement_id:int, check_result:string, needs_fix?:bool}>  $items
     *
     * @throws RuleViolationException 409 bila status bukan pending (sudah diputuskan / masih draf)
     * @throws ValidationException 422 bila checklist tidak lengkap atau tidak konsisten dengan keputusan
     */
    public function verify(TaRegistration $registration, User $actor, string $decision, array $items, ?string $reason): TaRegistration
    {
        $reason = $reason !== null ? trim($reason) : null;

        $result = DB::transaction(function () use ($registration, $actor, $decision, $items, $reason) {
            /** @var TaRegistration $r */
            $r = TaRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            if ($r->status !== 'pending') {
                throw new RuleViolationException('Pendaftaran ini tidak sedang menunggu verifikasi (status: '.$r->status.').');
            }

            $existing = $r->items()->get()->keyBy('eligibility_requirement_id');
            $given = collect($items)->keyBy(fn ($i) => (int) $i['eligibility_requirement_id']);

            $errors = [];
            $missing = $existing->keys()->diff($given->keys());
            $unknown = $given->keys()->diff($existing->keys());
            if ($missing->isNotEmpty()) {
                $errors['items'][] = 'Semua syarat harus diperiksa. Belum diperiksa: '.$missing->count().' syarat.';
            }
            if ($unknown->isNotEmpty()) {
                $errors['items'][] = 'Ada syarat yang bukan bagian dari pendaftaran ini.';
            }

            $notMet = $given->filter(fn ($i) => $i['check_result'] === 'not_met')->count();
            $flagged = $given->filter(fn ($i) => (bool) ($i['needs_fix'] ?? false))->count();

            if ($decision === 'eligible' && ($notMet > 0 || $flagged > 0)) {
                $errors['decision'][] = 'Keputusan Layak hanya bila semua syarat terpenuhi dan tidak ada item yang ditandai perbaikan.';
            }
            if ($decision !== 'eligible' && ($reason === null || $reason === '')) {
                $errors['reason'][] = 'Alasan wajib diisi untuk keputusan Perlu perbaikan atau Tidak layak.';
            }
            if ($decision === 'needs_fix' && $flagged === 0) {
                $errors['items'][] = 'Tandai minimal satu item yang perlu diperbaiki mahasiswa.';
            }
            if ($decision === 'ineligible' && $notMet === 0) {
                $errors['items'][] = 'Keputusan Tidak layak memerlukan minimal satu syarat yang tidak terpenuhi.';
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            foreach ($given as $reqId => $i) {
                /** @var RegistrationRequirementItem $item */
                $item = $existing[$reqId];
                $item->forceFill([
                    'check_result' => $i['check_result'],
                    'needs_fix' => $decision === 'needs_fix' && (bool) ($i['needs_fix'] ?? false),
                ])->save();
            }

            $now = now();
            $history = $r->decision_history ?? [];
            $history[] = [
                'event' => 'decided',
                'decision' => $decision,
                'reason' => $decision === 'eligible' ? null : $reason,
                'decided_by' => $actor->id,
                'decided_by_name' => $actor->name,
                'at' => $now->toIso8601String(),
                // Isian saat diputuskan disimpan agar ajukan ulang bisa memeriksa item bertanda sudah diganti (FR-M02-04 AC1).
                'items' => $given->map(fn ($i, $id) => [
                    'eligibility_requirement_id' => $id,
                    'check_result' => $i['check_result'],
                    'needs_fix' => (bool) ($i['needs_fix'] ?? false),
                    'value' => $existing[$id]->value,
                    'selected_alternative' => $existing[$id]->selected_alternative,
                    'proof_file_id' => $existing[$id]->proof_file_id,
                ])->values()->all(),
            ];

            $r->forceFill([
                'status' => $decision,
                'decided_by' => $actor->id,
                'decided_at' => $now,
                'decision_reason' => $decision === 'eligible' ? null : $reason,
                'decision_history' => $history,
            ])->save();

            return $r;
        });

        DB::afterCommit(fn () => $this->notifyStudent($result));

        return $this->load($result);
    }

    private function notifyStudent(TaRegistration $r): void
    {
        $label = ['eligible' => 'Layak', 'needs_fix' => 'Perlu perbaikan', 'ineligible' => 'Tidak layak'][$r->status];
        $body = $r->status === 'eligible'
            ? 'Pendaftaran TA Anda dinyatakan Layak. Anda dapat dibentuk ke dalam kelompok oleh Koordinator.'
            : 'Pendaftaran TA Anda dinyatakan '.$label.'. Alasan: '.$r->decision_reason;

        $this->app->make(NotificationService::class)->notify($r->student_id, new NotificationData(
            type: 'registration.decided',
            title: 'Hasil verifikasi kelayakan: '.$label,
            body: $body,
            routeName: $r->status === 'needs_fix' ? 'm1.registration.form' : 'm1.registration.history',
            dedupeKey: 'registration.decided.'.$r->id.'.'.count($r->decision_history ?? []),
            context: ['registration_id' => $r->id, 'status' => $r->status],
        ));
    }
}
