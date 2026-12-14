{{--
    PROTOTIPE Modul 2 · Dashboard BAAF / Ringkasan Asesmen (Figma "PERUBAHAN · HTML v6" B04).
    Nama route usulan m2.overview (/ringkasan-asesmen); belum ada di rancangan route Kelompok 5.
--}}
@php
    $terbit = [
        ['Selasa, 12 Jan 2027 · Sesi 1 · GD421', 'TAIF-7 · Seminar Proposal'],
        ['Senin, 11 Jan 2027 · Sesi 2 · GD422', 'TAIF-8 · Seminar Proposal'],
        ['Senin, 11 Jan 2027 · Sesi 1 · GD421', 'TAIF-11 · Seminar Proposal'],
    ];
@endphp
<x-layouts::app title="Ringkasan Asesmen">
    <x-ui.prototype-note />
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-ui.page-header class="flex-1 border-b-0! pb-0!" title="Dashboard BAAF"
            description="Ruang & tautan Zoom, verifikasi artefak, dan penerbitan surat seluruh prodi FITE. Berkas pengajuan seminar/sidang tidak diverifikasi BAAF." />
        <p class="pt-1 text-[12.5px] text-fite-text-secondary">Hari ini: <span class="font-semibold text-fite-text">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</span></p>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @foreach ([['Kelompok siap dijadwalkan', 0, 'm2.schedules.index'], ['Artefak menunggu verifikasi', 0, 'm2.graduation.index'], ['Surat siap diterbitkan', 0, 'm2.graduation.letters']] as [$label, $n, $route])
            <a href="{{ Route::has($route) ? route($route) : '#' }}" wire:navigate class="block rounded-xl border border-fite-border bg-white px-5 py-5 shadow-fite-card hover:border-fite-primary">
                <p class="text-[12.5px] text-fite-text-secondary">{{ $label }}</p>
                <p class="mt-2 text-2xl font-semibold text-fite-text">{{ $n }}</p>
            </a>
        @endforeach
    </div>

    <x-ui.panel-table title="Jadwal seminar/sidang terbit" :headers="['Waktu', 'Kegiatan']" empty-text="Belum ada jadwal terbit.">
        @foreach ($terbit as [$waktu, $kegiatan])
            <tr><td>{{ $waktu }}</td><td>{{ $kegiatan }}</td></tr>
        @endforeach
    </x-ui.panel-table>
</x-layouts::app>
