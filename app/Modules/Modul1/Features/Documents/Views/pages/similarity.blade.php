{{-- /kelompok/{group}/similarity (FR-M05-04). --}}
<x-layouts::app :title="'Similarity · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="dokumen">
        <livewire:modul1-documents::similarity-checks :group-id="$group->id" />
    </x-modul1.ruang-kelompok>
</x-layouts::app>
