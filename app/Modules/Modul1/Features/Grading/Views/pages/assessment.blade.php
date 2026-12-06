{{-- /konfigurasi/{studyProgram}/{period}/penilaian (FR-M01-06). --}}
<x-layouts::app :title="__('Komponen Penilaian')">
    <div class="mx-auto w-full max-w-[1120px]">
        <livewire:modul1-grading::assessment-components :study-program="$studyProgram" :period="$period" />
    </div>
</x-layouts::app>
