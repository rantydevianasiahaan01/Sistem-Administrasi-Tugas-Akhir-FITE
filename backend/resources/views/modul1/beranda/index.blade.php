{{--
    Beranda per jenis akun (T4-38, contoh tampilan).
    Figma "KELOMPOK 4": Beranda · Mahasiswa / Dosen / Koordinator TA / BAAF · 1440.
--}}
@php
    $user = auth()->user();
    $role = \App\Modul1\Support\CurrentRole::for($user);
    $roleLabel = config("modul1.roles.$role", ucfirst($role));
    $data = \App\Modul1\Support\BerandaDemo::for($role);
@endphp

<div class="mx-auto w-full max-w-[1120px] space-y-6">

    {{-- Judul halaman --}}
    <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-2">
            <p class="text-xs font-semibold uppercase tracking-wide text-fite-primary">Beranda</p>
            <h1 class="text-2xl font-semibold leading-8 text-fite-text">Selamat datang, {{ $user->name }}.</h1>
            <p class="text-sm text-fite-text-secondary">Peran aktif: {{ $roleLabel }} · {{ $data['periode'] }}</p>
        </div>
        <p class="text-xs text-fite-text-secondary">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
    </div>

    <x-ui.alert />

    @if (\App\Modul1\Http\Controllers\ProfilController::wajibGanti($user))
        <x-ui.alert variant="warning" heading="Kata sandi sementara">
            Anda masih memakai kata sandi sementara.
            <a href="{{ route('modul1.kata-sandi-awal') }}" class="font-semibold underline">Ganti sekarang</a>.
        </x-ui.alert>
    @endif

    {{-- Bagian khusus peran --}}
    @if ($data['kelompok'])
        @include('modul1.beranda.partials.kelompok-saya', ['kelompok' => $data['kelompok']])
    @else
        @include('modul1.beranda.partials.ringkasan', ['ringkasan' => $data['ringkasan']])
    @endif

    {{-- Sama untuk semua peran --}}
    @include('modul1.beranda.partials.pengumuman', ['pengumuman' => $data['pengumuman']])
    @include('modul1.beranda.partials.timeline', ['data' => $data])

    <footer class="pt-2 text-xs leading-4 text-fite-text-secondary">
        <p>Sistem Administrasi TA FITE</p>
        <p>Institut Teknologi Del · Tahun Akademik 2026/2027</p>
    </footer>
</div>
