<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Livewire;

use App\Contracts\Modul1\Announcements\AnnouncementDraft;
use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorSkService;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Data SK Pembimbing (Figma B10; FR-M03-07): pratinjau, ekspor .xlsx, lalu SK bertanda tangan (PDF, di luar sistem)
 * diterbitkan sebagai lampiran pengumuman ke prodi itu (AC2).
 */
final class SupervisorSk extends Component
{
    use WithFileUploads;

    #[Url]
    public ?int $prodi = null;

    #[Url]
    public ?int $periode = null;

    #[Url]
    public string $cari = '';

    public $berkas = null;

    public string $judul = '';

    public string $notice = '';

    public function mount(PeriodReader $periods): void
    {
        $u = $this->user();
        if (! $u->isBaaf()) {
            $this->prodi = (int) $u->study_program_id;
        }
        $this->prodi ??= $periods->studyPrograms()[0]->id ?? null;
        $this->periode ??= $this->prodi ? $periods->activePeriod($this->prodi)?->id : null;
    }

    public function updatedProdi(PeriodReader $periods): void
    {
        $this->periode = $this->prodi ? $periods->activePeriod((int) $this->prodi)?->id : null;
    }

    public function terbitkan(AnnouncementService $announcements, PeriodReader $periods): void
    {
        $this->validate(['berkas' => ['required', 'file', 'mimes:pdf', 'max:10240']], [], ['berkas' => 'PDF SK']);
        abort_unless($this->prodi !== null, 422);
        $program = $periods->studyProgram((int) $this->prodi);
        $period = $this->periode ? $periods->find((int) $this->periode) : null;
        $title = trim($this->judul) !== '' ? trim($this->judul) : 'SK Pembimbing Tugas Akhir '.$program->code.($period ? ' '.$period->name : '');
        try {
            $announcements->publish(new AnnouncementDraft(
                category: $this->user()->isBaaf() ? 'baaf' : 'coordinator', title: mb_substr($title, 0, 200),
                body: 'Surat Keputusan penetapan dosen pembimbing tugas akhir '.$program->name.' terlampir.',
                expiresAt: new DateTimeImmutable('+180 days'), studyProgramIds: [(int) $this->prodi], pinned: true,
            ), $this->berkas, $this->user()->id);
        } catch (ValidationException $e) {
            $this->addError('berkas', collect($e->errors())->flatten()->first());

            return;
        }
        $this->reset('berkas', 'judul');
        $this->notice = 'SK Pembimbing diterbitkan sebagai pengumuman berlampiran untuk '.$program->code.'.';
    }

    public function render(SupervisorSkService $sk, PeriodReader $periods): View
    {
        $u = $this->user();
        abort_unless($u->isBaaf() || ($u->isCoordinator() && (int) $u->study_program_id === (int) $this->prodi), 403);
        $data = $this->prodi ? $sk->rows((int) $this->prodi, $this->periode ? (int) $this->periode : null) : ['rows' => [], 'skipped' => 0];
        $q = mb_strtolower(trim($this->cari));
        $rows = $q === '' ? $data['rows'] : array_values(array_filter($data['rows'],
            fn ($r) => str_contains(mb_strtolower($r['nim'].' '.$r['name'].' '.$r['title'].' '.$r['code']), $q)));

        return view('modul1-grouping::livewire.supervisor-sk', [
            'rows' => $rows, 'skipped' => $data['skipped'], 'total' => count($data['rows']),
            'programs' => $u->isBaaf() ? $periods->studyPrograms() : [],
            'periods' => $this->prodi ? $periods->forStudyProgram((int) $this->prodi) : [],
        ]);
    }

    private function user(): User
    {
        /** @var User $u */
        $u = Auth::user();

        return $u;
    }
}
