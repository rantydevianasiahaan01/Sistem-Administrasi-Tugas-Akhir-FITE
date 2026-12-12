{{--
    /kelompok/{group}/dokumen · tab Dokumen ruang kelompok (FR-M05-01; HTML v6: Stack Dokumen per kegiatan asesmen ·
    Turnitin & GenAI · Formulir bimbingan · Kesiapan maju). Bagian kedua dst. hanya untuk anggota, pembimbing, dan Koordinator.
--}}
<x-layouts::app :title="'Dokumen · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="dokumen">
        <livewire:modul1-documents::group-documents :group-id="$group->id" />

        @if ($actor->canView() && $group->supervisorsPublished)
            {{-- 12 Des 2026: Turnitin & GenAI berupa kartu berjudul (judul dan keterangan di dalam komponen). --}}
            <div class="mt-6"><livewire:modul1-documents::similarity-checks :group-id="$group->id" :tertanam="true" /></div>

            @if (Route::has('m1.groups.guidance-forms'))
                <div class="mt-6"><livewire:modul1-guidance::guidance-forms :group-id="$group->id" :standalone="false" /></div>
            @endif

            @unless ($actor->isStudent())
                <x-modul1.kesiapan-maju class="mt-6" :group="$group" />
            @endunless
        @endif
    </x-modul1.ruang-kelompok>
</x-layouts::app>
