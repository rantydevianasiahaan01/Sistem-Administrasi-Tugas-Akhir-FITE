{{-- /kelompok/{group}/kesiapan (FR-M05-08). Sejak v6 kesiapan maju tampil di tab Ringkasan dan Dokumen; halaman ini tetap
     ada untuk tautan langsung (notifikasi, Modul 2) dan memakai komponen yang sama. --}}
<x-layouts::app :title="'Kesiapan maju · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="">
        @if (! $group->supervisorsPublished)
            <x-ui.empty-state icon="lock-closed" title="Kesiapan maju belum aktif" description="Aktif setelah pembimbing dipublikasikan (tahap c)." />
        @else
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Kesiapan maju</h2>
            {{-- Template resmi Surat Pernyataan Siap Maju Seminar Proposal (diisi & ditandatangani Dosen Pembimbing). --}}
            <x-modul1.unduh-template class="mt-3" jenis="spm_sempro" :group-id="$group->id" catatan="Diisi dan ditandatangani Dosen Pembimbing setelah syarat Seminar Proposal terpenuhi, lalu dilampirkan saat pengajuan seminar." />
            <x-modul1.kesiapan-maju class="mt-5" :group="$group" />
        @endif
    </x-modul1.ruang-kelompok>
</x-layouts::app>
