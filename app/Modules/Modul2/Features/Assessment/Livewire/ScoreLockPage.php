<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace;
use App\Modules\Modul2\Features\Assessment\Services\ScoreUnlockWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman Kunci Nilai Koordinator TA (F08.9). Temuan demo 31: tampilan awal berupa daftar kelompok TA; Pratinjau membuka
 * nilai terkunci kelompok itu per penilai, lalu Buka kunci dengan alasan wajib.
 * Figma: M08 › 121:1835 (daftar), 121:2020 (dialog buka kunci).
 */
final class ScoreLockPage extends Component
{
    /** Kelompok yang sedang dipratinjau (ta_groups.id). */
    #[Url(as: 'kelompok', except: null)]
    public ?int $kelompok = null;

    public ?int $sasaranJadwal = null;

    public ?int $sasaranPenilai = null;

    public string $alasan = '';

    public ?string $galat = null;

    public ?string $berhasil = null;

    public function mount(): void
    {
        $this->koordinator();
    }

    public function pratinjau(int $groupId): void
    {
        $this->koordinator();
        $this->reset('sasaranJadwal', 'sasaranPenilai', 'alasan', 'galat', 'berhasil');
        $this->kelompok = $groupId;
    }

    public function kembali(): void
    {
        $this->reset('kelompok', 'sasaranJadwal', 'sasaranPenilai', 'alasan', 'galat', 'berhasil');
    }

    public function bukaDialog(int $jadwal, int $penilai): void
    {
        $this->koordinator();
        $this->reset('alasan', 'galat', 'berhasil');
        $this->resetValidation();
        $this->sasaranJadwal = $jadwal;
        $this->sasaranPenilai = $penilai;
    }

    public function batal(): void
    {
        $this->reset('sasaranJadwal', 'sasaranPenilai', 'alasan', 'galat');
        $this->resetValidation();
    }

    public function bukaKunci(ScoreUnlockWorkspace $unlocks): void
    {
        $user = $this->koordinator();
        abort_if($this->sasaranJadwal === null || $this->sasaranPenilai === null, 422);

        $this->galat = null;

        try {
            $unlocks->unlock($this->sasaranJadwal, $this->sasaranPenilai, $this->alasan, $user);
        } catch (ValidationException $e) {
            $this->addError('alasan', (string) collect($e->errors())->flatten()->first());

            return;
        } catch (RuleViolationException $e) {
            $this->galat = collect($e->reasons)->map(fn ($reason): string => $reason->message)->implode(' ');

            return;
        }

        $this->berhasil = 'Kunci nilai dibuka. Penilai diberi tahu dan dapat mengirim ulang nilainya.';
        $this->reset('sasaranJadwal', 'sasaranPenilai', 'alasan');
    }

    public function render(ScoreUnlockWorkspace $unlocks): View
    {
        $user = $this->koordinator();
        $semua = $unlocks->rows((int) $user->study_program_id);
        $groups = $unlocks->groups($semua);
        $detail = $this->kelompok === null ? null : collect($groups)->firstWhere('groupId', $this->kelompok);

        if ($this->kelompok !== null && $detail === null) {
            $this->kelompok = null; // kelompok di luar prodi atau tanpa nilai: kembali ke daftar
        }

        $rows = $detail === null ? [] : array_values(array_filter($semua, fn (array $row): bool => $row['groupId'] === $this->kelompok));
        $target = collect($rows)->first(fn (array $row): bool => $row['scheduleId'] === $this->sasaranJadwal && $row['assessorId'] === $this->sasaranPenilai);

        return view('modul2-assessment::livewire.score-lock-page', [
            'groups' => $groups,
            'detail' => $detail,
            'rows' => $rows,
            'target' => $target,
            'peran' => ExamRoomWorkspace::FEEDBACK_LABELS,
        ]);
    }

    /** Hanya Koordinator TA aktif yang memiliki prodi. */
    private function koordinator(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isCoordinator() && $user->is_active && $user->study_program_id !== null, 403, 'Halaman ini untuk Koordinator TA.');

        return $user;
    }
}
