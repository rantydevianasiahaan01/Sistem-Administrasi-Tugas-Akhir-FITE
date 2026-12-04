{{-- /konfigurasi/{studyProgram}/{period}/dokumen-wajib (FR-M01-04). --}}
<x-layouts::app :title="__('Dokumen Wajib')">
    <div class="mx-auto w-full max-w-[1120px]">
        <livewire:modul1-configuration::required-documents :study-program="$studyProgram" :period="$period" />
    </div>
</x-layouts::app>
