{{-- PROTOTIPE Modul 2 · Dashboard Dosen (HTML v6 #/m2/dsn-dash), m2.overview untuk Dosen. Data contoh. --}}
@php
    $bimbingan = [['TAIF-1', 'Pembimbing 1 (Utama)', 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE', 'Seminar Proposal · Siap diajukan'], ['TAIF-2', 'Pembimbing 2 (Pendamping)', 'Analisis Sentimen Ulasan Wisata Danau Toba Menggunakan IndoBERT', 'Seminar Proposal · Menunggu Pembimbing'], ['TAIF-7', 'Pembimbing 1 (Utama)', 'Klasifikasi Berita Hoaks Berbahasa Batak Toba', 'Seminar Proposal · Terjadwal']];
@endphp
<x-layouts::app title="Dashboard Dosen">
    <x-ui.prototype-note />
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-ui.page-header class="flex-1 border-b-0! pb-0!" title="Dashboard Dosen" description="Satu akun dosen. Peran pembimbing atau penguji ditentukan per kelompok, sehingga tidak perlu login ulang atau berganti peran." />
        <p class="pt-1 text-[12.5px] text-fite-text-secondary">Hari ini: <span class="font-semibold text-fite-text">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</span></p>
    </div>
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['Anak bimbingan', '3 kelompok'], ['Anak penguji', '1 kegiatan'], ['Approval menunggu', '0'], ['Berita acara perlu dikonfirmasi', '0']] as [$l, $v])
            <x-ui.card class="px-5 py-5"><p class="text-[12.5px] text-fite-text-secondary">{{ $l }}</p><p class="mt-2 text-2xl font-semibold text-fite-text">{{ $v }}</p></x-ui.card>
        @endforeach
    </div>
    <x-ui.card class="p-6">
        <h2 class="text-[15px] font-semibold text-fite-text">Perlu tindakan</h2>
        <p class="mt-1 text-xs text-fite-text-secondary">Approval dan tugas yang menunggu Anda</p>
        <p class="mt-4 text-sm text-fite-text-secondary">Tidak ada tindakan yang menunggu.</p>
    </x-ui.card>
    @foreach ([['Sebagai pembimbing', $bimbingan], ['Sebagai penguji', [['TAIF-11', 'Penguji 1 · Ketua Penguji', 'Optimasi Rute Angkutan Kota Balige', 'Seminar Proposal · Terjadwal · Senin, 11 Jan 2027 · Sesi 1 (08.00–10.00 WIB) · GD421']]]] as [$judul, $daftar])
        <x-ui.card class="mt-6 p-6">
            <h2 class="text-[15px] font-semibold text-fite-text">{{ $judul }}</h2>
            <ul class="mt-3 divide-y divide-fite-divider">
                @foreach ($daftar as [$kel, $peran, $jdl, $st])
                    <li class="flex items-start gap-3 py-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-fite-tint text-fite-primary"><flux:icon.users variant="outline" class="size-4" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-fite-text">{{ $kel }} <x-ui.badge-status tone="info">{{ $peran }}</x-ui.badge-status></p>
                            <p class="mt-0.5 text-sm text-fite-text">{{ $jdl }}</p>
                            <p class="text-xs text-fite-text-secondary">{{ $st }}</p>
                        </div>
                        @if ($loop->first && $judul === 'Sebagai pembimbing')
                            <x-ui.button size="sm" variant="ghost" class="text-fite-primary!">Buka</x-ui.button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endforeach
</x-layouts::app>
