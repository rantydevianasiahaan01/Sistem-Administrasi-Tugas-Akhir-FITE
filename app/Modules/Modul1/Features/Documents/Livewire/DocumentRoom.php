<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\User;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;
use App\Modules\Modul1\Features\Documents\Services\DocumentService;
use App\Modules\Modul1\Features\Documents\Services\SimilarityService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Tab "Dokumen" ruang kelompok (HTML v6 TabDokumen + TabTurnitin + TabFormulir; FR-M05-01/-03/-04, FR-M04-07).
 */
final class DocumentRoom extends Component
{
    use WithFileUploads;

    public int $groupId;

    public string $notice = '';

    // Unggah dokumen
    public ?int $stageId = null;

    public ?int $docId = null;

    public string $docName = '';

    public string $docFormats = '';

    public int $docMax = 10;

    public $berkas = null;

    // Review
    public ?int $targetId = null;

    public string $keputusan = 'approved';

    public string $catatan = '';

    // Turnitin & GenAI
    public string $turnitin = '';

    public string $genai = '';

    public $buktiTurnitin = null;

    public $buktiGenai = null;

    public function mount(int $groupId): void
    {
        $this->groupId = $groupId;
        $a = $this->actor();
        abort_unless($a->canView() || $a->ctx === 'examiner', 403);
    }

    public function bukaUnggah(int $stageId, int $docId, DocumentService $svc): void
    {
        $doc = $svc->requiredDocument($this->groupId, $stageId, $docId);
        $this->stageId = $stageId;
        $this->docId = $docId;
        $this->docName = $doc->name;
        $this->docFormats = strtoupper(implode('/', $doc->allowedFormats));
        $this->docMax = $doc->maxSizeMb;
        $this->reset('berkas');
        $this->resetValidation();
        $this->dispatch('buka-modal', 'unggah-dokumen');
    }

    public function unggah(DocumentService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->upload($this->actor(), (int) $this->stageId, (int) $this->docId, $this->berkas);
            $this->reset('berkas');
            $this->tutup('unggah-dokumen', 'Dokumen terunggah · Menunggu review pembimbing.');
        }, ['file' => 'berkas']);
    }

    public function bukaReview(int $id, string $keputusan): void
    {
        $this->targetId = $id;
        $this->keputusan = $keputusan;
        $this->reset('catatan');
        $this->resetValidation();
        $this->dispatch('buka-modal', 'review-dokumen');
    }

    public function review(DocumentService $svc): void
    {
        $this->run(function () use ($svc) {
            $sub = DocumentSubmission::query()->where('ta_group_id', $this->groupId)->findOrFail((int) $this->targetId);
            $svc->review($this->actor(), $sub, $this->keputusan, $this->catatan);
            $this->tutup('review-dokumen', 'Keputusan review tercatat.');
        }, ['comment' => 'catatan']);
    }

    public function bukaSimilarity(int $submissionId): void
    {
        $this->targetId = $submissionId;
        $this->reset(['turnitin', 'genai', 'buktiTurnitin', 'buktiGenai']);
        $this->resetValidation();
        $this->dispatch('buka-modal', 'unggah-similarity');
    }

    public function kirimSimilarity(SimilarityService $svc): void
    {
        $this->run(function () use ($svc) {
            $svc->submit($this->actor(), (int) $this->targetId, $this->turnitin, $this->buktiTurnitin, $this->genai, $this->buktiGenai);
            $this->reset(['turnitin', 'genai', 'buktiTurnitin', 'buktiGenai']);
            $this->tutup('unggah-similarity', 'Bukti terkirim · Menunggu validasi Koordinator TA.');
        }, ['turnitin_percent' => 'turnitin', 'genai_percent' => 'genai', 'turnitin_proof' => 'buktiTurnitin', 'genai_proof' => 'buktiGenai']);
    }

    public function bukaValidasi(int $checkId, string $hasil): void
    {
        $this->targetId = $checkId;
        $this->keputusan = $hasil;
        $this->reset('catatan');
        $this->resetValidation();
        $this->dispatch('buka-modal', 'validasi-similarity');
    }

    public function validasi(SimilarityService $svc): void
    {
        $this->run(function () use ($svc) {
            $check = SimilarityCheck::query()->where('ta_group_id', $this->groupId)->findOrFail((int) $this->targetId);
            $svc->validate($this->actor(), $check, $this->keputusan, $this->catatan);
            $this->tutup('validasi-similarity', 'Validasi tersimpan.');
        }, ['note' => 'catatan']);
    }

    public function render(DocumentService $docs, SimilarityService $sim): View
    {
        $actor = $this->actor();
        $checklist = $docs->checklist($actor);
        $limited = [];
        foreach ($checklist as $st) {
            foreach ($st['items'] as $it) {
                if (($it['doc']->turnitinLimit !== null || $it['doc']->genaiLimit !== null) && $it['submission'] !== null) {
                    $limited[] = $it + ['stage' => $st['stage']];
                }
            }
        }
        $names = User::query()->whereIn('id', array_merge(
            array_map(fn ($l) => $l->lecturerId, $actor->group->lecturers),
            array_map(fn ($m) => $m->studentId, $actor->group->members),
        ))->pluck('name', 'id');

        return view('modul1-documents::livewire.document-room', [
            'actor' => $actor, 'group' => $actor->group, 'checklist' => $checklist, 'limited' => $limited, 'nama' => $names,
            'counts' => ['dokumen' => $docs->pendingFor($actor) + $sim->pendingFor($actor)],
        ]);
    }

    private function actor(): RoomActor
    {
        $gate = app(GroupAccessGate::class);
        /** @var User $user */
        $user = Auth::user();

        return RoomActor::of($gate, $gate->summary($this->groupId), $user);
    }

    private function tutup(string $modal, string $notice): void
    {
        $this->notice = $notice;
        $this->dispatch('tutup-modal', $modal);
    }

    /** @param array<string,string> $map */
    private function run(callable $fn, array $map = []): void
    {
        $this->resetValidation();
        try {
            $fn();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? $key, $messages[0]);
            }
        } catch (RuleViolationException $e) {
            $this->addError('aksi', $e->reasons[0]->message ?? $e->getMessage());
            $this->dispatch('tutup-modal');
        }
    }
}
