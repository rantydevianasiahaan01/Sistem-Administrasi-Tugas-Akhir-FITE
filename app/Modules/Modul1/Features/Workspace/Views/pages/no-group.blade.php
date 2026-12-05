{{-- /kelompok-saya bila mahasiswa belum dipetakan ke kelompok (FR-M03-11). --}}
<x-layouts::app :title="__('Kelompok Saya')">
    <div class="mx-auto w-full max-w-[1120px] space-y-6">
        <x-ui.page-header title="Kelompok Saya" />
        <x-ui.empty-state title="Anda belum punya kelompok" description="Kelompok dibentuk Koordinator TA dari mahasiswa yang pendaftarannya sudah berstatus Layak." />
    </div>
</x-layouts::app>
