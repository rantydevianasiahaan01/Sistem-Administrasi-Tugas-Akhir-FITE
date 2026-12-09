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
            @php
                $p = $ws['title_proposal'];
            @endphp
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

        {{--
            Fitur ruang kelompok & pengajuan perubahan kelompok sebagai panel lipat (revisi 9 Des 2026): tekan judul
            panel (panah bawah/atas) untuk menurunkan daftar fitur — Judul, Template form beserta templatenya, Jadwal,
            MoM, LA, Formulir, Dokumen, Similarity, Kesiapan, Pengajuan sidang. Keadaan buka/tutup diingat per kelompok.
        --}}
        @php
            $ikonFitur = [
                'title' => 'document-text', 'templates' => 'document-duplicate', 'guidance_schedules' => 'calendar-days',
                'meeting_minutes' => 'clipboard-document-list', 'weekly_reports' => 'chart-bar', 'guidance_forms' => 'pencil-square',
                'documents' => 'folder-open', 'similarity' => 'shield-check', 'readiness' => 'check-badge', 'assessment_schedule' => 'academic-cap',
            ];
            $templateFitur = ['mom' => 'MoM', 'la' => 'LA', 'lembar_bimbingan' => 'Lembar bimbingan', 'spm_sempro' => 'SPM Sempro'];
            $jumlahTerbuka = count(array_filter($ws['features'], fn ($f) => $f['open']));
            $jumlahTerkunci = count($ws['features']) - $jumlahTerbuka;
        @endphp
        <section x-data="{ buka: $persist(false).as('ruang-fitur-{{ $ws['group']['id'] }}') }"
                 class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
            <button type="button" x-on:click="buka = ! buka" x-bind:aria-expanded="buka" aria-controls="panel-fitur-ruang"
                    class="flex w-full items-center gap-4 p-5 text-left transition-colors hover:bg-fite-bg focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-fite-primary">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-fite-nav-active text-fite-primary">
                    <flux:icon.squares-2x2 class="size-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[17px] font-semibold leading-[21px] text-fite-text">Fitur ruang kelompok</span>
                    <span class="mt-0.5 block text-sm text-fite-text-secondary">
                        {{ $jumlahTerbuka }} terbuka{{ $jumlahTerkunci > 0 ? ' · '.$jumlahTerkunci.' terkunci' : '' }}
                        <span x-text="buka ? '· tekan untuk menutup' : '· tekan untuk melihat'">· tekan untuk melihat</span>
                    </span>
                </span>
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full border border-fite-border text-fite-text-secondary">
                    <flux:icon.chevron-down class="size-4" x-show="! buka" />
                    <flux:icon.chevron-up class="size-4" x-show="buka" x-cloak />
                </span>
            </button>

            <div id="panel-fitur-ruang" x-show="buka" x-collapse x-cloak>
                <ul class="divide-y divide-fite-border border-t border-fite-border">
                    @foreach ($ws['features'] as $i => $f)
                        <li class="flex flex-wrap items-start gap-x-4 gap-y-2 px-5 py-4" wire:key="fitur-{{ $f['key'] }}">
                            <span @class([
                                'mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg',
                                'bg-fite-nav-active text-fite-primary' => $f['open'],
                                'bg-fite-bg text-fite-text-secondary' => ! $f['open'],
                            ])>
                                <flux:icon :name="$f['open'] ? ($ikonFitur[$f['key']] ?? 'squares-2x2') : 'lock-closed'" class="size-[18px]" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-semibold tabular-nums text-fite-text-secondary">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="font-medium text-fite-text">{{ $f['label'] }}</span>
                                    <x-ui.badge-status :status="$f['open'] ? 'aktif' : 'nonaktif'">{{ $f['open'] ? 'Terbuka' : 'Terkunci' }}</x-ui.badge-status>
                                </p>
                                @if (! $f['open'])
                                    <p class="mt-1 text-sm text-fite-text-secondary">{{ $f['locked_reason']['message'] }}</p>
                                @elseif ($f['key'] === 'templates')
                                    {{-- Masing-masing template langsung dapat diunduh dari sini. --}}
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($templateFitur as $jenis => $nama)
                                            <a href="{{ route('m1.form-templates.unduh', ['jenis' => $jenis, 'kelompok' => $ws['group']['id']]) }}" download data-reload
                                               class="inline-flex items-center gap-1.5 rounded-full border border-fite-border bg-fite-bg px-3 py-1 text-xs font-medium text-fite-primary hover:border-fite-primary hover:underline">
                                                <flux:icon.document-arrow-down class="size-3.5" /> {{ $nama }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            @if ($f['open'] && $f['url'])
                                <x-ui.button size="sm" variant="secondary" :href="$f['url']">Buka</x-ui.button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        @if (\Illuminate\Support\Facades\Route::has('m1.perubahan.index'))
            <livewire:modul1-grouping::group-change-form :group-id="$ws['group']['id']" />
        @endif

        @if ($ws['assessments'] !== [])
            <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Kemajuan tahap penilaian</h2>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($ws['assessments'] as $a)
                        @php
                            $fase = ['not_started' => 'Belum dimulai', 'submitted' => 'Diajukan', 'scheduled' => 'Terjadwal', 'held' => 'Sudah dilaksanakan', 'revision' => 'Revisi', 'completed' => 'Selesai'];
                        @endphp
                        <li>{{ $a['name'] }}: <span class="text-fite-text-secondary">{{ $fase[$a['phase']] ?? str_replace('_', ' ', $a['phase']) }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts::app>
