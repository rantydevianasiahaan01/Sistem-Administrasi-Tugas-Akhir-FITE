{{-- PROTOTIPE Modul 2 · Dashboard Koordinator TA / Ringkasan Asesmen (Figma K11), m2.overview untuk Koordinator. --}}
@php
    $kelompok = require app_path('Modules/Modul1/Features/Prototypes/Data/kelompok-contoh.php');
    $prodi = 'S1IF';
    $hitung = fn (string $s) => collect($kelompok)->where(3, $s)->count();
    $peringatan = collect($kelompok)->filter(fn ($k) => $k[5] !== null);
@endphp
<x-layouts::app title="Ringkasan Asesmen">
    <x-ui.prototype-note />
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-ui.page-header class="flex-1 border-b-0! pb-0!" :title="'Dashboard Koordinator TA · '.$prodi" description="Progres per kelompok dan tahap, penanda keterlambatan, dan peringatan dini." />
        <p class="pt-1 text-[12.5px] text-fite-text-secondary">Hari ini: <span class="font-semibold text-fite-text">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</span></p>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['Kelompok aktif', count($kelompok)], ['Menunggu approval', $hitung('Menunggu Approval Koordinator')], ['Terjadwal', $hitung('Terjadwal')], ['Terlambat / peringatan', $peringatan->count()]] as [$label, $n])
            <x-ui.card class="px-5 py-5">
                <p class="text-[12.5px] text-fite-text-secondary">{{ $label }}</p>
                <p class="mt-2 text-2xl font-semibold text-fite-text">{{ $n }}</p>
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.panel-table title="Progres per kelompok dan tahap" :description="'Data bimbingan dari API Modul 1 · hanya kelompok '.$prodi"
        :headers="['Kelompok', 'Judul', 'Pembimbing 1', 'Tahap', 'Status', 'Bimbingan valid', 'Penanda']">
        @foreach ($kelompok as $kode => [$judul, $anggota, $pb, $status, $bimb, $penanda])
            <tr>
                <td class="font-semibold whitespace-nowrap">{{ $kode }}</td>
                <td class="min-w-[220px]"><p>{{ $judul }}</p><p class="mt-1 text-xs text-fite-text-secondary">{{ implode(', ', $anggota) }}</p></td>
                <td class="min-w-[130px] text-[13px]">{{ $pb ?? '— (belum ditetapkan)' }}</td>
                <td class="whitespace-nowrap">Seminar Proposal</td>
                <td>@include('modul1-prototypes::partials.status-asesmen', ['status' => $status])</td>
                <td class="text-end tabular-nums">{{ $bimb }}/8</td>
                <td class="min-w-[170px]">
                    @if ($penanda)
                        <span @class(['inline-block rounded-md px-2 py-1 text-xs font-semibold leading-4',
                            'bg-[#FFFBEB] text-[#973C00]' => $penanda[0] === 'warning',
                            'bg-[#FEF2F2] text-[#9F0712]' => $penanda[0] === 'danger'])>{{ $penanda[1] }}</span>
                    @else
                        —
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.panel-table>

    <x-ui.card class="mt-6 p-6">
        <h2 class="text-[17px] font-semibold text-fite-text">Peringatan dini &amp; eskalasi</h2>
        <p class="mt-1 text-[12.5px] text-fite-text-secondary">eskalasi tenggat revisi</p>
        <ul class="mt-4 space-y-3">
            @foreach ($peringatan as $kode => $k)
                <li class="flex items-start justify-between gap-4 rounded-lg border border-fite-divider px-4 py-3">
                    <div class="flex items-start gap-3">
                        <flux:icon.exclamation-triangle variant="solid" @class(['mt-0.5 size-5 shrink-0', 'text-[#F0B100]' => $k[5][0] === 'warning', 'text-fite-danger' => $k[5][0] === 'danger']) />
                        <div>
                            <p class="text-sm font-semibold text-fite-text">{{ $kode }} · {{ $k[5][1] }}</p>
                            <p class="text-xs text-fite-text-secondary">{{ $k[0] }}</p>
                        </div>
                    </div>
                    <x-ui.button size="sm" variant="ghost" class="text-fite-primary!">Kirim pengingat</x-ui.button>
                </li>
            @endforeach
        </ul>
    </x-ui.card>
</x-layouts::app>
