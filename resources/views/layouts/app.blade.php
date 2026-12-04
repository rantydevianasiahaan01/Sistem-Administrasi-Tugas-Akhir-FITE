{{-- Layout halaman Modul 1 yang butuh login. Pemakaian: <x-layouts::app title="Judul">...</x-layouts::app> --}}
<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
