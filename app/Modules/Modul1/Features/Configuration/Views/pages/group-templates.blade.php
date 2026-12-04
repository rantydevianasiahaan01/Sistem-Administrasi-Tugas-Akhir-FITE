{{-- /kelompok/{group}/template (FR-M04-10 AC1). $group = GroupSummary. --}}
<x-layouts::app :title="__('Template Form')">
    <div class="mx-auto w-full max-w-[880px]">
        <livewire:modul1-configuration::group-templates :group-id="$group->id" />
    </div>
</x-layouts::app>
