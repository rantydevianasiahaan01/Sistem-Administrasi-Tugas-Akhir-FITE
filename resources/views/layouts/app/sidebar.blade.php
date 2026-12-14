<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    {{--
        Layout aplikasi Modul 1 (T4-25).
        Figma "figma-proyek": header biru 72 px di atas, sidebar putih 260 px di kiri
        (desktop), area isi lebar maks. 1056 px dengan jarak 62 px dari sidebar,
        footer "Sistem Administrasi TA FITE", bottom navigation di mobile.
        `ciut` = sidebar diciutkan (tombol menu di header), diingat di localStorage.
    --}}
    <body
        class="min-h-screen bg-fite-bg font-sans text-fite-text antialiased"
        x-data="{ mobileSidebarOpen: false, ciut: (() => { try { return localStorage.getItem('fite-sidebar-ciut') === '1' } catch (e) { return false } })() }"
        x-init="$watch('ciut', v => { try { localStorage.setItem('fite-sidebar-ciut', v ? '1' : '0') } catch (e) {} })"
        x-on:fite-toggle-mobile-sidebar.window="mobileSidebarOpen = !mobileSidebarOpen"
        x-on:keydown.escape.window="mobileSidebarOpen = false"
    >
        <x-modul1.app-header />

        {{-- Drawer sidebar untuk layar kecil (< 1024px) saat tombol menu ditekan (dari layout Kelompok 5, PR #56).
             Di dalam drawer sidebar selalu lebar penuh (tidak ikut state `ciut`). --}}
        <div
            x-show="mobileSidebarOpen"
            style="display: none;"
            class="fixed inset-0 top-16 z-40 flex lg:hidden"
            role="dialog"
            aria-modal="true"
            aria-label="Menu navigasi"
        >
            <div class="fixed inset-0 top-16 bg-black/35" x-on:click="mobileSidebarOpen = false"></div>
            <aside x-data="{ ciut: false }" class="relative z-10 h-full w-[260px] max-w-[82vw] overflow-y-auto border-e border-fite-border bg-white shadow-xl">
                <x-modul1.sidebar-nav class="min-h-full" />
            </aside>
        </div>

        <div class="flex">
            <aside class="sticky top-[72px] hidden h-[calc(100dvh-72px)] shrink-0 overflow-y-auto border-e border-fite-border bg-white lg:block">
                <x-modul1.sidebar-nav class="min-h-full" />
            </aside>

            <div class="flex min-h-[calc(100dvh-72px)] min-w-0 flex-1 flex-col pb-24 lg:pb-0">
                <div class="fite-konten flex-1">
                    {{ $slot }}
                </div>

                <footer class="mx-auto w-full max-w-[1180px] px-4 pt-6 pb-8 text-[12.5px] leading-[18px] sm:px-6 lg:px-[62px]">
                    <p class="text-fite-text">Sistem Administrasi TA FITE</p>
                    <p class="text-fite-text-secondary">Institut Teknologi Del · Tahun Akademik {{ \App\Shared\Support\TahunAkademik::label() }}</p>
                </footer>
            </div>
        </div>

        <x-modul1.bottom-nav />

        {{-- Indikator memuat (resources/js/navigasi.js): bilah proses aksi + status untuk pembaca layar. --}}
        <div id="fite-proses" aria-hidden="true"></div>
        <p id="fite-status-navigasi" class="sr-only" role="status" aria-live="polite"></p>

        {{-- Notifikasi toast untuk hasil setiap aksi (resources/js/realtime.js, masukan 7 Des 2026 no. 1). --}}
        <flux:toast position="top end" class="pt-16 lg:pt-[72px]" />

        @fluxScripts
    </body>
</html>
