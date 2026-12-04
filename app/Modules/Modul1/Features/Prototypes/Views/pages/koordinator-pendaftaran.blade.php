{{-- PROTOTIPE · Figma K02 · Koordinator TA · Pendaftaran (antrean verifikasi). Data contoh. --}}
@php
    $rows = [
        ['Nadia Siregar', '11322001', '25 Nov 2026 · 08.40 WIB', 'berkelompok', true],
        ['Kristin Hutagalung', '11322063', '21 Nov 2026 · 13.05 WIB', 'menunggu_verifikasi', false],
        ['Lestari Napitupulu', '11322041', '19 Nov 2026 · 08.22 WIB', 'perlu_perbaikan', false],
        ['Yosua Hutapea', '11322015', '18 Nov 2026 · 10.10 WIB', 'berkelompok', false],
        ['Grace Simanjuntak', '11322027', '18 Nov 2026 · 11.40 WIB', 'berkelompok', false],
        ['Michael Pakpahan', '11322052', '19 Nov 2026 · 15.20 WIB', 'layak', false],
        ['Sinta Hutapea', '11322058', '20 Nov 2026 · 07.45 WIB', 'layak', false],
    ];
@endphp
<x-layouts::app title="Verifikasi Pendaftaran">
    <x-ui.prototype-note />
    <x-ui.page-header title="Antrean Verifikasi Pendaftaran" description="Pendaftaran TA prodi S1IF periode aktif." />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-[17px] font-semibold text-fite-text">Antrean kelayakan</h2>
        <x-ui.field placeholder="Cari nama atau NIM" class="w-full max-w-[300px]" />
    </div>
    <x-ui.table :headers="['Mahasiswa', 'NIM', 'Diajukan', 'Status', 'Aksi']">
        @foreach ($rows as [$nama, $nim, $tgl, $status, $sorot])
            <tr @class(['bg-fite-nav-active/60' => $sorot])>
                <td class="font-medium">{{ $nama }}</td>
                <td>{{ $nim }}</td>
                <td class="text-xs text-fite-text-secondary">{{ $tgl }}</td>
                <td><x-ui.badge-status :status="$status" /></td>
                <td>
                    @if (in_array($status, ['menunggu_verifikasi'], true) || $sorot)
                        <x-ui.button size="sm" :variant="$sorot ? 'ghost' : 'primary'">{{ $sorot ? 'Pratinjau' : 'Verifikasi' }}</x-ui.button>
                    @else
                        <span class="text-fite-text-secondary">—</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</x-layouts::app>
