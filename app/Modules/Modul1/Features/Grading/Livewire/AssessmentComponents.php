<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Contracts\Configuration\StageRef;
use App\Modules\Modul1\Features\Grading\Services\AssessmentComponentService;
use App\Modules\Modul1\Features\Grading\Services\GradingScope;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman /konfigurasi/{studyProgram}/{period}/penilaian (FR-M01-06). Koordinator prodi menyusun
 * komponen penilaian berpohon per tahap (berlaku untuk fase tahap itu): bobot, penanggung jawab,
 * porsi penilai, rubrik; disimpan sekaligus. BAAF hanya melihat. Aturan di AssessmentComponentService.
 *
 * Bentuk $components (isian form): [{key, id, name, weight, responsible_role,
 * shares: {role: persen|''}, rubric: [{label, description, max_score}], children: [...]}]. Jalur
 * wire:model (`components.0.children.1.name`) sama dengan kunci error dari service.
 */
final class AssessmentComponents extends Component
{
    public int $studyProgram;

    public int $period;

    public ?int $stageId = null;

    /** @var list<array<string, mixed>> */
    public array $components = [];

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(GradingScope $scope, int $studyProgram, int $period): void
    {
        $scope->authorizeView(Auth::user(), $studyProgram);
        $scope->period($studyProgram, $period);
        $this->studyProgram = $studyProgram;
        $this->period = $period;
        $this->stageId = (self::utama($scope->stages($period))[0] ?? null)?->id;
        $this->load();
    }

    public function updatedStageId(): void
    {
        $this->notice = $this->problem = null;
        $this->load();
    }

    /** Tambah komponen di bawah node `$path` ('' = komponen utama). */
    public function addComponent(string $path = ''): void
    {
        $this->authorizeEdit();
        $listPath = $path === '' ? '' : "$path.children";
        $list = $this->listAt($listPath);
        $list[] = self::blankNode();
        $this->setListAt($listPath, $list);
    }

    public function removeComponent(string $path): void
    {
        $this->authorizeEdit();
        [$listPath, $index] = $this->split($path);
        $list = $this->listAt($listPath);
        array_splice($list, $index, 1);
        $this->setListAt($listPath, $list);
        $this->resetErrorBag();
    }

    public function addRubric(string $path): void
    {
        $this->authorizeEdit();
        $rubric = data_get($this->components, "$path.rubric", []);
        $rubric[] = ['label' => '', 'description' => '', 'max_score' => ''];
        data_set($this->components, "$path.rubric", $rubric);
    }

    public function removeRubric(string $path, int $index): void
    {
        $this->authorizeEdit();
        $rubric = data_get($this->components, "$path.rubric", []);
        array_splice($rubric, $index, 1);
        data_set($this->components, "$path.rubric", $rubric);
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->notice = $this->problem = null;
        $this->load();
    }

    public function save(AssessmentComponentService $service, GradingScope $scope): void
    {
        $this->authorizeEdit();
        $this->notice = $this->problem = null;
        $this->resetErrorBag();

        try {
            $tree = $service->replace($this->studyProgram, $this->period, $this->stage($scope), self::toInput($this->components));
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                // Porsi dikirim sebagai daftar; di form berupa peta per peran → tampilkan di tingkat komponen.
                $key = preg_replace('/\.shares\..*$/', '.shares', $key);
                if (! $this->getErrorBag()->has($key)) {
                    $this->addError($key, $messages[0]);
                }
            }
            $this->problem = 'Periksa kembali isian yang ditandai.';

            return;
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' ');

            return;
        }

        $this->components = self::toForm($tree);
        $this->notice = 'Komponen penilaian disimpan. Berlaku untuk kelompok yang dibentuk setelah ini.';
    }

    /**
     * Hanya tahap utama (Seminar Proposal, Sidang TA-I, Seminar Hasil, Sidang TA-II): sub-tahap bukan kegiatan asesmen
     * dan tidak memiliki komponen nilai (12 Des 2026).
     *
     * @param  list<StageRef>  $stages
     * @return list<StageRef>
     */
    private static function utama(array $stages): array
    {
        return array_values(array_filter($stages, fn (StageRef $s) => $s->parentId === null));
    }

    public function render(GradingScope $scope, PeriodReader $periods): View
    {
        $stages = self::utama($scope->stages($this->period));
        $current = collect($stages)->firstWhere('id', $this->stageId);

        return view('modul1-grading::livewire.assessment-components', [
            'stages' => $stages,
            'current' => $current,
            'phaseStages' => $current === null ? [] : array_values(array_filter($stages, fn (StageRef $s) => $s->phase === $current->phase)),
            'canEdit' => $scope->canEdit(Auth::user(), $this->studyProgram),
            'roles' => AssessmentComponentService::ROLE_LABELS,
            'maxDepth' => AssessmentComponentService::MAX_DEPTH,
            'programName' => $periods->studyProgram($this->studyProgram)->name,
            'periodName' => $periods->find($this->period)?->name,
        ]);
    }

    /** Jumlah bobot satu tingkat isian (nilai bukan angka dihitung 0). */
    public static function levelTotal(array $nodes): float
    {
        return round(array_sum(array_map(fn ($n) => is_numeric($n['weight'] ?? null) ? (float) $n['weight'] : 0.0, $nodes)), 2);
    }

    public static function fmt(float $value): string
    {
        return AssessmentComponentService::fmt($value);
    }

    private function load(): void
    {
        $this->resetErrorBag();
        if ($this->stageId === null) {
            $this->components = [];

            return;
        }
        $stage = $this->stage(app(GradingScope::class));
        $this->components = self::toForm(app(AssessmentComponentService::class)->tree($this->studyProgram, $this->period, $stage->phase));
    }

    private function stage(GradingScope $scope): StageRef
    {
        return $scope->stage($this->period, (int) $this->stageId);
    }

    private function authorizeEdit(): void
    {
        app(GradingScope::class)->authorizeEdit(Auth::user(), $this->studyProgram);
    }

    /** @return array<string, mixed> */
    private static function blankNode(): array
    {
        return [
            'key' => Str::random(8), 'id' => null, 'name' => '', 'weight' => '', 'responsible_role' => 'supervisor',
            'shares' => array_fill_keys(AssessmentComponentService::ROLES, ''), 'rubric' => [], 'children' => [],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $tree
     * @return list<array<string, mixed>>
     */
    private static function toForm(array $tree): array
    {
        return array_map(function (array $n) {
            $shares = array_fill_keys(AssessmentComponentService::ROLES, '');
            foreach ($n['shares'] as $s) {
                $shares[$s['assessor_role']] = self::fmtInput($s['share']);
            }

            return [
                'key' => Str::random(8),
                'id' => $n['id'],
                'name' => $n['name'],
                'weight' => self::fmtInput($n['weight']),
                'responsible_role' => $n['responsible_role'],
                'shares' => $shares,
                'rubric' => array_map(fn (array $r) => [
                    'label' => $r['label'], 'description' => (string) $r['description'], 'max_score' => self::fmtInput($r['max_score']),
                ], $n['rubric']),
                'children' => self::toForm($n['children']),
            ];
        }, $tree);
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return list<array<string, mixed>>
     */
    private static function toInput(array $nodes): array
    {
        return array_values(array_map(function (array $n) {
            $shares = [];
            foreach ($n['shares'] ?? [] as $role => $value) {
                if (trim((string) $value) !== '') {
                    $shares[] = ['assessor_role' => $role, 'share' => $value];
                }
            }

            return [
                'id' => $n['id'] ?? null,
                'name' => (string) ($n['name'] ?? ''),
                'weight' => $n['weight'] ?? null,
                'responsible_role' => $n['responsible_role'] ?? null,
                'shares' => $shares,
                'rubric' => array_values(array_map(fn (array $r) => [
                    'label' => (string) ($r['label'] ?? ''),
                    'description' => trim((string) ($r['description'] ?? '')) === '' ? null : (string) $r['description'],
                    'max_score' => $r['max_score'] ?? null,
                ], $n['rubric'] ?? [])),
                'children' => self::toInput($n['children'] ?? []),
            ];
        }, $nodes));
    }

    private static function fmtInput(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /** @return list<array<string, mixed>> */
    private function listAt(string $listPath): array
    {
        return $listPath === '' ? $this->components : (array) data_get($this->components, $listPath, []);
    }

    /** @param list<array<string, mixed>> $list */
    private function setListAt(string $listPath, array $list): void
    {
        if ($listPath === '') {
            $this->components = array_values($list);
        } else {
            data_set($this->components, $listPath, array_values($list));
        }
    }

    /** @return array{0: string, 1: int} "0.children.2" → ["0.children", 2] */
    private function split(string $path): array
    {
        $pos = strrpos($path, '.');

        return $pos === false ? ['', (int) $path] : [substr($path, 0, $pos), (int) substr($path, $pos + 1)];
    }
}
