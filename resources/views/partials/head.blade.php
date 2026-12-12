<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

{{-- Ikon Institut Teknologi Del (tab browser, bookmark, layar utama ponsel) --}}
<link rel="icon" href="/favicon.ico" sizes="16x16 32x32 48x48">
<link rel="icon" href="/favicon-32.png" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<meta name="theme-color" content="#0066CC">
@auth
    {{-- Lama sesi idle (menit) untuk peringatan sebelum sesi berakhir (NFR-08, resources/js/sesi.js). --}}
    <meta name="fite-sesi-menit" content="{{ (int) config('session.lifetime') }}">
    {{-- Sumber angka lencana sidebar terbaru (resources/js/lencana-menu.js). --}}
    @if (Route::has('m1.menu.badges'))
        <meta name="menu-lencana-url" content="{{ route('m1.menu.badges') }}">
    @endif
@endauth

@include('partials.tema')

@vite(['resources/css/app.css', 'resources/js/app.js'])
