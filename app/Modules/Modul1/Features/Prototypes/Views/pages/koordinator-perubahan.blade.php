{{-- PROTOTIPE · Figma K07 · Koordinator TA · Pengajuan Perubahan. Data contoh. --}}
<x-layouts::app title="Pengajuan Perubahan">
    <x-ui.prototype-note />
    <x-ui.page-header title="Pengajuan Perubahan" description="Pergantian pembimbing dan perubahan anggota diputuskan di sini." />

    <div x-data="{ filter: 'menunggu' }">
        <x-ui.pills class="mb-4" :pills="['menunggu' => ['Menunggu', null], 'disetujui' => ['Disetujui', null], 'ditolak' => ['Ditolak', null], 'semua' => ['Semua', null]]" />
        <x-ui.table :headers="['Kelompok', 'Jenis', 'Usulan', 'Alasan', 'Pengaju', 'Status', '']">
            @foreach ([
                ['TAIF-9', 'Perubahan anggota', 'Keluarkan Daniel Sitorus (cuti akademik semester ini).', 'Surat cuti akademik terbit 20 Nov 2026.', 'Dr. Tiur Gultom, M.Sc. (Pembimbing)', '24 Nov 2026 · 10.05 WIB'],
                ['TAIF-7', 'Pergantian pembimbing', 'Tambah Pembimbing Pendamping: Gerry Situmorang, S.T., M.Kom.', 'Topik membutuhkan keahlian data science.', 'Rudi Manurung (Mahasiswa)', '25 Nov 2026 · 14.20 WIB'],
            ] as [$kode, $jenis, $usulan, $alasan, $pengaju, $tgl])
                <tr class="align-top">
                    <td class="font-semibold">{{ $kode }}</td>
                    <td>{{ $jenis }}</td>
                    <td class="max-w-[200px]">{{ $usulan }}</td>
                    <td class="max-w-[180px]">{{ $alasan }}</td>
                    <td class="text-xs text-fite-text-secondary">{{ $pengaju }}<br>{{ $tgl }}</td>
                    <td><x-ui.badge-status status="menunggu_koordinator" /></td>
                    <td class="whitespace-nowrap"><x-ui.button size="sm">Setujui</x-ui.button> <x-ui.button size="sm" variant="ghost-danger">Tolak</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
    </div>
</x-layouts::app>
