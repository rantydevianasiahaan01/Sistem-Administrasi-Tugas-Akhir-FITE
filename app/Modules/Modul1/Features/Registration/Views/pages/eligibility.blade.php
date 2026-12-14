{{-- /konfigurasi/{studyProgram}/{period}/syarat-kelayakan (FR-M01-05). --}}
<x-layouts::app :title="__('Syarat Kelayakan')">
    <div class="mx-auto w-full max-w-[1120px]">
        <livewire:modul1-registration::eligibility-requirements :study-program="$studyProgram" :period="$period" />
    </div>
</x-layouts::app>
