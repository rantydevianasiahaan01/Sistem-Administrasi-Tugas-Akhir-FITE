{{-- /kelompok/{group}/dokumen/{documentSubmission} (FR-M05-01, FR-M05-03). --}}
<x-layouts::app :title="'Dokumen · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="dokumen">
        <livewire:modul1-documents::submission-show :group-id="$group->id" :submission-id="$submission->id" />
    </x-modul1.ruang-kelompok>
</x-layouts::app>
