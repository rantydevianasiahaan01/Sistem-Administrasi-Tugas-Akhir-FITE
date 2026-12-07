{{-- /kelompok/{group} (FR-M03-11). Data dari WorkspaceBuilder, sama dengan GET /api/v1/groups/{group}/workspace. --}}
<x-layouts::app :title="$ws['group']['name']">
    <div class="space-y-6">
        <x-ui.page-header :title="'Ruang '.$ws['group']['name']" :description="$ws['group']['official_code']" />

        {{-- Judul dan tahap ruang --}}
        <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
            <p class="text-sm text-fite-text-secondary">Judul TA</p>
            <p class="mt-1 text-[17px] font-semibold leading-[21px] text-fite-text">{{ $ws['group']['current_title'] ?? 'Belum ada judul yang disetujui' }}</p>

            <ol class="mt-6 grid gap-3 sm:grid-cols-3" aria-label="Tahap ruang kelompok">
                @foreach ($ws['room_stage']['steps'] as $step)
                    <li @class([
                        'rounded-lg border p-3 text-sm',
                        'border-fite-primary bg-fite-nav-active font-medium text-fite-primary-dark' => $step['current'],
                        'border-fite-border' => ! $step['current'],
                    ]) @if ($step['current']) aria-current="step" @endif>
                        <span class="font-semibold">{{ strtoupper($step['code']) }}.</span>
                        {{ $step['label'] }}
                        @if ($step['reached'])
                            <span class="sr-only">(sudah tercapai)</span>
                        @endif
                    </li>
                @endforeach
            </ol>
            <p class="mt-3 text-sm text-fite-text-secondary">{{ $ws['room_stage']['description'] }}</p>
        </section>

        @if ($ws['title_proposal'])
            @php($p = $ws['title_proposal'])
            <x-ui.alert :variant="$p['status'] === 'rejected' ? 'warning' : 'info'">
                Usulan judul "{{ $p['title'] }}": {{ $p['status_label'] }}{{ $p['selected_by'] ? ' · diambil '.$p['selected_by'] : '' }}{{ $p['note'] ? ' · Catatan: '.$p['note'] : '' }}
            </x-ui.alert>
        @endif

        <div class="grid gap-6 md:grid-cols-2">
            <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Anggota</h2>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($ws['members'] as $m)
                        <li>{{ $m['name'] }} <span class="text-fite-text-secondary">({{ $m['username'] }})</span></li>
                    @endforeach
                </ul>
            </section>
            <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Pembimbing dan penguji</h2>
                @if ($ws['lecturers'] === [])
                    <p class="mt-3 text-sm text-fite-text-secondary">Belum dipublikasikan.</p>
                @else
                    <ul class="mt-3 space-y-1 text-sm">
                        @foreach ($ws['lecturers'] as $l)
                            <li><span class="text-fite-text-secondary">{{ $l['role_label'] }}:</span> {{ $l['name'] }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section>
            <h2 class="mb-3 text-[17px] font-semibold leading-[21px] text-fite-text">Fitur ruang kelompok</h2>
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($ws['features'] as $f)
                    <li class="rounded-xl border border-fite-border bg-white shadow-fite-card p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-fite-text">{{ $f['label'] }}</span>
                            <x-ui.badge-status :status="$f['open'] ? 'aktif' : 'nonaktif'">{{ $f['open'] ? 'Terbuka' : 'Terkunci' }}</x-ui.badge-status>
                        </div>
                        @if ($f['open'] && $f['url'])
                            <x-ui.button class="mt-3" size="sm" variant="secondary" :href="$f['url']">Buka</x-ui.button>
                        @elseif (! $f['open'])
                            <p class="mt-2 text-sm text-fite-text-secondary">{{ $f['locked_reason']['message'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        @if (\Illuminate\Support\Facades\Route::has('m1.perubahan.index'))
            <livewire:modul1-grouping::group-change-form :group-id="$ws['group']['id']" />
        @endif

        @if ($ws['assessments'] !== [])
            <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Kemajuan tahap penilaian</h2>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($ws['assessments'] as $a)
                        @php($fase = ['not_started' => 'Belum dimulai', 'submitted' => 'Diajukan', 'scheduled' => 'Terjadwal', 'held' => 'Sudah dilaksanakan', 'revision' => 'Revisi', 'completed' => 'Selesai'])
                        <li>{{ $a['name'] }}: <span class="text-fite-text-secondary">{{ $fase[$a['phase']] ?? str_replace('_', ' ', $a['phase']) }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts::app>
