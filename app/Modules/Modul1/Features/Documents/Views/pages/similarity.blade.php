{{-- /kelompok/{group}/similarity (FR-M05-04). --}}
<x-layouts::app :title="__('Similarity')">
    <div class="mx-auto w-full max-w-[1120px]">
        <livewire:modul1-documents::similarity-checks :group-id="$group->id" />
    </div>
</x-layouts::app>
