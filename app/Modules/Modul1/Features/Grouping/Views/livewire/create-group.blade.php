<div class="space-y-6">
    <x-ui.page-header title="Bentuk kelompok" description="Pilih mahasiswa berstatus Layak yang belum punya kelompok. Nama kelompok mengikuti format prodi (mis. TAIF-4).">
        <x-ui.button variant="secondary" href="{{ route('m1.groups.index') }}">Kembali ke daftar</x-ui.button>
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

    @if ($periodProblem)
        <x-ui.alert variant="warning">{{ $periodProblem }}</x-ui.alert>
    @else
        <form wire:submit="save" class="space-y-6">
            <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="name" label="Nama kelompok" description="Usulan nama berikutnya sudah terisi." />
                    <div class="sm:col-span-2 text-sm text-fite-text-secondary sm:pt-7">
                        Periode aktif: <span class="font-medium text-fite-text">{{ $period?->name }} {{ $period?->semester === 'odd' ? 'Ganjil' : 'Genap' }}</span>
                    </div>
                </div>
            </section>

            <section class="space-y-4 rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Anggota ({{ count($memberIds) }} dipilih)</h2>
                    <div class="w-64">
                        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama atau NIM" aria-label="Cari mahasiswa" />
                    </div>
                </div>

                @error('memberIds')
                    <p class="text-sm text-[#B02A37]">{{ $message }}</p>
                @enderror

                @if ($students === [])
                    <x-ui.empty-state title="Tidak ada mahasiswa tersedia" description="Semua mahasiswa Layak sudah berkelompok, atau belum ada pendaftaran yang diverifikasi Layak." />
                @else
                    <ul class="divide-y divide-fite-border rounded-lg border border-fite-border">
                        @foreach ($students as $s)
                            <li wire:key="student-{{ $s['student_id'] }}" class="px-4 py-3">
                                <label class="flex cursor-pointer items-center gap-3 text-sm">
                                    <input type="checkbox" wire:model.live="memberIds" value="{{ $s['student_id'] }}" class="size-4 rounded border-fite-border" />
                                    <span class="font-medium text-fite-text">{{ $s['name'] }}</span>
                                    <span class="text-fite-text-secondary">{{ $s['username'] }}{{ $s['class'] ? ' · '.$s['class'] : '' }}</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div class="flex gap-2">
                <x-ui.button type="submit">Bentuk kelompok</x-ui.button>
            </div>
        </form>
    @endif
</div>
