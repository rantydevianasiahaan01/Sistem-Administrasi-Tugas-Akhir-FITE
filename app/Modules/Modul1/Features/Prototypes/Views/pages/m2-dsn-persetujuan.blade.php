{{-- PROTOTIPE Modul 2 · Persetujuan dosen (HTML v6 #/m2/dsn-persetujuan), m2.submissions.queue untuk Dosen. --}}
@php
    $tahapList = ['sempro' => 'Seminar Proposal', 'ta1' => 'Sidang TA-I', 'semhas' => 'Seminar Hasil', 'ta2' => 'Sidang TA-II'];
    $tahap = array_key_exists((string) request('tahap'), $tahapList) ? (string) request('tahap') : 'sempro';
    $jenisList = ['layak' => 'Layak / Siap Maju', 'revisi' => 'Revisi', 'artefak' => 'Artefak Akhir'];
    $jenis = array_key_exists((string) request('jenis'), $jenisList) ? (string) request('jenis') : 'layak';
    $label = $tahapList[$tahap];
@endphp
<x-layouts::app title="Persetujuan">
    <x-ui.prototype-note />
    <x-ui.page-header class="mb-4! border-b-0! pb-0!" title="Persetujuan" description="Pantau persetujuan per kegiatan asesmen: Layak/Siap Maju, Revisi, dan Artefak Akhir, lengkap dengan riwayatnya." />
    @include('modul1-prototypes::partials.tahap-tabs', ['tahapList' => $tahapList, 'tahap' => $tahap])
    <div class="mt-4 inline-flex flex-wrap gap-1 rounded-lg border border-fite-border bg-white p-1">
        @foreach ($jenisList as $k => $l)
            <a href="{{ request()->fullUrlWithQuery(['jenis' => $k]) }}" wire:navigate @class(['rounded-md px-3 py-1.5 text-sm font-medium', 'bg-fite-tint text-fite-primary' => $jenis === $k, 'text-fite-text-secondary hover:text-fite-text' => $jenis !== $k])>{{ $l }}</a>
        @endforeach
    </div>
    <div class="mt-5 space-y-5">
        <x-ui.panel-table :title="'Menunggu persetujuan · '.$label" description="Pengajuan seminar/sidang dari kelompok bimbingan Anda pada kegiatan ini."
            :headers="['Kelompok', 'Judul & anggota', 'Kegiatan', 'Diajukan', '']" :empty="true" />
        <x-ui.panel-table :title="'Riwayat · '.$label" description="Kelompok yang sudah Anda proses pada kegiatan ini. Klik Tinjau untuk melihat kembali."
            :headers="['Kelompok', 'Judul', 'Kegiatan', 'Waktu', 'Hasil', '']" :empty="true" empty-text="Belum ada riwayat." />
    </div>
</x-layouts::app>
