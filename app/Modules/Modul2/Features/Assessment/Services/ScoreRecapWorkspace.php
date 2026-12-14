<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\AssessorShare;
use App\Modules\Modul2\Features\Assessment\Data\RubricItemScore;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use App\Modules\Modul2\Features\Assessment\Models\ScoreSheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F08.5: rekap nilai sementara pada tab Keputusan & berita acara (informasi bagi panitia).
 * Membaca lembar nilai terkunci dan porsi penilai dari konfigurasi prodi, lalu menghitung NS, NB, dan nilai sementara
 * lewat ScoreCalculatorService. Penilai yang belum mengirim tidak dihitung 0, melainkan "Belum dinilai".
 */
final class ScoreRecapWorkspace
{
    /** Urutan dan nama peran pada rekap. */
    private const ROLE_NAMES = [
        'supervisor_1' => 'Pembimbing 1',
        'supervisor_2' => 'Pembimbing 2',
        'examiner_1' => 'Ketua Penguji',
        'examiner_2' => 'Anggota Penguji',
    ];

    public function __construct(private readonly ScoreCalculatorService $calculator) {}

    /**
     * Rekap nilai sementara satu jadwal sidang; null bila tahap bukan sidang atau komponen NS/NB belum dikonfigurasi.
     *
     * @param  array{scheduleId: int, groupId: int, stageId: int, stageName: string}  $room
     * @param  list<array{id: int, name: string}>  $students
     * @return array{
     *   labelNs: string, labelNb: string, weightNs: float, weightNb: float,
     *   locked: array<string, bool>, rows: list<array{id: int, name: string, ns: ?float, nb: ?float, provisional: ?float}>,
     *   footnote: string, error: ?string
     * }|null
     */
    public function recap(array $room, array $students): ?array
    {
        if (! str_starts_with($room['stageName'], 'Sidang')) {
            return null;
        }

        $components = $this->components($room);

        if (! isset($components['defense'], $components['supervision'])) {
            return null;
        }

        $sheets = $this->lockedSheets($room['scheduleId'], $components);
        $locked = [];
        foreach (array_keys(self::ROLE_NAMES) as $role) {
            $locked[$role] = collect($sheets)->contains(fn (array $byStudent): bool => collect($byStudent)->contains(fn (array $byRole): bool => isset($byRole[$role])));
        }

        $rows = [];
        $error = null;

        try {
            foreach ($students as $student) {
                $ns = $this->componentScore($components['defense'], 'defense', $student, $sheets);
                $nb = $this->componentScore($components['supervision'], 'supervision', $student, $sheets);
                $provisional = $this->calculator->calculateProvisionalScore($student['id'], [
                    'NS' => $components['defense']['weight'], 'NB' => $components['supervision']['weight'],
                ], ['NS' => $ns, 'NB' => $nb])->score;

                $rows[] = ['id' => $student['id'], 'name' => $student['name'], 'ns' => $ns, 'nb' => $nb, 'provisional' => $provisional];
            }
        } catch (RuleViolationException|ValidationException $e) {
            $error = 'Konfigurasi bobot atau porsi penilai belum valid, sehingga nilai sementara belum dapat dihitung.';
            $rows = array_map(fn (array $s): array => ['id' => $s['id'], 'name' => $s['name'], 'ns' => null, 'nb' => null, 'provisional' => null], $students);
        }

        return [
            'labelNs' => "{$room['stageName']} (NS)",
            'labelNb' => 'Bimbingan '.preg_replace('/^Sidang\s+/', '', $room['stageName']).' (NB)',
            'weightNs' => $components['defense']['weight'],
            'weightNb' => $components['supervision']['weight'],
            'locked' => $locked,
            'rows' => $rows,
            'footnote' => $this->footnote($components),
            'error' => $error,
        ];
    }

    /**
     * Komponen induk tahap sidang menurut jenis lembar (defense = NS, supervision = NB) beserta porsi per peran dan butirnya.
     * Porsi "supervisor" pada konfigurasi berlaku untuk masing-masing pembimbing.
     *
     * @return array<string, array{id: int, weight: float, shares: list<AssessorShare>, items: array<int, array{name: string, weight: float}>}>
     */
    private function components(array $room): array
    {
        $group = DB::table('ta_groups')->where('id', $room['groupId'])->first(['study_program_id', 'academic_period_id']);
        $phase = DB::table('stages')->where('id', $room['stageId'])->value('phase');

        if ($group === null || $phase === null) {
            return [];
        }

        $result = [];

        foreach (DB::table('assessment_components')
            ->where('study_program_id', $group->study_program_id)->where('academic_period_id', $group->academic_period_id)
            ->where('phase', $phase)->whereNull('parent_id')->orderBy('id')->get(['id', 'weight', 'responsible_role']) as $component) {
            $type = $component->responsible_role === 'supervisor' ? 'supervision' : 'defense';

            if (isset($result[$type])) {
                continue;
            }

            $shares = [];
            foreach (DB::table('component_assessor_shares')->where('assessment_component_id', $component->id)->orderBy('id')->get(['assessor_role', 'share']) as $share) {
                $roles = $share->assessor_role === 'supervisor' ? ['supervisor_1', 'supervisor_2'] : [$share->assessor_role];
                foreach ($roles as $role) {
                    $shares[$role] = new AssessorShare($role, (float) $share->share);
                }
            }

            $result[$type] = [
                'id' => (int) $component->id,
                'weight' => (float) $component->weight,
                'shares' => array_values(array_filter(array_map(fn (string $role) => $shares[$role] ?? null, array_keys(self::ROLE_NAMES)))),
                'items' => DB::table('assessment_components')->where('parent_id', $component->id)->get(['id', 'name', 'weight'])
                    ->mapWithKeys(fn (object $row): array => [(int) $row->id => ['name' => (string) $row->name, 'weight' => (float) $row->weight]])->all(),
            ];
        }

        return $result;
    }

    /**
     * Lembar terkunci beserta butirnya: [jenis][mahasiswa][peran] => list<RubricItemScore>.
     *
     * @param  array<string, array{items: array<int, array{name: string, weight: float}>}>  $components
     * @return array<string, array<int, array<string, list<RubricItemScore>>>>
     */
    private function lockedSheets(int $scheduleId, array $components): array
    {
        $result = [];

        foreach (ScoreSheet::query()->with('items')->where('assessment_schedule_id', $scheduleId)
            ->where('status', ScoreLockStatus::Locked->value)->whereIn('component', ['defense', 'supervision'])->get() as $sheet) {
            $items = [];
            foreach ($sheet->items as $item) {
                $definition = $components[$sheet->component]['items'][$item->assessment_component_id] ?? null;
                if ($definition !== null && $item->score !== null) {
                    $items[] = new RubricItemScore((string) $item->assessment_component_id, $definition['name'], $definition['weight'], (float) $item->score);
                }
            }

            $result[$sheet->component][$sheet->student_id][$sheet->assessor_role] = $items;
        }

        return $result;
    }

    /**
     * Nilai komponen satu mahasiswa; null bila ada penilai yang belum mengirim.
     *
     * @param  array{id: int, shares: list<AssessorShare>}  $component
     * @param  array{id: int}  $student
     * @param  array<string, array<int, array<string, list<RubricItemScore>>>>  $sheets
     */
    private function componentScore(array $component, string $type, array $student, array $sheets): ?float
    {
        $submitted = [];
        foreach ($component['shares'] as $share) {
            $submitted[$share->assessorRole] = $sheets[$type][$student['id']][$share->assessorRole] ?? null;
        }

        return $this->calculator->calculateComponent($student['id'], $type, $component['shares'], $submitted)->totalScore;
    }

    /**
     * Catatan rumus di bawah tabel, mis. "NS = 15% Pembimbing 1 + ... ; NB = rata-rata Pembimbing 1 dan 2".
     *
     * @param  array<string, array{shares: list<AssessorShare>}>  $components
     */
    private function footnote(array $components): string
    {
        $format = fn (AssessorShare $share): string => rtrim(rtrim(number_format($share->percent, 2, ',', ''), '0'), ',').'% '.self::ROLE_NAMES[$share->assessorRole];
        $ns = implode(' + ', array_map($format, $components['defense']['shares']));
        $nbShares = $components['supervision']['shares'];
        $sama = count(array_unique(array_map(fn (AssessorShare $s): float => $s->percent, $nbShares))) === 1;
        $nb = $sama
            ? 'rata-rata '.preg_replace('/(\d) dan Pembimbing (\d)/', '$1 dan $2', implode(' dan ', array_map(fn (AssessorShare $s): string => self::ROLE_NAMES[$s->assessorRole], $nbShares)))
            : implode(' + ', array_map($format, $nbShares));

        return "NS = {$ns}; NB = {$nb}. Keputusan ditulis Ketua Sidang pada berita acara.";
    }
}
