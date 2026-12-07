<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Examiners\ExaminerAssignment;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Examiners\ExaminerConflictException;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Models\GroupLecturer;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Implementasi asli kontrak publik ExaminerAssignmentService (Spesifikasi Kontrak §3.3; BR-33; R12–R13;
 * Route API §11 langkah 6). Modul 2 menulis penguji HANYA lewat kontrak ini (A7).
 *
 * - Aktor: Koordinator TA aktif prodi kelompok, selain itu NotAuthorizedException (403).
 * - Penguji 1 ≠ Penguji 2 dan keduanya Dosen aktif prodi kelompok, selain itu ValidationException (422).
 * - Pembimbing kelompok tidak boleh menjadi penguji: ExaminerConflictException (409), juga dijaga indeks
 *   unik `group_lecturers (ta_group_id, lecturer_id) WHERE is_active`.
 * - Pembimbing harus sudah dipublikasikan (Route API §11: 409 sebelum publikasi).
 * - Penugasan lama dinonaktifkan (`is_active = false`, `revoked_at`), bukan dihapus. Menetapkan pasangan
 *   yang sama tidak membuat baris baru. Kedua penguji diberi notifikasi setelah commit.
 */
final class DatabaseExaminerAssignmentService implements ExaminerAssignmentService
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function assign(int $groupId, int $examiner1Id, int $examiner2Id, int $actorId): ExaminerAssignment
    {
        $group = Group::query()->find($groupId) ?? throw ResourceNotFoundException::for('Kelompok', $groupId);
        $actor = User::query()->find($actorId);
        if ($actor === null || ! $actor->isCoordinatorOf($group->study_program_id)) {
            throw NotAuthorizedException::for('menetapkan penguji kelompok ini (hanya Koordinator TA prodi kelompok)');
        }
        if ($examiner1Id === $examiner2Id) {
            throw ValidationException::withMessages(['examiner_2_id' => 'Penguji 1 dan Penguji 2 harus berbeda.']);
        }
        foreach (['examiner_1_id' => $examiner1Id, 'examiner_2_id' => $examiner2Id] as $field => $id) {
            $ok = User::query()->whereKey($id)->where('account_type', AccountType::Lecturer)->where('is_active', true)
                ->where('study_program_id', $group->study_program_id)->exists();
            if (! $ok) {
                throw ValidationException::withMessages([$field => 'Penguji harus dosen aktif di prodi kelompok.']);
            }
            if (! User::query()->whereKey($id)->where('can_examine', true)->exists()) {
                throw ValidationException::withMessages([$field => 'Dosen ini terdaftar sebagai Dosen Pembimbing saja, bukan penguji. Ubah perannya di Akun Pengguna (BAAF).']);
            }
        }

        $result = DB::transaction(function () use ($group, $examiner1Id, $examiner2Id, $actorId) {
            $locked = Group::query()->lockForUpdate()->findOrFail($group->id);
            if (! $locked->is_published) {
                throw RuleViolationException::because(
                    [new Reason('supervisors_not_published', 'Publikasikan pembimbing kelompok lebih dulu.')],
                    'Penguji baru dapat ditetapkan setelah pembimbing dipublikasikan.',
                );
            }

            $supervisors = GroupLecturer::query()->where('ta_group_id', $locked->id)->where('is_active', true)
                ->whereIn('role', ['supervisor_1', 'supervisor_2'])->pluck('lecturer_id')->all();
            $reasons = [];
            foreach ([$examiner1Id, $examiner2Id] as $id) {
                if (in_array($id, $supervisors, true)) {
                    $name = (string) User::query()->whereKey($id)->value('name');
                    $reasons[] = new Reason('examiner_is_supervisor', "$name adalah pembimbing kelompok ini.");
                }
            }
            if ($reasons !== []) {
                throw new ExaminerConflictException('Penguji tidak boleh pembimbing kelompok yang sama (BR-33).', $reasons);
            }

            $current = GroupLecturer::query()->where('ta_group_id', $locked->id)->where('is_active', true)
                ->whereIn('role', ['examiner_1', 'examiner_2'])->get()->keyBy('role');
            if (($current['examiner_1']->lecturer_id ?? null) === $examiner1Id && ($current['examiner_2']->lecturer_id ?? null) === $examiner2Id) {
                return null; // sama dengan penugasan aktif: tidak ada perubahan
            }

            $now = now();
            GroupLecturer::query()->where('ta_group_id', $locked->id)->where('is_active', true)
                ->whereIn('role', ['examiner_1', 'examiner_2'])
                ->update(['is_active' => false, 'revoked_at' => $now, 'updated_at' => $now]);

            try {
                foreach (['examiner_1' => $examiner1Id, 'examiner_2' => $examiner2Id] as $role => $id) {
                    // savepoint: pelanggaran indeks unik menjadi 409 tanpa membatalkan transaksi pemanggil
                    DB::transaction(fn () => GroupLecturer::query()->create([
                        'ta_group_id' => $locked->id, 'lecturer_id' => $id, 'role' => $role,
                        'assigned_by' => $actorId, 'assigned_at' => $now, 'is_active' => true,
                    ]));
                }
            } catch (QueryException $e) {
                if (($e->errorInfo[0] ?? null) === '23505') {
                    throw new ExaminerConflictException('Dosen ini sudah berperan aktif di kelompok ini (BR-33).', [
                        new Reason('lecturer_already_assigned', 'Satu dosen hanya boleh satu peran aktif per kelompok.'),
                    ]);
                }
                throw $e;
            }

            return $locked;
        });

        if ($result !== null) {
            $this->notifications->notifyMany([$examiner1Id, $examiner2Id], new NotificationData(
                type: 'm1.examiner_assigned',
                title: 'Penugasan penguji',
                body: "Anda ditetapkan sebagai penguji kelompok {$group->name}".($group->current_title ? " ({$group->current_title})." : '.'),
                routeName: 'm1.lecturer.examined',
                groupId: $group->id,
                dedupeKey: "m1.examiner_assigned:{$group->id}:$examiner1Id:$examiner2Id:".now()->timestamp,
                context: ['group_id' => $group->id],
            ));
        }

        return $this->current($groupId) ?? throw new \LogicException('Penugasan penguji tidak tersimpan.');
    }

    public function current(int $groupId): ?ExaminerAssignment
    {
        $rows = GroupLecturer::query()->where('ta_group_id', $groupId)->where('is_active', true)
            ->whereIn('role', ['examiner_1', 'examiner_2'])->get()->keyBy('role');
        if (! isset($rows['examiner_1'], $rows['examiner_2'])) {
            return null;
        }
        $first = $rows['examiner_1'];

        return new ExaminerAssignment(
            groupId: $groupId,
            examiner1Id: $first->lecturer_id,
            examiner2Id: $rows['examiner_2']->lecturer_id,
            assignedBy: (int) $first->assigned_by,
            assignedAt: DateTimeImmutable::createFromInterface($first->assigned_at),
        );
    }
}
