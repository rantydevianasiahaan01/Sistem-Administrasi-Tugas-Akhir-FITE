<div class="space-y-6">
    <x-ui.page-header title="Skala Nilai" description="Rentang huruf harus menutup 0–100 tanpa celah dan tanpa tumpang tindih (batas bawah inklusif, 2 desimal). Perubahan berlaku untuk kelompok yang dibentuk setelahnya.">
        @if ($canEdit)
            <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="useTemplate" wire:click="useTemplate" wire:confirm="Ganti isian formulir dengan skala S1IF?">Pakai skala S1IF</x-ui.button>
        @endif
    </x-ui.page-header>

    <p class="text-sm text-fite-text-secondary">{{ $programName }} · Periode {{ $periodName }}</p>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    <form wire:submit="save" class="space-y-6">
        <section class="space-y-4 rounded-xl border border-fite-border bg-white p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-fite-text">Rentang huruf</h2>
                @if ($canEdit)
                    <x-ui.button size="sm" variant="ghost" icon="plus" wire:loading.attr="disabled" wire:target="addBand" wire:click="addBand">Tambah huruf</x-ui.button>
                @endif
            </div>

            @forelse ($bands as $i => $band)
                <div class="grid gap-3 sm:grid-cols-12" wire:key="band-{{ $i }}">
                    <div class="sm:col-span-2"><flux:input wire:model.blur="bands.{{ $i }}.letter" label="Huruf" maxlength="2" :disabled="! $canEdit" /></div>
                    <div class="sm:col-span-2"><flux:input wire:model="bands.{{ $i }}.grade_point" type="number" step="0.01" min="0" max="4" label="Bobot" :disabled="! $canEdit" /></div>
                    <div class="sm:col-span-3"><flux:input wire:model="bands.{{ $i }}.min_score" type="number" step="0.01" min="0" max="100" label="Nilai terendah" :disabled="! $canEdit" /></div>
                    <div class="sm:col-span-3"><flux:input wire:model="bands.{{ $i }}.max_score" type="number" step="0.01" min="0" max="100" label="Nilai tertinggi" :disabled="! $canEdit" /></div>
                    @if ($canEdit)
                        <div class="flex items-end sm:col-span-2">
                            <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="removeBand" wire:click="removeBand({{ $i }})">Hapus</x-ui.button>
                        </div>
                    @endif
                </div>
            @empty
                <x-ui.empty-state title="Belum ada skala nilai" description="Tambahkan huruf satu per satu atau pakai skala S1IF sebagai titik awal." />
            @endforelse

            @foreach ($errors->get('bands') as $message)
                <p class="text-sm text-fite-danger">{{ $message }}</p>
            @endforeach

            <div class="grid gap-3 sm:grid-cols-2">
                <flux:select wire:model="minPass" label="Huruf minimum lulus" :disabled="! $canEdit">
                    <flux:select.option value="">Pilih huruf</flux:select.option>
                    @foreach ($letters as $letter)
                        <flux:select.option value="{{ $letter }}">{{ $letter }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="extraWindowMax" label="Huruf maksimal jendela Tambahan" :disabled="! $canEdit">
                    <flux:select.option value="">Tidak dibatasi</flux:select.option>
                    @foreach ($letters as $letter)
                        <flux:select.option value="{{ $letter }}">{{ $letter }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </section>

        <section class="space-y-4 rounded-xl border border-fite-border bg-white p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-fite-text">Klasifikasi hasil</h2>
                    <p class="text-sm text-fite-text-secondary">Kategori keputusan sidang, urut dari hasil terbaik.</p>
                </div>
                @if ($canEdit)
                    <x-ui.button size="sm" variant="ghost" icon="plus" wire:loading.attr="disabled" wire:target="addClassification" wire:click="addClassification">Tambah klasifikasi</x-ui.button>
                @endif
            </div>

            @forelse ($classifications as $i => $c)
                <div class="grid gap-3 sm:grid-cols-12" wire:key="classification-{{ $c['key'] }}">
                    <div class="flex items-end text-sm font-medium text-fite-text-secondary sm:col-span-1">{{ $i + 1 }}.</div>
                    <div class="sm:col-span-4"><flux:input wire:model="classifications.{{ $i }}.name" label="Nama" maxlength="100" :disabled="! $canEdit" /></div>
                    <div class="sm:col-span-4"><flux:input wire:model="classifications.{{ $i }}.description" label="Deskripsi (opsional)" :disabled="! $canEdit" /></div>
                    @if ($canEdit)
                        <div class="flex items-end gap-1 sm:col-span-3">
                            <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="moveClassification" wire:click="moveClassification({{ $i }}, -1)" :disabled="$i === 0">Naik</x-ui.button>
                            <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="moveClassification" wire:click="moveClassification({{ $i }}, 1)" :disabled="$i === count($classifications) - 1">Turun</x-ui.button>
                            <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="removeClassification" wire:click="removeClassification({{ $i }})">Hapus</x-ui.button>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-fite-text-secondary">Belum ada klasifikasi hasil.</p>
            @endforelse
            @error('classifications') <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
        </section>

        @if ($canEdit)
            <div class="flex gap-2">
                <x-ui.button type="submit">Simpan semua</x-ui.button>
                <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="cancel" wire:click="cancel">Batalkan perubahan</x-ui.button>
            </div>
        @endif
    </form>
</div>
