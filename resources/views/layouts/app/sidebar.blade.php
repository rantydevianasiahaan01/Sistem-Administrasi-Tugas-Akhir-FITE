<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    {{--
        Layout aplikasi terintegrasi FITE (Modul 1 & Modul 2).
        Header biru global di atas, sidebar putih 260 px di kiri (desktop) + drawer mobile, bottom navigation di layar kecil.
    --}}
    <body
        x-data="{ mobileSidebarOpen: false }"
        x-on:fite-toggle-mobile-sidebar.window="mobileSidebarOpen = !mobileSidebarOpen"
        x-on:keydown.escape.window="mobileSidebarOpen = false"
        class="min-h-screen bg-fite-bg font-sans text-fite-text antialiased"
    >
        <x-modul1.app-header />

        {{-- Drawer Sidebar untuk layar kecil (< 1024px) saat tombol hamburger ditekan --}}
        <div
            x-show="mobileSidebarOpen"
            style="display: none;"
            class="fixed inset-0 top-16 z-40 flex md:top-[72px] lg:hidden"
            role="dialog"
            aria-modal="true"
            aria-label="Menu navigasi"
        >
            <div class="fixed inset-0 top-16 bg-black/35 md:top-[72px]" x-on:click="mobileSidebarOpen = false"></div>
            <aside class="relative z-10 h-full w-[260px] max-w-[82vw] overflow-y-auto border-e border-fite-border bg-white shadow-xl">
                <x-modul1.sidebar-nav class="min-h-full" />
            </aside>
        </div>

        <div class="flex">
            <aside class="sticky top-16 hidden h-[calc(100dvh-64px)] shrink-0 overflow-y-auto border-e border-fite-border bg-white md:top-[72px] md:h-[calc(100dvh-72px)] lg:block">
                <x-modul1.sidebar-nav class="min-h-full" />
            </aside>

            <div class="min-w-0 flex-1 pb-24 lg:pb-0">
                {{ $slot }}
            </div>
        </div>

        <x-modul1.bottom-nav />

        @fluxScripts
    </body>
</html>
