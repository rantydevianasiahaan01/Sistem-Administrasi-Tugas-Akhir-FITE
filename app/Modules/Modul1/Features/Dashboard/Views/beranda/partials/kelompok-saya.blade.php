{{-- Kartu "Kelompok TA Saya" (Mahasiswa). $kelompok null = belum berkelompok. --}}
<section class="rounded-xl border border-fite-border bg-white p-6 shadow-[0_4px_8px_rgba(26,43,77,0.06)]">
    @if (! $kelompok)
        <h2 class="text-lg font-semibold text-fite-text">Kelompok TA Saya</h2>
        <p class="mt-2 text-sm text-fite-text-secondary">Anda belum punya kelompok. Kelompok dibentuk Koordinator TA dari mahasiswa yang pendaftarannya sudah berstatus Layak.</p>
    @else
        <div class="flex items-start justify-between gap-4">
            <h2 class="text-lg font-semibold text-fite-text">Kelompok TA Saya · {{ $kelompok['name'] }}</h2>
            <span class="rounded-full bg-fite-tint px-2.5 py-1 text-xs font-medium text-fite-primary">{{ $kelompok['room_stage_label'] }}</span>
        </div>

        <p class="mt-3 text-xs font-semibold text-fite-primary">{{ $kelompok['official_code'] }}</p>
        <p class="mt-2 text-lg font-semibold text-fite-text">{{ $kelompok['current_title'] ?? 'Judul belum disetujui' }}</p>

        <div class="mt-3 space-y-2 text-sm text-fite-text">
            <p class="font-medium">Anggota · {{ count($kelompok['members']) }} mahasiswa</p>
            @foreach ($kelompok['members'] as $a)
                <p>{{ $a['name'] }} · {{ $a['username'] }}</p>
            @endforeach
        </div>

        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
            @forelse ($kelompok['lecturers'] as $l)
                <div>
                    <dt class="text-xs text-fite-text-secondary">{{ $l['role_label'] }}</dt>
                    <dd class="mt-1 text-fite-text">{{ $l['name'] }}</dd>
                </div>
            @empty
                <div>
                    <dt class="text-xs text-fite-text-secondary">Pembimbing</dt>
                    <dd class="mt-1 text-fite-text">Belum dipublikasikan</dd>
                </div>
            @endforelse
        </dl>

        @if ($assessments !== [])
            <div class="mt-4 border-t border-fite-border pt-4">
                <p class="text-xs font-medium text-fite-text-secondary">Kemajuan seminar dan sidang</p>
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach ($assessments as $s)
                        <li>{{ $s['name'] }} · <span class="text-fite-text-secondary">{{ $s['phase'] === 'not_started' ? 'belum dimulai' : str_replace('_', ' ', $s['phase']) }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-ui.button class="mt-5 w-full" :href="$kelompok['url'] ?? '#'" :disabled="! $kelompok['url']">
            Buka Ruang Kelompok
        </x-ui.button>
    @endif
</section>
