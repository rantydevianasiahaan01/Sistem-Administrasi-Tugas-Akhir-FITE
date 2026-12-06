{{-- PROTOTIPE Modul 2 · Nilai Akhir · Pratinjau kelompok (Figma K32–K42), route usulan m2.final-grades.show (/nilai-akhir/{kelompok}). --}}
@php
    $kelompok = require app_path('Modules/Modul1/Features/Prototypes/Data/kelompok-contoh.php');
    $kode = strtoupper((string) request()->route('kelompok'));
    abort_unless(isset($kelompok[$kode]), 404);
    [$judul, $anggota, $pb, $status] = $kelompok[$kode];
    $terkunci = 'Terkunci: nilai administrasi dapat diinput setelah kelompok menyelesaikan Sidang TA-II.';
@endphp
<x-layouts::app :title="'Nilai Akhir · '.$kode">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" :title="'Nilai Akhir · '.$kode" :description="$judul" />
    <a href="{{ route('m2.final-grades.index') }}" wire:navigate class="mb-5 inline-flex items-center gap-1 text-[13px] font-semibold text-fite-primary">
        <flux:icon.chevron-left variant="micro" class="size-4" /> Kembali ke daftar
    </a>

    <x-ui.card class="p-6">
        <h2 class="text-[17px] font-semibold text-fite-text">Kemajuan kelompok</h2>
        <p class="mt-1 text-[12.5px] text-fite-text-secondary">Status keempat kegiatan asesmen</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['Seminar Proposal' => 'Sedang berjalan', 'Sidang TA-I' => 'Belum', 'Seminar Hasil' => 'Belum', 'Sidang TA-II' => 'Belum'] as $t => $s)
                <div class="flex items-center gap-3 rounded-lg border border-fite-border px-4 py-3">
                    <span @class(['size-5 shrink-0 rounded-full', 'bg-fite-primary' => $s !== 'Belum', 'bg-fite-danger' => $s === 'Belum'])></span>
                    <span><span class="block text-sm font-medium text-fite-text">{{ $t }}</span><span class="block text-xs text-fite-text-secondary">{{ $s }}</span></span>
                </div>
            @endforeach
        </div>
        <x-ui.alert class="mt-4" variant="warning">
            Kelompok belum menyelesaikan Sidang TA-II (posisi saat ini: Seminar Proposal · {{ $status }}). Koordinator belum dapat menginput nilai administrasi, merekap nilai akhir, maupun memfinalisasi dan mempublikasikan nilai.
        </x-ui.alert>
    </x-ui.card>

    <div class="my-6">
        <x-ui.stepper :steps="[
            ['label' => 'Nilai administrasi', 'state' => 'current'],
            ['label' => 'Rekap & konversi', 'state' => 'todo'],
            ['label' => 'Finalisasi & kunci', 'state' => 'todo'],
            ['label' => 'Publikasi', 'state' => 'todo'],
        ]" />
    </div>

    <div class="space-y-5">
        <x-ui.card class="p-6">
            <div class="flex items-start justify-between gap-3">
                <div><h2 class="text-[17px] font-semibold text-fite-text">1 · Nilai administrasi</h2><p class="mt-1 text-[12.5px] text-fite-text-secondary">Satu skor 0–100 per mahasiswa untuk setiap fase.</p></div>
                <x-ui.badge-status tone="muted">Terkunci</x-ui.badge-status>
            </div>
            @foreach (['TA-I', 'TA-II'] as $fase)
                <h3 class="mt-5 text-sm font-semibold text-fite-text">{{ $fase }}</h3>
                <x-ui.alert class="mt-2" variant="info">{{ $terkunci }}</x-ui.alert>
            @endforeach
        </x-ui.card>

        <x-ui.card class="p-6">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-[17px] font-semibold text-fite-text">2 · Rekap nilai akhir &amp; nilai huruf</h2>
                <x-ui.badge-status tone="muted">Terkunci</x-ui.badge-status>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm text-fite-text">
                    <thead class="bg-fite-subtle"><tr>@foreach (['Mahasiswa', 'TA-I', 'Huruf', 'TA-II', 'Huruf'] as $h)<th class="h-10 px-4 text-start text-xs font-medium text-fite-text-secondary">{{ $h }}</th>@endforeach</tr></thead>
                    <tbody class="[&_td]:px-4 [&_td]:py-3 [&_tr]:border-t [&_tr]:border-fite-divider">
                        @foreach ($anggota as $nim => $nama)
                            <tr><td><p>{{ $nama }}</p><p class="text-xs text-fite-text-secondary">{{ $nim }}</p></td><td>—</td><td>—</td><td>—</td><td>—</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.alert class="mt-4" variant="info">Rekap nilai akhir dibuka setelah kelompok menyelesaikan Sidang TA-II.</x-ui.alert>
        </x-ui.card>

        <x-ui.card class="p-6">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-[17px] font-semibold text-fite-text">3 · Finalisasi &amp; publikasi</h2>
                <x-ui.badge-status tone="muted">Terkunci</x-ui.badge-status>
            </div>
            <p class="mt-3 text-sm text-fite-text-secondary">Finalisasi mengunci nilai akhir dengan hash integritas dan membuat rekap nilai PDF. Syarat: Sidang TA-II selesai dan nilai administrasi TA-I dan TA-II terisi.</p>
            <x-ui.button class="mt-4" variant="secondary" icon="lock-closed" disabled>Finalisasi &amp; kunci nilai</x-ui.button>
        </x-ui.card>
    </div>
</x-layouts::app>
