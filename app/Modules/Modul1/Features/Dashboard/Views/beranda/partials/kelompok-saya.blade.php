{{--
    Kartu "Kelompok TA Saya" (Mahasiswa). $kelompok null = belum berkelompok.
    Figma M01: kartu 840 px di tengah, padding 32, badge "Berkelompok", anggota dalam kotak
    #F8FAFC (3 kolom), "Tahap ruang", tombol "Buka Ruang Kelompok" 440 px.
    Kemajuan seminar/sidang (Modul 2) tampil sebagai kotak hijau "Langkah berikutnya".
--}}
<x-ui.card class="mx-auto w-full max-w-[840px] p-6 sm:p-8">
    @if (! $kelompok)
        <x-ui.badge-status status="belum_berkelompok" tone="muted">Belum berkelompok</x-ui.badge-status>
        <h2 class="mt-4 text-[17px] font-semibold leading-[21px] text-fite-text">Kelompok TA Saya</h2>
        <p class="mt-2 text-sm leading-5 text-fite-text-secondary">Anda belum punya kelompok. Kelompok dibentuk Koordinator TA dari mahasiswa yang pendaftarannya sudah berstatus Layak.</p>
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
