<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\User;
use App\Modules\Modul2\Features\FinalGrades\Data\PhaseCode;
use App\Modules\Modul2\Features\FinalGrades\Services\AdministrationScoreService;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradeWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman Nilai Akhir satu kelompok untuk Koordinator TA. F10.1: input nilai administrasi per mahasiswa untuk setiap fase.
 * Figma: M10 › 143:76 (isi nilai administrasi TA-I), 143:400 (TA-I tersimpan, isi TA-II).
 * F10.2 dan F10.3: rekap nilai akhir per fase dan nilai huruf, dengan rincian asal angka ("Telusuri"). Figma: M10 › 143:755.
 * Kartu finalisasi dan publikasi (F10.4) baru berupa kerangka.
 */
final class FinalGradeGroupPage extends Component
{
    /** Kode resmi kelompok dari URL, mis. TAIF-1. */
    public string $kode = '';

    /** @var array<string, array<int, mixed>> skor per fase per id mahasiswa */
    public array $skor = [];

    /** @var array<string, array<int, mixed>> catatan alasan per fase per id mahasiswa */
    public array $catatan = [];

    /** @var array<string, bool> fase yang sedang diubah setelah tersimpan */
    public array $mengubah = [];

    /** Id mahasiswa yang rincian asal nilainya sedang dibuka ("Telusuri"). */
    public ?int $telusur = null;

    public ?string $berhasil = null;

    public ?string $galat = null;

    public function mount(string $kode, FinalGradeWorkspace $workspace): void
    {
        $this->kode = $kode;
        $group = $this->kelompok($workspace);

        foreach ($group['phases'] as $fase => $data) {
            $this->isiDariTersimpan($fase, $data['scores']);
        }
    }

    public function simpan(string $fase, FinalGradeWorkspace $workspace, AdministrationScoreService $rules): void
    {
        $user = $this->koordinator();
        $phase = PhaseCode::tryFrom($fase) ?? abort(404);
        $group = $this->kelompok($workspace);
        $data = $group['phases'][$phase->value];

        $this->reset('berhasil', 'galat');
        $this->resetValidation();

        try {
            $entries = $rules->prepare(
                finalStageCompleted: $group['completed'],
                rubricConfigured: $data['componentId'] !== null,
                finalized: $data['finalized'],
                studentIds: array_column($group['students'], 'id'),
                scores: $this->skor[$phase->value] ?? [],
                notes: $this->catatan[$phase->value] ?? [],
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                [$jenis, $mahasiswa] = explode('.', $key);
                $this->addError(($jenis === 'scores' ? 'skor' : 'catatan').".{$phase->value}.{$mahasiswa}", $messages[0]);
            }

            return;
        } catch (RuleViolationException $e) {
            $this->galat = collect($e->reasons)->map(fn ($reason): string => $reason->message)->implode(' ');

            return;
        }

        $workspace->saveAdministrationScores($group['id'], $phase, (int) $data['componentId'], $entries, $user->id);
        $workspace->syncDraftGrades($this->kelompok($workspace)); // F10.2/F10.3: rekap dan nilai huruf ikut diperbarui

        $this->mengubah[$phase->value] = false;
        $this->berhasil = "Nilai administrasi {$phase->label()} tersimpan.";
    }

    public function ubah(string $fase, FinalGradeWorkspace $workspace): void
    {
        $phase = PhaseCode::tryFrom($fase) ?? abort(404);
        $data = $this->kelompok($workspace)['phases'][$phase->value];
        $this->reset('berhasil', 'galat');

        if ($data['finalized']) {
            $this->galat = 'Nilai akhir fase ini sudah difinalisasi, sehingga nilai administrasi tidak dapat diubah.';

            return;
        }

        $this->isiDariTersimpan($phase->value, $data['scores']);
        $this->mengubah[$phase->value] = true;
    }

    public function batalUbah(string $fase, FinalGradeWorkspace $workspace): void
    {
        $phase = PhaseCode::tryFrom($fase) ?? abort(404);
        $this->isiDariTersimpan($phase->value, $this->kelompok($workspace)['phases'][$phase->value]['scores']);
        $this->mengubah[$phase->value] = false;
        $this->resetValidation();
    }

    /** F10.2: buka atau tutup rincian asal nilai akhir seorang mahasiswa. */
    public function telusuri(int $mahasiswa): void
    {
        $this->telusur = $this->telusur === $mahasiswa ? null : $mahasiswa;
    }

    /** Demo lokal: isi skor dan catatan contoh untuk satu fase. */
    public function isiContoh(string $fase, FinalGradeWorkspace $workspace): void
    {
        abort_unless($this->demoAllowed(), 403);
        $phase = PhaseCode::tryFrom($fase) ?? abort(404);
        $contoh = [[85, 'Berkas lengkap dan tepat waktu.'], [82, 'Satu berkas terlambat satu hari.'], [88, 'Berkas lengkap dan rapi.']];

        foreach (array_values($this->kelompok($workspace)['students']) as $i => $mahasiswa) {
            [$this->skor[$phase->value][$mahasiswa['id']], $this->catatan[$phase->value][$mahasiswa['id']]] = $contoh[$i % count($contoh)];
        }
    }

    public function render(FinalGradeWorkspace $workspace): View
    {
        return view('modul2-final-grades::livewire.final-grade-group-page', [
            'group' => $this->kelompok($workspace),
            'demo' => $this->demoAllowed(),
        ]);
    }

    /**
     * @param  array<int, array{score: float, note: ?string}>  $tersimpan
     */
    private function isiDariTersimpan(string $fase, array $tersimpan): void
    {
        $this->skor[$fase] = array_map(fn (array $baris): string => rtrim(rtrim(number_format($baris['score'], 2, '.', ''), '0'), '.'), $tersimpan);
        $this->catatan[$fase] = array_map(fn (array $baris): string => (string) $baris['note'], $tersimpan);
    }

    /**
     * Kelompok pada prodi Koordinator; 404 bila kodenya tidak dikenal di prodi tersebut.
     *
     * @return array<string, mixed>
     */
    private function kelompok(FinalGradeWorkspace $workspace): array
    {
        return $workspace->group((int) $this->koordinator()->study_program_id, $this->kode) ?? abort(404);
    }

    /** Hanya Koordinator TA aktif yang memiliki prodi. */
    private function koordinator(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isCoordinator() && $user->is_active && $user->study_program_id !== null, 403, 'Halaman ini untuk Koordinator TA.');

        return $user;
    }

    private function demoAllowed(): bool
    {
        return app()->environment('local', 'testing');
    }
}
