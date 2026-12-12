{{--
    Beranda per jenis akun (FR-M00-14). Data dari DashboardBuilder (sama dengan GET /api/v1/dashboard).
    Figma "figma-proyek": M01 Mahasiswa · Beranda, D01 Dosen, K01 Koordinator TA, B01 BAAF.
    Urutan: pengingat kata sandi → judul halaman → bagian khusus peran → pengumuman (bukan mahasiswa) → timeline.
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

    {{-- Kepala Beranda: sapaan + identitas (revisi 8 Des 2026; lencana tahap berjalan dihapus 12 Des 2026) --}}
    @if ($data['role'] === 'koordinator' && isset($data['actions']))
        @php
            $pk = \App\Shared\Navigation\CurrentRole::periodeKoordinator(auth()->user());
            $pemegang = \App\Shared\Navigation\CurrentRole::identitas(auth()->user());
        @endphp
        {{-- Beranda Koordinator: kepala formal Figma K01 (revisi 9 Des 2026). --}}
        <x-ui.page-header
            :title="'Beranda · Koordinator TA '.strtok($pk['label'] ?? '', ' ')"
            :description="'Akun khusus prodi'.(str_starts_with($pemegang, 'Pemegang:') ? ' · '.$pemegang : '').' · Periode '.$data['period']['name'].' '.$data['period']['semester_label']"
        />
    @elseif ($data['role'] === 'baaf')
        {{-- Beranda BAAF: kepala formal, seragam dengan Koordinator (revisi 9 Des 2026). --}}
        <x-ui.page-header
            title="Beranda · BAAF"
            :description="'Biro Administrasi Akademik FITE · menaungi '.implode(', ', $data['program_codes'] ?? [])"
        />
    @else
        @include('modul1-dashboard::beranda.partials.sambutan', [
            'judul' => $data['name'],
            'keterangan' => $data['role'] === 'mahasiswa' ? 'Peserta '.$periode : $data['role_label'].' · '.$periode,        ])
    @endif

    {{-- Bagian khusus peran --}}
    @if ($data['role'] === 'mahasiswa')
        @include('modul1-dashboard::beranda.partials.kelompok-saya', ['kelompok' => $data['group'], 'assessments' => $data['assessments'], 'registration' => $data['registration'] ?? null])
    @elseif ($data['role'] === 'koordinator' && isset($data['actions']))
        @include('modul1-dashboard::beranda.partials.koordinator', ['actions' => $data['actions'], 'm2Actions' => $data['m2_actions'], 'overview' => $data['overview'] ?? null])
    @elseif ($data['role'] === 'baaf')
        @include('modul1-dashboard::beranda.partials.baaf', ['stats' => $data['stats'] ?? [], 'actions' => $data['actions'] ?? [], 'programs' => $data['programs'] ?? []])
    @elseif ($data['role'] === 'dosen')
        @include('modul1-dashboard::beranda.partials.dosen', ['cards' => $data['cards'], 'groups' => $data['groups']])
        @if ($data['programs'] !== [])
            @include('modul1-dashboard::beranda.partials.prodi', ['programs' => $data['programs']])
        @endif
    @else
        @include('modul1-dashboard::beranda.partials.ringkasan', ['ringkasan' => $data['cards']])
        @if ($data['groups'] !== [])
            @include('modul1-dashboard::beranda.partials.kelompok-dosen', ['groups' => $data['groups']])
        @endif
        @if ($data['programs'] !== [])
            @include('modul1-dashboard::beranda.partials.prodi', ['programs' => $data['programs']])
        @endif
    @endif

    {{-- Pengumuman tidak tampil di Beranda mahasiswa (12 Des 2026): mahasiswa membukanya lewat menu Pengumuman. --}}
    @if ($data['role'] !== 'mahasiswa')
        @include('modul1-dashboard::beranda.partials.pengumuman', ['pengumuman' => $data['announcements'], 'tersedia' => $data['announcements_available']])
    @endif
    {{-- Kartu Timeline Periode Aktif dihapus dari Beranda (12 Des 2026); timeline lengkap ada di menu Timeline Kegiatan. --}}
</div>
