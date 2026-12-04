<div class="space-y-6">
    <x-ui.page-header title="Kelompok TA" description="Kelompok yang dibentuk Koordinator dari mahasiswa berstatus Layak. Kelompok bisa diubah atau dihapus selama pembimbing belum dipublikasikan.">
        @if ($canCreate)
            <x-ui.button icon="plus" href="{{ route('m1.groups.create') }}">Bentuk kelompok</x-ui.button>
        @endif
    </x-ui.page-header>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problems)
        <x-ui.alert variant="danger">
            <ul class="list-disc ps-4">
                @foreach ($problems as $p)
                    <li>{{ $p }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <div class="flex flex-wrap gap-3">
        @if ($periods)
            <div class="w-56">
                <flux:select wire:model.live="periodId" aria-label="Periode">
                    <flux:select.option value="">Semua periode</flux:select.option>
                    @foreach ($periods as $p)
                        <flux:select.option value="{{ $p->id }}">{{ $p->name }} {{ $p->semester === 'odd' ? 'Ganjil' : 'Genap' }}{{ $p->isActive ? ' (aktif)' : '' }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
        <div class="max-w-xs flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama, kode, atau judul" aria-label="Cari kelompok" />
        </div>
    </div>

    <x-ui.table
        :headers="['Kelompok', 'Kode resmi', 'Anggota', 'Judul', 'Pembimbing', '']"
        :empty="$groups->isEmpty()"
        empty-title="Belum ada kelompok"
        empty-description="Bentuk kelompok dari mahasiswa yang sudah berstatus Layak."
    >
        @foreach ($groups as $g)
            <tr wire:key="group-{{ $g->id }}">
                <td class="font-medium">{{ $g->name }}</td>
                <td class="text-fite-text-secondary">{{ $g->officialCode }}</td>
                <td>
                    @foreach ($g->members as $m)
                        <div>{{ $m->name }} <span class="text-fite-text-secondary">({{ $m->username }})</span></div>
                    @endforeach
                </td>
                <td>{{ $g->currentTitle ?? '—' }}</td>
                <td>
                    @if ($g->supervisorsPublished)
                        <x-ui.badge-status status="aktif">Dipublikasikan</x-ui.badge-status>
                    @else
                        <x-ui.badge-status status="draf">Belum dipublikasikan</x-ui.badge-status>
                    @endif
                </td>
                <td class="text-end">
                    {{-- Koordinator hanya melihat kelompok prodinya; hak dicek ulang di aksi delete. --}}
                    <div class="flex flex-wrap justify-end gap-1">
                        @if ($canCreate)
                            @if (Route::has('m1.groups.workspace'))
                                <x-ui.button size="sm" variant="ghost" href="{{ route('m1.groups.workspace', $g->id) }}">Ruang</x-ui.button>
                            @endif
                            <x-ui.button size="sm" variant="ghost" href="{{ route('m1.groups.title', $g->id) }}">Judul</x-ui.button>
                        @endif
                        @if ($canCreate && ! $g->supervisorsPublished)
                            @if ($g->currentTitle)
                                <x-ui.button size="sm" wire:click="publish({{ $g->id }})"
                                    wire:confirm="Publikasikan pembimbing kelompok {{ $g->name }}?">Publikasikan pembimbing</x-ui.button>
                            @endif
                            <x-ui.button size="sm" variant="ghost-danger" wire:click="delete({{ $g->id }})"
                                wire:confirm="Hapus kelompok {{ $g->name }}?">Hapus</x-ui.button>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</div>
