<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Features\Documents\Models\DocumentReview;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Services\DocumentSubmissionService;
use App\Modules\Modul1\Features\Documents\Services\RequiredDocumentLookup;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Koordinator TA · Validasi MoM & LA › LA MoM per kegiatan (prototipe v6 K-20, langkah 11): dokumen bertanda
 * "divalidasi Koordinator" yang sudah disetujui pembimbing dari semua kelompok prodi; Validasi / Kembalikan, lalu riwayat.
 */
final class LaMomValidationQueue extends Component
{
    public string $notice = '';

    public ?string $problem = null;

    public ?int $targetId = null;

    public string $catatan = '';

    public function mount(): void
    {
        abort_unless($this->user()->isCoordinator(), 403);
    }

    public function validasi(int $id, DocumentSubmissionService $svc): void
    {
        $this->aksi(function () use ($id, $svc) {
            $svc->coordinatorDecide($this->target($id), $this->user(), true, null);
            $this->notice = 'Dokumen divalidasi.';
        });
    }

    public function buka(int $id): void
    {
        $this->targetId = $id;
        $this->catatan = '';
        $this->resetErrorBag();
        $this->dispatch('buka-modal', 'q-kembalikan-dok');
    }

    public function kembalikan(DocumentSubmissionService $svc): void
    {
        $this->aksi(function () use ($svc) {
            $svc->coordinatorDecide($this->target((int) $this->targetId), $this->user(), false, $this->catatan);
            $this->notice = 'Dokumen dikembalikan ke kelompok.';
            $this->dispatch('tutup-modal', 'q-kembalikan-dok');
        });
    }

    public function render(GroupAccessGate $gate, RequiredDocumentLookup $required, ConfigurationReader $config): View
    {
        $ids = $this->groupIds();
        $koorReviewed = DocumentReview::query()->where('level', 'coordinator')->select('document_submission_id');
        $rows = DocumentSubmission::query()->whereIn('ta_group_id', $ids)
            ->where(fn ($q) => $q->where('status', 'pending_coordinator')->orWhereIn('id', $koorReviewed))
            ->with('reviews')->orderByDesc('updated_at')->get();
        $names = User::query()->whereIn('id', $rows->flatMap(fn ($s) => $s->reviews->pluck('reviewer_id'))->unique()->all())->pluck('name', 'id');
        $items = $rows->map(function (DocumentSubmission $s) use ($gate, $required, $config, $names) {
            $doc = $required->find($s->ta_group_id, $s->required_document_id);
            $stage = $doc ? collect($config->snapshotForGroup($s->ta_group_id)->stages)->firstWhere('id', $doc->stageId) : null;
            $pbb = $s->reviews->where('level', 'supervisor')->where('decision', 'approved')->last();
            $koor = $s->reviews->where('level', 'coordinator')->last();

            return [
                'id' => $s->id, 'status' => $s->status, 'group' => $gate->summary($s->ta_group_id), 'file_id' => $s->file_id,
                'name' => $doc?->name ?? 'Dokumen', 'stage' => $stage?->name,
                'pbb' => $pbb ? ($names[$pbb->reviewer_id] ?? '—') : '—', 'pbb_at' => $pbb?->reviewed_at,
                'koor' => $koor, 'student_id' => $s->student_id,
            ];
        });

        return view('modul1-documents::livewire.la-mom-validation-queue', [
            'menunggu' => $items->where('status', 'pending_coordinator')->values(),
            'riwayat' => $items->filter(fn ($i) => $i['status'] !== 'pending_coordinator' && $i['koor'] !== null)->take(30)->values(),
        ]);
    }

    /** @return list<int> */
    private function groupIds(): array
    {
        $user = $this->user();
        if ($user->study_program_id === null) {
            return [];
        }
        $gate = app(GroupAccessGate::class);
        $period = app(PeriodReader::class)->activePeriod((int) $user->study_program_id);

        return array_values(array_filter(app(GroupReader::class)->groupIdsInProgram((int) $user->study_program_id, $period?->id),
            fn ($id) => $gate->summary($id)->supervisorsPublished));
    }

    private function target(int $id): DocumentSubmission
    {
        return DocumentSubmission::query()->whereIn('ta_group_id', $this->groupIds())->findOrFail($id);
    }

    private function user(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function aksi(callable $fn): void
    {
        $this->notice = '';
        $this->problem = null;
        $this->resetErrorBag();
        try {
            $fn();
        } catch (ValidationException $e) {
            $this->addError('catatan', collect($e->errors())->flatten()->first());
        } catch (ContractException $e) {
            $this->problem = trim($e->getMessage().' '.collect($e->reasons)->pluck('message')->implode(' '));
            $this->dispatch('tutup-modal');
        }
    }
}
