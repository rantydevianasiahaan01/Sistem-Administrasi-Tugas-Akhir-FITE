<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Grading\Services\GradeScaleService;
use App\Modules\Modul1\Features\Grading\Services\GradingScope;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman /konfigurasi/{studyProgram}/{period}/skala-nilai (FR-M01-07). Koordinator prodi menyusun rentang
 * huruf, huruf minimum lulus, huruf maksimal jendela Tambahan, dan klasifikasi hasil; disimpan sekaligus.
 * BAAF hanya melihat. Aturan (tanpa celah/tumpang tindih 0–100) di GradeScaleService.
 *
 * Isian: $bands [{letter, grade_point, min_score, max_score}] (urutan = urutan kirim, sehingga kunci error
 * `bands.0.min_score` dari service langsung cocok), penanda lulus/Tambahan dipilih per huruf, dan
 * $classifications [{key, id, name, description}] (urutan daftar = `order`).
 */
final class GradeScale extends Component
{
    public int $studyProgram;

    public int $period;

    /** @var list<array<string, string>> */
    public array $bands = [];

    public string $minPass = '';

    public string $extraWindowMax = '';

    /** @var list<array<string, mixed>> */
    public array $classifications = [];

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(GradingScope $scope, int $studyProgram, int $period): void
    {
        $scope->authorizeView(Auth::user(), $studyProgram);
        $scope->period($studyProgram, $period);
        $this->studyProgram = $studyProgram;
        $this->period = $period;
        $this->load();
    }

    public function addBand(): void
    {
        $this->authorizeEdit();
        $this->bands[] = ['letter' => '', 'grade_point' => '', 'min_score' => '', 'max_score' => ''];
    }

    public function removeBand(int $index): void
    {
        $this->authorizeEdit();
        array_splice($this->bands, $index, 1);
        $this->resetErrorBag();
    }

    public function addClassification(): void
    {
        $this->authorizeEdit();
        $this->classifications[] = ['key' => Str::random(8), 'id' => null, 'name' => '', 'description' => ''];
    }

    public function removeClassification(int $index): void
    {
        $this->authorizeEdit();
        array_splice($this->classifications, $index, 1);
        $this->resetErrorBag();
    }

    /** Geser klasifikasi ke atas (-1) atau ke bawah (+1). */
    public function moveClassification(int $index, int $direction): void
    {
        $this->authorizeEdit();
        $target = $index + ($direction < 0 ? -1 : 1);
        if (! isset($this->classifications[$index], $this->classifications[$target])) {
            return;
        }
        [$this->classifications[$index], $this->classifications[$target]] = [$this->classifications[$target], $this->classifications[$index]];
        $this->resetErrorBag();
    }

    /** Isi form dengan skala dan kategori keputusan S1IF (belum tersimpan sampai "Simpan semua"). */
    public function useTemplate(): void
    {
        $this->authorizeEdit();
        // Klasifikasi yang sudah ada dipertahankan id-nya bila namanya sama, agar tidak terhapus.
        $existing = collect($this->classifications);
        $form = self::toForm(['bands' => GradeScaleService::TEMPLATE_S1IF['bands'], 'classifications' => []]);
        $this->bands = $form['bands'];
        $this->minPass = $form['minPass'];
        $this->extraWindowMax = $form['extraWindowMax'];
        $this->classifications = array_map(fn (array $c) => [
            'key' => Str::random(8),
            'id' => $existing->first(fn ($e) => $e['id'] !== null && mb_strtolower((string) $e['name']) === mb_strtolower($c['name']))['id'] ?? null,
            'name' => $c['name'],
            'description' => '',
        ], GradeScaleService::TEMPLATE_S1IF['classifications']);
        $this->notice = 'Skala S1IF dimuat ke formulir. Periksa lalu tekan Simpan semua.';
        $this->problem = null;
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->notice = $this->problem = null;
        $this->load();
    }

    public function save(GradeScaleService $service): void
    {
        $this->authorizeEdit();
        $this->notice = $this->problem = null;
        $this->resetErrorBag();

        try {
            $data = $service->replace($this->studyProgram, $this->period, $this->bandsInput(), $this->classificationsInput());
        } catch (ValidationException $e) {
            $map = ['is_min_pass' => 'minPass', 'is_max_extra_window' => 'extraWindowMax'];
            foreach ($e->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($map[$key] ?? $key, $message);
                }
            }
            $this->problem = 'Periksa kembali isian yang ditandai.';

            return;
        } catch (RuleViolationException $e) {
            $this->problem = $e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' ');

            return;
        }

        $this->fill(self::toForm($data));
        $this->notice = 'Skala nilai dan klasifikasi hasil disimpan. Berlaku untuk kelompok yang dibentuk setelah ini.';
    }

    public function render(GradingScope $scope, PeriodReader $periods): View
    {
        $letters = array_values(array_unique(array_filter(array_map(
            fn (array $b) => mb_strtoupper(trim((string) $b['letter'])), $this->bands,
        ))));

        return view('modul1-grading::livewire.grade-scale', [
            'canEdit' => $scope->canEdit(Auth::user(), $this->studyProgram),
            'letters' => $letters,
            'programName' => $periods->studyProgram($this->studyProgram)->name,
            'periodName' => $periods->find($this->period)?->name,
        ]);
    }

    private function load(): void
    {
        $this->resetErrorBag();
        $this->fill(self::toForm(app(GradeScaleService::class)->current($this->studyProgram, $this->period)));
    }

    /**
     * @param  array{bands: list<array<string, mixed>>, classifications: list<array<string, mixed>>}  $data
     * @return array<string, mixed>
     */
    private static function toForm(array $data): array
    {
        $flag = fn (string $key) => collect($data['bands'])->firstWhere($key, true)['letter'] ?? '';

        return [
            'bands' => array_map(fn (array $b) => [
                'letter' => (string) $b['letter'],
                'grade_point' => self::num((float) $b['grade_point']),
                'min_score' => self::num((float) $b['min_score']),
                'max_score' => self::num((float) $b['max_score']),
            ], $data['bands']),
            'minPass' => (string) $flag('is_min_pass'),
            'extraWindowMax' => (string) $flag('is_max_extra_window'),
            'classifications' => array_map(fn (array $c) => [
                'key' => Str::random(8),
                'id' => $c['id'] ?? null,
                'name' => (string) $c['name'],
                'description' => (string) ($c['description'] ?? ''),
            ], $data['classifications']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function bandsInput(): array
    {
        return array_map(function (array $b) {
            $letter = mb_strtoupper(trim((string) $b['letter']));

            return [
                'letter' => $b['letter'],
                'grade_point' => $b['grade_point'],
                'min_score' => $b['min_score'],
                'max_score' => $b['max_score'],
                'is_min_pass' => $letter !== '' && $letter === $this->minPass,
                'is_max_extra_window' => $letter !== '' && $letter === $this->extraWindowMax,
            ];
        }, array_values($this->bands));
    }

    /** @return list<array<string, mixed>> */
    private function classificationsInput(): array
    {
        return array_map(fn (array $c) => [
            'id' => $c['id'] ?? null,
            'name' => (string) $c['name'],
            'description' => trim((string) $c['description']) === '' ? null : (string) $c['description'],
        ], array_values($this->classifications));
    }

    private static function num(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    private function authorizeEdit(): void
    {
        app(GradingScope::class)->authorizeEdit(Auth::user(), $this->studyProgram);
    }
}
