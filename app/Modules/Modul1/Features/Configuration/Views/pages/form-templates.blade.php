{{-- /konfigurasi/{studyProgram}/{period}/template-form (FR-M04-10). --}}
<x-layouts::app :title="__('Template Form')">
    <div class="mx-auto w-full max-w-[1120px]">
        <livewire:modul1-configuration::form-templates :study-program="$studyProgram" :period="$period" />
    </div>
</x-layouts::app>
