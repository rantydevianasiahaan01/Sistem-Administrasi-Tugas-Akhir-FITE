{{--
    PROTOTIPE Modul 2 · M10 Rekap nilai akhir (m2.final-grades.index, /nilai-akhir). Data contoh.
    Koordinator mengisi nilai administrasi dan menetapkan; BAAF melihat dan mengekspor.
--}}
@php
    $role = auth()->user()?->getRoleNames()->first() ?? 'koordinator';
    $rows = [
        ['11322001', 'Nadia Siregar', 'TAIF-1', 86.4, 84.0, 90, 85.9, 'A', 'ditetapkan'],
        ['11322015', 'Yosua Hutapea', 'TAIF-1', 82.1, 81.5, 88, 82.6, 'AB', 'ditetapkan'],
        ['11322027', 'Grace Simanjuntak', 'TAIF-1', 79.0, 80.2, 85, 80.3, 'AB', 'ditetapkan'],
        ['113221000', 'Joel Sihombing', 'TAIF-2', 74.5, 72.0, 80, 74.1, 'B', 'draf'],
        ['113221001', 'Rina Pasaribu', 'TAIF-2', 68.0, 70.5, 80, 70.2, 'B', 'draf'],
        ['113221015', 'Andreas Simbolon', 'TAIF-7', 55.0, 58.0, 75, 58.6, 'C', 'draf'],
    ];
@endphp
<x-layouts::app title="Nilai Akhir">
    <x-ui.prototype-note />
    <x-ui.page-header title="Nilai Akhir TA" :description="$role === 'baaf' ? 'Rekap nilai akhir yang sudah ditetapkan Koordinator TA, siap diekspor ke sistem akademik.' : 'Rekap nilai per mahasiswa dari bimbingan, seminar/sidang, dan administrasi. Tetapkan setelah semua lembar nilai terkunci.'">
        <x-ui.button variant="outline" icon="arrow-down-tray">Ekspor Excel</x-ui.button>
        @if ($role === 'koordinator')
            <x-ui.button icon="check">Tetapkan nilai terpilih</x-ui.button>
        @endif
    </x-ui.page-header>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <x-ui.field label="Fase" :options="['TA-I', 'TA-II']" class="w-[140px]" />
        <x-ui.field label="Kelompok" :options="['Semua kelompok', 'TAIF-1', 'TAIF-2', 'TAIF-7']" class="w-[180px]" />
        <x-ui.field label="Cari" placeholder="NIM atau nama" class="w-full max-w-[260px]" />
    </div>

    <x-ui.table :headers="['NIM', 'Mahasiswa', 'Kelompok', 'Bimbingan (30%)', 'Sidang (60%)', 'Administrasi (10%)', 'Nilai', 'Huruf', 'Status']">
        @foreach ($rows as [$nim, $nama, $kel, $bimb, $sidang, $adm, $akhir, $huruf, $status])
            <tr>
                <td>{{ $nim }}</td>
                <td class="font-medium">{{ $nama }}</td>
                <td>{{ $kel }}</td>
                <td>{{ number_format($bimb, 1, ',', '.') }}</td>
                <td>{{ number_format($sidang, 1, ',', '.') }}</td>
                <td>{{ $adm }}</td>
                <td class="font-semibold">{{ number_format($akhir, 1, ',', '.') }}</td>
                <td><x-ui.badge-status :tone="in_array($huruf, ['A', 'AB']) ? 'success' : ($huruf === 'C' ? 'warning' : 'info')">{{ $huruf }}</x-ui.badge-status></td>
                <td>
                    @if ($status === 'ditetapkan')
                        <x-ui.badge-status tone="success">Ditetapkan</x-ui.badge-status>
                    @else
                        <x-ui.badge-status status="draf" />
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>
    <p class="mt-3 text-xs text-fite-text-secondary">Skala: A ≥ 80 · AB ≥ 75 · B ≥ 70 · BC ≥ 65 · C ≥ 55 · D ≥ 45 · E &lt; 45 (Konfigurasi Prodi).</p>
</x-layouts::app>
