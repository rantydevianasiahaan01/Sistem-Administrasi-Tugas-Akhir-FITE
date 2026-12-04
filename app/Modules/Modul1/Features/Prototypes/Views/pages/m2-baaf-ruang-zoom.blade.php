{{--
    PROTOTIPE Modul 2 · Ruang & Tautan Zoom (Figma "PERUBAHAN · HTML v6" B05, B16–B18), m2.schedules.index untuk BAAF.
    Koordinator menetapkan hari & sesi; BAAF menetapkan ruang dan/atau tautan Zoom lalu mempublikasikan undangan.
--}}
@php
    $tahapList = ['sempro' => 'Seminar Proposal', 'ta1' => 'Sidang TA-I', 'semhas' => 'Seminar Hasil', 'ta2' => 'Sidang TA-II'];
    $tahap = array_key_exists((string) request('tahap'), $tahapList) ? (string) request('tahap') : 'sempro';
    $terbit = $tahap !== 'sempro' ? [] : [
        ['TAIF-7', 'Klasifikasi Berita Hoaks Berbahasa Batak Toba', 'Selasa, 12 Jan 2027 · Sesi 1 (08.00–10.00 WIB) · GD421'],
        ['TAIF-8', 'Prediksi Hasil Panen Padi Berbasis Data Cuaca', 'Senin, 11 Jan 2027 · Sesi 2 (10.00–12.00 WIB) · GD422'],
        ['TAIF-11', 'Optimasi Rute Angkutan Kota Balige', 'Senin, 11 Jan 2027 · Sesi 1 (08.00–10.00 WIB) · GD421'],
    ];
@endphp
<x-layouts::app title="Ruang & Tautan Zoom">
    <x-ui.prototype-note />
    <x-ui.page-header class="mb-4! border-b-0! pb-0!" title="Ruang & Tautan Zoom" description="BAAF menetapkan ruang dan/atau tautan Zoom (opsional) untuk jadwal dari Koordinator, lalu mempublikasikan undangan." />
    @include('modul1-prototypes::partials.tahap-tabs', ['tahapList' => $tahapList, 'tahap' => $tahap])

    <div class="mt-5 space-y-5">
        <x-ui.panel-table :title="'Perlu ruang & tautan Zoom · '.$tahapList[$tahap]" description="Kelompok yang hari dan sesinya sudah ditetapkan Koordinator TA."
            :headers="['Kelompok', 'Judul & anggota', 'Kegiatan', 'Dijadwalkan Koordinator', '']" :empty="true" />

        <x-ui.panel-table title="Sudah dipublikasikan" description="Klik untuk meninjau kembali."
            :headers="['Kelompok', 'Judul', 'Jadwal', 'Status', '']" :empty="$terbit === []" empty-text="Belum ada jadwal.">
            @foreach ($terbit as [$kel, $judul, $jadwal])
                <tr>
                    <td class="font-semibold">{{ $kel }}</td>
                    <td class="max-w-[260px]">{{ $judul }}</td>
                    <td class="max-w-[280px]">{{ $jadwal }}</td>
                    <td><x-ui.badge-status tone="cyan">Terjadwal</x-ui.badge-status></td>
                    <td class="text-end"><x-ui.button size="sm" variant="ghost" icon="eye" class="text-fite-primary!">Tinjau</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.panel-table>
    </div>
</x-layouts::app>
