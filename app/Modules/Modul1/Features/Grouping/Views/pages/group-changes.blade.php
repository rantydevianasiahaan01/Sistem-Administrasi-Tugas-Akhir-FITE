{{-- /kelompok/{group}/perubahan · tab Pengajuan Perubahan ruang kelompok (FR-M03-09). --}}
<x-layouts::app :title="'Pengajuan perubahan · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="pengajuan">
        <livewire:modul1-grouping::group-change-form :group-id="$group->id" />
    </x-modul1.ruang-kelompok>
</x-layouts::app>
