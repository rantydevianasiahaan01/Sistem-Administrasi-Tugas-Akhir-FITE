<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;
use App\Modules\Modul1\Features\Documents\Services\DocumentPresenter;
use App\Modules\Modul1\Features\Documents\Services\DocumentsGate;
use App\Modules\Modul1\Features\Documents\Services\RequiredDocumentLookup;
use App\Modules\Modul1\Features\Documents\Services\SimilarityService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Halaman /kelompok/{group}/similarity (FR-M05-04): anggota mengirim hasil Turnitin & GenAI + bukti,
 * pembimbing melihat (peringatan di atas batas), Koordinator memvalidasi (terima / tolak + catatan).
 */
final class SimilarityChecks extends Component
{
    use WithFileUploads;

    public int $groupId;

    public ?int $submissionId = null;

    /** Ditampilkan di dalam tab Dokumen (tanpa tautan kembali dan judul halaman). */
    public bool $tertanam = false;

    public string $turnitin = '';

    public string $genai = '';

    /** @var mixed */
    public $turnitinProof = null;

    /** @var mixed */
    public $genaiProof = null;

    /** @var array<int|string, string> id cek → catatan */
    public array $notes = [];

    public ?string $notice = null;

    public ?string $problem = null;

    public function submit(SimilarityService $service, GroupAccessGate $groups): void
    {
        $this->reset(['notice', 'problem']);
        $this->resetErrorBag();
        try {
            $service->submit($groups->summary($this->groupId), Auth::user(), [
                'document_submission_id' => $this->submissionId, 'turnitin_percent' => $this->turnitin, 'genai_percent' => $this->genai,
            ], $this->turnitinProof, $this->genaiProof);
            $this->reset(['submissionId', 'turnitin', 'genai', 'turnitinProof', 'genaiProof']);
            $this->notice = 'Hasil similarity dikirim dan menunggu validasi Koordinator TA.';
        } catch (ValidationException $e) {
            $map = ['document_submission_id' => 'submissionId', 'turnitin_percent' => 'turnitin', 'genai_percent' => 'genai', 'turnitin_proof' => 'turnitinProof', 'genai_proof' => 'genaiProof'];
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? $key, $messages[0]);
            }
        } catch (ContractException $e) {
            $this->problem = trim($e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' '));
        }
    }

    public function validateCheck(int $checkId, string $result, SimilarityService $service): void
    {
        $this->reset(['notice', 'problem']);
        $this->resetErrorBag();
        $check = SimilarityCheck::query()->whereKey($checkId)->where('ta_group_id', $this->groupId)->firstOrFail();
        try {
            $service->validate($check, Auth::user(), $result, $this->notes[$checkId] ?? null);
            $this->notice = $result === 'pass' ? 'Hasil diterima.' : 'Hasil ditolak; anggota dapat mengirim ulang.';
        } catch (ValidationException $e) {
            $this->addError("notes.$checkId", collect($e->errors())->flatten()->first());
        } catch (ContractException $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function render(SimilarityService $service, DocumentPresenter $presenter, DocumentsGate $access, RequiredDocumentLookup $required): View
    {
        $user = Auth::user();
        $checks = $service->forGroup($this->groupId);
        $blocked = $checks->where('status', '!=', 'failed')->pluck('document_submission_id')->all();
        $options = DocumentSubmission::query()->where('ta_group_id', $this->groupId)->whereNotNull('file_id')
            ->whereNotIn('id', $blocked)->orderBy('id')->get()
            ->map(function (DocumentSubmission $s) use ($required) {
                $doc = $required->find($this->groupId, $s->required_document_id);

                return $doc !== null && ($doc->turnitinLimit !== null || $doc->genaiLimit !== null)
                    ? ['id' => $s->id, 'label' => $doc->name.' (batas Turnitin '.($doc->turnitinLimit ?? '-').'%, GenAI '.($doc->genaiLimit ?? '-').'%)']
                    : null;
            })->filter()->values()->all();

        return view('modul1-documents::livewire.similarity-checks', [
            'checks' => $checks->map(fn ($c) => $presenter->similarity($c, $user))->all(),
            'options' => $options,
            'canSubmit' => $access->isMember($this->groupId, $user->id),
            'canValidate' => $access->isCoordinator($this->groupId, $user->id),
        ]);
    }
}
