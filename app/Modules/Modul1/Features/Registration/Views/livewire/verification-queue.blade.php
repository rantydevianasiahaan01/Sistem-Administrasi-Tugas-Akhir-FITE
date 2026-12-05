<div class="space-y-6">
    <x-ui.page-header title="Verifikasi Kelayakan" description="Antrean pendaftaran TA. Yang lebih dulu mengajukan tampil di atas." />

    <div class="flex flex-wrap gap-3">
        <div class="w-56">
            <flux:select wire:model.live="status" aria-label="Status">
                @foreach ($labels as $key => $label)
                    <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="max-w-xs flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama atau NIM" aria-label="Cari mahasiswa" />
        </div>
    </div>

    <x-ui.table
        :headers="['Mahasiswa', 'NIM', 'Kelas', 'Diajukan', 'Syarat', '']"
        :empty="$page->isEmpty()"
        empty-title="Tidak ada pendaftaran"
        empty-description="Belum ada pendaftaran dengan status ini."
    >
        @foreach ($page as $r)
            <tr wire:key="reg-{{ $r->id }}">
                <td class="font-medium">{{ $r->student?->name }}</td>
                <td>{{ $r->student?->username }}</td>
                <td>{{ $r->student?->class ?? '—' }}</td>
                <td>{{ \App\Shared\Support\TanggalWib::tanggalWaktu($r->submitted_at) }}</td>
                <td>{{ $r->items_count }} syarat{{ $r->flagged_items_count ? ' · '.$r->flagged_items_count.' ditandai' : '' }}</td>
                <td class="text-end">
                    <x-ui.button size="sm" variant="secondary" href="{{ route('m1.registrations.show', $r->id) }}">Tinjau</x-ui.button>
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    {{ $page->links() }}
</div>
