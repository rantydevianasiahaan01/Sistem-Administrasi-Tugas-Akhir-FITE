{{--
    Halaman login FITE (FR-M00-01). Porting dari feat/profil-modul1 (T4-28).
    Figma "figma-proyek" > 00 · Login (desktop) dan 📱 00 · Login. State Error, Loading,
    Akun nonaktif, dan Rate limit tetap dari desain sebelumnya (T4-28).
    Form dikirim ke Fortify (POST route('login.store')); autentikasi oleh AccountAuthenticator,
    batas percobaan oleh limiter `login` (5/menit). Pesan error sudah berbahasa Indonesia.
--}}
@php
    $pesan = $errors->first('username') ?: $errors->first('password');
    $terkunci = str_starts_with($pesan, 'Terlalu banyak percobaan');
    $salahKredensial = $pesan === \App\Modules\Modul1\Features\Auth\Services\AccountAuthenticator::FAILED;
    // Kartu "Akun uji (khusus demo)" hanya di APP_ENV=local (akun dari DemoUserSeeder).
    $akunDemo = app()->environment('local') ? config('modul1.demo_accounts', []) : [];
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head', ['title' => 'Masuk'])
    </head>
    <body class="min-h-screen bg-gradient-to-b from-[#E6F0FB] to-white font-sans antialiased">
        <main class="mx-auto flex min-h-screen w-full max-w-[452px] flex-col justify-center px-4 py-10">

            {{-- Identitas Institut Teknologi Del --}}
            <div class="mb-5 flex flex-col items-center text-center">
                <x-modul1.logo class="h-16 w-14 object-contain" />
                <p class="mt-4 text-[13px] font-semibold leading-4 text-[#45556C]">Institut Teknologi Del</p>
                <h1 class="mt-3 text-[22px] font-semibold leading-[27px] text-fite-heading">Sistem Administrasi TA FITE</h1>
            </div>

            {{-- Card login (420 px, padding 32, radius 12) --}}
            <div class="rounded-xl border border-fite-border bg-white shadow-fite-card px-6 pt-8 pb-7 shadow-fite-card sm:px-8">
                <h2 class="text-2xl font-semibold leading-[29px] tracking-[-0.24px] text-fite-heading">Masuk ke Sistem</h2>
                <p class="mt-2 text-sm leading-[17px] text-fite-text-secondary">Gunakan akun institusi Anda.</p>

                @if (session('status'))
                    <p class="mt-4 rounded-lg bg-[#F0FDF4] px-3 py-2 text-sm text-[#016630]">{{ session('status') }}</p>
                @endif

                <form
                    method="POST" action="{{ route('login.store') }}" class="mt-6 flex flex-col"
                    x-data="{ lihat: false, proses: false }" x-on:submit="proses = true"
                >
                    @csrf

                    {{-- Nama pengguna --}}
                    <label for="username" class="text-[13px] font-medium leading-4 text-fite-text">Nama pengguna</label>
                    <input
                        id="username" name="username" value="{{ old('username') }}" type="text"
                        placeholder="NIM / NIP" autocomplete="username" required autofocus
                        @if ($pesan) aria-invalid="true" aria-describedby="pesan-login" @endif
                        @class([
                            'mt-2 h-10 w-full rounded-lg border bg-white px-3 text-sm text-fite-text placeholder:text-fite-placeholder focus:border-fite-primary focus:ring-2 focus:ring-fite-primary/20 focus:outline-none',
                            'border-fite-danger' => $salahKredensial,
                            'border-fite-input' => ! $salahKredensial,
                        ])
                    />

                    {{-- Kata sandi --}}
                    <label for="password" class="mt-[19px] text-[13px] font-medium leading-4 text-fite-text">Kata sandi</label>
                    <div @class([
                        'mt-2 flex h-10 items-center gap-2 rounded-lg border bg-white ps-3 pe-1 focus-within:border-fite-primary focus-within:ring-2 focus-within:ring-fite-primary/20',
                        'border-fite-danger' => $salahKredensial,
                        'border-fite-input' => ! $salahKredensial,
                    ])>
                        <input
                            id="password" name="password" :type="lihat ? 'text' : 'password'" type="password"
                            placeholder="Masukkan kata sandi" autocomplete="current-password" required
                            class="h-full min-w-0 flex-1 bg-transparent text-sm text-fite-text placeholder:text-fite-placeholder focus:outline-none"
                        />
                        <button type="button" x-on:click="lihat = !lihat"
                            class="h-8 shrink-0 rounded-md px-2 text-xs font-semibold text-fite-primary hover:bg-fite-tint"
                            :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            x-text="lihat ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</button>
                    </div>
                    @if ($pesan)
                        <p id="pesan-login" class="mt-2 text-[13px] leading-5 text-fite-danger" role="alert">{{ $pesan }}</p>
                    @endif

                    <button
                        type="submit" :disabled="proses || {{ $terkunci ? 'true' : 'false' }}"
                        class="mt-6 flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-fite-primary text-sm font-semibold text-white hover:bg-fite-primary-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:bg-fite-disabled disabled:text-fite-text-secondary"
                    >
                        <svg x-show="proses" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25" />
                            <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                        </svg>
                        <span x-text="proses ? 'Memproses…' : 'Masuk'">Masuk</span>
                    </button>

                    <p class="mt-5 text-center text-[12.5px] leading-4 text-fite-text-secondary">Lupa kata sandi? Hubungi BAAF.</p>
                </form>
            </div>

            <p class="mt-6 text-center text-[12.5px] leading-4 text-fite-text-secondary">Fakultas Informatika &amp; Teknik Elektro</p>

            @if ($akunDemo)
                {{-- Figma: kartu "Akun uji (khusus demo) · indeks" (56 px), hanya untuk demo lokal --}}
                <details class="group mt-4 rounded-xl border border-fite-border bg-white shadow-fite-card">
                    <summary class="flex h-14 cursor-pointer list-none items-center px-[30px] text-[13px] font-medium text-fite-text">
                        Akun uji (khusus demo)&nbsp;·&nbsp;<span class="text-fite-primary">indeks</span>
                    </summary>
                    <ul class="border-t border-fite-divider px-[30px] py-3 text-[13px] text-fite-text-secondary">
                        @foreach ($akunDemo as $username => $akun)
                            <li class="flex justify-between gap-3 py-1">
                                <span class="font-medium text-fite-text">{{ $username }}</span>
                                <span>{{ config('modul1.roles.'.$akun['role'], $akun['role']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </main>

        @fluxScripts
    </body>
</html>
