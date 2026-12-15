<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Features\Grouping\Http\Requests\GroupRequest;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Services\GroupNaming;
use App\Modules\Modul1\Features\Grouping\Services\GroupService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Form kelompok (FR-M03-02 AC1–AC3, FR-M03-10 AC1–AC2; Figma K03_01 "Buat kelompok" / K03_03 "Ubah kelompok").
 * - Di halaman Pemetaan Kelompok tampil sebagai modal (`modal`), dibuka lewat event `buka-form-kelompok`.
 * - Di /kelompok/buat tampil sebagai kartu biasa.
 * Nomor kelompok diisi usulan berikutnya ("TAIF-" + nomor); anggota dipilih dari mahasiswa Layak yang belum berkelompok.
 */
final class CreateGroup extends Component
{
    public bool $modal = false;

    public bool $open = false;

    /** Kelompok yang diubah (null = buat baru). */
    public ?int $groupId = null;

    public string $name = '';

    /** Angka di belakang awalan prodi (TAIF-<nomor>), terhubung dengan $name. */
    public string $nomor = '';

    /** @var list<int|string> */
    public array $memberIds = [];

    public string $search = '';

    /** @var list<string> */
    public array $problems = [];

    public ?string $notice = null;

    public function mount(GroupService $groups, GroupNaming $naming, bool $modal = false): void
    {
        Gate::authorize('create', Group::class);
        $this->modal = $modal;
        $this->suggestName($groups, $naming);
    }

    #[On('buka-form-kelompok')]
    public function buka(GroupService $groups, GroupNaming $naming, ?int $id = null): void
    {
        $this->resetErrorBag();
        $this->problems = [];
        $this->notice = null;
        $this->search = '';
        $this->groupId = null;
        $this->memberIds = [];

        if ($id !== null) {
            $group = Group::query()->with('members')->findOrFail($id);
            Gate::authorize('update', $group);
            $this->groupId = $group->id;
            $this->name = $group->name;
            $this->nomor = (string) $group->sequence_number;
            $this->memberIds = $group->members->where('is_active', true)->pluck('student_id')->map(fn ($v) => (string) $v)->values()->all();
        } else {
            $this->suggestName($groups, $naming);
        }
        $this->open = true;
    }

    public function tutup(): void
    {
        $this->open = false;
    }

    public function updatedNomor(GroupNaming $naming): void
    {
        $angka = preg_replace('/\D/', '', $this->nomor);
        $this->name = $naming->prefix((int) Auth::user()->study_program_id).$angka;
    }

    public function save(GroupService $groups, GroupNaming $naming): void
    {
        $this->problems = [];
        $this->notice = null;
        $data = $this->validate(GroupRequest::rulesFor('memberIds'), [
            'memberIds.required' => 'Kelompok harus tetap punya minimal satu anggota.',
            'memberIds.min' => 'Kelompok harus tetap punya minimal satu anggota.',
        ], GroupRequest::attributesFor('memberIds'));

        $user = Auth::user();
        try {
            if ($this->groupId !== null) {
                $group = Group::query()->findOrFail($this->groupId);
                Gate::authorize('update', $group);
                $group = $groups->update($group, $data['name'], array_map('intval', $data['memberIds']));
                $pesan = "Kelompok {$group->name} diperbarui.";
            } else {
                Gate::authorize('create', Group::class);
                $group = $groups->create($user, (int) $user->study_program_id, $data['name'], array_map('intval', $data['memberIds']));
                $pesan = "Kelompok {$group->name} ({$group->official_code}) disimpan sebagai Draf. Tekan Publikasikan agar anggota dapat melihatnya.";
            }
        } catch (RuleViolationException $e) {
            $this->problems = [$e->getMessage(), ...array_map(fn ($r) => $r->message, $e->reasons)];

            return;
        } catch (ValidationException $e) {
            // DEF-M03-007: service memakai kunci API (member_ids, name); form membaca nama properti Livewire.
            foreach ($e->errors() as $key => $messages) {
                $this->addError(['member_ids' => 'memberIds'][$key] ?? $key, (string) ($messages[0] ?? ''));
            }

            return;
        }

        $this->notice = $pesan;
        $this->memberIds = [];
        $this->groupId = null;
        $this->suggestName($groups, $naming);
        $this->open = false;
        $this->dispatch('kelompok-berubah', pesan: $pesan);
    }

    public function render(GroupService $groups, GroupNaming $naming): View
    {
        $students = [];
        $problem = null;
        $programId = (int) Auth::user()->study_program_id;
        try {
            $period = $groups->activePeriod($programId);
            $students = $groups->availableStudents($period->id);
            $max = $groups->maxMembers($programId, $period->id);
        } catch (RuleViolationException $e) {
            $problem = $e->reasons[0]->message ?? $e->getMessage();
        }

        // Saat mengubah: anggota kelompok ini ikut tampil (tercentang) di atas daftar.
        if ($this->groupId !== null) {
            $current = Group::query()->with('members.student:id,name,username,class')->find($this->groupId);
            $mine = $current?->members->where('is_active', true)->map(fn ($m) => [
                'student_id' => $m->student_id, 'registration_id' => $m->ta_registration_id,
                'name' => (string) $m->student?->name, 'username' => (string) $m->student?->username, 'class' => $m->student?->class,
            ])->values()->all() ?? [];
            $students = [...$mine, ...$students];
        }

        $available = count($students) - ($this->groupId !== null ? count($this->memberIds) : 0);
        $search = mb_strtolower(trim($this->search));
        if ($search !== '') {
            $students = array_values(array_filter($students, fn (array $s) => str_contains(mb_strtolower($s['name'].' '.$s['username'].' '.$s['class']), $search)
                || in_array((string) $s['student_id'], array_map('strval', $this->memberIds), true)));
        }

        $sequence = $naming->sequenceOf($this->name, $programId);

        return view('modul1-grouping::livewire.create-group', [
            'students' => $students,
            'available' => max(0, $available),
            'periodProblem' => $problem,
            'period' => $period ?? null,
            'prefix' => $naming->prefix($programId),
            'max' => $max ?? 0,
            'kodeResmi' => isset($period) && $sequence !== null ? $groups->officialCodePreview($programId, $period, $sequence) : null,
        ]);
    }

    private function suggestName(GroupService $groups, GroupNaming $naming): void
    {
        $programId = (int) Auth::user()->study_program_id;
        try {
            $this->name = $naming->nextName($programId, $groups->activePeriod($programId)->id);
            $this->nomor = (string) $naming->sequenceOf($this->name, $programId);
        } catch (RuleViolationException) {
            $this->name = '';
            $this->nomor = '';
        }
    }
}
