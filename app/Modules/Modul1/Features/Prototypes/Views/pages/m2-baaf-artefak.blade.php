{{--
    PROTOTIPE Modul 2 · Verifikasi Artefak Akhir (Figma "PERUBAHAN · HTML v6" B06, B19–B21), m2.graduation.index untuk BAAF.
--}}
@php
    $tahapList = ['sempro' => 'Seminar Proposal', 'ta1' => 'Sidang TA-I', 'semhas' => 'Seminar Hasil', 'ta2' => 'Sidang TA-II'];
    $tahap = array_key_exists((string) request('tahap'), $tahapList) ? (string) request('tahap') : 'ta2';
    $label = $tahapList[$tahap];
@endphp
<x-layouts::app title="Verifikasi Artefak Akhir">
    <x-ui.prototype-note />
    <x-ui.page-header class="mb-4! border-b-0! pb-0!" title="Verifikasi Artefak Akhir" description="Verifikasi artefak akhir kelompok setelah disetujui pembimbing, dipantau per kegiatan asesmen." />
    @include('modul1-prototypes::partials.tahap-tabs', ['tahapList' => $tahapList, 'tahap' => $tahap])

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        @foreach (['Menunggu verifikasi artefak · '.$label, 'Riwayat verifikasi artefak · '.$label] as $judul)
            <x-ui.card class="px-5 py-5">
                <p class="text-[12.5px] text-fite-text-secondary">{{ $judul }}</p>
                <p class="mt-2 text-2xl font-semibold text-fite-text">0</p>
            </x-ui.card>
        @endforeach
    </div>

    @if ($tahap !== 'ta2')
        <x-ui.alert class="mt-5" variant="info">
            Artefak akhir (laporan final, slide, artikel, kode/produk) diajukan kelompok setelah Sidang TA-II selesai dan disetujui pembimbing.
            Pada {{ $label }} belum ada artefak yang perlu diverifikasi; pantau di tab Sidang TA-II.
        </x-ui.alert>
    @endif

    <div class="mt-5 space-y-5">
        <x-ui.panel-table :title="'Menunggu verifikasi artefak · '.$label" description="Kelompok yang artefaknya sudah disetujui pembimbing dan menunggu verifikasi BAAF."
            :headers="['Kelompok', 'Judul & anggota', 'Kegiatan', 'Disetujui pembimbing', '']" :empty="true" />
        <x-ui.panel-table :title="'Riwayat verifikasi artefak · '.$label" description="Kelompok yang artefaknya sudah Anda verifikasi. Klik Tinjau untuk melihat kembali."
            :headers="['Kelompok', 'Judul', 'Kegiatan', 'Waktu', 'Hasil', '']" :empty="true" empty-text="Belum ada riwayat." />
    </div>
</x-layouts::app>
