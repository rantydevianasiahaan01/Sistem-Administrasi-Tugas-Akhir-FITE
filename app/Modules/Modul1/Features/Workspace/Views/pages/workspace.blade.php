{{-- /kelompok/{group} (FR-M03-11). Data dari WorkspaceBuilder, sama dengan GET /api/v1/groups/{group}/workspace. --}}
<x-layouts::app :title="$ws['group']['name']">
    <div class="space-y-6">
        <x-ui.page-header :title="'Ruang '.$ws['group']['name']" :description="$ws['group']['official_code']" />

        {{-- Judul dan tahap ruang --}}
        <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
            <p class="text-sm text-fite-text-secondary">Judul TA</p>
            <p class="mt-1 text-[17px] font-semibold leading-[21px] text-fite-heading">{{ $ws['group']['current_title'] ?? 'Belum ada judul yang disetujui' }}</p>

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
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Anggota</h2>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($ws['members'] as $m)
                        <li>{{ $m['name'] }} <span class="text-fite-text-secondary">({{ $m['username'] }})</span></li>
                    @endforeach
                </ul>
            </section>
            <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Pembimbing dan penguji</h2>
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
        <x-ui.panel-lipat id="panel-fitur-ruang" :kunci="'ruang-fitur-'.$ws['group']['id']" judul="Fitur ruang kelompok" ikon="squares-2x2"
            :keterangan="$jumlahTerbuka.' fitur terbuka'.($jumlahTerkunci > 0 ? ' · '.$jumlahTerkunci.' terkunci' : '').' · Judul, template form, bimbingan, dokumen, hingga pengajuan sidang'">
            <ul class="divide-y divide-fite-border">
                @foreach ($ws['features'] as $i => $f)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-3 px-6 py-4">
                        <span class="w-6 shrink-0 text-xs font-semibold tabular-nums text-fite-muted">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <span @class([
                            'flex size-9 shrink-0 items-center justify-center rounded-lg',
                            'bg-fite-nav-active text-fite-primary' => $f['open'],
                            'bg-fite-subtle text-fite-muted ring-1 ring-fite-border' => ! $f['open'],
                        ])>
                            <flux:icon :name="$f['open'] ? ($ikonFitur[$f['key']] ?? 'squares-2x2') : 'lock-closed'" class="size-[18px]" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-fite-text">
                                {{ $f['label'] }}
                                @unless ($f['open'])
                                    <span class="rounded-full bg-fite-subtle px-2 py-0.5 text-[11px] font-medium text-fite-text-secondary ring-1 ring-fite-border">Terkunci</span>
                                @endunless
                            </p>
                            @if (! $f['open'])
                                <p class="mt-1 text-[13px] text-fite-text-secondary">{{ $f['locked_reason']['message'] }}</p>
                            @elseif ($f['key'] === 'templates')
                                {{-- Masing-masing template langsung dapat diunduh dari sini. --}}
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($templateFitur as $jenis => $nama)
                                        <a href="{{ route('m1.form-templates.unduh', ['jenis' => $jenis, 'kelompok' => $ws['group']['id']]) }}" download data-reload
                                           class="inline-flex items-center gap-1.5 rounded-md border border-fite-border bg-white px-2.5 py-1 text-xs font-medium text-fite-text hover:border-fite-primary hover:text-fite-primary">
                                            <flux:icon.arrow-down-tray class="size-3.5 text-fite-primary" /> {{ $nama }}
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
        </x-ui.panel-lipat>

        @if (\Illuminate\Support\Facades\Route::has('m1.perubahan.index'))
            <livewire:modul1-grouping::group-change-form :group-id="$ws['group']['id']" />
        @endif

        @if ($ws['assessments'] !== [])
            <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Kemajuan tahap penilaian</h2>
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
