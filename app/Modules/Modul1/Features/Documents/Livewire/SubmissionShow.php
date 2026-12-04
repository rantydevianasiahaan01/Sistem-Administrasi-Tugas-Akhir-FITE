<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Services\DocumentPresenter;
use App\Modules\Modul1\Features\Documents\Services\DocumentsGate;
use App\Modules\Modul1\Features\Documents\Services\DocumentSubmissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman /kelompok/{group}/dokumen/{documentSubmission} (FR-M05-01, FR-M05-03): berkas (lihat/unduh),
 * riwayat review, dan formulir keputusan untuk pembimbing.
 */
final class SubmissionShow extends Component
{
    public int $groupId;

    public int $submissionId;

    public string $decision = 'approved';

    public string $comment = '';

    public ?string $notice = null;

    public ?string $problem = null;

    public function review(DocumentSubmissionService $documents): void
    {
        $this->notice = $this->problem = null;
        $this->resetErrorBag();
        try {
            $documents->review($this->submission(), Auth::user(), $this->decision, $this->comment === '' ? null : $this->comment);
            $this->notice = 'Review disimpan dan anggota kelompok diberi notifikasi.';
            $this->comment = '';
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }
        } catch (ContractException $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function render(DocumentPresenter $presenter, DocumentsGate $access): View
    {
        $user = Auth::user();
        $s = $this->submission();

        return view('modul1-documents::livewire.submission-show', [
            'd' => $presenter->submission($s, $user, null, true),
            'canReview' => $s->status === 'pending_review' && $access->isSupervisor($this->groupId, $user->id),
            'canSeeReviews' => $access->canFollow($this->groupId, $user->id),
        ]);
    }

    private function submission(): DocumentSubmission
    {
        return DocumentSubmission::query()->whereKey($this->submissionId)->where('ta_group_id', $this->groupId)->firstOrFail();
    }
}
