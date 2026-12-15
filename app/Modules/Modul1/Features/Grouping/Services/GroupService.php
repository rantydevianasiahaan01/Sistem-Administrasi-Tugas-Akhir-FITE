<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Contracts\Registration\EligibilityStatusReader;
use App\Modules\Modul1\Contracts\Registration\EligibleStudent;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Models\GroupMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan bisnis pembentukan kelompok (FR-M03-02, FR-M03-10; Route API v3 §7.1).
 * Hak akses dicek Policy di pemanggil.
 *
 * - Kelompok dibentuk di periode AKTIF prodi Koordinator (409 bila belum ada).
 * - Anggota hanya mahasiswa Layak periode itu (EligibilityStatusReader, BR-17) → 422.
 * - Jumlah anggota ≤ parameter max_group_members (snapshot) → 422.
 * - Nama TA<kode>-<n> (M03-10) → 422 bila format salah, 409 bila sudah dipakai.
 * - Mahasiswa yang sudah punya kelompok aktif → 409 (partial unique index sebagai lapis terakhir).
 * - config_snapshot + config_version disalin saat dibentuk (BR-36) dan tidak berubah setelahnya.
 * - Ubah hanya sebelum pembimbing dipublikasikan; hapus hanya bila belum punya usulan,
 *   pembimbing, atau bimbingan.
 */
final class GroupService
{
    /** Tabel milik fitur lain yang membuat kelompok tidak boleh dihapus (cek exists saja). */
    private const USAGES = [
        'title_proposals' => ['group_has_proposal', 'Kelompok sudah mengajukan usulan judul.'],
        'group_lecturers' => ['group_has_lecturers', 'Kelompok sudah punya pembimbing atau penguji.'],
        'guidance_schedules' => ['group_has_guidance', 'Kelompok sudah punya jadwal bimbingan.'],
    ];

    public function __construct(
        private readonly PeriodReader $periods,
        private readonly EligibilityStatusReader $eligibility,
        private readonly ConfigurationSnapshotBuilder $snapshots,
        private readonly GroupNaming $naming,
        private readonly NotificationService $notifications,
    ) {}

    /** @throws RuleViolationException prodi belum punya periode aktif */
    public function activePeriod(int $studyProgramId): PeriodData
    {
        return $this->periods->activePeriod($studyProgramId)
            ?? throw new RuleViolationException('Prodi ini belum punya periode akademik aktif.', [
                new Reason('no_active_period', 'Aktifkan periode akademik di Master Data sebelum membentuk kelompok.'),
            ]);
    }

    /** Batas anggota per kelompok dari konfigurasi prodi periode itu (parameter max_group_members; 0 = tanpa batas). */
    public function maxMembers(int $studyProgramId, int $periodId): int
    {
        return (int) ($this->snapshots->current($studyProgramId, $periodId)->snapshot['parameters']['max_group_members'] ?? 0);
    }

    /** Pratinjau kode resmi untuk nomor urut tertentu (Figma K03_01 "Kode resmi otomatis"). */
    public function officialCodePreview(int $studyProgramId, PeriodData $period, int $sequence): string
    {
        $format = $this->snapshots->current($studyProgramId, $period->id)->snapshot['parameters']['group_code_format'] ?? null;

        return $this->naming->officialCode($format, $studyProgramId, $period, max(1, $sequence));
    }

    /**
     * Mahasiswa Layak periode itu yang belum punya kelompok aktif (M03-02 AC2).
     *
     * @return list<array{student_id: int, registration_id: int, name: string, username: string, class: ?string}>
     */
    public function availableStudents(int $periodId): array
    {
        $eligible = $this->eligibility->eligibleStudents($periodId);
        if ($eligible === []) {
            return [];
        }

        $ids = array_map(fn (EligibleStudent $e) => $e->studentId, $eligible);
        $grouped = GroupMember::query()->whereIn('student_id', $ids)->where('is_active', true)->pluck('student_id')->all();
        $users = User::query()->whereIn('id', $ids)->get(['id', 'name', 'username', 'class'])->keyBy('id');

        $result = [];
        foreach ($eligible as $e) {
            $u = $users->get($e->studentId);
            if ($u === null || in_array($e->studentId, $grouped, true)) {
                continue;
            }
            $result[] = [
                'student_id' => $e->studentId,
                'registration_id' => $e->registrationId,
                'name' => $u->name,
                'username' => $u->username,
                'class' => $u->class,
            ];
        }
        usort($result, fn (array $a, array $b) => strcmp($a['username'], $b['username']));

        return $result;
    }

    /** @param list<int> $memberIds */
    public function create(User $actor, int $studyProgramId, string $name, array $memberIds): Group
    {
        $period = $this->activePeriod($studyProgramId);
        $payload = $this->snapshots->current($studyProgramId, $period->id);

        $sequence = $this->assertName($name, $studyProgramId, $period->id);
        $registrations = $this->assertMembers(
            $memberIds, $period->id, (int) ($payload->snapshot['parameters']['max_group_members'] ?? 0),
        );

        return DB::transaction(function () use ($actor, $studyProgramId, $period, $payload, $name, $sequence, $registrations) {
            $group = Group::query()->create([
                'study_program_id' => $studyProgramId,
                'academic_period_id' => $period->id,
                'name' => $this->naming->normalize($name),
                'sequence_number' => $sequence,
                'official_code' => $this->naming->officialCode(
                    $payload->snapshot['parameters']['group_code_format'] ?? null, $studyProgramId, $period, $sequence,
                ),
                'config_version' => $payload->version,
                'config_snapshot' => $payload->snapshot,
                'created_by' => $actor->id,
                'group_published_at' => null, // Draf: belum terlihat anggota sampai dipublikasikan
            ]);

            $this->syncMembers($group, $registrations);

            return $group->refresh();
        });
    }

    /**
     * Publikasikan kelompok ke anggotanya (HTML v6 langkah 4, 12 Des 2026): ruang kelompok dan menu Kelompok TA
     * terbuka bagi anggota, lalu anggota diberi notifikasi. Kelompok yang sudah dipublikasikan tidak diubah.
     */
    public function publish(Group $group): Group
    {
        $published = DB::transaction(function () use ($group) {
            $locked = Group::query()->lockForUpdate()->findOrFail($group->id);
            if (! $locked->isDraft()) {
                return false;
            }
            if (! GroupMember::query()->where('ta_group_id', $locked->id)->where('is_active', true)->exists()) {
                throw new RuleViolationException("Kelompok {$locked->name} belum punya anggota.", [
                    new Reason('group_without_members', 'Tambahkan anggota sebelum mempublikasikan kelompok.'),
                ]);
            }
            $locked->forceFill(['group_published_at' => now()])->save();

            return true;
        });

        if ($published) {
            $this->notifications->notifyGroup($group->id, [GroupRole::Member], new NotificationData(
                type: 'group_published',
                title: 'Anda sudah masuk kelompok TA',
                body: "Koordinator TA memublikasikan kelompok {$group->name}. Ajukan usulan judul atas nama kelompok di menu Kelompok TA.",
                routeName: 'm1.groups.title',
                routeParams: ['group' => $group->id],
                groupId: $group->id,
                dedupeKey: "group_published:{$group->id}",
            ));
        }

        return $group->refresh();
    }

    /** @param list<int> $memberIds */
    public function update(Group $group, string $name, array $memberIds): Group
    {
        if ($group->is_published) {
            throw new RuleViolationException('Kelompok tidak dapat diubah setelah pembimbing dipublikasikan.', [
                new Reason('supervisors_published', 'Ajukan pergantian anggota lewat pengajuan perubahan kelompok.'),
            ]);
        }

        $sequence = $this->assertName($name, $group->study_program_id, $group->academic_period_id, $group->id);
        $registrations = $this->assertMembers(
            $memberIds, $group->academic_period_id, (int) $group->parameter('max_group_members', 0), $group->id,
        );
        $period = $this->periods->find($group->academic_period_id);

        return DB::transaction(function () use ($group, $name, $sequence, $registrations, $period) {
            if ($sequence !== $group->sequence_number && $period !== null) {
                $group->official_code = $this->naming->officialCode(
                    $group->parameter('group_code_format'), $group->study_program_id, $period, $sequence,
                );
            }
            $group->name = $this->naming->normalize($name);
            $group->sequence_number = $sequence;
            $group->save();

            $this->syncMembers($group, $registrations);

            return $group->refresh();
        });
    }

    public function delete(Group $group): void
    {
        $reasons = [];
        foreach (self::USAGES as $table => [$code, $message]) {
            if (DB::table($table)->where('ta_group_id', $group->id)->exists()) {
                $reasons[] = new Reason($code, $message);
            }
        }
        if ($reasons !== []) {
            throw new RuleViolationException("Kelompok {$group->name} tidak dapat dihapus.", $reasons);
        }

        $group->delete(); // group_members ikut terhapus (ON DELETE CASCADE)
    }

    /** @return int nomor urut dari nama */
    private function assertName(string $name, int $studyProgramId, int $periodId, ?int $ignoreId = null): int
    {
        $sequence = $this->naming->sequenceOf($name, $studyProgramId);
        if ($sequence === null) {
            $example = $this->naming->nextName($studyProgramId, $periodId);
            throw ValidationException::withMessages([
                'name' => "Nama kelompok harus berformat {$this->naming->prefix($studyProgramId)}<nomor>, mis. $example.",
            ]);
        }

        $taken = Group::query()
            ->where('study_program_id', $studyProgramId)
            ->where('academic_period_id', $periodId)
            ->where(fn ($q) => $q->where('sequence_number', $sequence)->orWhere('name', $this->naming->normalize($name)))
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '<>', $ignoreId))
            ->exists();
        if ($taken) {
            throw new RuleViolationException('Nama kelompok sudah dipakai di periode ini.', [
                new Reason('group_name_taken', 'Gunakan nama berikutnya: '.$this->naming->nextName($studyProgramId, $periodId).'.'),
            ]);
        }

        return $sequence;
    }

    /**
     * @param  list<int>  $memberIds
     * @return array<int, int> studentId => registrationId
     */
    private function assertMembers(array $memberIds, int $periodId, int $max, ?int $groupId = null): array
    {
        $memberIds = array_values(array_unique(array_map('intval', $memberIds)));

        if ($max > 0 && count($memberIds) > $max) {
            throw ValidationException::withMessages([
                'member_ids' => "Anggota kelompok paling banyak $max mahasiswa.",
            ]);
        }

        $registrations = [];
        $ineligible = [];
        foreach ($memberIds as $studentId) {
            $e = $this->eligibility->eligibleRegistration($studentId, $periodId);
            if ($e === null) {
                $ineligible[] = $studentId;
            } else {
                $registrations[$studentId] = $e->registrationId;
            }
        }
        if ($ineligible !== []) {
            $names = User::query()->whereIn('id', $ineligible)->orderBy('username')->pluck('username')->all();
            throw ValidationException::withMessages([
                'member_ids' => 'Mahasiswa belum berstatus Layak di periode ini: '.implode(', ', $names ?: $ineligible).'.',
            ]);
        }

        $grouped = GroupMember::query()
            ->join('ta_groups', 'ta_groups.id', '=', 'group_members.ta_group_id')
            ->join('users', 'users.id', '=', 'group_members.student_id')
            ->whereIn('group_members.student_id', $memberIds)
            ->where('group_members.is_active', true)
            ->when($groupId !== null, fn ($q) => $q->where('group_members.ta_group_id', '<>', $groupId))
            ->orderBy('users.username')
            ->get(['group_members.student_id', 'users.username', 'ta_groups.name']);
        if ($grouped->isNotEmpty()) {
            throw new RuleViolationException('Mahasiswa sudah tergabung di kelompok lain.', $grouped->map(
                fn ($r) => new Reason('student_already_grouped', "{$r->username} sudah menjadi anggota {$r->name}.", (int) $r->student_id),
            )->all());
        }

        return $registrations;
    }

    /** @param array<int, int> $registrations studentId => registrationId (anggota aktif yang diinginkan) */
    private function syncMembers(Group $group, array $registrations): void
    {
        $now = now();
        $existing = GroupMember::query()->where('ta_group_id', $group->id)->get()->keyBy('student_id');

        foreach ($existing as $studentId => $member) {
            if ($member->is_active && ! isset($registrations[$studentId])) {
                $member->forceFill(['is_active' => false, 'left_at' => $now])->save();
            }
        }

        foreach ($registrations as $studentId => $registrationId) {
            $member = $existing->get($studentId);
            if ($member === null) {
                GroupMember::query()->create([
                    'ta_group_id' => $group->id, 'student_id' => $studentId, 'ta_registration_id' => $registrationId,
                    'is_active' => true, 'joined_at' => $now,
                ]);
            } elseif (! $member->is_active) {
                $member->forceFill([
                    'ta_registration_id' => $registrationId, 'is_active' => true, 'joined_at' => $now, 'left_at' => null,
                ])->save();
            }
        }
    }
}
