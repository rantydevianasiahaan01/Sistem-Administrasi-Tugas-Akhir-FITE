{{-- PROTOTIPE · Figma D03 · Dosen · Kelompok Bimbingan. Data contoh. --}}
@php
    $kelompok = [
        ['TAIF-1', 'Nadia Siregar, Yosua Hutapea, Grace Simanjuntak', 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE'],
        ['TAIF-7', 'Andreas Simbolon, Maria Hutabarat', 'Klasifikasi Berita Hoaks Berbahasa Batak Toba'],
    ];
@endphp
<x-layouts::app title="Kelompok Bimbingan">
    <x-ui.prototype-note />
    <x-ui.page-header title="Kelompok Bimbingan" description="2 kelompok bimbingan" />

    <div class="space-y-6">
        <x-ui.card class="p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-[17px] font-semibold text-fite-text">Permintaan bimbingan masuk</h2>
                    <p class="mt-1 text-xs text-fite-text-secondary">Jadwal bimbingan dari kelompok yang menunggu konfirmasi Anda sebagai Pembimbing 1.</p>
                </div>
                <span class="text-xs font-medium text-fite-primary">Buka Bimbingan &amp; MoM →</span>
            </div>
            <p class="mt-4 rounded-lg border border-dashed border-fite-input px-4 py-5 text-center text-sm text-fite-text-secondary">Tidak ada permintaan bimbingan yang menunggu konfirmasi.</p>
        </x-ui.card>

        <section class="space-y-3">
            <h2 class="text-[17px] font-semibold text-fite-text">Sebagai pembimbing <span class="text-xs font-normal text-fite-text-secondary">(2)</span></h2>
            <x-ui.table :headers="['No', 'Kelompok', 'Anggota', 'Judul', 'Peran', 'Status']">
                @foreach ($kelompok as [$kode, $anggota, $judul])
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="font-medium text-fite-primary">{{ $kode }}</td>
                        <td>{{ $anggota }}</td>
                        <td class="max-w-[320px]">{{ $judul }}</td>
                        <td><x-ui.badge-status status="p1" tone="info">Pembimbing 1</x-ui.badge-status></td>
                        <td>Bimbingan aktif</td>
                    </tr>
                @endforeach
            </x-ui.table>
        </section>

        <x-ui.card class="flex flex-wrap items-center justify-between gap-3 p-4">
            <div>
                <p class="text-sm font-semibold text-fite-text">Sebagai penguji</p>
                <p class="text-xs text-fite-text-secondary">1 kegiatan asesmen. Penguji ditetapkan Koordinator TA di Kelompok › Penguji (Modul 1).</p>
            </div>
            <x-ui.button variant="secondary" :href="\Illuminate\Support\Facades\Route::has('m1.anak-penguji.index') ? route('m1.anak-penguji.index') : null">Buka Anak Penguji</x-ui.button>
        </x-ui.card>
    </div>
</x-layouts::app>
