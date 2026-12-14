{{-- /konfigurasi/{studyProgram}/{period}/skala-nilai (FR-M01-07). --}}
<x-layouts::app :title="__('Skala Nilai')">
    <div class="mx-auto w-full max-w-[1120px]">
        <livewire:modul1-grading::grade-scale :study-program="$studyProgram" :period="$period" />
    </div>
</x-layouts::app>
