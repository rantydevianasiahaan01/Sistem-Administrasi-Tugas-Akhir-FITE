{{--
    PROTOTIPE Modul 2 · Approval Pengajuan (Figma K12, K26–K28), m2.submissions.queue untuk Koordinator.
    Catatan: Figma K12 menulis "lolos verifikasi BAAF", tetapi revisi HTML v6 (B04) menyatakan berkas pengajuan
    tidak diverifikasi BAAF; di sini mengikuti revisi terbaru (disetujui pembimbing).
--}}
@php
    $kelompok = require app_path('Modules/Modul1/Features/Prototypes/Data/kelompok-contoh.php');
    $tahapList = ['sempro' => 'Seminar Proposal', 'ta1' => 'Sidang TA-I', 'semhas' => 'Seminar Hasil', 'ta2' => 'Sidang TA-II'];
    $tahap = array_key_exists((string) request('tahap'), $tahapList) ? (string) request('tahap') : 'sempro';
    $antre = $tahap === 'sempro' ? collect($kelompok)->where(3, 'Menunggu Approval Koordinator') : collect();
@endphp
<x-layouts::app title="Approval Pengajuan">
    <x-ui.prototype-note />
    <x-ui.page-header class="mb-4! border-b-0! pb-0!" title="Approval Pengajuan" description="Approval akhir pengajuan seminar/sidang kelompok TA S1IF, dipisah per kegiatan asesmen." />
    @include('modul1-prototypes::partials.tahap-tabs', ['tahapList' => $tahapList, 'tahap' => $tahap, 'jumlah' => ['sempro' => 2]])

    <div class="mt-5 space-y-5">
        <x-ui.panel-table :title="'Menunggu approval · '.$tahapList[$tahap]" description="Pengajuan yang sudah disetujui pembimbing (Surat Siap Maju)."
            :headers="['Kelompok', 'Judul & anggota', 'Kegiatan', 'Disetujui pembimbing', '']" :empty="$antre->isEmpty()">
            @foreach ($antre as $kode => $k)
                <tr>
                    <td class="font-semibold">{{ $kode }}</td>
                    <td><p>{{ $k[0] }}</p><p class="mt-1 text-xs text-fite-text-secondary">{{ implode(', ', $k[1]) }}</p></td>
                    <td>{{ $tahapList[$tahap] }}</td>
                    <td class="whitespace-nowrap">10 Feb 2027</td>
                    <td class="text-end"><x-ui.button size="sm" variant="outline" icon="eye">Pratinjau</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.panel-table>

        <x-ui.panel-table :title="'Riwayat approval · '.$tahapList[$tahap]" description="Pengajuan kegiatan ini yang sudah Anda proses. Klik Tinjau untuk melihat kembali."
            :headers="['Kelompok', 'Judul', 'Kegiatan', 'Waktu', 'Hasil', '']" :empty="true" empty-text="Belum ada riwayat." />
    </div>
</x-layouts::app>
