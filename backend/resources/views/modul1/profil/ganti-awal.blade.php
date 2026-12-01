<!DOCTYPE html>
{{-- T4-28: Ganti kata sandi sementara. Wireframe: S2 · Ganti Kata Sandi Pertama; gaya: FITE M1. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => 'Ganti kata sandi sementara'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-fite-bg p-4 font-sans text-fite-text antialiased">
        <main class="w-full max-w-[420px] rounded-xl border border-fite-border bg-white p-6 shadow-[0_4px_8px_rgba(26,43,77,0.06)]">
            <div class="flex items-center gap-3">
                <x-modul1.logo class="size-9" />
                <span class="text-sm font-semibold">Sistem Administrasi TA FITE</span>
            </div>

            <h1 class="mt-6 text-xl font-semibold">Ganti kata sandi sementara</h1>
            <p class="mt-2 text-sm text-fite-text-secondary">Anda masuk dengan kata sandi sementara. Buat kata sandi baru sebelum melanjutkan.</p>

            <form
                method="POST" action="{{ route('modul1.kata-sandi-awal.update') }}" class="mt-5 space-y-4"
                x-data="{ baru: '', ulang: '', lihat: false }"
            >
                @csrf
                @method('PUT')

                <div>
                    <label for="password" class="text-sm font-medium">Kata sandi baru</label>
                    <input id="password" name="password" x-model="baru" :type="lihat ? 'text' : 'password'" type="password" autocomplete="new-password" required
                        class="mt-1 h-11 w-full rounded-lg border {{ $errors->has('password') ? 'border-fite-danger' : 'border-fite-border' }} px-3 text-sm focus:border-fite-primary focus:outline-none focus:ring-2 focus:ring-fite-primary/30" />
                    @error('password') <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="text-sm font-medium">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" x-model="ulang" :type="lihat ? 'text' : 'password'" type="password" autocomplete="new-password" required
                        class="mt-1 h-11 w-full rounded-lg border border-fite-border px-3 text-sm focus:border-fite-primary focus:outline-none focus:ring-2 focus:ring-fite-primary/30" />
                </div>

                <label class="flex items-center gap-2 text-sm text-fite-text-secondary">
                    <input type="checkbox" x-model="lihat" class="size-4 rounded border-fite-border" /> Tampilkan kata sandi
                </label>

                {{-- Syarat kata sandi (dicek langsung saat mengetik) --}}
                <div>
                    <p class="text-sm font-medium">Syarat kata sandi</p>
                    <ul class="mt-2 space-y-1.5 text-sm">
                        @foreach ([
                            ['baru.length >= 8', 'Minimal 8 karakter'],
                            ['/[A-Za-z]/.test(baru) && /[0-9]/.test(baru)', 'Ada huruf dan angka'],
                            ["baru !== '' && baru === ulang", 'Kedua isian sama'],
                        ] as [$cek, $teks])
                            <li class="flex items-center gap-2" :class="({{ $cek }}) ? 'text-fite-success' : 'text-fite-text-secondary'">
                                <flux:icon.check-circle x-show="{{ $cek }}" variant="solid" class="size-4" />
                                <span x-show="!({{ $cek }})" class="size-4 rounded-full border border-fite-border"></span>
                                {{ $teks }}
                            </li>
                        @endforeach
                        <li class="flex items-center gap-2 text-fite-text-secondary">
                            <span class="size-4 rounded-full border border-fite-border"></span> Berbeda dari kata sandi sementara (dicek saat disimpan)
                        </li>
                    </ul>
                </div>

                <x-ui.button type="submit" class="w-full">Simpan dan lanjutkan</x-ui.button>
            </form>

            <p class="mt-4 text-xs text-fite-text-secondary">Halaman ini tidak bisa dilewati. Setelah berhasil, Anda diarahkan ke Beranda.</p>

            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="text-xs font-medium text-fite-primary hover:underline">Keluar</button>
            </form>
        </main>

        @fluxScripts
    </body>
</html>
