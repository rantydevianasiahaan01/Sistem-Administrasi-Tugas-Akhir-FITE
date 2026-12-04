{{-- PROTOTIPE Modul 2 · Ekspor data BAAF (/ekspor). Data contoh. --}}
@php
    $ekspor = [
        ['user-group', 'Data peserta TA', 'NIM, nama, prodi, kelompok, judul, pembimbing.', '.xlsx'],
        ['document-text', 'SK Penguji', 'Kelompok, tahap, penguji 1 dan 2, ketua sidang.', '.xlsx'],
        ['calendar-days', 'Jadwal seminar & sidang', 'Tanggal, jam, ruangan, mode, peserta.', '.xlsx'],
        ['academic-cap', 'Nilai akhir', 'Nilai angka dan huruf yang sudah ditetapkan Koordinator.', '.xlsx'],
        ['check-badge', 'Daftar lulus TA', 'Mahasiswa yang dinyatakan lulus pada periode ini.', '.xlsx'],
        ['clipboard-document-list', 'Berita acara', 'Berita acara sidang bertanda tangan, digabung per tahap.', '.zip'],
    ];
@endphp
<x-layouts::app title="Ekspor">
    <x-ui.prototype-note />
    <x-ui.page-header title="Ekspor Data" description="Unduh data TA untuk sistem akademik, SK, dan arsip fakultas." />

    <div class="mb-6 flex flex-wrap items-end gap-3">
        <x-ui.field label="Periode" :options="['2026/2027 Ganjil', '2025/2026 Genap']" class="w-[200px]" />
        <x-ui.field label="Prodi" :options="['Semua prodi', 'Informatika', 'Sistem Informasi', 'Teknik Elektro']" class="w-[200px]" />
    </div>

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($ekspor as [$icon, $judul, $isi, $format])
            <x-ui.card class="flex flex-col gap-3 p-5">
                <flux:icon :icon="$icon" variant="outline" class="size-6 text-fite-primary" />
                <h2 class="text-[15px] font-semibold text-fite-text">{{ $judul }}</h2>
                <p class="flex-1 text-sm text-fite-text-secondary">{{ $isi }}</p>
                <x-ui.button size="sm" variant="outline" icon="arrow-down-tray" class="self-start">Unduh {{ $format }}</x-ui.button>
            </x-ui.card>
        @endforeach
    </div>
</x-layouts::app>
