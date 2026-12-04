{{-- PROTOTIPE Modul 2 · Anak Bimbingan asesmen (HTML v6 #/m2/dsn-bimbingan), usulan m2.supervision.index. --}}
@php
    $rows = [['TAIF-1', 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE', 'Nadia Siregar, Yosua Hutapea, Grace Simanjuntak', 'Pembimbing 1 (Utama)', 'Seminar Proposal · Siap diajukan', true], ['TAIF-2', 'Analisis Sentimen Ulasan Wisata Danau Toba Menggunakan IndoBERT', 'Joel Sihombing, Rina Pasaribu, Samuel Lubis', 'Pembimbing 2 (Pendamping)', 'Seminar Proposal · Menunggu Pembimbing', false], ['TAIF-7', 'Klasifikasi Berita Hoaks Berbahasa Batak Toba', 'Andreas Simbolon, Maria Hutabarat', 'Pembimbing 1 (Utama)', 'Seminar Proposal · Terjadwal', false]];
@endphp
<x-layouts::app title="Anak Bimbingan">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Anak Bimbingan" description="Kelompok tempat Anda menjadi Pembimbing 1/2." />
    <x-ui.panel-table title="Kelompok bimbingan" :headers="['Kelompok', 'Judul & anggota', 'Peran Anda', 'Tahap', '']">
        @foreach ($rows as [$k, $j, $a, $p, $t, $buka])
            <tr>
                <td class="font-semibold">{{ $k }}</td>
                <td class="min-w-[240px]"><p>{{ $j }}</p><p class="mt-1 text-xs text-fite-text-secondary">{{ $a }}</p></td>
                <td><x-ui.badge-status tone="info">{{ $p }}</x-ui.badge-status></td>
                <td class="text-sm">{{ $t }}</td>
                <td class="text-end">@if ($buka)<x-ui.button size="sm" variant="secondary">Buka ruang</x-ui.button>@else<span class="text-xs text-fite-text-secondary">Data contoh</span>@endif</td>
            </tr>
        @endforeach
    </x-ui.panel-table>
</x-layouts::app>
