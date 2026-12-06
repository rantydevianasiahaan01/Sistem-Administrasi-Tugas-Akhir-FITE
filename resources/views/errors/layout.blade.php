{{-- Halaman error bersama (403, 404, 419, 429, 500, 503) dengan identitas Institut Teknologi Del. --}}
<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body class="min-h-screen bg-gradient-to-b from-[#E6F0FB] to-white font-sans antialiased">
        <main class="mx-auto flex min-h-screen w-full max-w-[480px] flex-col items-center justify-center px-6 py-10 text-center">
            <x-modul1.logo class="h-20 drop-shadow-sm" />
            <p class="mt-4 text-[13px] font-semibold text-[#45556C]">Sistem Administrasi TA FITE</p>

            <p class="mt-8 text-6xl font-bold tracking-tight text-fite-primary">{{ $code }}</p>
            <h1 class="mt-3 text-[22px] font-semibold text-fite-text">{{ $title }}</h1>
            <p class="mt-2 text-sm leading-6 text-fite-text-secondary">{{ $message }}</p>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ url('/dashboard') }}" class="inline-flex h-10 items-center rounded-lg bg-fite-primary px-5 text-sm font-semibold text-white hover:bg-fite-primary-dark">Kembali ke Beranda</a>
                <a href="javascript:history.back()" class="inline-flex h-10 items-center rounded-lg border border-fite-primary px-5 text-sm font-semibold text-fite-primary hover:bg-fite-nav-active">Halaman sebelumnya</a>
            </div>
        </main>
    </body>
</html>
