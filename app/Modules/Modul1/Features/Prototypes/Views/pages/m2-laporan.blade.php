{{-- PROTOTIPE Modul 2 · M12 Laporan & progres (m2.reports, /laporan). Data contoh. --}}
@php
    $tahap = [['Terdaftar', 42], ['Berkelompok', 40], ['Seminar Proposal', 31], ['Sidang TA-I', 18], ['Seminar Hasil', 6], ['Sidang TA-II', 2], ['Lulus', 0]];
    $max = 42;
    $beban = [['Dr. Rosni Panjaitan, M.T.', 5, 4], ['Dr. Tiur Gultom, M.Sc.', 4, 6], ['Dr. Arnaldo Sinaga, M.T.', 3, 5], ['Samuel Pardede, M.Kom.', 3, 3]];
@endphp
<x-layouts::app title="Laporan">
    <x-ui.prototype-note />
    <x-ui.page-header title="Laporan Tugas Akhir" description="Progres mahasiswa per tahap, beban dosen, dan rekap nilai pada periode 2026/2027 Ganjil.">
        <x-ui.button variant="outline" icon="arrow-down-tray">Unduh PDF</x-ui.button>
        <x-ui.button icon="arrow-down-tray">Unduh Excel</x-ui.button>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.info-box label="Mahasiswa TA" value="42" />
        <x-ui.info-box label="Kelompok" value="15" />
        <x-ui.info-box label="Rata-rata sesi bimbingan" value="7,4 sesi" />
        <x-ui.info-box label="Revisi lewat tenggat" value="2 kelompok" />
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card class="p-5">
            <h2 class="text-[17px] font-semibold text-fite-text">Mahasiswa per tahap</h2>
            <ul class="mt-4 space-y-3">
                @foreach ($tahap as [$label, $n])
                    <li class="grid grid-cols-[140px_1fr_32px] items-center gap-3 text-sm">
                        <span class="text-fite-text-secondary">{{ $label }}</span>
                        <span class="h-2.5 rounded-full bg-fite-subtle"><span class="block h-2.5 rounded-full bg-fite-primary" style="width: {{ $max ? round($n / $max * 100) : 0 }}%"></span></span>
                        <span class="text-right font-medium text-fite-text">{{ $n }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>

        <x-ui.table :headers="['Dosen', 'Membimbing', 'Menguji']">
            @foreach ($beban as [$d, $b, $u])
                <tr><td class="font-medium">{{ $d }}</td><td>{{ $b }} kelompok</td><td>{{ $u }} kelompok</td></tr>
            @endforeach
        </x-ui.table>
    </div>
</x-layouts::app>
