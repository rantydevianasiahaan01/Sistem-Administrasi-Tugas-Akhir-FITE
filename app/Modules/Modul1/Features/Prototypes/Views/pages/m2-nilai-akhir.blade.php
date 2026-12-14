{{-- PROTOTIPE Modul 2 · Nilai Akhir · daftar kelompok (Figma K14), m2.final-grades.index (Koordinator). --}}
@php($kelompok = require app_path('Modules/Modul1/Features/Prototypes/Data/kelompok-contoh.php'))
<x-layouts::app title="Nilai Akhir">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Nilai Akhir · S1IF" description="Daftar kelompok TA beserta kemajuannya. Nilai administrasi, rekap, finalisasi, dan publikasi dibuka setelah kelompok menyelesaikan Sidang TA-II." />

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @foreach ([['Kelompok', count($kelompok)], ['Selesai Sidang TA-II', 0], ['Nilai dipublikasikan', 0]] as [$label, $n])
            <x-ui.card class="px-5 py-5"><p class="text-[12.5px] text-fite-text-secondary">{{ $label }}</p><p class="mt-2 text-2xl font-semibold text-fite-text">{{ $n }}</p></x-ui.card>
        @endforeach
    </div>

    <x-ui.panel-table title="Daftar kelompok TA" description="Klik Pratinjau untuk melihat kemajuan dan memproses nilai akhir."
        :headers="['Kelompok', 'Judul & anggota', 'Kemajuan asesmen', 'Sidang TA-II', 'Status nilai', '']">
        @foreach ($kelompok as $kode => [$judul, $anggota, $pb, $status])
            <tr>
                <td class="font-semibold whitespace-nowrap">{{ $kode }}</td>
                <td class="min-w-[200px]"><p>{{ $judul }}</p><p class="mt-1 text-xs text-fite-text-secondary">{{ implode(', ', $anggota) }}</p></td>
                <td class="min-w-[220px]">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-fite-text-secondary">
                        @foreach (['Sempro' => true, 'TA-I' => false, 'Sem. Hasil' => false, 'TA-II' => false] as $t => $jalan)
                            <span class="flex items-center gap-1"><span @class(['size-3 rounded-full', 'bg-fite-primary' => $jalan, 'bg-fite-danger' => ! $jalan])></span>{{ $t }}</span>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-fite-text-secondary">Seminar Proposal · {{ $status }}</p>
                </td>
                <td><x-ui.badge-status tone="muted">Belum</x-ui.badge-status></td>
                <td><x-ui.badge-status tone="muted">Belum dapat diproses</x-ui.badge-status></td>
                <td class="text-end">
                    <x-ui.button size="sm" variant="outline" icon="eye" :href="Route::has('m2.final-grades.show') ? route('m2.final-grades.show', $kode) : null" wire:navigate>Pratinjau</x-ui.button>
                </td>
            </tr>
        @endforeach
    </x-ui.panel-table>
</x-layouts::app>
