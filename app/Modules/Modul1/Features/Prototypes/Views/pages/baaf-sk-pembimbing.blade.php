{{-- PROTOTIPE · Figma B10 · BAAF · Data SK Pembimbing. Data contoh. --}}
@php
    $kel = [
        'TAIF-1' => ['Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE', ['Dr. Rosni Panjaitan, M.T.', 'Dr. Tiur Gultom, M.Sc.'], [['11322001', 'Nadia Siregar'], ['11322015', 'Yosua Hutapea'], ['11322027', 'Grace Simanjuntak']]],
        'TAIF-2' => ['Analisis Sentimen Ulasan Wisata Danau Toba Menggunakan IndoBERT', ['Dr. Tiur Gultom, M.Sc.', 'Dr. Rosni Panjaitan, M.T.'], [['113221000', 'Joel Sihombing'], ['113221001', 'Rina Pasaribu'], ['113221002', 'Samuel Lubis']]],
        'TAIF-7' => ['Klasifikasi Berita Hoaks Berbahasa Batak Toba', ['Dr. Rosni Panjaitan, M.T.'], [['113221015', 'Andreas Simbolon'], ['113221016', 'Maria Hutabarat']]],
        'TAIF-8' => ['Prediksi Hasil Panen Padi Berbasis Data Cuaca', ['Samuel Pardede, S.T., M.Kom.'], [['113221018', 'Kevin Situmorang'], ['113221019', 'Ruth Gultom']]],
        'TAIF-11' => ['Optimasi Rute Angkutan Kota Balige', ['Dr. Arnaldo Sinaga, M.T.'], [['113221027', 'Benny Napitupulu']]],
    ];
@endphp
<x-layouts::app title="Data SK Pembimbing">
    <x-ui.prototype-note />
    <x-ui.page-header title="Data SK Pembimbing" description="Ekspor data, tanda tangani di luar sistem, lalu unggah PDF SK sebagai lampiran pengumuman." />

    <x-ui.field label="Periode" :options="['2026/2027 Ganjil', '2025/2026 Genap']" class="mb-4 max-w-[220px]" />
    <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
        <x-ui.field placeholder="Cari NIM, nama, atau judul" class="w-full max-w-[320px]" />
        <x-ui.button icon="arrow-down-tray">Ekspor Excel</x-ui.button>
    </div>
    <p class="mb-4 text-xs text-fite-text-secondary">3 kelompok belum disetujui sehingga tidak ikut diekspor.</p>

    <x-ui.table :headers="['NIM', 'Mahasiswa', 'Kelompok', 'Judul', 'Pembimbing']">
        @foreach ($kel as $kode => [$judul, $pb, $mhs])
            @foreach ($mhs as [$nim, $nama])
                <tr class="align-top">
                    <td>{{ $nim }}</td>
                    <td class="font-medium">{{ $nama }}</td>
                    <td>{{ $kode }}</td>
                    <td class="max-w-[300px]">{{ $judul }}</td>
                    <td class="text-xs">@foreach ($pb as $p)<p @class(['text-fite-text-secondary' => ! $loop->first])>{{ $p }}</p>@endforeach</td>
                </tr>
            @endforeach
        @endforeach
    </x-ui.table>

    <x-ui.card class="mt-4 p-5">
        <h2 class="text-[17px] font-semibold text-fite-text">Unggah SK Pembimbing (PDF bertanda tangan)</h2>
        <div class="mt-3 flex items-center gap-3">
            <x-ui.button icon="arrow-up-tray">Unggah &amp; publikasikan SK</x-ui.button>
            <span class="text-xs text-fite-text-secondary">PDF · maks. 10 MB</span>
        </div>
    </x-ui.card>
</x-layouts::app>
