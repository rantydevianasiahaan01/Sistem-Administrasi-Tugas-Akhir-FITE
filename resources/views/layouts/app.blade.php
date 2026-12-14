{{--
    Layout halaman Modul 1 yang butuh login. Pemakaian: <x-layouts::app title="Judul">...</x-layouts::app>
    Figma "figma-proyek": isi halaman lebar maks. 1056 px, mulai 62 px dari tepi sidebar
    dan 32 px di bawah header.
--}}
<x-layouts::app.sidebar :title="$title ?? null">
    <main class="mx-auto w-full max-w-[1180px] px-4 pt-6 sm:px-6 lg:px-[62px] lg:pt-8">
        {{ $slot }}
    </main>
</x-layouts::app.sidebar>
