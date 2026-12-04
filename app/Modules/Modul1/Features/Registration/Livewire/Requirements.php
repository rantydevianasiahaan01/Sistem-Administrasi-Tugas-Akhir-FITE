<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Livewire;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Registration\Models\EligibilityRequirement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Syarat kelayakan per prodi per periode aktif (tab Konfigurasi Prodi, FR-M01-05). Koordinator TA. */
final class Requirements extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $valueType = 'number';

    public string $minValue = '';

    public string $alternatives = '';

    public bool $requiresProof = true;

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(Auth::user()?->isCoordinator(), 403);
    }

    public function edit(int $id): void
    {
        $r = $this->find($id);
        $this->editingId = $r->id;
        $this->name = $r->name;
        $this->valueType = $r->value_type;
        $this->minValue = (string) $r->min_value;
        $this->alternatives = implode(', ', $r->alternatives ?? []);
        $this->requiresProof = $r->requires_proof;
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'name', 'valueType', 'minValue', 'alternatives', 'requiresProof']);
        $this->resetValidation();
    }

    public function save(PeriodReader $periods): void
    {
        $program = (int) Auth::user()->study_program_id;
        $period = $periods->activePeriod($program);
        abort_if($period === null, 422, 'Belum ada periode aktif.');
        $this->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('eligibility_requirements', 'name')
                ->where('study_program_id', $program)->where('academic_period_id', $period->id)->ignore($this->editingId)],
            'valueType' => ['required', 'in:number,letter,file_only'],
            'minValue' => ['nullable', 'string', 'max:50'],
        ], ['name.unique' => 'Nama syarat sudah ada di periode ini.'], ['name' => 'nama syarat']);

        $alts = array_values(array_filter(array_map('trim', explode(',', $this->alternatives))));
        $data = [
            'name' => trim($this->name), 'value_type' => $this->valueType,
            'min_value' => $this->valueType === 'file_only' || $this->minValue === '' ? null : mb_strtoupper(trim($this->minValue)),
            'alternatives' => $alts ?: null, 'requires_proof' => $this->requiresProof,
        ];
        if ($this->editingId) {
            $this->find($this->editingId)->update($data);
            $this->notice = "Syarat \"{$data['name']}\" diperbarui.";
        } else {
            EligibilityRequirement::query()->create($data + ['study_program_id' => $program, 'academic_period_id' => $period->id, 'is_active' => true]);
            $this->notice = "Syarat \"{$data['name']}\" ditambahkan.";
        }
        $this->cancel();
    }

    public function toggle(int $id): void
    {
        $r = $this->find($id);
        $r->update(['is_active' => ! $r->is_active]);
        $this->notice = "Syarat \"{$r->name}\" ".($r->is_active ? 'diaktifkan.' : 'dinonaktifkan.');
    }

    public function render(PeriodReader $periods): View
    {
        $program = (int) Auth::user()->study_program_id;
        $period = $periods->activePeriod($program);
        $items = $period ? EligibilityRequirement::query()->where('study_program_id', $program)->where('academic_period_id', $period->id)->orderBy('id')->get() : collect();
        $used = $items->isEmpty() ? collect() : DB::table('registration_requirement_items')->whereIn('eligibility_requirement_id', $items->pluck('id'))
            ->selectRaw('eligibility_requirement_id, count(*) as n')->groupBy('eligibility_requirement_id')->pluck('n', 'eligibility_requirement_id');

        return view('modul1-registration::livewire.requirements', ['items' => $items, 'used' => $used, 'period' => $period]);
    }

    private function find(int $id): EligibilityRequirement
    {
        $r = EligibilityRequirement::query()->findOrFail($id);
        abort_unless($r->study_program_id === Auth::user()->study_program_id, 403);

        return $r;
    }
}
