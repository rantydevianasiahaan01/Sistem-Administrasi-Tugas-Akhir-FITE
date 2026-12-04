{{--
    Profil Saya + Ubah kata sandi (FR-M00-01). Porting dari feat/profil-modul1 (T4-28).
    Wireframe D4 · Profil; gaya FITE M1. Data dari ProfileBuilder (sama dengan GET /api/v1/me).
--}}
<x-layouts::app :title="__('Profil Saya')">
    <div class="mx-auto w-full max-w-[1120px] space-y-6">

        <div class="space-y-2">
            <p class="text-xs font-semibold uppercase tracking-wide text-fite-primary">{{ $profile['role_label'] }}</p>
            <h1 class="text-2xl font-semibold leading-8 text-fite-text">Profil Saya</h1>
            <p class="text-sm text-fite-text-secondary">Informasi akun dan keamanan kata sandi.</p>
        </div>

        <x-ui.alert />

        {{-- Informasi profil (hanya baca; perubahan data lewat BAAF) --}}
        <section class="rounded-xl border border-fite-border bg-white p-6">
            <h2 class="text-lg font-semibold text-fite-text">Informasi profil</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach (array_filter([
                    'Nama lengkap' => $profile['name'],
                    $profile['role'] === 'mahasiswa' ? 'NIM / Username' : 'Username' => $profile['username'],
                    'Peran' => $profile['role_label'],
                    'Program studi' => $profile['study_program']['name'] ?? 'Semua prodi FITE',
                    'Kelas' => $profile['class'],
                    'Kelompok TA' => $profile['group'] ? $profile['group']['official_code'].' · '.($profile['group']['current_title'] ?? 'Judul belum ditetapkan') : null,
                ], fn ($nilai) => $nilai !== null) as $label => $nilai)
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
            <p class="mt-1 text-sm text-fite-text-secondary">
                Minimal 8 karakter, berisi huruf dan angka, dan berbeda dari kata sandi saat ini.
                Sesi di perangkat lain akan diakhiri.
            </p>

            @include('modul1-auth::profile.partials.password-form', ['submitLabel' => 'Simpan perubahan'])
        </section>
    </div>
</x-layouts::app>
