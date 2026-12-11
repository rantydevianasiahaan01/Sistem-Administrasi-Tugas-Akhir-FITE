{{--
    /kelompok/{group}/dokumen · tab Dokumen ruang kelompok (FR-M05-01; HTML v6: Stack Dokumen per kegiatan asesmen ·
    Turnitin & GenAI · Formulir bimbingan · Kesiapan maju). Bagian kedua dst. hanya untuk anggota, pembimbing, dan Koordinator.
--}}
<x-layouts::app :title="'Dokumen · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="dokumen">
        <livewire:modul1-documents::group-documents :group-id="$group->id" />

        @if ($actor->canView() && $group->supervisorsPublished)
            <section class="mt-10 border-t border-fite-border pt-8">
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Turnitin & GenAI</h2>
                <p class="mt-1 text-[13px] text-fite-text-secondary">Hasil cek similarity per dokumen beserta buktinya. Hasil di atas batas tetap tersimpan dengan peringatan; Koordinator TA memvalidasi.</p>
                <div class="mt-4"><livewire:modul1-documents::similarity-checks :group-id="$group->id" :tertanam="true" /></div>
            </section>

            @if (Route::has('m1.groups.guidance-forms'))
                <section class="mt-10 border-t border-fite-border pt-8">
                    <h2 class="mb-4 text-[17px] font-semibold leading-[21px] text-fite-heading">Formulir bimbingan</h2>
                    <livewire:modul1-guidance::guidance-forms :group-id="$group->id" :standalone="false" />
                </section>
            @endif

            @unless ($actor->isStudent())
                <section class="mt-10 border-t border-fite-border pt-8">
                    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Kesiapan maju</h2>
                    <x-modul1.kesiapan-maju class="mt-3" :group="$group" />
                </section>
            @endunless
        @endif
    </x-modul1.ruang-kelompok>
</x-layouts::app>
