{{--
    Beranda per jenis akun (FR-M00-14). Data dari DashboardBuilder (sama dengan GET /api/v1/dashboard).
    Figma "figma-proyek": M01 Mahasiswa · Beranda, D01 Dosen, K01 Koordinator TA, B01 BAAF.
    Urutan: pengingat kata sandi → judul halaman → bagian khusus peran → pengumuman → timeline.
--}}
@php
    $periode = $data['period'] && $data['period']['name']
        ? 'TA '.$data['period']['name'].' '.$data['period']['semester_label']
        : ($data['period']['status_label'] ?? 'Belum ada periode aktif');
    $profilUrl = \Illuminate\Support\Facades\Route::has('m1.profile.show') ? route('m1.profile.show') : '#';
@endphp

<div class="space-y-6">
    @if ($data['password_reminder'])
        <div x-data="{ tampil: true }" x-show="tampil">
            <x-ui.alert variant="warning">
                Anda masih memakai kata sandi awal dari BAAF. Ganti melalui <a href="{{ $profilUrl }}" wire:navigate>Profil Saya</a>.
                <x-slot:action>
                    <button type="button" x-on:click="tampil = false">Ingatkan nanti</button>
                </x-slot:action>
            </x-ui.alert>
        </div>
    @endif

    @if ($data['role'] === 'koordinator' && isset($data['actions']))
        {{-- Figma K01: "Beranda · Koordinator TA S1IF" + akun khusus prodi, pemegang, periode --}}
        @php
            $pk = \App\Shared\Navigation\CurrentRole::periodeKoordinator(auth()->user());
            $pemegang = \App\Shared\Navigation\CurrentRole::identitas(auth()->user());
        @endphp
        <x-ui.page-header
            :title="'Beranda · Koordinator TA '.strtok($pk['label'] ?? '', ' ')"
            :description="'Akun khusus prodi'.(str_starts_with($pemegang, 'Pemegang:') ? ' · '.$pemegang : '').' · Periode '.$data['period']['name'].' '.$data['period']['semester_label']"
        />
    @elseif ($data['role'] === 'baaf')
        {{-- Figma B01: "Beranda · BAAF" + unit dan prodi yang dinaungi --}}
        <x-ui.page-header
            title="Beranda · BAAF"
            :description="'Biro Administrasi Akademik FITE · menaungi '.implode(', ', $data['program_codes'] ?? []).'.'"
        />
    @else
        <x-ui.page-header
            title="Beranda"
            :description="($data['role'] === 'mahasiswa' ? 'Peserta '.$periode : $data['role_label'].' · '.$periode).' · Selamat datang, '.$data['name'].'.'"
        />
    @endif

    {{-- Bagian khusus peran --}}
    @if ($data['role'] === 'mahasiswa')
        @include('modul1-dashboard::beranda.partials.kelompok-saya', ['kelompok' => $data['group'], 'assessments' => $data['assessments'], 'registration' => $data['registration'] ?? null])
    @elseif ($data['role'] === 'koordinator' && isset($data['actions']))
        @include('modul1-dashboard::beranda.partials.koordinator', ['actions' => $data['actions'], 'm2Actions' => $data['m2_actions']])
    @elseif ($data['role'] === 'baaf')
        @include('modul1-dashboard::beranda.partials.baaf', ['stats' => $data['stats'] ?? [], 'actions' => $data['actions'] ?? []])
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
</div>
