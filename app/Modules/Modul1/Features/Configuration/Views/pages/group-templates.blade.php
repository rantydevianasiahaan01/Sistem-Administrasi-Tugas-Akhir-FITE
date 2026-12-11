{{-- /kelompok/{group}/template (FR-M04-10 AC1). $group = GroupSummary. Tidak punya tab sendiri: dibuka dari Ringkasan. --}}
<x-layouts::app :title="'Template form · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="">
        <livewire:modul1-configuration::group-templates :group-id="$group->id" />
    </x-modul1.ruang-kelompok>
</x-layouts::app>
