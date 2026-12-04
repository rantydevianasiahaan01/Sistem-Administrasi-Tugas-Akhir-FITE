{{-- PROTOTIPE Modul 2 · Monitoring & Statistik (Figma K16), m2.reports. Data contoh. --}}
@php
    $prodi = [['S1IF', 3, 11, 4], ['S1SI', 1, 3, 1], ['S1TE', 0, 2, 0]];
    $periode = [['2024/2025', '41', '37', '90%'], ['2025/2026', '46', '43', '93%'], ['2026/2027', '—', '—', 'Berjalan']];
@endphp
<x-layouts::app title="Monitoring & Statistik">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Monitoring & Statistik" description="Statistik lintas prodi dan periode dalam bentuk agregat (tanpa data pribadi prodi lain)." />

    <x-ui.card class="p-6">
        <h2 class="text-[17px] font-semibold text-fite-text">Lintas prodi · 2026/2027</h2>
        <p class="mt-1 text-[12.5px] text-fite-text-secondary">Jumlah kelompok, yang sudah terjadwal/selesai, dan yang perlu perhatian</p>
        <ul class="mt-4 space-y-3">
            @foreach ($prodi as [$kode, $selesai, $total, $perhatian])
                <li class="grid grid-cols-[48px_1fr_auto] items-center gap-4 text-sm">
                    <span class="font-semibold text-fite-text">{{ $kode }}</span>
                    <span class="h-2.5 rounded-full bg-fite-subtle"><span class="block h-2.5 rounded-full bg-fite-success" style="width: {{ $total ? round($selesai / $total * 100) : 0 }}%"></span></span>
                    <span class="text-xs text-fite-text-secondary">{{ $selesai }}/{{ $total }} terjadwal/selesai · {{ $perhatian }} perhatian</span>
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    <x-ui.panel-table class="mt-5" title="Lintas periode · S1IF" description="Persentase lulus tepat waktu (arsip periode sebelumnya)"
        :headers="['Periode', 'Kelompok', 'Lulus tepat waktu', 'Persentase']">
        @foreach ($periode as [$p, $k, $l, $persen])
            <tr><td>{{ $p }}</td><td class="tabular-nums">{{ $k }}</td><td class="tabular-nums">{{ $l }}</td>
                <td @class(['tabular-nums', 'text-xs text-fite-text-secondary' => $persen === 'Berjalan'])>{{ $persen }}</td></tr>
        @endforeach
    </x-ui.panel-table>
    <p class="mt-3 text-[12.5px] text-fite-text-secondary">Data contoh untuk demonstrasi.</p>
</x-layouts::app>
