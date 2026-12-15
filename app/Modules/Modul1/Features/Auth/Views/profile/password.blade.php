<!DOCTYPE html>
{{--
    Ganti kata sandi (FR-M00-01 AC4–AC5). Bila must_change_password = true, halaman ini wajib dan
    tidak bisa dilewati (EnsurePasswordIsChanged). Porting dari S2 · Ganti Kata Sandi Pertama (T4-28).
--}}
<html lang="id">
    <head>
        @include('partials.head', ['title' => $forced ? 'Ganti kata sandi sementara' : 'Ganti kata sandi'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-fite-bg p-4 font-sans text-fite-text antialiased">
        <main class="w-full max-w-[420px] rounded-xl border border-fite-border bg-white shadow-fite-card p-6 shadow-fite-card">
            <div class="flex items-center gap-3">
                <x-modul1.logo class="h-10" />
                <span class="text-sm font-semibold">Sistem Administrasi TA FITE</span>
            </div>

            @if (session('warning') || $forced)
                <div role="alert" class="mt-4 rounded-lg border border-[#F0B100] bg-[#FFFBEB] px-3 py-2.5 text-[13px] leading-5 text-[#7B3306]">
                    {{ session('warning') ?? \App\Shared\Http\Middleware\EnsurePasswordIsChanged::MESSAGE }}
                </div>
            @endif

            @if ($forced)
                <h1 class="mt-6 text-xl font-semibold">Ganti kata sandi sementara</h1>
                <p class="mt-2 text-sm text-fite-text-secondary">Anda masuk dengan kata sandi sementara dari BAAF. Buat kata sandi baru sebelum melanjutkan.</p>
            @else
                <h1 class="mt-6 text-xl font-semibold">Ganti kata sandi</h1>
                <p class="mt-2 text-sm text-fite-text-secondary">Sesi di perangkat lain akan diakhiri setelah kata sandi diganti.</p>
            @endif

            @include('modul1-auth::profile.partials.password-form', ['submitLabel' => $forced ? 'Simpan dan lanjutkan' : 'Simpan', 'fullWidth' => true])

            @if ($forced)
                <p class="mt-4 text-xs text-fite-text-secondary">Halaman ini tidak bisa dilewati. Setelah berhasil, Anda diarahkan ke Beranda.</p>
            @else
                <a href="{{ route('m1.profile.show') }}" class="mt-4 inline-block text-xs font-medium text-fite-primary hover:underline">Kembali ke Profil</a>
            @endif

            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="text-xs font-medium text-fite-primary hover:underline">Keluar</button>
            </form>
        </main>

        @fluxScripts
    </body>
</html>
