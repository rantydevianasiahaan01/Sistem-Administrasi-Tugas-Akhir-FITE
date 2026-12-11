{{--
    /kelompok/{group} · tab Ringkasan (FR-M03-11; HTML v6 PageRoom tab "ringkasan"). Kepala kelompok dan tab memakai
    x-modul1.ruang-kelompok seperti semua halaman ruang kelompok. Data dari WorkspaceBuilder (sama dengan
    GET /api/v1/groups/{group}/workspace), ditambah progres bimbingan dan sesi berikutnya dari kontrak Guidance.
--}}
@php
    use App\Shared\Support\TanggalWib;
@endphp
<x-layouts::app :title="$ws['group']['name']">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="ringkasan">
    <div class="space-y-6">
        @if ($ws['title_proposal'])
            @php
                $p = $ws['title_proposal'];
            @endphp
            <x-ui.alert :variant="$p['status'] === 'rejected' ? 'warning' : 'info'">
                Usulan judul "{{ $p['title'] }}": {{ $p['status_label'] }}{{ $p['selected_by'] ? ' · diambil '.$p['selected_by'] : '' }}{{ $p['note'] ? ' · Catatan: '.$p['note'] : '' }}
            </x-ui.alert>
        @endif

        @if ($progres !== [])
            <div class="grid gap-6 lg:grid-cols-3">
                {{-- Progres bimbingan valid (FR-M04-05) --}}
                <section class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card lg:col-span-2">
                    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Progres bimbingan valid</h2>
                    <p class="mt-1 text-xs text-fite-text-secondary">Valid = MoM disetujui Pembimbing Utama (tidak dibatalkan Koordinator TA) dan anggota tercatat hadir.</p>
                    <ul class="mt-5 space-y-4">
                        @foreach ($progres as $m)
                            @php
                                $cukup = $m['valid_count'] >= $m['minimum'];
                            @endphp
                            <li>
                                <div class="flex justify-between gap-3 text-[13px]">
                                    <span class="font-medium text-fite-text">{{ $m['name'] }}</span>
                                    <span @class(['tabular-nums', 'font-medium text-[#166534]' => $cukup, 'text-fite-text' => ! $cukup])>{{ $m['valid_count'] }} dari {{ $m['minimum'] }}</span>
                                </div>
                                <div class="mt-1.5 h-2 rounded-full bg-[#F1F5F9]" role="progressbar" aria-label="Bimbingan valid {{ $m['name'] }}"
                                     aria-valuenow="{{ $m['valid_count'] }}" aria-valuemin="0" aria-valuemax="{{ $m['minimum'] }}">
                                    <div @class(['h-2 rounded-full', 'bg-[#16A34A]' => $cukup, 'bg-fite-primary' => ! $cukup])
                                         style="width: {{ min(100, $m['minimum'] > 0 ? $m['valid_count'] / $m['minimum'] * 100 : 100) }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- Sesi berikutnya + hal yang perlu tindakan --}}
                <section class="flex flex-col rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
                    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Sesi berikutnya</h2>
                    @if ($sesiBerikutnya)
                        <p class="mt-3 text-sm font-semibold text-fite-text">{{ TanggalWib::singkat($sesiBerikutnya['scheduled_at']) }}</p>
                        <p class="mt-0.5 break-all text-xs text-fite-text-secondary">{{ $sesiBerikutnya['mode'] }}{{ $sesiBerikutnya['location'] !== '' ? ' · '.$sesiBerikutnya['location'] : '' }}</p>
                        <p class="mt-3 text-sm text-fite-text">{{ $sesiBerikutnya['agenda'] }}</p>
                    @else
                        <p class="mt-3 text-sm text-fite-text-secondary">Belum ada jadwal bimbingan terkonfirmasi.</p>
                    @endif

                    @if ($perluTindakan > 0)
                        <p class="mt-4 rounded-lg bg-[#FEF2F2] px-3 py-2.5 text-[13px] text-[#991B1B]">
                            <span class="font-semibold">{{ $perluTindakan }} hal perlu tindakan Anda</span> · lihat tab bertanda merah.
                        </p>
                    @endif

                    <div class="mt-auto pt-5">
                        <x-ui.button variant="secondary" icon="arrow-down-tray" class="w-full justify-center" :href="route('m1.groups.templates', ['group' => $group->id])" wire:navigate>
                            Unduh template form
                        </x-ui.button>
                    </div>
                </section>
            </div>
        @else
            {{-- Sebelum pembimbing dipublikasikan: tahap ruang a → b → c dan apa yang dapat dikerjakan sekarang. --}}
            <section class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Tahap ruang kelompok</h2>
                <ol class="mt-4 grid gap-3 sm:grid-cols-3" aria-label="Tahap ruang kelompok">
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
        @endif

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
    </x-modul1.ruang-kelompok>
</x-layouts::app>
