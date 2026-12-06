{{-- /kelompok/{group}/dokumen/{documentSubmission} (FR-M05-01, FR-M05-03). --}}
<x-layouts::app :title="__('Dokumen')">
    <div class="mx-auto w-full max-w-[960px]">
        <livewire:modul1-documents::submission-show :group-id="$group->id" :submission-id="$submission->id" />
    </div>
</x-layouts::app>
