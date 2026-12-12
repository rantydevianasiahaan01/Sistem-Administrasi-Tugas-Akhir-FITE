{{-- /kelompok/{group}/judul · tab Usulan Judul ruang kelompok (FR-M03-03). Isi di komponen Livewire modul1-titles::group-title. --}}
<x-layouts::app :title="'Usulan judul · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="usulan">
        <livewire:modul1-titles::group-title :group-id="$group->id" />
    </x-modul1.ruang-kelompok>
</x-layouts::app>
