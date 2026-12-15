{{--
    Profil Saya + Ubah kata sandi (FR-M00-01). Porting dari feat/profil-modul1 (T4-28).
    Wireframe D4 · Profil; gaya FITE M1. Data dari ProfileBuilder (sama dengan GET /api/v1/me).
--}}
<x-layouts::app :title="__('Profil Saya')">
    {{-- Figma "figma-proyek" > M14/D15/K23/B14 · Profil Saya --}}
    <x-ui.page-header title="Profil Saya" />

    <div class="space-y-4">
        <x-ui.alert />

        {{-- Informasi akun (hanya baca; perubahan data lewat BAAF) --}}
        <x-ui.card class="p-4 sm:p-6">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Informasi akun</h2>
            <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                @foreach (array_filter([
                    'Nama' => $profile['name'],
                    match ($profile['role']) { 'mahasiswa' => 'NIM', 'dosen' => 'NIP', default => 'ID akun' } => $profile['username'],
                    'Peran' => $profile['role_label'],
                    'Program studi' => $profile['study_program']['name'] ?? 'Semua prodi FITE',
                    'Kelas' => $profile['class'],
                    'Kelompok TA' => ($profile['role'] ?? null) === 'mahasiswa'
                        ? ($profile['group']
                            ? $profile['group']['name']
                                .(($profile['group']['official_code'] ?? null) && $profile['group']['official_code'] !== $profile['group']['name'] ? ' ('.$profile['group']['official_code'].')' : '')
                                .' · '.($profile['group']['current_title'] ?? 'Judul belum ditetapkan')
                            : 'Belum tergabung dalam kelompok')
                        : null,
                ], fn ($nilai) => $nilai !== null) as $label => $nilai)
                    <div class="rounded-lg bg-fite-subtle px-3 py-3.5">
                        <dt class="text-xs text-fite-text-secondary">{{ $label }}</dt>
                        <dd class="mt-2 text-sm font-medium text-fite-text">{{ $nilai }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-ui.card>

        {{-- Ubah kata sandi --}}
        <x-ui.card class="p-4 sm:p-6">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Ubah kata sandi</h2>
            <p class="mt-1 text-[12.5px] text-fite-text-secondary">
                Minimal 8 karakter, memuat huruf dan angka, berbeda dari kata sandi lama. Sesi di perangkat lain akan diakhiri.
            </p>

            @include('modul1-auth::profile.partials.password-form', ['submitLabel' => 'Simpan perubahan'])
        </x-ui.card>
    </div>
</x-layouts::app>
