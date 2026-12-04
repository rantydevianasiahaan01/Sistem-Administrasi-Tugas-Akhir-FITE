{{-- Syarat kelayakan (tab Konfigurasi Prodi). --}}
@php($types = ['number' => 'Angka', 'letter' => 'Huruf', 'file_only' => 'Berkas saja'])
<div class="space-y-4">
    @if ($notice) <x-ui.alert variant="success">{{ $notice }}</x-ui.alert> @endif
    <p class="text-sm text-fite-text-secondary">Syarat ini diisi mahasiswa saat Pendaftaran TA periode {{ $period?->name ?? '—' }}. Syarat yang sudah dipakai sebaiknya dinonaktifkan, bukan diubah.</p>
    <x-ui.table :headers="['Syarat', 'Jenis', 'Minimum', 'Alternatif', 'Bukti', 'Dipakai', 'Status', '']" :empty="$items->isEmpty()" empty-title="Belum ada syarat kelayakan">
        @foreach ($items as $r)
            <tr wire:key="req-{{ $r->id }}">
                <td class="font-medium">{{ $r->name }}</td>
                <td>{{ $types[$r->value_type] }}</td>
                <td>{{ $r->min_value ?? '—' }}</td>
                <td class="text-xs">{{ $r->alternatives ? implode(' / ', $r->alternatives) : '—' }}</td>
                <td>{{ $r->requires_proof ? 'Wajib' : '—' }}</td>
                <td>{{ $used[$r->id] ?? 0 }} pendaftar</td>
                <td><x-ui.badge-status :status="$r->is_active ? 'aktif' : 'nonaktif'" /></td>
                <td class="whitespace-nowrap">
                    <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $r->id }})">Ubah</x-ui.button>
                    <x-ui.button size="sm" variant="ghost" wire:click="toggle({{ $r->id }})">{{ $r->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-ui.button>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
    <x-ui.card class="p-5">
        <h2 class="text-[17px] font-semibold text-fite-text">{{ $editingId ? 'Ubah syarat' : 'Tambah syarat' }}</h2>
        <form wire:submit="save" class="mt-4 grid items-end gap-4 md:grid-cols-[1fr_150px_120px_1fr]">
            <flux:input wire:model="name" label="Nama syarat" placeholder="mis. IPK" />
            <flux:select wire:model.live="valueType" label="Jenis isian">@foreach ($types as $v => $l)<flux:select.option value="{{ $v }}">{{ $l }}</flux:select.option>@endforeach</flux:select>
            <flux:input wire:model="minValue" label="Minimum" :disabled="$valueType === 'file_only'" placeholder="mis. 2.00 / B" />
            <flux:input wire:model="alternatives" label="Alternatif (pisahkan koma, opsional)" placeholder="TOEFL ITP ≥ 475, IELTS ≥ 5.5" />
            <label class="flex items-center gap-2 text-sm md:col-span-2"><input type="checkbox" wire:model="requiresProof" class="size-4 accent-fite-primary"> Wajib unggah bukti</label>
            <div class="flex gap-2 md:col-span-2 md:justify-end">
                <x-ui.button type="submit" :disabled="! $period">{{ $editingId ? 'Simpan' : 'Tambah syarat' }}</x-ui.button>
                @if ($editingId) <x-ui.button variant="secondary" wire:click="cancel">Batal</x-ui.button> @endif
            </div>
            @error('name') <p class="text-xs text-fite-danger md:col-span-4">{{ $message }}</p> @enderror
        </form>
    </x-ui.card>
</div>
