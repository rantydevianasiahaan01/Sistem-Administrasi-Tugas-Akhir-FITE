<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactRow;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactStage;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactStatus;
use App\Modules\Modul2\Features\Graduation\Data\ChecklistItem;
use App\Modules\Modul2\Features\Graduation\Services\ArtifactChecklistReader;
use App\Modules\Modul2\Features\Graduation\Services\ArtifactSamples;
use App\Modules\Modul2\Features\Graduation\Services\ArtifactWorkspace;
use App\Modules\Modul2\Features\Graduation\Services\StudentGroupResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * F11.1: Artefak Akhir mahasiswa. Figma M11 (Artefak Akhir): stepper Unggah → Pembimbing → BAAF → Diterima, checklist
 * prodi dengan kolom Artefak · Berkas · Status · aksi (Unggah/Contoh/Ganti), dan "Kirim ke pembimbing" dengan modal konfirmasi.
 *
 * ?simulasi=belum|siap-kirim|diperiksa-pembimbing|diterima-baaf (hanya local/testing) menampilkan keadaan contoh
 * tanpa menulis ke basis data; aksi pada mode ini hanya mengubah tampilan.
 */
final class StudentArtifactPage extends Component
{
    use WithFileUploads;

    public const SIMULATIONS = ['belum', 'siap-kirim', 'diperiksa-pembimbing', 'diterima-baaf'];

    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    /** @var array<int, TemporaryUploadedFile|null> berkas per id butir checklist */
    public array $berkas = [];

    /** Butir bertipe tautan yang sedang diisi (modal tautan). */
    public ?int $butirTautan = null;

    public string $tautan = '';

    public bool $konfirmasi = false;

    public ?string $galat = null;

    public ?string $pesan = null;

    /** @var array<int, string> isi butir pada mode simulasi (id butir → nama berkas/tautan) */
    public array $isiSimulasi = [];

    public function mount(): void
    {
        $this->group(); // otorisasi lebih awal: hanya mahasiswa anggota kelompok

        if (! $this->simulating()) {
            $this->simulasi = '';
        }
    }

    public function updatedBerkas(mixed $value, string|int $key): void
    {
        $item = $this->editableItem((int) $key);
        $this->resetFeedback();

        try {
            $this->validate(["berkas.$key" => $this->fileRules($item)], $this->fileMessages($item, (string) $key));
        } catch (ValidationException $e) {
            $this->reset('berkas');
            throw $e;
        }

        $upload = $this->berkas[$key];
        $this->reset('berkas');
        $this->store($item, $upload);
    }

    public function bukaTautan(int $itemId): void
    {
        $item = $this->editableItem($itemId);
        abort_unless($item->isLink(), 422);

        $this->resetFeedback();
        $this->resetValidation('tautan');
        $this->butirTautan = $itemId;
        $this->tautan = $this->simulating() ? ($this->isiSimulasi[$itemId] ?? '') : '';
    }

    public function tutupTautan(): void
    {
        $this->butirTautan = null;
        $this->tautan = '';
    }

    public function simpanTautan(): void
    {
        $item = $this->editableItem((int) $this->butirTautan);
        $this->validate(['tautan' => ['required', 'url:http,https', 'max:500']], [
            'tautan.required' => 'Tautan wajib diisi.',
            'tautan.url' => 'Tautan harus berupa URL yang diawali http:// atau https://.',
            'tautan.max' => 'Tautan maksimal 500 karakter.',
        ]);

        $this->store($item, trim($this->tautan));
        $this->tutupTautan();
    }

    /** Demo lokal: isi satu butir dengan berkas/tautan contoh. */
    public function isiContoh(int $itemId): void
    {
        abort_unless(ArtifactSamples::allowed(), 403);
        $item = $this->editableItem($itemId);
        $this->resetFeedback();
        $this->fillSample($item);
    }

    /** Demo lokal: isi semua butir yang masih bisa diunggah dengan contoh. */
    public function isiSemuaContoh(): void
    {
        abort_unless(ArtifactSamples::allowed(), 403);
        $this->resetFeedback();

        foreach ($this->currentRows() as $row) {
            if ($row->status->editable() && $row->status !== ArtifactStatus::Uploaded) {
                $this->fillSample($row->item);
            }
        }
    }

    public function mintaKirim(): void
    {
        $this->resetFeedback();
        $rows = $this->currentRows();

        if (ArtifactWorkspace::stage($rows) !== ArtifactStage::Upload) {
            return;
        }

        $missing = ArtifactWorkspace::missingCount($rows);
        if ($rows === [] || $missing > 0) {
            $this->galat = $rows === [] ? 'Checklist artefak prodi belum dikonfigurasi.' : "Lengkapi $missing item lagi sebelum mengirim.";

            return;
        }

        $this->konfirmasi = true;
    }

    public function batalKirim(): void
    {
        $this->konfirmasi = false;
    }

    public function kirim(ArtifactWorkspace $workspace): void
    {
        $this->konfirmasi = false;
        $this->resetFeedback();

        if ($this->simulating()) {
            $rows = $this->currentRows();
            if (ArtifactWorkspace::missingCount($rows) > 0) {
                $this->galat = 'Lengkapi '.ArtifactWorkspace::missingCount($rows).' item lagi sebelum mengirim.';

                return;
            }
            $this->simulasi = 'diperiksa-pembimbing';
            $this->isiSimulasi = [];
            $this->pesan = 'Artefak dikirim ke pembimbing.';

            return;
        }

        $group = $this->group();

        try {
            $workspace->submit($group, (int) auth()->id(), $workspace->items($group));
            $this->pesan = 'Artefak dikirim ke pembimbing.';
        } catch (RuleViolationException $e) {
            $this->galat = $e->reasons[0]->message ?? $e->getMessage();
        }
    }

    public function render(ArtifactChecklistReader $reader): View
    {
        $group = $this->group();
        $rows = $this->currentRows();
        $stage = ArtifactWorkspace::stage($rows);

        return view('modul2-graduation::livewire.student-artifact-page', [
            'programCode' => $reader->programCode($group->studyProgramId),
            'rows' => $rows,
            'stage' => $stage,
            'steps' => $stage->steps(),
            'uploaded' => ArtifactWorkspace::uploadedCount($rows),
            'missing' => ArtifactWorkspace::missingCount($rows),
            'canEdit' => $stage === ArtifactStage::Upload,
            'demo' => ArtifactSamples::allowed(),
            'linkItem' => $this->butirTautan === null ? null : $this->findItem($this->butirTautan),
        ]);
    }

    /** @return list<ArtifactRow> */
    private function currentRows(): array
    {
        $group = $this->group();
        $workspace = app(ArtifactWorkspace::class);

        if (! $this->simulating()) {
            return $workspace->rows($group, (int) auth()->id(), $workspace->items($group));
        }

        return array_map(function (ChecklistItem $item) use ($group): ArtifactRow {
            $sample = ArtifactSamples::content($item, $group->officialCode);

            return match ($this->simulasi) {
                'diperiksa-pembimbing' => new ArtifactRow($item, ArtifactStatus::SupervisorReview, $sample),
                'diterima-baaf' => new ArtifactRow($item, ArtifactStatus::AcceptedByBaaf, $sample),
                'siap-kirim' => new ArtifactRow($item, ArtifactStatus::Uploaded, $this->isiSimulasi[$item->id] ?? $sample),
                default => isset($this->isiSimulasi[$item->id])
                    ? new ArtifactRow($item, ArtifactStatus::Uploaded, $this->isiSimulasi[$item->id])
                    : new ArtifactRow($item, ArtifactStatus::NotUploaded),
            };
        }, $this->simulationItems($group));
    }

    /** @return list<ChecklistItem> checklist prodi; checklist contoh Figma bila prodi belum mengonfigurasinya */
    private function simulationItems(GroupSummary $group): array
    {
        $items = app(ArtifactWorkspace::class)->items($group);

        return $items !== [] ? $items : ArtifactSamples::demoChecklist();
    }

    private function store(ChecklistItem $item, UploadedFile|string $content): void
    {
        if ($this->simulating()) {
            $this->isiSimulasi[$item->id] = is_string($content) ? $content : $content->getClientOriginalName();

            return;
        }

        $group = $this->group();
        $workspace = app(ArtifactWorkspace::class);
        $studentId = (int) auth()->id();

        try {
            if (is_string($content)) {
                $workspace->saveLink($group, $studentId, $item, $content);
            } else {
                $file = app(FileStorageService::class)->store($content, new FileStoreRequest(
                    uploadedBy: $studentId,
                    kind: 'artefak_akhir',
                    rule: new FileRule($item->fileFormats(), $item->maxSizeMb),
                    groupId: $group->id,
                    ownerUserId: $studentId,
                ));
                $workspace->saveFile($group, $studentId, $item, $file->id);
            }
            $this->pesan = "{$item->name} tersimpan.";
        } catch (RuleViolationException $e) {
            $this->galat = $e->reasons[0]->message ?? $e->getMessage();
        }
    }

    private function fillSample(ChecklistItem $item): void
    {
        $content = ArtifactSamples::content($item, $this->group()->officialCode);
        $this->store($item, ($item->isLink() || $this->simulating()) ? $content : ArtifactSamples::file($content));
    }

    /** Butir checklist yang masih boleh diubah mahasiswa; 403 bila sudah dikirim, 404 bila tidak ada. */
    private function editableItem(int $itemId): ChecklistItem
    {
        $rows = $this->currentRows();

        foreach ($rows as $row) {
            if ($row->item->id === $itemId) {
                abort_unless($row->status->editable() && ArtifactWorkspace::stage($rows) === ArtifactStage::Upload, 403, 'Artefak sudah dikirim.');

                return $row->item;
            }
        }

        abort(404, 'Butir artefak tidak ditemukan.');
    }

    private function findItem(int $itemId): ?ChecklistItem
    {
        foreach ($this->currentRows() as $row) {
            if ($row->item->id === $itemId) {
                return $row->item;
            }
        }

        return null;
    }

    /** @return list<mixed> */
    private function fileRules(ChecklistItem $item): array
    {
        abort_if($item->isLink(), 422);

        return ['required', 'file', 'extensions:'.implode(',', $item->fileFormats()), 'max:'.($item->maxSizeMb * 1024)];
    }

    /** @return array<string, string> */
    private function fileMessages(ChecklistItem $item, string $key): array
    {
        $formats = strtoupper(implode(', ', $item->fileFormats()));

        return [
            "berkas.$key.required" => "Pilih berkas {$item->name}.",
            "berkas.$key.extensions" => "{$item->name} harus berformat $formats.",
            "berkas.$key.max" => "Ukuran {$item->name} maksimal {$item->maxSizeMb} MB.",
        ];
    }

    private function resetFeedback(): void
    {
        $this->galat = null;
        $this->pesan = null;
    }

    private function simulating(): bool
    {
        return in_array($this->simulasi, self::SIMULATIONS, true) && ArtifactSamples::allowed();
    }

    /** Hanya mahasiswa anggota kelompok; diperiksa ulang setiap aksi (isolasi per kelompok). */
    private function group(): GroupSummary
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return app(StudentGroupResolver::class)->for($user) ?? abort(403, 'Halaman ini untuk mahasiswa anggota kelompok TA.');
    }
}
