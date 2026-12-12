<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Contracts\Titles\TitleProposalReader;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Services\DatabaseGroupAccessGate;
use App\Modules\Modul1\Features\Grouping\Services\GroupService;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorService;
use App\Shared\Support\RequestMemo;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Halaman /kelompok "Pemetaan Kelompok" (FR-M03-02; Figma K03 / HTML v6 K-13): alur 5 langkah,
 * daftar kelompok + anggota + status usulan judul, Buat/Ubah lewat modal (CreateGroup), Hapus,
 * dan Publikasikan pembimbing bila judul sudah disetujui. Koordinator mengelola prodinya; BAAF baca saja.
 */
final class Groups extends Component
{
    public ?int $periodId = null;

    public string $search = '';

    public ?string $notice = null;

    /** @var list<string> */
    public array $problems = [];

    public ?int $previewId = null;

    public function mount(PeriodReader $periods): void
    {
        Gate::authorize('viewAny', Group::class);
        $user = Auth::user();
        if (! $user->isBaaf() && $user->study_program_id !== null) {
            $this->periodId = $periods->activePeriod($user->study_program_id)?->id;
        }
    }

    #[On('kelompok-berubah')]
    public function berubah(?string $pesan = null): void
    {
        $this->problems = [];
        $this->notice = $pesan;
    }

    public function pratinjau(?int $id): void
    {
        $this->previewId = $id;
    }

    public function delete(int $id, GroupService $groups): void
    {
        $this->notice = null;
        $this->problems = [];
        $group = Group::query()->findOrFail($id);
        Gate::authorize('delete', $group);

        try {
            $groups->delete($group);
            $this->notice = "Kelompok {$group->name} dihapus.";
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];
        }
    }

    /** Publikasi kelompok ke anggotanya (HTML v6 langkah 4, 12 Des 2026): kelompok Draf menjadi terlihat oleh mahasiswa. */
    public function publishGroup(int $id, GroupService $groups): void
    {
        $this->notice = null;
        $this->problems = [];
        $group = Group::query()->findOrFail($id);
        Gate::authorize('update', $group);

        try {
            $groups->publish($group);
            $this->notice = "Kelompok {$group->name} dipublikasikan. Anggota sudah dapat membuka menu Kelompok TA dan mengajukan usulan judul.";
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];
        }
    }

    /** Publikasi pembimbing (FR-M03-04 AC4). */
    public function publish(int $id, SupervisorService $supervisors): void
    {
        $this->notice = null;
        $this->problems = [];
        $group = Group::query()->findOrFail($id);
        Gate::authorize('publish', $group);

        try {
            $supervisors->publish($group);
            $this->notice = "Pembimbing kelompok {$group->name} dipublikasikan.";
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];
        }
    }

    public function render(GroupAccessGate $gate, TitleProposalReader $titles, GroupService $service): View
    {
        $user = Auth::user();
        $search = mb_strtolower(trim($this->search));

        $ids = Group::query()
            ->when(! $user->isBaaf(), fn ($q) => $q->where('study_program_id', $user->study_program_id))
            ->when($this->periodId !== null, fn ($q) => $q->where('academic_period_id', $this->periodId))
            ->orderByDesc('academic_period_id')->orderBy('sequence_number')
            ->pluck('id');
        // Muat semua kelompok, anggota, pembimbing, dan usulan sekaligus (bukan satu per kelompok).
        app(RequestMemo::class)->listGroups($ids->all());
        if ($gate instanceof DatabaseGroupAccessGate) {
            $gate->expect($ids->all());
        }

        $rows = $ids->map(function (int $id) use ($gate, $titles) {
            return ['g' => $gate->summary($id), 'p' => $titles->activeForGroup($id)];
        });

        // Alur 5 langkah (HTML v6 KelompokFlow): jumlah per langkah dihitung dari semua kelompok periode ini.
        $flow = [
            'menunggu' => $rows->filter(fn ($r) => $r['p']?->status === 'pending_lecturer')->count(),
            'validasi' => $rows->filter(fn ($r) => $r['p']?->status === 'selected')->count(),
            'siap' => $rows->filter(fn ($r) => $r['p']?->status === 'approved' && ! $r['g']->supervisorsPublished)->count(),
        ];

        if ($search !== '') {
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower($r['g']->name.' '.$r['g']->officialCode.' '.$r['g']->currentTitle.' '
                .collect($r['g']->members)->map(fn ($m) => $m->name.' '.$m->username)->implode(' ')), $search));
        }

        $max = 0;
        $available = 0;
        if (! $user->isBaaf() && $this->periodId !== null && $user->study_program_id !== null) {
            $max = $service->maxMembers((int) $user->study_program_id, $this->periodId);
            $available = count($service->availableStudents($this->periodId));
        }

        return view('modul1-grouping::livewire.groups', [
            'rows' => $rows->values(),
            'flow' => $flow,
            // Kelompok berstatus Draf (belum dipublikasikan ke anggota).
            'drafts' => array_flip(Group::query()->whereIn('id', $ids->all())->whereNull('group_published_at')->pluck('id')->all()),
            // Pembimbing yang sudah ditetapkan tapi belum dipublikasikan (ringkasan kelompok baru memuatnya setelah publikasi).
            'assigned' => app(SupervisorService::class)->assignedSupervisors(
                $rows->filter(fn ($r) => $r['p']?->status === 'approved' && ! $r['g']->supervisorsPublished)->map(fn ($r) => $r['g']->id)->values()->all()),
            'max' => $max,
            'available' => $available,
            'canCreate' => Gate::allows('create', Group::class),
            'preview' => $this->previewId !== null ? $rows->first(fn ($r) => $r['g']->id === $this->previewId) : null,
        ]);
    }
}
