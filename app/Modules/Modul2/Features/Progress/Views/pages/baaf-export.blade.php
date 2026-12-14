{{-- F12.4: Ekspor Rekap & Jadwal BAAF (Figma B11). Form GET biasa; tiap kartu mengunduh Excel tanpa nilai. --}}
@php
    $select = 'mt-1.5 block h-11 w-full rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text focus:outline-2 focus:outline-offset-1 focus:outline-fite-primary';
@endphp
<x-layouts::app title="Ekspor Rekap & Jadwal">
    <x-ui.page-header class="border-b-0! pb-0!" title="Ekspor Rekap & Jadwal" description="Ekspor rekap TA dan jadwal asesmen dengan filter prodi dan periode. Ekspor nilai hanya dari akun Koordinator; BAAF tidak menyimpan atau melihat nilai." />

    <x-ui.alert class="mb-4" />

    <x-ui.card class="p-6">
        <form method="get" action="{{ route('m2.exports.download') }}">
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="prodi-ekspor" class="text-sm font-medium text-fite-text">Program studi</label>
                    <select id="prodi-ekspor" name="prodi" class="{{ $select }}">
                        <option value="">Semua prodi FITE</option>
                        @foreach ($programs as $id => $kode)
                            <option value="{{ $id }}" @selected((string) $id === $selectedProgram)>{{ $kode }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="periode-ekspor" class="text-sm font-medium text-fite-text">Periode</label>
                    <select id="periode-ekspor" name="periode" class="{{ $select }}">
                        @forelse ($periods as $nama)
                            <option value="{{ $nama }}" @selected($nama === $selectedPeriod)>{{ $nama }}</option>
                        @empty
                            <option value="">Belum ada periode</option>
                        @endforelse
                    </select>
                </div>
            </div>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([['rekap', 'Rekap TA', 'Kelompok, judul, pembimbing, tahap, status'], ['jadwal', 'Jadwal asesmen', 'Penguji, jadwal, ruang, tautan Zoom']] as [$jenis, $judul, $isi])
                    <button type="submit" name="jenis" value="{{ $jenis }}" class="flex flex-col items-start gap-3 rounded-xl border border-fite-border bg-white p-4 text-start shadow-fite-card hover:border-fite-primary focus-visible:outline-2 focus-visible:outline-fite-primary">
                        <span class="flex size-8 items-center justify-center rounded-lg bg-fite-tint text-fite-primary"><flux:icon.arrow-down-tray variant="mini" class="size-4" /></span>
                        <span>
                            <span class="block text-sm font-semibold text-fite-text">{{ $judul }}</span>
                            <span class="mt-1 block text-[12px] text-fite-text-secondary">{{ $isi }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        </form>
    </x-ui.card>
</x-layouts::app>
