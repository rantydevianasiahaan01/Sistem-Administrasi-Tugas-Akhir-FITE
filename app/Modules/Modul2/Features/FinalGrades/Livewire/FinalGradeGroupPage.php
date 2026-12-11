<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\User;
use App\Modules\Modul2\Features\FinalGrades\Data\PhaseCode;
use App\Modules\Modul2\Features\FinalGrades\Services\AdministrationScoreService;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradePublicationService;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradeWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman Nilai Akhir satu kelompok untuk Koordinator TA. F10.1: input nilai administrasi per mahasiswa untuk setiap fase.
 * Figma: M10 › 143:76 (isi nilai administrasi TA-I), 143:400 (TA-I tersimpan, isi TA-II).
 * F10.2 dan F10.3: rekap nilai akhir per fase dan nilai huruf, dengan rincian asal angka ("Telusuri"). Figma: M10 › 143:755.
 * F10.4: finalisasi dan publikasi nilai dengan dialog konfirmasi. Figma: M10 › 143:1111, 143:1429, 143:2098, 143:2485
 * (hash integritas dan tanda tangan rekap pada desain tidak dipakai, sesuai PRD/ERD v2.1).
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

    /** Dialog konfirmasi yang sedang terbuka: "finalisasi" atau "publikasi". */
    public ?string $dialog = null;

    /** Fase yang menunggu konfirmasi simpan nilai administrasi (temuan demo 36). */
    public ?string $konfirmasiSimpan = null;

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

    /** Temuan demo 36: periksa isian lalu buka dialog konfirmasi sebelum nilai administrasi disimpan. */
    public function mintaSimpan(string $fase, FinalGradeWorkspace $workspace, AdministrationScoreService $rules): void
    {
        $this->koordinator();
        $phase = PhaseCode::tryFrom($fase) ?? abort(404);

        if ($this->siapkan($phase, $this->kelompok($workspace), $rules) !== null) {
            $this->konfirmasiSimpan = $phase->value;
        }
    }

    public function batalSimpan(): void
    {
        $this->konfirmasiSimpan = null;
    }

    /** Dari dialog konfirmasi: simpan nilai administrasi satu fase. */
    public function simpan(string $fase, FinalGradeWorkspace $workspace, AdministrationScoreService $rules): void
    {
        $user = $this->koordinator();
        $phase = PhaseCode::tryFrom($fase) ?? abort(404);
        $group = $this->kelompok($workspace);
        $data = $group['phases'][$phase->value];
        $this->konfirmasiSimpan = null;

        $entries = $this->siapkan($phase, $group, $rules);
        if ($entries === null) {
            return;
        }

        $workspace->saveAdministrationScores($group['id'], $phase, (int) $data['componentId'], $entries, $user->id);
        $workspace->syncDraftGrades($this->kelompok($workspace)); // F10.2/F10.3: rekap dan nilai huruf ikut diperbarui

        $this->mengubah[$phase->value] = false;
        $this->berhasil = "Nilai administrasi {$phase->label()} tersimpan.";
    }

    /**
     * Validasi isian satu fase lewat AdministrationScoreService; null (dengan pesan galat) bila tidak sah.
     *
     * @param  array<string, mixed>  $group
     */
    private function siapkan(PhaseCode $phase, array $group, AdministrationScoreService $rules): ?array
    {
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

            return null;
        } catch (RuleViolationException $e) {
            $this->galat = collect($e->reasons)->map(fn ($reason): string => $reason->message)->implode(' ');

            return null;
        }

        return $entries;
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

    public function bukaDialog(string $jenis): void
    {
        $this->koordinator();
        $this->reset('berhasil', 'galat');
        $this->dialog = in_array($jenis, ['finalisasi', 'publikasi'], true) ? $jenis : null;
    }

    public function tutupDialog(): void
    {
        $this->dialog = null;
    }

    /** F10.4: kunci nilai akhir kelompok; ditolak dengan menyebut syarat yang kurang. */
    public function finalisasi(FinalGradeWorkspace $workspace, FinalGradePublicationService $rules): void
    {
        $user = $this->koordinator();
        $group = $this->kelompok($workspace);
        $this->reset('berhasil', 'galat', 'dialog');

        try {
            $rules->assertCanFinalize(
                state: $group['gradeState'],
                finalStageCompleted: $group['completed'],
                finalStageName: $group['finalStage'],
                phasesWithoutAdministration: array_values(array_map(
                    fn (array $fase): string => $fase['phase']->label(),
                    array_filter($group['phases'], fn (array $fase): bool => $fase['componentId'] !== null && ! $fase['complete']),
                )),
                missingComponents: collect($group['gradeRecap']['missing'])->mapWithKeys(fn (array $nama, string $fase): array => [PhaseCode::from($fase)->label() => $nama])->all(),
                configurationErrors: array_values($group['gradeRecap']['errors']),
                hasGradablePhase: $group['gradeRecap']['gradable'],
            );
        } catch (RuleViolationException $e) {
            $this->galat = 'Nilai akhir belum dapat difinalisasi. '.collect($e->reasons)->map(fn ($reason): string => $reason->message)->implode(' ');

            return;
        }

        $workspace->finalize($group, $user->id);
        $this->berhasil = 'Nilai akhir difinalisasi dan dikunci. Mahasiswa belum melihat nilai sampai dipublikasikan.';
    }

    /** F10.4: publikasikan nilai akhir yang sudah difinalisasi ke mahasiswa kelompok. */
    public function publikasikan(FinalGradeWorkspace $workspace, FinalGradePublicationService $rules): void
    {
        $user = $this->koordinator();
        $group = $this->kelompok($workspace);
        $this->reset('berhasil', 'galat', 'dialog');

        try {
            $rules->assertCanPublish($group['gradeState']);
        } catch (RuleViolationException $e) {
            $this->galat = collect($e->reasons)->map(fn ($reason): string => $reason->message)->implode(' ');

            return;
        }

        $workspace->publish($group, $user->id);
        $this->berhasil = "Nilai dipublikasikan. Mahasiswa {$group['code']} menerima notifikasi dan dapat melihat nilainya.";
    }

    /** F10.2: buka atau tutup rincian asal nilai akhir seorang mahasiswa. */
    public function telusuri(int $mahasiswa): void
    {
        $this->telusur = $this->telusur === $mahasiswa ? null : $mahasiswa;
    }

    public function render(FinalGradeWorkspace $workspace): View
    {
        return view('modul2-final-grades::livewire.final-grade-group-page', [
            'group' => $this->kelompok($workspace),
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
}
