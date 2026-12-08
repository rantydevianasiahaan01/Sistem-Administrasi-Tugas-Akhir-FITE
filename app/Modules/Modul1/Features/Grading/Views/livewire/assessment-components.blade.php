@php
    $Form = \App\Modules\Modul1\Features\Grading\Livewire\AssessmentComponents::class;
    $rootTotal = $Form::levelTotal($components);
@endphp

<div class="space-y-6">
    <x-ui.page-header title="Komponen Penilaian" description="Komponen nilai berpohon per fase: bobot tiap tingkat harus 100%, penanggung jawab, porsi penilai, dan rubrik. Perubahan berlaku untuk kelompok yang dibentuk setelahnya.">
        @if ($canEdit && $current)
            <x-ui.button icon="plus" wire:loading.attr="disabled" wire:target="addComponent" wire:click="addComponent('')">Tambah komponen utama</x-ui.button>
        @endif
    </x-ui.page-header>

    <p class="text-sm text-fite-text-secondary">{{ $programName }} · Periode {{ $periodName }}</p>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if (count($stages) === 0)
        <x-ui.empty-state title="Belum ada tahap" description="Buat tahapan periode ini lebih dulu (Konfigurasi → Tahapan)." />
    @else
        <div class="flex flex-wrap items-end gap-4">
            <div class="w-64">
                <flux:select wire:model.live="stageId" label="Tahap">
                    @foreach ($stages as $s)
                        <flux:select.option value="{{ $s->id }}">{{ $s->order }}. {{ $s->name }} ({{ $s->phase === 'ta_1' ? 'TA-1' : 'TA-2' }})</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            @if ($current && count($phaseStages) > 1)
                <p class="text-sm text-fite-text-secondary">
                    Komponen berlaku per fase {{ $current->phase === 'ta_1' ? 'TA-1' : 'TA-2' }}, dipakai bersama tahap:
                    {{ collect($phaseStages)->pluck('name')->implode(', ') }}.
                </p>
            @endif
        </div>

        <form wire:submit="save" class="space-y-4">
            @forelse ($components as $i => $node)
                @include('modul1-grading::livewire.partials.component-node', ['node' => $node, 'path' => (string) $i, 'depth' => 1])
            @empty
                <x-ui.empty-state title="Belum ada komponen penilaian" description="Tambahkan komponen utama fase ini, misalnya Nilai Sidang, Nilai Bimbingan, dan Nilai Administrasi." />
            @endforelse

            @if (count($components) > 0)
                <p @class(['text-sm font-medium', 'text-fite-text' => abs($rootTotal - 100) < 0.001, 'text-fite-danger' => abs($rootTotal - 100) >= 0.001])>
                    Total bobot komponen utama: {{ $Form::fmt($rootTotal) }}%
                    @if (abs($rootTotal - 100) >= 0.001)
                        (selisih {{ $Form::fmt(round(100 - $rootTotal, 2)) }}%)
                    @endif
                </p>
            @endif
            @error('components') <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror

            @if ($canEdit)
                <div class="flex gap-2">
                    <x-ui.button type="submit">Simpan semua</x-ui.button>
                    <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="cancel" wire:click="cancel">Batalkan perubahan</x-ui.button>
                </div>
            @endif
        </form>
    @endif
</div>
