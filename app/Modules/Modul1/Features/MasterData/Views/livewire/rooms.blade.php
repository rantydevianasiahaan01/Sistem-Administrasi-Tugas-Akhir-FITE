<div class="space-y-6">
    <x-ui.page-header title="Ruangan" description="Ruangan untuk penjadwalan seminar dan sidang. Ruangan nonaktif tidak bisa dipilih di jadwal.">
        @unless ($showForm)
            <x-ui.button icon="plus" wire:click="create">Tambah ruangan</x-ui.button>
        @endunless
    </x-ui.page-header>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($showForm)
        <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">{{ $editingId ? 'Ubah ruangan' : 'Ruangan baru' }}</h2>

            <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-3">
                <flux:input wire:model="name" label="Nama ruangan" placeholder="GD 511" />
                <flux:input wire:model="location" label="Lokasi" placeholder="Gedung 5 Lantai 1" />
                <flux:input wire:model="capacity" type="number" min="1" label="Kapasitas" />

                <div class="flex gap-2 sm:col-span-3">
                    <x-ui.button type="submit">Simpan</x-ui.button>
                    <x-ui.button variant="secondary" wire:click="cancel">Batal</x-ui.button>
                </div>
            </form>
        </section>
    @endif

    <div class="max-w-xs">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama atau lokasi" aria-label="Cari ruangan" />
    </div>

    <x-ui.table
        :headers="['Ruangan', 'Lokasi', 'Kapasitas', 'Status', '']"
        :empty="$rooms->isEmpty()"
        empty-title="Belum ada ruangan"
        empty-description="Tambahkan ruangan yang dipakai untuk seminar dan sidang."
    >
        @foreach ($rooms as $room)
            <tr wire:key="room-{{ $room->id }}">
                <td class="font-medium">{{ $room->name }}</td>
                <td>{{ $room->location }}</td>
                <td>{{ $room->capacity }} orang</td>
                <td><x-ui.badge-status :status="$room->is_active ? 'aktif' : 'nonaktif'" /></td>
                <td class="text-end">
                    <div class="flex flex-wrap justify-end gap-1">
                        <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $room->id }})">Ubah</x-ui.button>
                        <x-ui.button size="sm" variant="ghost" wire:click="toggle({{ $room->id }})">
                            {{ $room->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </x-ui.button>
                        <x-ui.button size="sm" variant="ghost-danger" wire:click="delete({{ $room->id }})"
                            wire:confirm="Hapus ruangan {{ $room->name }}?">Hapus</x-ui.button>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</div>
