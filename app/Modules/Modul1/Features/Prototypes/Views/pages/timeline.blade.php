{{-- PROTOTIPE · Figma M15/D16/K24/B15 · Timeline Periode. Data contoh. --}}
@php
    $rows = [
        [1, true, '15 Nov 2026 – 21 Nov 2026', 'Pendaftaran peserta TA', 'Kegiatan TA', '16 Nov 2026 – 30 Nov 2026'],
        [3, false, '29 Nov 2026 – 5 Des 2026', 'Verifikasi kelayakan', 'Kegiatan TA', '1 Des 2026 – 4 Des 2026'],
        [4, false, '6 Des 2026 – 12 Des 2026', 'Pemetaan kelompok & usulan judul', 'Kegiatan TA', '5 Des 2026 – 8 Des 2026'],
        [4, false, '6 Des 2026 – 12 Des 2026', 'Bimbingan', 'Kegiatan TA', '9 Des 2026 – 28 Feb 2027'],
        [6, false, '20 Des 2026 – 26 Des 2026', 'Libur Natal & Tahun Baru', 'Info', '24 Des 2026 – 1 Jan 2027'],
    ];
@endphp
<x-layouts::app title="Timeline Periode">
    <x-ui.prototype-note />
    <x-ui.page-header title="Timeline Periode" description="S1IF · 2026/2027 Ganjil · minggu berjalan: ke-2" />

    <x-ui.field label="Tipe" :options="['Semua kegiatan', 'Kegiatan TA', 'Info']" class="mb-4 max-w-[220px]" />
    <x-ui.table :headers="['Minggu', 'Tanggal minggu', 'Kegiatan', 'Jendela normal', 'Jendela tambahan']">
        @foreach ($rows as [$minggu, $berjalan, $tgl, $kegiatan, $tipe, $jendela])
            <tr @class(['bg-fite-nav-active' => $berjalan])>
                <td class="text-end font-semibold">{{ $minggu }}@if ($berjalan)<span class="block text-xs font-medium text-fite-primary">Berlangsung</span>@endif</td>
                <td class="text-xs text-fite-text-secondary">{{ $tgl }}</td>
                <td>
                    <p class="font-medium">{{ $kegiatan }}</p>
                    <x-ui.badge-status class="mt-1.5" status="tipe" :tone="$tipe === 'Info' ? 'muted' : 'info'">{{ $tipe }}</x-ui.badge-status>
                </td>
                <td>{{ $jendela }}</td>
                <td>—</td>
            </tr>
        @endforeach
    </x-ui.table>
    <p class="mt-3 text-xs text-fite-text-secondary">Hanya-baca. Minggu ke-N dihitung dari tanggal mulai periode (16 Nov 2026).</p>
</x-layouts::app>
