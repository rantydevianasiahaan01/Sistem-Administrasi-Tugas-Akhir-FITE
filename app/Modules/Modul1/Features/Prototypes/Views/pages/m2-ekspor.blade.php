{{--
    PROTOTIPE Modul 2 · Ekspor Rekap & Jadwal BAAF (Figma "PERUBAHAN · HTML v6" B11), route usulan m2.exports.index.
    Ekspor nilai hanya dari akun Koordinator; BAAF tidak menyimpan atau melihat nilai.
--}}
<x-layouts::app title="Ekspor Rekap & Jadwal">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Ekspor Rekap & Jadwal" description="Ekspor rekap TA dan jadwal asesmen dengan filter prodi dan periode. Ekspor nilai hanya dari akun Koordinator; BAAF tidak menyimpan atau melihat nilai." />

    <x-ui.card class="p-6">
        <div class="grid gap-4 md:grid-cols-2">
            <x-ui.field label="Program studi" :options="['Semua prodi FITE', 'S1IF', 'S1SI', 'S1TE']" />
            <x-ui.field label="Periode" :options="['2026/2027', '2025/2026']" />
        </div>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([['Rekap TA', 'Kelompok, judul, pembimbing, tahap, status'], ['Jadwal asesmen', 'Penguji, jadwal, ruang, tautan Zoom']] as [$judul, $isi])
                <button type="button" class="flex flex-col items-start gap-3 rounded-xl border border-fite-border bg-white p-4 text-start shadow-fite-card hover:border-fite-primary">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-fite-tint text-fite-primary"><flux:icon.arrow-down-tray variant="mini" class="size-4" /></span>
                    <span>
                        <span class="block text-sm font-semibold text-fite-text">{{ $judul }}</span>
                        <span class="mt-1 block text-[12px] text-fite-text-secondary">{{ $isi }}</span>
                    </span>
                </button>
            @endforeach
        </div>
    </x-ui.card>
</x-layouts::app>
