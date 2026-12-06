{{--
    Kartu "Kelompok TA Saya" (Mahasiswa). $kelompok null = belum berkelompok.
    Figma M01: kartu 840 px di tengah, padding 32, badge "Berkelompok", anggota dalam kotak
    #F8FAFC (3 kolom), "Tahap ruang", tombol "Buka Ruang Kelompok" 440 px.
    Kemajuan seminar/sidang (Modul 2) tampil sebagai kotak hijau "Langkah berikutnya".
--}}
<x-ui.card class="mx-auto w-full max-w-[840px] p-6 sm:p-8">
    @if (! $kelompok)
        {{-- HTML v6 M01: kartu mengikuti status pendaftaran sampai mahasiswa dipetakan ke kelompok. --}}
        @php
            $reg = $registration ?? null;
            $st = $reg['status'] ?? 'none';
            $daftar = Route::has('m1.registration.form') ? route('m1.registration.form') : null;
            $riwayat = Route::has('m1.registration.history') ? route('m1.registration.history') : null;
            $tgl = fn ($v) => \App\Shared\Support\TanggalWib::singkat($v);
        @endphp
        @if (in_array($st, ['none', 'draft'], true))
            <p class="text-[11px] font-semibold uppercase tracking-[0.55px] text-fite-primary">Langkah pertama</p>
            <h2 class="mt-2 text-[17px] font-semibold leading-[21px] text-fite-text">Daftar sebagai Peserta TA</h2>
            <p class="mt-2 text-sm text-fite-text-secondary">Hanya mahasiswa berstatus Layak yang dapat dipetakan ke kelompok oleh Koordinator TA.</p>
            <p class="mt-3 text-[13px] font-medium text-fite-text">Daftar → Verifikasi → Layak → Dipetakan</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <x-ui.button class="w-full sm:w-[280px]" :href="$daftar" wire:navigate>{{ $st === 'draft' ? 'Lanjutkan Pendaftaran TA' : 'Mulai Pendaftaran TA' }}</x-ui.button>
                <x-ui.button class="w-full sm:w-[220px]" variant="secondary" :href="$daftar" wire:navigate>Lihat Syarat Kelayakan</x-ui.button>
            </div>
        @elseif ($st === 'pending')
            <x-ui.badge-status status="pending" dot />
            <h2 class="mt-4 text-[17px] font-semibold leading-[21px] text-fite-text">Pendaftaran sedang diverifikasi</h2>
            <p class="mt-2 text-sm text-fite-text-secondary">Diajukan {{ $tgl($reg['submitted_at']) }}. Selama menunggu, isian tidak dapat diubah.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <x-ui.button class="w-full sm:w-[280px]" variant="secondary" :href="$daftar" wire:navigate>Lihat Status Kelayakan</x-ui.button>
                @if ($riwayat)<x-ui.button class="w-full sm:w-[200px]" variant="ghost" :href="$riwayat" wire:navigate>Riwayat Pengajuan</x-ui.button>@endif
            </div>
        @elseif ($st === 'needs_fix')
            <x-ui.badge-status status="needs_fix" dot />
            <h2 class="mt-4 text-[17px] font-semibold leading-[21px] text-fite-text">Pendaftaran perlu diperbaiki</h2>
            <p class="mt-2 text-sm text-fite-text-secondary">{{ $reg['reason'] ?: 'Koordinator TA menandai item yang harus diganti.' }}</p>
            <x-ui.button class="mt-6 w-full sm:w-[280px]" :href="$daftar" wire:navigate>Perbaiki &amp; Ajukan Ulang</x-ui.button>
        @elseif ($st === 'eligible')
            <x-ui.badge-status status="eligible" dot />
            <h2 class="mt-4 text-[17px] font-semibold leading-[21px] text-fite-text">Menunggu pemetaan kelompok</h2>
            <p class="mt-2 text-sm text-fite-text-secondary">Layak sejak {{ $tgl($reg['decided_at']) }}.</p>
            <p class="mt-3 flex items-center gap-2 text-xs text-fite-text-secondary"><flux:icon.lock-closed variant="micro" class="size-3.5" /> Kartu Kelompok TA Saya muncul setelah Anda dipetakan.</p>
            <x-ui.button class="mt-6 w-full sm:w-[440px]" variant="secondary" :href="$daftar" wire:navigate>Lihat Status Kelayakan</x-ui.button>
        @else
            <x-ui.badge-status status="ineligible" dot />
            <h2 class="mt-4 text-[17px] font-semibold leading-[21px] text-fite-text">Pendaftaran dinyatakan Tidak Layak</h2>
            <p class="mt-2 text-sm text-fite-text-secondary">{{ $reg['reason'] ?: 'Hubungi Koordinator TA untuk informasi lebih lanjut.' }}</p>
            <x-ui.button class="mt-6 w-full sm:w-[280px]" variant="secondary" :href="$daftar" wire:navigate>Lihat Status Kelayakan</x-ui.button>
        @endif
    @else
        <x-ui.badge-status status="berkelompok" />

        <h2 class="mt-4 text-[17px] font-semibold leading-[21px] text-fite-text">Kelompok TA Saya · {{ $kelompok['name'] }}</h2>
        <p class="mt-2 text-[12.5px] leading-4 text-fite-text-secondary">Kode resmi {{ $kelompok['official_code'] }}</p>
        <p class="mt-3 text-sm font-medium leading-5 text-fite-text">{{ $kelompok['current_title'] ?? 'Judul belum disetujui' }}</p>

        <ul class="mt-4 grid gap-3 sm:grid-cols-3" aria-label="Anggota · {{ count($kelompok['members']) }} mahasiswa">
            @foreach ($kelompok['members'] as $a)
                <li class="rounded-lg bg-fite-subtle px-3 py-3.5">
                    <p class="truncate text-sm font-medium leading-[17px] text-fite-text">{{ $a['name'] }}</p>
                    <p class="mt-1 text-[12.5px] leading-4 text-fite-text-secondary">{{ $a['username'] }}</p>
                </li>
            @endforeach
        </ul>

        <dl class="mt-4 space-y-1.5 text-[12.5px] leading-4">
            <div class="flex flex-wrap gap-x-2">
                <dt class="text-fite-text-secondary">Tahap ruang:</dt>
                <dd class="font-bold text-fite-text">{{ $kelompok['room_stage_label'] }}</dd>
            </div>
            @forelse ($kelompok['lecturers'] as $l)
                <div class="flex flex-wrap gap-x-2">
                    <dt class="text-fite-text-secondary">{{ $l['role_label'] }}:</dt>
                    <dd class="text-fite-text">{{ $l['name'] }}</dd>
                </div>
            @empty
                <div class="flex flex-wrap gap-x-2">
                    <dt class="text-fite-text-secondary">Pembimbing:</dt>
                    <dd class="text-fite-text">Belum dipublikasikan</dd>
                </div>
            @endforelse
        </dl>

        <x-ui.button class="mt-6 w-full sm:w-[440px]" :href="$kelompok['url'] ?? '#'" :disabled="! $kelompok['url']">
            Buka Ruang Kelompok
        </x-ui.button>
    @endif
</x-ui.card>

@if ($kelompok && $assessments !== [])
    <section class="rounded-xl border border-[#7BF1A8] bg-[#F0FDF4]/40 p-6 shadow-fite-card">
        <p class="text-[11px] font-semibold uppercase leading-[13px] tracking-[0.55px] text-fite-primary">Seminar &amp; Sidang · Kemajuan</p>
        <ul class="mt-3 space-y-1.5 text-[12.5px] leading-4 text-fite-text-secondary">
            @foreach ($assessments as $s)
                <li><span class="font-medium text-fite-text">{{ $s['name'] }}</span> · {{ $s['phase'] === 'not_started' ? 'belum dimulai' : str_replace('_', ' ', $s['phase']) }}</li>
            @endforeach
        </ul>
    </section>
@endif

@if (! $kelompok)
    {{-- HTML v6 M01: fitur kelompok masih terkunci sampai dipetakan Koordinator. --}}
    <section class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
        <div class="flex flex-wrap items-center gap-3">
            <flux:icon.paper-airplane variant="outline" class="size-5 text-fite-text" />
            <h2 class="text-[17px] font-semibold text-fite-text">Seminar &amp; Sidang</h2>
            <x-ui.badge-status tone="muted">Terkunci</x-ui.badge-status>
        </div>
        <p class="mt-3 text-sm text-fite-text-secondary">Pengajuan seminar dan sidang terbuka setelah pembimbing kelompok dipublikasikan dan syarat siap maju terpenuhi.</p>
    </section>
    <p class="flex items-center gap-2 text-[13px] text-fite-text"><flux:icon.lock-closed variant="micro" class="size-4" /> Tersedia setelah status Layak dan dipetakan ke kelompok</p>
@endif
