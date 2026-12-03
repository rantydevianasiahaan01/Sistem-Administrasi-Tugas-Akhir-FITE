{{-- /kelompok/{group}/judul (FR-M03-03). Isi halaman di komponen Livewire modul1-titles::group-title. --}}
<x-layouts::app :title="__('Judul Kelompok')">
    <div class="mx-auto w-full max-w-[1120px]">
        <livewire:modul1-titles::group-title :group-id="$group->id" />
    </div>
</x-layouts::app>
