<div @class(['space-y-6' => ! $tertanam, 'space-y-4' => $tertanam])>
    @if ($tertanam)
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-fite-heading">Syarat kelayakan · {{ $periodName }}</h2>
                <p class="mt-0.5 text-[13px] text-fite-text-secondary">Diperiksa saat mahasiswa mendaftar TA.</p>
            </div>
            @unless ($showForm)
                <x-ui.button size="sm" icon="plus" wire:loading.attr="disabled" wire:target="create" wire:click="create">Tambah syarat</x-ui.button>
            @endunless
        </div>
    @else
        <x-ui.page-header title="Syarat Kelayakan" description="Syarat yang diperiksa saat mahasiswa mendaftar TA. Alternatif setara (mis. TOEFL atau IELTS) boleh punya minimum sendiri.">
            @unless ($showForm)
                <x-ui.button icon="plus" wire:loading.attr="disabled" wire:target="create" wire:click="create">Tambah syarat</x-ui.button>
            @endunless
        </x-ui.page-header>

        <p class="text-sm text-fite-text-secondary">Periode {{ $periodName }}</p>
    @endif

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($showForm)
        <section class="rounded-xl border border-fite-border bg-white p-6">
            <h2 class="text-lg font-semibold text-fite-text">{{ $editingId ? 'Ubah syarat' : 'Syarat baru' }}</h2>
            <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-3">
                    <flux:input wire:model="name" label="Nama syarat" placeholder="SKS lulus" maxlength="150" />
                </div>
                <flux:select wire:model.live="valueType" label="Tipe nilai">
                    <flux:select.option value="number">Angka</flux:select.option>
                    <flux:select.option value="letter">Nilai huruf</flux:select.option>
                    <flux:select.option value="file_only">Berkas saja</flux:select.option>
                </flux:select>
                @if ($valueType !== 'file_only')
                    <flux:input wire:model="minValue" :label="$valueType === 'letter' ? 'Nilai huruf minimum ('.implode(', ', $letters).')' : 'Nilai minimum'" />
                    <div class="flex items-end">
                        <flux:checkbox wire:model="requiresProof" label="Wajib unggah bukti" />
                    </div>

                    <div class="space-y-2 sm:col-span-3">
                        <p class="text-sm font-medium text-fite-text">Alternatif setara (opsional)</p>
                        @foreach ($alternatives as $i => $alt)
                            <div class="flex gap-2" wire:key="alt-{{ $i }}">
                                <flux:input wire:model="alternatives.{{ $i }}.name" placeholder="TOEFL ITP" aria-label="Nama alternatif" />
                                <flux:input wire:model="alternatives.{{ $i }}.min_value" placeholder="Minimum" aria-label="Minimum alternatif" />
                                <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="removeAlternative" wire:click="removeAlternative({{ $i }})">Hapus</x-ui.button>
                            </div>
                        @endforeach
                        <x-ui.button size="sm" variant="secondary" icon="plus" wire:loading.attr="disabled" wire:target="addAlternative" wire:click="addAlternative">Tambah alternatif</x-ui.button>
                        @error('alternatives') <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
                    </div>
                @else
                    <p class="text-sm text-fite-text-secondary sm:col-span-2">Syarat berkas saja selalu wajib bukti.</p>
                @endif

                <div class="flex gap-2 sm:col-span-3">
                    <x-ui.button type="submit">Simpan</x-ui.button>
                    <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="cancel" wire:click="cancel">Batal</x-ui.button>
                </div>
            </form>
        </section>
    @endif

    <x-ui.table :headers="['Syarat', 'Tipe', 'Minimum', 'Alternatif', 'Bukti', 'Status', '']" :empty="$items->isEmpty()"
        empty-title="Belum ada syarat" empty-description="Tambahkan syarat kelayakan untuk periode ini.">
        @foreach ($items as $q)
            <tr wire:key="req-{{ $q->id }}">
                <td class="font-medium">{{ $q->name }}</td>
                <td>{{ ['number' => 'Angka', 'letter' => 'Nilai huruf', 'file_only' => 'Berkas saja'][$q->value_type] }}</td>
                <td>{{ $q->min_value ?? '—' }}</td>
                <td>{{ collect($q->alternatives ?? [])->map(fn ($a) => $a['name'].($a['min_value'] ? ' ≥ '.$a['min_value'] : ''))->implode(', ') ?: '—' }}</td>
                <td>{{ $q->requires_proof ? 'Wajib' : 'Opsional' }}</td>
                <td><x-ui.badge-status :status="$q->is_active ? 'aktif' : 'nonaktif'" /></td>
                <td class="text-end">
                    <div class="flex flex-wrap justify-end gap-1">
                        <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="edit" wire:click="edit({{ $q->id }})">Ubah</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="toggle" wire:click="toggle({{ $q->id }})">{{ $q->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-ui.button>
                        <x-ui.button size="sm" variant="danger" wire:loading.attr="disabled" wire:target="delete" wire:click="delete({{ $q->id }})" wire:confirm="Hapus syarat {{ $q->name }}?">Hapus</x-ui.button>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</div>
