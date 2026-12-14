{{-- PROTOTIPE Modul 2 · Penjadwalan Seminar/Sidang (Figma K13, K29–K31), m2.schedules.index untuk Koordinator. --}}
@php
    $tahapList = ['sempro' => 'Seminar Proposal', 'ta1' => 'Sidang TA-I', 'semhas' => 'Seminar Hasil', 'ta2' => 'Sidang TA-II'];
    $tahap = array_key_exists((string) request('tahap'), $tahapList) ? (string) request('tahap') : 'sempro';
    $terjadwal = $tahap !== 'sempro' ? [] : [
        ['TAIF-7', 'Klasifikasi Berita Hoaks Berbahasa Batak Toba', 'Selasa, 12 Jan 2027 · Sesi 1 (08.00–10.00 WIB) · GD421'],
        ['TAIF-8', 'Prediksi Hasil Panen Padi Berbasis Data Cuaca', 'Senin, 11 Jan 2027 · Sesi 2 (10.00–12.00 WIB) · GD422'],
        ['TAIF-11', 'Optimasi Rute Angkutan Kota Balige', 'Senin, 11 Jan 2027 · Sesi 1 (08.00–10.00 WIB) · GD421'],
    ];
@endphp
<x-layouts::app title="Penjadwalan Seminar/Sidang">
    <x-ui.prototype-note />
    <x-ui.page-header class="mb-4! border-b-0! pb-0!" title="Penjadwalan Seminar/Sidang" description="Koordinator TA menetapkan tanggal dan sesi setiap kegiatan asesmen." />
    @include('modul1-prototypes::partials.tahap-tabs', ['tahapList' => $tahapList, 'tahap' => $tahap])

    <div class="mt-5 space-y-5">
        <x-ui.panel-table :title="'Perlu dijadwalkan · '.$tahapList[$tahap]" description="Kelompok yang pengajuannya sudah disetujui. Klik Pratinjau untuk menetapkan tanggal dan sesi."
            :headers="['Kelompok', 'Judul & anggota', 'Kegiatan', 'Disetujui', '']" :empty="true" />
        <x-ui.panel-table title="Sudah dijadwalkan" description="Klik untuk meninjau kembali."
            :headers="['Kelompok', 'Judul', 'Jadwal', 'Status', '']" :empty="$terjadwal === []" empty-text="Belum ada jadwal.">
            @foreach ($terjadwal as [$kel, $judul, $jadwal])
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
