{{-- PROTOTIPE · Figma B03 · BAAF · Pendaftaran & Bukti Syarat (hanya melihat). Data contoh. --}}
@php
    $rows = [
        ['Nadia Siregar', '11322001', 'S1IF', '25 Nov 2026 · 08.40 WIB', 'layak'],
        ['Kristin Hutagalung', '11322063', 'S1IF', '21 Nov 2026 · 13.05 WIB', 'menunggu_verifikasi'],
        ['Lestari Napitupulu', '11322041', 'S1IF', '19 Nov 2026 · 08.22 WIB', 'perlu_perbaikan'],
        ['Yosua Hutapea', '11322015', 'S1IF', '18 Nov 2026 · 10.10 WIB', 'layak'],
        ['Grace Simanjuntak', '11322027', 'S1IF', '18 Nov 2026 · 11.40 WIB', 'layak'],
        ['Michael Pakpahan', '11322052', 'S1IF', '19 Nov 2026 · 15.20 WIB', 'layak'],
        ['Sinta Hutapea', '11322058', 'S1IF', '20 Nov 2026 · 07.45 WIB', 'layak'],
        ['Ruth Purba', '12322007', 'S1SI', '22 Nov 2026 · 09.30 WIB', 'menunggu_verifikasi'],
    ];
@endphp
<x-layouts::app title="Pendaftaran & Bukti Syarat">
    <x-ui.prototype-note />
    <x-ui.page-header title="Pendaftaran & Bukti Syarat" description="Seluruh prodi FITE · hanya melihat." />

    <div class="mb-4 flex flex-wrap gap-3">
        <x-ui.field :options="['Semua prodi', 'S1IF', 'S1SI', 'S1TE']" class="w-[180px]" />
        <x-ui.field :options="['Semua status', 'Layak', 'Menunggu Verifikasi', 'Perlu perbaikan']" class="w-[180px]" />
    </div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-[17px] font-semibold text-fite-text">Antrean kelayakan</h2>
        <x-ui.field placeholder="Cari nama atau NIM" class="w-full max-w-[300px]" />
    </div>
    <x-ui.table :headers="['Mahasiswa', 'NIM', 'Prodi', 'Diajukan', 'Status', 'Aksi']">
        @foreach ($rows as [$nama, $nim, $prodi, $tgl, $status])
            <tr>
                <td class="font-medium">{{ $nama }}</td>
                <td>{{ $nim }}</td>
                <td>{{ $prodi }}</td>
                <td class="text-xs text-fite-text-secondary">{{ $tgl }}</td>
                <td><x-ui.badge-status :status="$status" /></td>
                <td>@if ($loop->first)<x-ui.button size="sm" variant="ghost">Pratinjau</x-ui.button>@else<span class="text-fite-text-secondary">—</span>@endif</td>
            </tr>
        @endforeach
    </x-ui.table>
</x-layouts::app>
