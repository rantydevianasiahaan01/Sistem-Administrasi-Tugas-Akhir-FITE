{{-- /pengumuman (FR-M00-13). Koordinator TA & BAAF: Kelola Pengumuman (Figma K18/B12); lainnya: daftar (M12/D13). --}}
@php($kelola = auth()->user()->can('create', \App\Modules\Modul1\Features\Announcements\Models\Announcement::class))
<x-layouts::app :title="$kelola ? 'Kelola Pengumuman' : 'Pengumuman'">
    @if ($kelola)
        <livewire:modul1-announcements::manage />
    @else
        <livewire:modul1-announcements::feed />
    @endif
</x-layouts::app>
