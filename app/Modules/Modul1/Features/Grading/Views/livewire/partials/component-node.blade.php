{{-- Satu komponen beserta anak-anaknya (rekursif). Variabel: $node, $path ("0.children.1"), $depth. --}}
@php
    $Form = \App\Modules\Modul1\Features\Grading\Livewire\AssessmentComponents::class;
    $base = "components.$path";
    $childTotal = $Form::levelTotal($node['children']);
@endphp

<section wire:key="node-{{ $node['key'] }}" @class([
    'rounded-xl border border-fite-border p-4 space-y-4',
    'bg-white' => $depth === 1,
    'bg-fite-bg' => $depth > 1,
])>
    <div class="grid gap-3 sm:grid-cols-12">
        <div class="sm:col-span-5">
            <flux:input wire:model="{{ $base }}.name" label="{{ $depth === 1 ? 'Komponen' : 'Subkomponen' }}" maxlength="150" :disabled="! $canEdit" />
        </div>
        <div class="sm:col-span-2">
            <flux:input wire:model.blur="{{ $base }}.weight" type="number" step="0.01" min="0" max="100" label="Bobot (%)" :disabled="! $canEdit" />
        </div>
        <div class="sm:col-span-3">
            <flux:select wire:model="{{ $base }}.responsible_role" label="Penanggung jawab" :disabled="! $canEdit">
                @foreach ($roles as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        @if ($canEdit)
            <div class="flex items-end justify-end gap-1 sm:col-span-2">
                <x-ui.button size="sm" variant="danger" wire:loading.attr="disabled" wire:target="removeComponent" wire:click="removeComponent('{{ $path }}')" wire:confirm="Hapus komponen {{ $node['name'] ?: 'ini' }} beserta subkomponennya?">Hapus</x-ui.button>
            </div>
        @endif
    </div>

    <div>
        <p class="text-sm font-medium text-fite-text">Porsi penilai (%)</p>
        <p class="text-xs text-fite-text-secondary">Kosongkan semua untuk komponen yang dinilai dari subkomponennya; komponen tanpa subkomponen otomatis 100% untuk penanggung jawab.</p>
        <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($roles as $value => $label)
                <flux:input wire:model="{{ $base }}.shares.{{ $value }}" type="number" step="0.01" min="0" max="100" label="{{ $label }}" :disabled="! $canEdit" />
            @endforeach
        </div>
        @error("$base.shares") <p class="mt-1 text-sm text-fite-danger">{{ $message }}</p> @enderror
    </div>

    <div>
        <div class="flex items-center justify-between">
            <p class="text-sm font-medium text-fite-text">Rubrik</p>
            @if ($canEdit)
                <x-ui.button size="sm" variant="ghost" icon="plus" wire:loading.attr="disabled" wire:target="addRubric" wire:click="addRubric('{{ $path }}')">Butir rubrik</x-ui.button>
            @endif
        </div>
        @forelse ($node['rubric'] as $r => $item)
            <div class="mt-2 grid gap-2 sm:grid-cols-12" wire:key="node-{{ $node['key'] }}-rubric-{{ $r }}">
                <div class="sm:col-span-4"><flux:input wire:model="{{ $base }}.rubric.{{ $r }}.label" placeholder="Label" :disabled="! $canEdit" /></div>
                <div class="sm:col-span-5"><flux:input wire:model="{{ $base }}.rubric.{{ $r }}.description" placeholder="Deskripsi (opsional)" :disabled="! $canEdit" /></div>
                <div class="sm:col-span-2"><flux:input wire:model="{{ $base }}.rubric.{{ $r }}.max_score" type="number" step="0.01" min="0" max="100" placeholder="Skor maks." :disabled="! $canEdit" /></div>
                @if ($canEdit)
                    <div class="flex items-center sm:col-span-1">
                        <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="removeRubric" wire:click="removeRubric('{{ $path }}', {{ $r }})">Hapus</x-ui.button>
                    </div>
                @endif
            </div>
            @foreach (['label', 'description', 'max_score'] as $field)
                @error("$base.rubric.$r.$field") <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
            @endforeach
        @empty
            <p class="mt-1 text-xs text-fite-text-secondary">Belum ada butir rubrik.</p>
        @endforelse
        @error("$base.rubric") <p class="mt-1 text-sm text-fite-danger">{{ $message }}</p> @enderror
    </div>

    @if (count($node['children']) > 0)
        <div class="space-y-3 border-l-2 border-fite-border pl-4">
            @foreach ($node['children'] as $c => $child)
                @include('modul1-grading::livewire.partials.component-node', ['node' => $child, 'path' => "$path.children.$c", 'depth' => $depth + 1])
            @endforeach
            <p @class(['text-sm font-medium', 'text-fite-text' => abs($childTotal - 100) < 0.001, 'text-fite-danger' => abs($childTotal - 100) >= 0.001])>
                Total bobot subkomponen {{ $node['name'] }}: {{ $Form::fmt($childTotal) }}%
                @if (abs($childTotal - 100) >= 0.001)
                    (selisih {{ $Form::fmt(round(100 - $childTotal, 2)) }}%)
                @endif
            </p>
        </div>
    @endif
    @error("$base.children") <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror

    @if ($canEdit && $depth < $maxDepth)
        <x-ui.button size="sm" variant="secondary" icon="plus" wire:loading.attr="disabled" wire:target="addComponent" wire:click="addComponent('{{ $path }}')">Tambah subkomponen</x-ui.button>
    @endif
</section>
