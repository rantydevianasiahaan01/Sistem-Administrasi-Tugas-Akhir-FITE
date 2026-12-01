{{-- T4-28: Profil Saya + Ubah kata sandi. Wireframe: D4 · Profil Dosen; gaya: FITE M1. --}}
<x-layouts::app :title="__('Profil Saya')">
    <div class="mx-auto w-full max-w-[1120px] space-y-6">

        <div class="space-y-2">
            <p class="text-xs font-semibold uppercase tracking-wide text-fite-primary">{{ $roleLabel }} · TA 2026/2027</p>
            <h1 class="text-2xl font-semibold leading-8 text-fite-text">Profil Saya</h1>
            <p class="text-sm text-fite-text-secondary">Informasi akun dan keamanan kata sandi.</p>
        </div>

        <x-ui.alert />

        @if ($wajibGanti)
            <x-ui.alert variant="warning" heading="Kata sandi sementara">
                Anda masih memakai kata sandi sementara. Segera ganti kata sandi di bawah.
            </x-ui.alert>
        @endif

        {{-- Informasi profil (hanya baca; perubahan data lewat BAAF) --}}
        <section class="rounded-xl border border-fite-border bg-white p-6">
            <h2 class="text-lg font-semibold text-fite-text">Informasi profil</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach ([
                    'Nama lengkap' => $user->name,
                    'NIM / NIP' => $identitas,
                    'Program studi' => $prodi,
                    'Email' => $user->email,
                    'Peran TA' => $roleLabel,
                    'Username' => $user->username ?? '-',
                ] as $label => $nilai)
                    <div class="rounded-lg border border-fite-border bg-fite-bg px-4 py-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-fite-text-secondary">{{ $label }}</dt>
                        <dd class="mt-1 text-sm text-fite-text">{{ $nilai }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-4 text-xs text-fite-text-secondary">Data profil dikelola BAAF. Hubungi BAAF bila ada data yang salah.</p>
        </section>

        {{-- Ubah kata sandi --}}
        <section class="rounded-xl border border-fite-border bg-white p-6">
            <h2 class="text-lg font-semibold text-fite-text">Ubah kata sandi</h2>
            <p class="mt-1 text-sm text-fite-text-secondary">Minimal 8 karakter, berisi huruf dan angka, dan berbeda dari kata sandi saat ini.</p>

            <form method="POST" action="{{ route('modul1.profil.kata-sandi') }}" class="mt-5 grid max-w-xl gap-4">
                @csrf
                @method('PUT')

                @foreach ([
                    'current_password' => ['Kata sandi saat ini', 'current-password'],
                    'password' => ['Kata sandi baru', 'new-password'],
                    'password_confirmation' => ['Ulangi kata sandi baru', 'new-password'],
                ] as $name => [$label, $auto])
                    <div x-data="{ lihat: false }">
                        <label for="{{ $name }}" class="text-sm font-medium text-fite-text">{{ $label }}</label>
                        <div class="relative mt-1">
                            <input
                                id="{{ $name }}" name="{{ $name }}" :type="lihat ? 'text' : 'password'" type="password"
                                autocomplete="{{ $auto }}" required
                                @class([
                                    'h-11 w-full rounded-lg border bg-white px-3 pe-11 text-sm text-fite-text focus:outline-none focus:ring-2 focus:ring-fite-primary/30',
                                    'border-fite-danger' => $errors->kataSandi->has($name),
                                    'border-fite-border focus:border-fite-primary' => ! $errors->kataSandi->has($name),
                                ])
                            />
                            <button type="button" x-on:click="lihat = !lihat" class="absolute inset-y-0 end-0 flex w-11 items-center justify-center text-fite-text-secondary" :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                                <flux:icon.eye x-show="!lihat" variant="outline" class="size-5" />
                                <flux:icon.eye-slash x-show="lihat" x-cloak variant="outline" class="size-5" />
                            </button>
                        </div>
                        @error($name, 'kataSandi')
                            <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div>
                    <x-ui.button type="submit">Simpan perubahan</x-ui.button>
                </div>
            </form>
        </section>
    </div>
</x-layouts::app>
