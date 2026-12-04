@if (auth()->user()?->hasRole('baaf'))
    {{-- BAAF: Figma "PERUBAHAN · HTML v6" --}}
    @include('modul1-prototypes::pages.m2-baaf-artefak')
@else
{{-- PROTOTIPE Modul 2 · M11 Kelulusan (m2.graduation.index, /kelulusan). Data contoh. --}}
@php
    $role = auth()->user()?->getRoleNames()->first() ?? 'baaf';
    $rows = [
        ['11322001', 'Nadia Siregar', 'TAIF-1', 'A', [true, true, true, true], 'menunggu_verifikasi'],
        ['11322015', 'Yosua Hutapea', 'TAIF-1', 'AB', [true, true, true, true], 'menunggu_verifikasi'],
        ['11322027', 'Grace Simanjuntak', 'TAIF-1', 'AB', [true, true, false, false], 'belum'],
        ['113221000', 'Joel Sihombing', 'TAIF-2', 'B', [true, true, true, true], 'lulus'],
        ['113221001', 'Rina Pasaribu', 'TAIF-2', 'B', [true, false, false, false], 'belum'],
    ];
@endphp
<x-layouts::app title="Kelulusan">
    <x-ui.prototype-note />
    <x-ui.page-header title="Kelulusan TA" description="Periksa artefak akhir (nilai, revisi, naskah final, lembar pengesahan), lalu nyatakan lulus TA.">
        <x-ui.button variant="outline" icon="arrow-down-tray">Ekspor daftar lulus</x-ui.button>
    </x-ui.page-header>

    <div x-data="{ filter: 'menunggu' }">
        <x-ui.pills class="mb-4" :pills="['menunggu' => ['Menunggu verifikasi', 2], 'belum' => ['Belum lengkap', 2], 'lulus' => ['Lulus', 1], 'semua' => ['Semua', null]]" />
        <x-ui.table :headers="['NIM', 'Mahasiswa', 'Kelompok', 'Huruf', 'Nilai', 'Revisi', 'Naskah', 'Pengesahan', 'Status', '']">
            @foreach ($rows as [$nim, $nama, $kel, $huruf, $cek, $status])
                <tr x-show="filter === 'semua' || filter === @js($status === 'menunggu_verifikasi' ? 'menunggu' : $status)">
                    <td>{{ $nim }}</td>
                    <td class="font-medium">{{ $nama }}</td>
                    <td>{{ $kel }}</td>
                    <td>{{ $huruf }}</td>
                    @foreach ($cek as $ok)
                        <td><flux:icon :icon="$ok ? 'check-circle' : 'minus-circle'" variant="solid" @class(['size-5', 'text-fite-success' => $ok, 'text-fite-input' => ! $ok]) /></td>
                    @endforeach
                    <td>
                        @if ($status === 'lulus')
                            <x-ui.badge-status tone="success">Lulus TA</x-ui.badge-status>
                        @elseif ($status === 'belum')
                            <x-ui.badge-status tone="muted">Belum lengkap</x-ui.badge-status>
                        @else
                            <x-ui.badge-status :status="$status" />
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-right">
                        @if ($status === 'menunggu_verifikasi' && $role === 'baaf')
                            <x-ui.button size="sm">Nyatakan lulus</x-ui.button>
                        @else
                            <x-ui.button size="sm" variant="ghost">Detail</x-ui.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </div>
</x-layouts::app>
@endif
