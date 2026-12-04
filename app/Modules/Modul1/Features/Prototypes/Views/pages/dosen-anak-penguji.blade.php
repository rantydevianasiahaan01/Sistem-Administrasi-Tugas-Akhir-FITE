{{-- PROTOTIPE · Figma D08 · Dosen · Anak Penguji. Data contoh. --}}
<x-layouts::app title="Anak Penguji">
    <x-ui.prototype-note />
    <x-ui.page-header title="Anak Penguji" description="Kelompok tempat Anda ditetapkan sebagai penguji oleh Koordinator (Modul 1 › Kelompok › Penguji). Berkas hanya terbuka untuk kelompok yang dijadwalkan untuk Anda." />

    <x-ui.table :headers="['Kelompok', 'Judul & anggota', 'Peran Anda', 'Jadwal']">
        <tr>
            <td class="font-semibold">TAIF-11</td>
            <td><p>Optimasi Rute Angkutan Kota Balige</p><p class="text-xs text-fite-text-secondary">Benny Napitupulu</p></td>
            <td><x-ui.badge-status status="penguji" tone="warning">Penguji 1 · Ketua Penguji</x-ui.badge-status></td>
            <td><p>Senin, 11 Jan 2027 · Sesi 1 (08.00–10.00 WIB) · GD421</p><p class="text-xs text-fite-text-secondary">Seminar Proposal · Terjadwal</p></td>
        </tr>
    </x-ui.table>
</x-layouts::app>
