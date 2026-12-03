{{--
    Beranda per jenis akun (FR-M00-14). Data dari DashboardBuilder (sama dengan GET /api/v1/dashboard).
    Figma "KELOMPOK 4": Beranda · Mahasiswa / Dosen / Koordinator TA / BAAF · 1440.
--}}
<div class="mx-auto w-full max-w-[1120px] space-y-6">

    {{-- Judul halaman --}}
    <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-2">
            <p class="text-xs font-semibold uppercase tracking-wide text-fite-primary">Beranda</p>
            <h1 class="text-2xl font-semibold leading-8 text-fite-text">Selamat datang, {{ $data['name'] }}.</h1>
            <p class="text-sm text-fite-text-secondary">
                Peran: {{ $data['role_label'] }}
                @if ($data['period'])
                    · {{ $data['period']['name'] ? 'TA '.$data['period']['name'].' '.$data['period']['semester_label'] : $data['period']['status_label'] }}
                @endif
            </p>
        </div>
        <p class="text-xs text-fite-text-secondary">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
    </div>

    @if ($data['password_reminder'])
        <x-ui.alert variant="warning">Anda masih memakai kata sandi sementara. Ganti kata sandi di halaman Profil.</x-ui.alert>
    @endif

    {{-- Bagian khusus peran --}}
    @if ($data['role'] === 'mahasiswa')
        @include('modul1-dashboard::beranda.partials.kelompok-saya', ['kelompok' => $data['group'], 'assessments' => $data['assessments']])
    @else
        @include('modul1-dashboard::beranda.partials.ringkasan', ['ringkasan' => $data['cards']])
        @if ($data['groups'] !== [])
            @include('modul1-dashboard::beranda.partials.kelompok-dosen', ['groups' => $data['groups']])
        @endif
        @if ($data['programs'] !== [])
            @include('modul1-dashboard::beranda.partials.prodi', ['programs' => $data['programs']])
        @endif
    @endif

    {{-- Sama untuk semua peran --}}
    @include('modul1-dashboard::beranda.partials.pengumuman', ['pengumuman' => $data['announcements'], 'tersedia' => $data['announcements_available']])
    @if ($data['period'])
        @include('modul1-dashboard::beranda.partials.timeline', ['data' => $data])
    @endif

    <footer class="pt-2 text-xs leading-4 text-fite-text-secondary">
        <p>Sistem Administrasi TA FITE</p>
        <p>Institut Teknologi Del{{ $data['period'] && $data['period']['name'] ? ' · Tahun Akademik '.$data['period']['name'] : '' }}</p>
    </footer>
</div>
