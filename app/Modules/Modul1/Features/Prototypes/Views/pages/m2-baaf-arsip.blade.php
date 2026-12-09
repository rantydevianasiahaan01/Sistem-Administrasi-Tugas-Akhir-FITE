{{--
    PROTOTIPE Modul 2 · Arsip Digital (Figma "PERUBAHAN · HTML v6" B08). Route usulan m2.graduation.archive (/kelulusan/arsip).
    Tampilan formal (revisi 9 Des 2026): ringkasan, lalu satu tabel folder arsip per kelompok, seragam dengan Beranda.
--}}
@php
    $folder = [
        ['Seminar Proposal', 'Berita acara, lembar nilai, dan revisi', []],
        ['Sidang TA-I', 'Berita acara, lembar nilai, dan revisi', []],
        ['Seminar Hasil', 'Berita acara, lembar nilai, dan revisi', []],
        ['Sidang TA-II', 'Berita acara, lembar nilai, dan revisi', []],
        ['Nilai', 'Rekap nilai akhir yang sudah dikunci', []],
        ['Surat', 'Surat keterangan lulus dan surat lain yang terbit', []],
        ['Artefak akhir', null, ['Laporan TA final', 'Artikel ilmiah', 'Kode sumber & panduan instalasi', 'Poster TA', 'Video demo sistem', 'Abstrak Bahasa Indonesia & Inggris']],
    ];
@endphp
<x-layouts::app title="Arsip Digital">
    <x-ui.prototype-note />
    <x-ui.page-header title="Arsip Digital" description="Arsip terstruktur per kelompok dan tahap, lalu diserahkan ke Perpustakaan/BAA institut.">
        <x-ui.button variant="secondary" icon="archive-box" disabled>Serahkan ke Perpustakaan/BAA</x-ui.button>
    </x-ui.page-header>

    <div class="space-y-6">
        <section aria-label="Ringkasan arsip" class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
            <dl class="grid grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Kelompok diarsipkan', '1', 'TA 2026/2027 · S1IF'],
                    ['Folder lengkap', '0 / 7', 'tahap, nilai, surat, artefak'],
                    ['Artefak akhir', '0 / 6', 'berkas wajib mahasiswa'],
                    ['Status penyerahan', 'Belum', 'diserahkan ke Perpustakaan/BAA'],
                ] as $i => [$label, $angka, $keterangan])
                    <div @class(['px-6 py-5', 'border-l border-fite-border' => $i % 2 === 1, 'lg:border-l' => $i > 0, 'border-t border-fite-border lg:border-t-0' => $i > 1])>
                        <dt class="text-[13px] text-fite-text-secondary">{{ $label }}</dt>
                        <dd class="mt-1 text-2xl font-semibold tabular-nums text-fite-heading">{{ $angka }}</dd>
                        <p class="mt-1 text-xs text-fite-text-secondary">{{ $keterangan }}</p>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">TAIF-1 · Sistem Monitoring Kualitas Air</h2>
                    <p class="mt-1 flex items-center gap-1.5 text-[13px] text-fite-text-secondary"><flux:icon.folder variant="micro" class="size-4" /> TA-FITE / 2026/2027 / S1IF / TAIF-1</p>
                </div>
                <span class="text-sm text-fite-text-secondary">0 dari 7 folder lengkap</span>
            </div>
            <x-ui.table :headers="['Folder', 'Isi', 'Status']">
                @foreach ($folder as [$nama, $isi, $artefak])
                    <tr>
                        <td class="whitespace-nowrap font-medium">{{ $nama }}</td>
                        <td class="text-fite-text-secondary">
                            @if ($artefak !== [])
                                {{ implode(' · ', $artefak) }}
                            @else
                                {{ $isi }}
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge-status tone="muted">{{ $artefak !== [] ? '0 dari '.count($artefak) : 'Belum ada dokumen' }}</x-ui.badge-status>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </section>
    </div>
</x-layouts::app>
