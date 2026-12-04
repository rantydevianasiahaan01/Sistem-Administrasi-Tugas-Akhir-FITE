{{-- /kelompok/{group}/dokumen (FR-M05-01). $group = GroupSummary. --}}
<x-layouts::app :title="__('Dokumen')">
    <div class="mx-auto w-full max-w-[1120px]">
        <livewire:modul1-documents::group-documents :group-id="$group->id" />
    </div>
</x-layouts::app>
