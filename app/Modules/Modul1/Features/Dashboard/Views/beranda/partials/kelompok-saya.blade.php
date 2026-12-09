{{--
    Kartu "Kelompok TA Saya" (Mahasiswa, Figma M01). $kelompok null = kartu status pendaftaran.
    Sudah berkelompok (revisi 9 Des 2026): kepala kartu + tombol Buka Ruang Kelompok, judul, lalu dua kolom
    Anggota dan Pembimbing & Penguji; kemajuan seminar/sidang (Modul 2) dalam tabel.
--}}
@if (! $kelompok)
<x-ui.card class="p-6 sm:p-8">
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
</x-ui.card>
@else
    {{-- Kelompok TA Saya (revisi 9 Des 2026): formal dan sederhana, seragam dengan Beranda Koordinator/Dosen/BAAF. --}}
    <x-ui.card class="p-0">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-fite-border px-6 py-5">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Kelompok TA Saya · {{ $kelompok['name'] }}</h2>
                    <x-ui.badge-status status="berkelompok" />
                </div>
                <p class="mt-1 text-[13px] text-fite-text-secondary">Kode resmi {{ $kelompok['official_code'] }} · {{ $kelompok['room_stage_label'] }}</p>
            </div>
            <x-ui.button :href="$kelompok['url'] ?? '#'" :disabled="! $kelompok['url']" wire:navigate>Buka Ruang Kelompok</x-ui.button>
        </div>
        <div class="px-6 py-4">
            <p class="text-[13px] text-fite-text-secondary">Judul</p>
            <p class="mt-1 text-[15px] font-medium text-fite-text">{{ $kelompok['current_title'] ?? 'Judul belum disetujui' }}</p>
        </div>
        <div class="grid border-t border-fite-border md:grid-cols-2">
            <div class="px-6 py-4">
                <p class="text-[13px] text-fite-text-secondary">Anggota · {{ count($kelompok['members']) }} mahasiswa</p>
                <ul class="mt-2 divide-y divide-fite-border text-sm">
                    @foreach ($kelompok['members'] as $a)
                        <li class="flex justify-between gap-3 py-2"><span class="font-medium text-fite-text">{{ $a['name'] }}</span><span class="tabular-nums text-fite-text-secondary">{{ $a['username'] }}</span></li>
                    @endforeach
                </ul>
            </div>
            <div class="border-t border-fite-border px-6 py-4 md:border-l md:border-t-0">
                <p class="text-[13px] text-fite-text-secondary">Pembimbing &amp; Penguji</p>
                <dl class="mt-2 divide-y divide-fite-border text-sm">
                    @forelse ($kelompok['lecturers'] as $l)
                        <div class="flex justify-between gap-3 py-2"><dt class="text-fite-text-secondary">{{ $l['role_label'] }}</dt><dd class="text-end font-medium text-fite-text">{{ $l['name'] }}</dd></div>
                    @empty
                        <div class="flex justify-between gap-3 py-2"><dt class="text-fite-text-secondary">Pembimbing</dt><dd class="text-fite-text">Belum dipublikasikan</dd></div>
                    @endforelse
                </dl>
            </div>
        </div>
    </x-ui.card>
@endif

@if ($kelompok && $assessments !== [])
    @php
        $fase = ['not_started' => 'Belum dimulai', 'submitted' => 'Diajukan', 'scheduled' => 'Terjadwal', 'held' => 'Sudah dilaksanakan', 'revision' => 'Revisi', 'completed' => 'Selesai'];
    @endphp
    <section class="space-y-3">
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Seminar &amp; Sidang · kemajuan</h2>
        <x-ui.table :headers="['Kegiatan', 'Status']">
            @foreach ($assessments as $s)
                <tr>
                    <td class="font-medium">{{ $s['name'] }}</td>
                    <td @class(['text-fite-text-secondary' => $s['phase'] === 'not_started', 'font-medium text-fite-primary' => $s['phase'] !== 'not_started'])>{{ $fase[$s['phase']] ?? str_replace('_', ' ', $s['phase']) }}</td>
                </tr>
            @endforeach
        </x-ui.table>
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
