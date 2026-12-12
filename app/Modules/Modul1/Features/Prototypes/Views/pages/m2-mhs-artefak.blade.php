{{-- PROTOTIPE Modul 2 · Artefak Akhir mahasiswa (HTML v6 #/m2/mhs-artefak), usulan m2.artifacts.mine (/artefak-akhir). --}}
@php
    $art = [['Laporan TA final', 'PDF · versi setelah revisi Sidang TA-II'], ['Artikel ilmiah', 'PDF · format jurnal prodi'], ['Kode sumber & panduan instalasi', 'ZIP atau tautan repositori'], ['Poster TA', 'PDF/PNG · A3'], ['Video demo sistem', 'Tautan video'], ['Abstrak Bahasa Indonesia & Inggris', 'PDF']];
@endphp
<x-layouts::app title="Artefak Akhir">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Artefak Akhir" description="Unggah artefak sesuai checklist prodi. Pembimbing menyetujui, lalu BAAF memverifikasi per item." />
    <x-ui.stepper :steps="[['label' => 'Unggah', 'state' => 'current'], ['label' => 'Pembimbing', 'state' => 'todo'], ['label' => 'BAAF', 'state' => 'todo'], ['label' => 'Diterima', 'state' => 'todo']]" />
    <x-ui.panel-table class="mt-6" title="Checklist artefak akhir · S1IF" description="Item dibaca dari konfigurasi prodi (F11.1 · F01.4) · 0/6 diunggah" :headers="['Artefak', 'Berkas', 'Status', '']">
        @foreach ($art as [$nama, $ket])
            <tr>
                <td><p class="font-medium">{{ $nama }}</p><p class="text-xs text-fite-text-secondary">{{ $ket }}</p></td>
                <td>—</td>
                <td><x-ui.badge-status tone="muted">Belum diunggah</x-ui.badge-status></td>
                <td class="text-end"><x-ui.button size="sm" variant="secondary" icon="arrow-up-tray" disabled>Unggah</x-ui.button></td>
            </tr>
        @endforeach
    </x-ui.panel-table>
    <div class="mt-4 flex items-center gap-3">
        <x-ui.button icon="paper-airplane" disabled>Kirim ke pembimbing</x-ui.button>
        <p class="text-xs text-fite-text-secondary">Tersedia setelah Sidang TA-II selesai. Lengkapi 6 item lagi.</p>
    </div>
</x-layouts::app>
