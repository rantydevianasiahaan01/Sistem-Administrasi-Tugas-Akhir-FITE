<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    {{--
        Layout aplikasi Modul 1 (T4-25).
        Figma "KELOMPOK 4": header biru global di atas, sidebar putih 260 px
        di kiri (desktop), bottom navigation di mobile.
    --}}
    <body class="min-h-screen bg-fite-bg font-sans text-fite-text antialiased">
        <x-modul1.app-header />

        <div class="flex">
            <aside class="sticky top-[72px] hidden h-[calc(100dvh-72px)] shrink-0 overflow-y-auto border-e border-fite-border bg-white lg:block">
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
