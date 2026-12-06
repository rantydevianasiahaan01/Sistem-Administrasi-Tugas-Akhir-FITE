{{-- PROTOTIPE Modul 2 · Arsip Digital (Figma "PERUBAHAN · HTML v6" B08). Route usulan m2.graduation.archive (/kelulusan/arsip). --}}
@php
    $folder = [
        ['Seminar Proposal', ['Belum ada dokumen']],
        ['Sidang TA-I', ['Belum ada dokumen']],
        ['Seminar Hasil', ['Belum ada dokumen']],
        ['Sidang TA-II', ['Belum ada dokumen']],
        ['Nilai', ['Belum ada dokumen']],
        ['Surat', ['Belum ada dokumen']],
        ['Artefak akhir', ['Laporan TA final · belum ada', 'Artikel ilmiah · belum ada', 'Kode sumber & panduan instalasi · belum ada', 'Poster TA · belum ada', 'Video demo sistem · belum ada', 'Abstrak Bahasa Indonesia & Inggris · belum ada']],
    ];
@endphp
<x-layouts::app title="Arsip Digital">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Arsip Digital" description="Arsip terstruktur per kelompok dan tahap, lalu diserahkan ke Perpustakaan/BAA institut.">
        <x-ui.button variant="secondary" icon="archive-box" disabled>Serahkan ke Perpustakaan/BAA</x-ui.button>
    </x-ui.page-header>

    <x-ui.card class="p-6">
        <p class="flex items-center gap-2 text-sm font-medium text-fite-text">
            <flux:icon.folder variant="outline" class="size-5" /> TA-FITE / 2026/2027 / S1IF / TAIF-1
        </p>
        <ul class="mt-3 space-y-4 ps-5">
            @foreach ($folder as [$nama, $isi])
                <li>
                    <p class="flex items-center gap-2 text-sm text-fite-text"><flux:icon.folder variant="outline" class="size-5" /> {{ $nama }}</p>
                    <ul class="mt-1 space-y-1 ps-7 text-xs text-fite-text-secondary">
                        @foreach ($isi as $baris) <li>{{ $baris }}</li> @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    </x-ui.card>
</x-layouts::app>
