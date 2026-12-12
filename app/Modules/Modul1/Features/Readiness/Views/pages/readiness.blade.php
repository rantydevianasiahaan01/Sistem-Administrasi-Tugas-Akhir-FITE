{{-- /kelompok/{group}/kesiapan (FR-M05-08). Sejak v6 kesiapan maju tampil di tab Ringkasan dan Dokumen; halaman ini tetap
     ada untuk tautan langsung (notifikasi, Modul 2) dan memakai komponen yang sama. --}}
<x-layouts::app :title="'Kesiapan maju · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="">
        @if (! $group->supervisorsPublished)
            <x-ui.empty-state icon="lock-closed" title="Kesiapan maju belum aktif" description="Aktif setelah Koordinator TA memublikasikan pembimbing." />
        @else
            {{-- Template resmi Surat Pernyataan Siap Maju Seminar Proposal (diisi & ditandatangani Dosen Pembimbing). --}}
            <x-modul1.unduh-template jenis="spm_sempro" :group-id="$group->id" catatan="Diisi dan ditandatangani pembimbing, lalu dilampirkan saat pengajuan seminar." />
            <x-modul1.kesiapan-maju class="mt-4" :group="$group" />
        @endif
    </x-modul1.ruang-kelompok>
</x-layouts::app>
