{{-- PROTOTIPE Modul 2 · Jadwal dosen (HTML v6 #/m2/dsn-jadwal), m2.schedules.index untuk Dosen. --}}
<x-layouts::app title="Jadwal">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Jadwal" description="Jadwal seminar/sidang yang ditetapkan Koordinator TA untuk kelompok yang Anda bimbing atau uji, pada keempat kegiatan asesmen." />
    <x-ui.panel-table title="Jadwal saya" description="Diurutkan berdasarkan tanggal. Klik Pratinjau untuk melihat informasi lengkap." :headers="['Waktu', 'Kelompok', 'Peran', 'Tahapan asesmen', '']">
        @foreach ([['Senin, 11 Jan 2027', 'Sesi 1 · 08.00–10.00 WIB', 'TAIF-11', 'Optimasi Rute Angkutan Kota Balige', 'Penguji 1 · Ketua Penguji', 'warning'], ['Selasa, 12 Jan 2027', 'Sesi 1 · 08.00–10.00 WIB', 'TAIF-7', 'Klasifikasi Berita Hoaks Berbahasa Batak Toba', 'Pembimbing 1', 'info']] as [$tgl, $sesi, $k, $j, $p, $tone])
            <tr>
                <td class="whitespace-nowrap"><p class="font-medium">{{ $tgl }}</p><p class="text-xs text-fite-text-secondary">{{ $sesi }}</p></td>
                <td><p class="font-semibold">{{ $k }}</p><p class="text-xs text-fite-text-secondary">{{ $j }}</p></td>
                <td><x-ui.badge-status :tone="$tone">{{ $p }}</x-ui.badge-status></td>
                <td><p>Seminar Proposal</p><x-ui.badge-status tone="cyan">Terjadwal</x-ui.badge-status></td>
                <td class="text-end">
                    <x-ui.button size="sm" variant="secondary" icon="eye">Pratinjau</x-ui.button>
                    @if (Route::has('m2.sessions.scores'))
                        <x-ui.button size="sm" variant="ghost" :href="route('m2.sessions.scores', 1)">Beri nilai</x-ui.button>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.panel-table>
</x-layouts::app>
