{{-- /pengumuman/{announcement} (FR-M00-13 AC4). Hak lihat diperiksa komponen Livewire Show. --}}
<x-layouts::app :title="__('Pengumuman')">
    <div class="mx-auto w-full max-w-[880px]">
        <livewire:modul1-announcements::show :announcement-id="(int) $announcement" />
    </div>
</x-layouts::app>
