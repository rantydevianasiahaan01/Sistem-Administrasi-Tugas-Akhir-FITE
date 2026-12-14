<div class="space-y-6">
    <x-ui.page-header
        title="Periode Akademik"
        :description="$isBaaf ? 'Periode akademik semua prodi (baca saja). Periode dikelola Koordinator TA prodi.' : 'Satu prodi hanya boleh punya satu periode aktif. Tanggal mulai menjadi acuan minggu ke-1 timeline.'"
    >
        @if ($canManage && ! $showForm)
            <x-ui.button icon="plus" wire:loading.attr="disabled" wire:target="create" wire:click="create">Tambah periode</x-ui.button>
        @endif
    </x-ui.page-header>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif

    @if ($problems)
        <x-ui.alert variant="danger" :heading="$problems[0]">
            @if (count($problems) > 1)
                <ul class="list-disc ps-5">
                    @foreach (array_slice($problems, 1) as $p)
                        <li>{{ $p }}</li>
                    @endforeach
                </ul>
            @endif
        </x-ui.alert>
    @endif

    @if ($showForm)
        <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">{{ $editingId ? 'Ubah periode' : 'Periode baru' }}</h2>

            <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="name" label="Tahun akademik" placeholder="2026/2027" />
                <flux:select wire:model="semester" label="Semester">
                    <flux:select.option value="odd">Ganjil</flux:select.option>
                    <flux:select.option value="even">Genap</flux:select.option>
                </flux:select>
                <flux:input wire:model="start_date" type="date" label="Tanggal mulai" description="Acuan minggu ke-1 timeline." />
                <flux:input wire:model="end_date" type="date" label="Tanggal selesai" />

                <div class="flex gap-2 sm:col-span-2">
                    <x-ui.button type="submit">Simpan</x-ui.button>
                    <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="cancel" wire:click="cancel">Batal</x-ui.button>
                </div>
            </form>
        </section>
    @endif

    @if ($isBaaf)
        <div class="max-w-xs">
            <flux:select wire:model.live="filterProgram" label="Prodi" placeholder="Semua prodi">
                <flux:select.option value="">Semua prodi</flux:select.option>
                @foreach ($programs as $program)
                    <flux:select.option :value="$program->id">{{ $program->code }} · {{ $program->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    @endif

    <x-ui.table
        :headers="array_values(array_filter([$isBaaf ? 'Prodi' : null, 'Periode', 'Semester', 'Mulai', 'Selesai', 'Status', $canManage ? '' : null], fn ($h) => $h !== null))"
        :empty="$periods->isEmpty()"
        empty-title="Belum ada periode"
        :empty-description="$canManage ? 'Tambahkan periode akademik pertama prodi Anda.' : 'Koordinator TA belum menambahkan periode.'"
    >
        @foreach ($periods as $period)
            <tr wire:key="period-{{ $period->id }}">
                @if ($isBaaf)
                    <td>{{ $period->studyProgram->code }}</td>
                @endif
                <td class="font-medium">{{ $period->name }}</td>
                <td>{{ $period->semester === 'odd' ? 'Ganjil' : 'Genap' }}</td>
                <td>{{ \App\Shared\Support\TanggalWib::tanggal($period->start_date) }}</td>
                <td>{{ \App\Shared\Support\TanggalWib::tanggal($period->end_date) }}</td>
                <td>
                    <x-ui.badge-status :status="match ($period->status->value) { 'active' => 'aktif', 'inactive' => 'nonaktif', default => 'draf' }" />
                </td>
                @if ($canManage)
                    <td class="text-end">
                        <div class="flex flex-wrap justify-end gap-1">
                            <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="edit" wire:click="edit({{ $period->id }})">Ubah</x-ui.button>
                            @if ($period->status->value === 'active')
                                <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="deactivate" wire:click="deactivate({{ $period->id }})"
                                    wire:confirm="Nonaktifkan periode {{ $period->name }}?">Nonaktifkan</x-ui.button>
                            @else
                                <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="activate" wire:click="activate({{ $period->id }})">Aktifkan</x-ui.button>
                                <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="delete" wire:click="delete({{ $period->id }})"
                                    wire:confirm="Hapus periode {{ $period->name }}? Periode yang sudah dipakai tidak dapat dihapus.">Hapus</x-ui.button>
                            @endif
                        </div>
                    </td>
                @endif
            </tr>
        @endforeach
    </x-ui.table>
</div>
