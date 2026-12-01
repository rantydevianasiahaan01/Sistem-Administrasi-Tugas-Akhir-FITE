{{--
    Halaman login FITE (menggantikan tampilan bawaan Laravel).
    Figma "KELOMPOK 4": Login desktop/mobile · Default, Error, Loading, Akun nonaktif, Rate limit.
    Alur login tetap Fortify: POST route('login.store') dengan field sesuai config('fortify.username').
--}}
@php
    $field = config('fortify.username', 'email');
    $pakaiUsername = $field !== 'email';

    // Pesan error Fortify diterjemahkan sesuai teks di Figma.
    $pesan = $errors->first($field) ?: $errors->first('password');
    $terkunci = false;
    if ($pesan) {
        if ($pesan === __('auth.failed')) {
            $pesan = $pakaiUsername ? 'Username atau kata sandi salah' : 'Email atau kata sandi salah';
        } elseif (preg_match('/(\d+)\s*(second|detik)/i', $pesan, $m) && str_contains(strtolower($pesan), 'many')) {
            $pesan = "Terlalu banyak percobaan. Coba lagi dalam {$m[1]} detik";
            $terkunci = true;
        }
    }
    $salahKredensial = $pesan && ! $terkunci && ! str_contains(strtolower($pesan), 'tidak aktif');
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head', ['title' => 'Masuk'])
    </head>
    <body class="min-h-screen bg-gradient-to-b from-[#E7F1FE] via-[#F6FAFF] via-65% to-white font-sans antialiased">
        <main class="mx-auto flex min-h-screen w-full max-w-[420px] flex-col justify-center gap-7 px-4 py-10">

            {{-- Identitas Institut Teknologi Del --}}
            <div class="flex flex-col items-center gap-3 text-center">
                <x-modul1.logo class="h-[65px] w-[60px] object-contain" />
                <p class="text-sm font-semibold leading-5 text-[#34516F]">Institut Teknologi Del</p>
                <h1 class="text-[22px] font-semibold leading-[30px] text-[#172B4D]">Sistem Administrasi TA FITE</h1>
            </div>

            {{-- Card login --}}
            <div class="flex flex-col gap-6 rounded-2xl border border-[#E1E9F3] bg-white p-6 shadow-[0_12px_18px_rgba(34,76,128,0.08)] sm:p-8">
                <div class="space-y-2">
                    <h2 class="text-2xl font-semibold leading-8 text-[#172B4D]">Masuk ke Sistem</h2>
                    <p class="text-sm leading-5 text-[#52647B]">Gunakan akun institusi Anda.</p>
                </div>

                @if (session('status'))
                    <p class="rounded-lg bg-[#E6F4EA] px-3 py-2 text-sm text-[#1E7B34]">{{ session('status') }}</p>
                @endif

                <form
                    method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6"
                    x-data="{ lihat: false, proses: false }" x-on:submit="proses = true"
                >
                    @csrf

                    <div class="flex flex-col gap-5">
                        {{-- Username / email --}}
                        <div class="flex flex-col gap-2">
                            <label for="{{ $field }}" class="text-sm font-medium leading-5 text-[#172B4D]">{{ $pakaiUsername ? 'Username' : 'Email' }}</label>
                            <input
                                id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}"
                                type="{{ $pakaiUsername ? 'text' : 'email' }}"
                                placeholder="{{ $pakaiUsername ? 'NIM / NIP' : 'nama@del.ac.id' }}"
                                autocomplete="username" required autofocus
                                @class([
                                    'h-12 w-full rounded-lg border bg-white px-3.5 text-[15px] leading-[22px] text-[#172B4D] placeholder:text-[#52647B] focus:border-2 focus:border-[#1458B8] focus:px-[13px] focus:outline-none',
                                    'border-[#B42318]' => $salahKredensial,
                                    'border-[#7B8FA9]' => ! $salahKredensial,
                                ])
                            />
                        </div>

                        {{-- Password --}}
                        <div class="flex flex-col gap-2">
                            <label for="password" class="text-sm font-medium leading-5 text-[#172B4D]">Password</label>
                            <div @class([
                                'flex h-12 items-center gap-2 rounded-lg border bg-white ps-3.5 pe-0.5 focus-within:border-2 focus-within:border-[#1458B8] focus-within:ps-[13px]',
                                'border-[#B42318]' => $salahKredensial,
                                'border-[#7B8FA9]' => ! $salahKredensial,
                            ])>
                                <input
                                    id="password" name="password" :type="lihat ? 'text' : 'password'" type="password"
                                    placeholder="Masukkan kata sandi" autocomplete="current-password" required
                                    class="h-full min-w-0 flex-1 bg-transparent text-[15px] leading-[22px] text-[#172B4D] placeholder:text-[#52647B] focus:outline-none"
                                />
                                <button type="button" x-on:click="lihat = !lihat"
                                    class="h-11 w-[88px] shrink-0 rounded-md text-xs font-semibold leading-[18px] text-[#1458B8] hover:bg-[#E8F2FF]"
                                    x-text="lihat ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</button>
                            </div>
                            @if ($pesan)
                                <p class="text-sm leading-5 text-[#B42318]" role="alert">{{ $pesan }}</p>
                            @endif
                        </div>
                    </div>

                    <button
                        type="submit" :disabled="proses || {{ $terkunci ? 'true' : 'false' }}"
                        class="flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-[#1458B8] text-[15px] font-semibold leading-[22px] text-white hover:bg-[#0F4A9C] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1458B8] disabled:cursor-not-allowed disabled:bg-[#E1E7EF] disabled:text-[#52647B]"
                    >
                        <svg x-show="proses" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25" />
                            <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                        </svg>
                        <span x-text="proses ? 'Memproses…' : 'Masuk'">Masuk</span>
                    </button>

                    <p class="text-center text-[13px] leading-5 text-[#52647B]">Lupa kata sandi? Hubungi BAAF.</p>
                </form>
            </div>

            <p class="text-center text-xs leading-[18px] text-[#52647B]">Fakultas Informatika &amp; Teknik Elektro</p>
        </main>

        @fluxScripts
    </body>
</html>
