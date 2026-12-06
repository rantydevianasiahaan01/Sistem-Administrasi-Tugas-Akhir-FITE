{{-- PROTOTIPE · Figma K09 · Koordinator TA · Validasi MoM & LA MoM. Data contoh. --}}
@php
    $menunggu = [
        ['TAIF-2', 'MoM #02-02 · 24 Nov 2026', 'Arnaldo Sinaga · 25 Nov 2026 · 10.20 WIB'],
        ['TAIF-7', 'MoM #02-03 · 26 Nov 2026', 'Dr. Tiur Gultom · 26 Nov 2026 · 16.40 WIB'],
    ];
@endphp
<x-layouts::app title="Validasi MoM & LA MoM">
    <x-ui.prototype-note />
    <x-ui.page-header title="Bimbingan" description="Validasi MoM mingguan dan LA MoM per kegiatan." />

    <div x-data="{ tab: 'mom' }">
        <x-ui.tabs :tabs="['mom' => 'MoM mingguan (2)', 'la' => 'LA MoM per kegiatan (1)']" />

        <p class="mb-6 rounded-lg bg-white px-4 py-3 text-xs leading-5 text-fite-text shadow-fite-card">
            Alur MoM: Mahasiswa unggah → Pembimbing 1 menyetujui → <strong>Koordinator TA memvalidasi dan dapat memberi feedback</strong>. Bimbingan valid bertambah setelah divalidasi.
        </p>

        <h2 class="mb-3 text-[17px] font-semibold text-fite-text">Menunggu validasi <x-ui.badge-status status="n" tone="warning">2</x-ui.badge-status></h2>
        <x-ui.table :headers="['Kelompok', 'Item', 'Disetujui pembimbing', 'Status', 'Aksi']">
            @foreach ($menunggu as [$kode, $item, $oleh])
                <tr class="align-top">
                    <td class="font-semibold">{{ $kode }}</td>
                    <td>{{ $item }}</td>
                    <td class="text-xs text-fite-text-secondary">{{ $oleh }}</td>
                    <td><x-ui.badge-status status="menunggu_validasi_koordinator" /></td>
                    <td class="whitespace-nowrap">
                        <span class="me-2 inline-flex items-center gap-1 text-sm text-fite-primary"><flux:icon.magnifying-glass variant="micro" class="size-4" /> Pratinjau</span>
                        <x-ui.button size="sm" class="bg-fite-success hover:bg-[#1E7B34]">Validasi</x-ui.button>
                        <x-ui.button size="sm" variant="secondary">Kembalikan</x-ui.button>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <h2 class="mb-3 mt-8 text-[17px] font-semibold text-fite-text">Riwayat validasi</h2>
        <x-ui.table :headers="['Kelompok', 'Item', 'Disetujui pembimbing', 'Hasil validasi', 'Waktu', 'Aksi']">
            @foreach (range(1, 6) as $i)
                @php($tgl = (16 + $i).' Nov 2026')
                <tr class="align-top">
                    <td class="font-semibold">TAIF-1</td>
                    <td>MoM #01-0{{ $i }} · {{ $tgl }}</td>
                    <td class="text-xs text-fite-text-secondary">Dr. Rosni Panjaitan, M.T. · {{ $tgl }} · 15.00 WIB</td>
                    <td><x-ui.badge-status status="tervalidasi" /></td>
                    <td class="text-xs text-fite-text-secondary">{{ $tgl }} · 15.00 WIB</td>
                    <td class="whitespace-nowrap text-sm">
                        <span class="text-fite-primary">Pratinjau</span> · <span class="text-fite-primary">Unduh</span> · <span class="font-medium">Beri feedback</span>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </div>
</x-layouts::app>
