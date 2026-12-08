{{-- PROTOTIPE Modul 2 · Ekspor Rekap & Nilai (Figma K17), m2.exports.index untuk Koordinator.
     Kartu "Nilai akhir" sudah asli (Kelompok 5, F10.5: m2.final-grades.export); Rekap TA dan Jadwal asesmen menunggu F12.4. --}}
@php
    $kode = \App\Shared\Navigation\CurrentRole::periodeKoordinator(auth()->user())['label'] ?? 'S1IF';
    $periode = auth()->user()->study_program_id ? app(\App\Contracts\Modul1\MasterData\PeriodReader::class)->forStudyProgram((int) auth()->user()->study_program_id) : [];
    $periodeOpsi = collect($periode)->mapWithKeys(fn ($p) => [$p->id => $p->name.' '.($p->semester === 'odd' ? 'Ganjil' : 'Genap')])->all();
    $periodeAktif = collect($periode)->firstWhere('isActive', true)?->id ?? array_key_first($periodeOpsi);
@endphp
<x-layouts::app title="Ekspor Rekap & Nilai">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Ekspor Rekap & Nilai" description="Ekspor rekap TA, jadwal, dan nilai akhir prodi ke Excel untuk BAA dan Dekan. Data prodi lain tidak dapat diekspor dari akun ini." />

    <x-ui.alert class="mb-4" />

    <x-ui.card class="p-6">
        {{-- Form GET biasa (tanpa JavaScript): kartu "Nilai akhir" mengirim periode terpilih ke ekspor F10.5. --}}
        <form method="get" action="{{ route('m2.final-grades.export') }}">
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <x-ui.field label="Program studi" :options="[strtok($kode, ' ')]" disabled />
                <p class="mt-1.5 text-xs text-fite-text-secondary">Dikunci sesuai akun Koordinator prodi.</p>
            </div>
            <div>
                <label for="periode-ekspor" class="block text-sm font-medium text-fite-text">Periode</label>
                <select id="periode-ekspor" name="periode" class="mt-1.5 block h-11 w-full rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text focus:outline-2 focus:outline-offset-1 focus:outline-fite-primary">
                    @foreach ($periodeOpsi as $id => $nama)
                        <option value="{{ $id }}" @selected($id === $periodeAktif)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([['Rekap TA', 'Kelompok, judul, pembimbing, tahap, status'], ['Jadwal asesmen', 'Penguji, jadwal, ruang, tautan Zoom']] as [$judul, $isi])
                <button type="button" class="flex flex-col items-start gap-3 rounded-xl border border-fite-border bg-white p-4 text-start shadow-fite-card hover:border-fite-primary">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-fite-tint text-fite-primary"><flux:icon.arrow-down-tray variant="mini" class="size-4" /></span>
                    <span><span class="block text-sm font-semibold text-fite-text">{{ $judul }}</span><span class="mt-1 block text-[12px] text-fite-text-secondary">{{ $isi }}</span></span>
                </button>
            @endforeach
            <button type="submit"
                class="flex flex-col items-start gap-3 rounded-xl border border-fite-border bg-white p-4 text-start shadow-fite-card hover:border-fite-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                <span class="flex size-8 items-center justify-center rounded-lg bg-fite-tint text-fite-primary"><flux:icon.arrow-down-tray variant="mini" class="size-4" /></span>
                <span><span class="block text-sm font-semibold text-fite-text">Nilai akhir</span><span class="mt-1 block text-[12px] text-fite-text-secondary">TA-I, TA-II, grade</span></span>
            </button>
        </div>
        </form>
    </x-ui.card>
</x-layouts::app>
