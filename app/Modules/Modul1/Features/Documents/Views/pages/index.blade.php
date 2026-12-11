{{-- /kelompok/{group}/dokumen (FR-M05-01). $group = GroupSummary. --}}
<x-layouts::app :title="'Dokumen · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="dokumen">
        <livewire:modul1-documents::group-documents :group-id="$group->id" />
    </x-modul1.ruang-kelompok>
</x-layouts::app>
