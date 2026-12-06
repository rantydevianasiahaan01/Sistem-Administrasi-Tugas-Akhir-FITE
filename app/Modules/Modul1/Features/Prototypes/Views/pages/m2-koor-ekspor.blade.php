{{-- PROTOTIPE Modul 2 · Ekspor Rekap & Nilai (Figma K17), m2.exports.index untuk Koordinator. --}}
@php($kode = \App\Shared\Navigation\CurrentRole::periodeKoordinator(auth()->user())['label'] ?? 'S1IF')
<x-layouts::app title="Ekspor Rekap & Nilai">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Ekspor Rekap & Nilai" description="Ekspor rekap TA, jadwal, dan nilai akhir prodi ke Excel untuk BAA dan Dekan. Data prodi lain tidak dapat diekspor dari akun ini." />

    <x-ui.card class="p-6">
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <x-ui.field label="Program studi" :options="[strtok($kode, ' ')]" disabled />
                <p class="mt-1.5 text-xs text-fite-text-secondary">Dikunci sesuai akun Koordinator prodi.</p>
            </div>
            <x-ui.field label="Periode" :options="['2026/2027', '2025/2026']" />
        </div>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([['Rekap TA', 'Kelompok, judul, pembimbing, tahap, status'], ['Jadwal asesmen', 'Penguji, jadwal, ruang, tautan Zoom'], ['Nilai akhir', 'TA-I, TA-II, nilai huruf']] as [$judul, $isi])
                <button type="button" class="flex flex-col items-start gap-3 rounded-xl border border-fite-border bg-white p-4 text-start shadow-fite-card hover:border-fite-primary">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-fite-tint text-fite-primary"><flux:icon.arrow-down-tray variant="mini" class="size-4" /></span>
                    <span><span class="block text-sm font-semibold text-fite-text">{{ $judul }}</span><span class="mt-1 block text-[12px] text-fite-text-secondary">{{ $isi }}</span></span>
                </button>
            @endforeach
        </div>
    </x-ui.card>
</x-layouts::app>
