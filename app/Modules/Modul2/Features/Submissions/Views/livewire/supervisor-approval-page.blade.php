@php
    use App\Shared\Support\TanggalWib;

    $subTabs = [
        ['key' => 'siap', 'label' => 'Layak / Siap Maju'.($siapQueueCount > 0 ? " ({$siapQueueCount})" : '')],
        ['key' => 'revisi', 'label' => 'Revisi'.($revisiQueueCount > 0 ? " ({$revisiQueueCount})" : '')],
        ['key' => 'artefak', 'label' => 'Artefak Akhir'.($artifactQueueCount > 0 ? " ({$artifactQueueCount})" : '')],
    ];

    $queueSubtitle = match ($activeTab) {
        'revisi' => 'Kelompok yang sudah mengirim revisi kegiatan ini untuk Anda periksa.',
        'artefak' => 'Kelompok bimbingan yang mengajukan persetujuan artefak akhir.',
        default => 'Pengajuan seminar/sidang dari kelompok bimbingan Anda pada kegiatan ini.',
    };
@endphp

<div class="space-y-5 sm:space-y-6">
    {{-- 1. Header Halaman Persetujuan --}}
    <x-ui.page-header
        title="Persetujuan"
        description="Pantau persetujuan per kegiatan asesmen: Layak/Siap Maju, Revisi, dan Artefak Akhir, lengkap dengan riwayatnya."
    />

    {{-- Tab Tahap Horizontal (Underline Bar — 4 Kegiatan Asesmen) --}}
    <div class="border-b border-fite-border">
        <div class="-mb-px flex gap-1 overflow-x-auto" role="tablist" aria-label="Tahapan persetujuan asesmen">
            @foreach ($stages as $stg)
                @php
                    $isSelected = $selectedStage->id === $stg->id;
                    $stageCount = $pendingCountsByStage[$stg->id] ?? 0;
                @endphp

                @if ($stg->isLocked())
                    <button
                        type="button"
                        role="tab"
                        aria-selected="false"
                        aria-disabled="true"
                        disabled
                        title="{{ $stg->name }} belum dibuka"
                        class="inline-flex min-h-11 shrink-0 cursor-not-allowed items-center gap-1.5 border-b-2 border-transparent px-3.5 text-sm font-medium whitespace-nowrap text-[#94A3B8]"
                    >
                        <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="5" y="11" width="14" height="9" rx="2" />
                            <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                        </svg>
                        <span>{{ $stg->name }}</span>
                    </button>
                @else
                    <button
                        type="button"
                        role="tab"
                        wire:key="sup-stage-tab-{{ $stg->id }}"
                        wire:click="pilihTahap({{ $stg->id }})"
                        aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                        @class([
                            'inline-flex min-h-11 shrink-0 items-center gap-1.5 border-b-2 px-3.5 text-sm whitespace-nowrap transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                            'border-fite-primary font-semibold text-fite-primary' => $isSelected,
                            'border-transparent font-medium text-fite-text-secondary hover:text-fite-text' => ! $isSelected,
                        ])
                    >
                        <span>{{ $stg->name }}</span>
                        @if ($stageCount > 0)
                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white">
                                {{ $stageCount }}
                            </span>
                        @endif
                    </button>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Sub-tab Pill (Layak / Siap Maju, Revisi, Artefak Akhir) --}}
    <div>
        <div class="inline-flex max-w-full flex-wrap gap-1 rounded-lg border border-fite-border bg-white p-[3px]" role="tablist" aria-label="Jenis persetujuan">
            @foreach ($subTabs as $sub)
                @php
                    $isSubActive = $activeTab === $sub['key'];
                @endphp
                <button
                    type="button"
                    role="tab"
                    wire:key="sup-sub-tab-{{ $sub['key'] }}"
                    wire:click="pilihSubTab('{{ $sub['key'] }}')"
                    aria-selected="{{ $isSubActive ? 'true' : 'false' }}"
                    @class([
                        'min-h-9 rounded-md px-3 py-1.5 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                        'bg-[#E6F0FB] font-semibold text-fite-primary' => $isSubActive,
                        'font-medium text-fite-text-secondary hover:bg-fite-bg' => ! $isSubActive,
                    ])
                >{{ $sub['label'] }}</button>
            @endforeach
        </div>
    </div>

    @if ($pesanGalat)
        <x-ui.alert variant="danger" heading="Keputusan Tidak Dapat Disimpan">
            {{ $pesanGalat }}
        </x-ui.alert>
    @endif

    @if ($pesanSukses)
        <x-ui.alert variant="success" heading="Keputusan Tersimpan">
            {{ $pesanSukses }}
        </x-ui.alert>
    @endif

    {{-- =====================================================================
         MODE DAFTAR ANTREAN & RIWAYAT
         ===================================================================== --}}
    @if ($isArtifactView)
        {{-- Sub-tab Artefak Akhir pada tab Sidang TA-II (F11.2): antrean, riwayat, dan pemeriksaan berkas --}}
        @include('modul2-graduation::livewire.partials.supervisor-artifact-review')
    @elseif ($activeTab === 'revisi')
        {{-- Temuan demo 26: kelompok yang mengirim berkas revisi; Pratinjau membuka tab Revisi di Ruang Ujian kelompok itu. --}}
        @php
            $kartuRevisi = 'rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6';
            $statusRevisi = fn ($revisi) => match ($revisi->status->value) {
                'completed' => ['Selesai', 'bg-[#F0FDF4] text-[#166534]'],
                'returned' => ['Dikembalikan', 'bg-[#FEF2F2] text-[#991B1B]'],
                default => ['Menunggu dosen lain', 'bg-[#F1F5F9] text-[#334155]'],
            };
            $tombolPratinjau = 'inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-fite-primary bg-white px-3.5 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary';
        @endphp

        @foreach ([['Menunggu persetujuan', $queueSubtitle, $revisiMenunggu, 'Tidak ada revisi yang menunggu persetujuan Anda.'], ['Riwayat', 'Revisi kelompok pada kegiatan ini yang sudah Anda putuskan atau masih menunggu kiriman mahasiswa.', $revisiRiwayat, 'Belum ada riwayat.']] as [$judulKartu, $subjudul, $baris, $kosong])
            <section class="{{ $kartuRevisi }}" wire:key="kartu-revisi-{{ $loop->index }}">
                <h2 class="text-base font-semibold leading-6 text-fite-text">{{ $judulKartu }} · {{ $selectedStage->name }}</h2>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ $subjudul }}</p>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[680px] border-collapse text-left">
                        <thead>
                            <tr class="bg-[#F8FAFC]">
                                <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kelompok</th>
                                <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Judul &amp; anggota</th>
                                <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kegiatan</th>
                                <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Dikirim</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-fite-text-secondary"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($baris as $row)
                                <tr wire:key="revisi-{{ $loop->parent->index }}-{{ $row['revision']->id }}" class="border-t border-fite-border align-top">
                                    <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $row['group']->officialCode }}</td>
                                    <td class="px-4 py-4 text-sm text-fite-text">
                                        <p class="leading-5">{{ $row['group']->currentTitle ?? 'Judul belum ditetapkan' }}</p>
                                        <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ collect($row['group']->members)->pluck('name')->implode(', ') }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-fite-text">
                                        Revisi
                                        @unless ($row['menunggu'])
                                            @php
                                                [$labelStatus, $nadaStatus] = $statusRevisi($row['revision']);
                                            @endphp
                                            <span class="mt-1 flex"><span class="inline-flex h-6 items-center whitespace-nowrap rounded-xl px-2.5 text-xs font-medium {{ $nadaStatus }}">{{ $labelStatus }}</span></span>
                                        @endunless
                                    </td>
                                    <td class="px-4 py-4 text-sm text-fite-text">
                                        @if ($row['latest'])
                                            {{ TanggalWib::tanggalWaktu($row['latest']->submittedAt) }}
                                            <span class="block text-xs text-fite-text-secondary">Kiriman ke-{{ $row['latest']->version }}</span>
                                        @else
                                            <span class="text-fite-text-secondary">Belum ada kiriman</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('m2.exam-room.show', ['schedule' => $row['scheduleId'], 'tab' => 'revisi']) }}" wire:navigate class="{{ $tombolPratinjau }}">
                                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                            <span>Pratinjau</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr class="border-t border-fite-border">
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-fite-text-secondary">{{ $kosong }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    @elseif ($detailGroupId === null)
        @if ($activeTab === 'artefak')
            <div class="rounded-lg border border-[#C9DDF5] bg-[#E8F1FC] px-4 py-3 text-[13px] leading-5 text-[#004C99]">
                Artefak akhir diajukan setelah Sidang TA-II selesai. Pilih tab Sidang TA-II untuk memantau persetujuan artefak.
            </div>
        @endif

        {{-- Card 1: Menunggu persetujuan --}}
        <section class="rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6">
            <div>
                <h2 class="text-base font-semibold leading-6 text-fite-text">
                    Menunggu persetujuan · {{ $selectedStage->name }}
                </h2>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ $queueSubtitle }}</p>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[680px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kelompok</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Judul &amp; anggota</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kegiatan</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">{{ $activeTab === 'siap' ? 'Diajukan' : 'Dikirim' }}</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-fite-text-secondary"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($queueItems as $row)
                            <tr wire:key="sup-queue-{{ $row->groupId }}-{{ $row->stageId }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">
                                    {{ $row->groupCode }}
                                </td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    <p class="leading-5 font-normal text-fite-text">{{ $row->title }}</p>
                                    <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">
                                        {{ implode(', ', $row->memberNames) }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    {{ $row->stageName }}
                                </td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    {{ TanggalWib::tanggalWaktu($row->submittedAt) }}
                                </td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        wire:click="bukaDetail({{ $row->groupId }}, {{ $row->stageId }})"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-fite-primary bg-white px-3.5 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <span>Pratinjau</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-fite-border">
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-fite-text-secondary">
                                    Tidak ada antrean saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Card 2: Riwayat --}}
        <section class="rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6">
            <div>
                <h2 class="text-base font-semibold leading-6 text-fite-text">
                    Riwayat · {{ $selectedStage->name }}
                </h2>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">
                    Kelompok yang sudah Anda proses pada kegiatan ini. Klik Tinjau untuk melihat kembali.
                </p>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[700px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kelompok</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Judul</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kegiatan</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Waktu</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Hasil</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-fite-text-secondary"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($historyItems as $hx)
                            <tr wire:key="sup-hx-{{ $hx->id }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">
                                    {{ $hx->groupCode }}
                                </td>
                                <td class="px-4 py-4 text-sm leading-5 text-fite-text">
                                    {{ $hx->title }}
                                </td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    {{ $hx->stageName }}
                                </td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    {{ TanggalWib::tanggalWaktu($hx->decidedAt) }}
                                </td>
                                <td class="px-4 py-4 text-sm whitespace-nowrap">
                                    @if ($hx->approved)
                                        <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium leading-4 text-[#166534]">
                                            Disetujui
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-1 text-xs font-medium leading-4 text-[#BE123C]">
                                            Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        wire:click="bukaTinjauRiwayat('{{ $hx->id }}')"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                    >
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <span>Tinjau</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-fite-border">
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-fite-text-secondary">
                                    Belum ada riwayat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    {{-- =====================================================================
         MODE DETAIL MEMERIKSA BERKAS PENGAJUAN
         ===================================================================== --}}
    @else
        <div>
            <button
                type="button"
                wire:click="kembaliKeDaftar"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
            >
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 18l-6-6 6-6" />
                </svg>
                <span>Kembali ke daftar</span>
            </button>
        </div>

        @if ($detailItem === null)
            <x-ui.empty-state
                icon="check"
                title="Sudah diproses"
                description="Pengajuan ini tidak lagi menunggu Anda. Lihat di bagian Riwayat."
            >
                <x-ui.button variant="secondary" wire:click="kembaliKeDaftar">
                    Kembali ke daftar
                </x-ui.button>
            </x-ui.empty-state>
        @else
            @php
                $totalFiles = count($detailItem->files);
                $markedCount = 0;
                $rejectedFileLabels = [];

                foreach ($detailItem->files as $f) {
                    $mark = $tandaBerkas[$f->key] ?? null;
                    if ($mark !== null) {
                        $markedCount++;
                    }
                    if ($mark === 'tolak') {
                        $rejectedFileLabels[] = $f->label;
                    }
                }

                $rejectedCount = count($rejectedFileLabels);
                $allMarked = $totalFiles > 0 && $markedCount === $totalFiles;
                $canApproveSubmission = $allMarked && $rejectedCount === 0;
                $canRejectSubmission = $rejectedCount > 0;
            @endphp

            {{-- Card Info Kelompok --}}
            <section class="rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center rounded-full bg-[#EFF6FF] px-2.5 py-1 text-xs font-medium leading-4 text-[#004C99]">
                                {{ $detailItem->groupCode }}
                            </span>
                            <span class="inline-flex items-center rounded-full bg-[#F1F5F9] px-2.5 py-1 text-xs font-medium leading-4 text-[#334155]">
                                {{ $detailItem->studyProgramCode }}
                            </span>
                        </div>
                        <h2 class="mt-2 text-lg font-semibold leading-7 text-fite-text sm:text-[19px]">
                            {{ $detailItem->title }}
                        </h2>
                        <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">
                            Bidang {{ $detailItem->field }}
                        </p>
                    </div>

                    <span class="inline-flex shrink-0 items-center rounded-full bg-[#FFFBEB] px-2.5 py-1 text-xs font-medium leading-4 text-[#92400E]">
                        Menunggu Pembimbing
                    </span>
                </div>

                {{-- Grid Anggota Kelompok --}}
                <div class="mt-5">
                    <p class="text-xs font-semibold leading-4 text-fite-text">Anggota kelompok</p>
                    <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($detailItem->members as $member)
                            <div class="flex items-center gap-3 rounded-[10px] border border-fite-border bg-white p-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#E6F0FB] text-[13px] font-semibold text-fite-primary">
                                    {{ $member['initials'] }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium leading-5 text-fite-text">{{ $member['name'] }}</p>
                                    <p class="truncate text-xs leading-4 text-fite-text-secondary">
                                        {{ $member['nim'] }} · {{ $member['classLabel'] }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Pasangan Informasi Pembimbing, Kegiatan, dan Waktu Diajukan --}}
                <div class="mt-5 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Pembimbing 1</p>
                        <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detailItem->primarySupervisor }}</p>
                    </div>
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Pembimbing 2</p>
                        <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detailItem->secondarySupervisor ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Kegiatan</p>
                        <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detailItem->stageName }}</p>
                    </div>
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Diajukan</p>
                        <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ TanggalWib::tanggalWaktu($detailItem->submittedAt) }}</p>
                    </div>
                </div>
            </section>

            {{-- Card Berkas Pengajuan & Bar Keputusan --}}
            <section class="rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6">
                <div>
                    <h3 class="text-base font-semibold leading-6 text-fite-text">Berkas pengajuan</h3>
                    <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">
                        Buka setiap berkas, lalu tandai Setujui atau Tolak.
                    </p>
                </div>

                <div class="mt-4 space-y-2.5">
                    @foreach ($detailItem->files as $file)
                        @php
                            $mark = $tandaBerkas[$file->key] ?? null;
                        @endphp
                        <div
                            wire:key="sup-file-{{ $file->key }}"
                            class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3 sm:flex-nowrap"
                        >
                            {{-- Ikon Status Kiri --}}
                            <span @class([
                                'flex size-9 shrink-0 items-center justify-center rounded-[10px]',
                                'bg-[#F0FDF4] text-[#166534]' => $mark === 'setujui',
                                'bg-[#FFF1F2] text-[#BE123C]' => $mark === 'tolak',
                                'bg-[#F1F5F9] text-[#6B7280]' => $mark === null,
                            ])>
                                @if ($mark === 'setujui')
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12l5 5L20 7" />
                                    </svg>
                                @elseif ($mark === 'tolak')
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M6 6l12 12M18 6L6 18" />
                                    </svg>
                                @else
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z" />
                                        <path d="M14 3v5h5M8 13h8M8 17h6" />
                                    </svg>
                                @endif
                            </span>

                            {{-- Nama Dokumen & Nama File --}}
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium leading-5 text-fite-text">{{ $file->label }}</p>
                                <p class="break-all text-xs leading-4 text-fite-text-secondary sm:truncate">
                                    {{ $file->fileName }} · {{ $file->sizeLabel }}
                                </p>
                            </div>

                            {{-- Tombol Lihat + Segmented Setujui | Tolak --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="bukaPratinjauBerkas('{{ $file->key }}')"
                                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                >
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    <span>Lihat</span>
                                </button>

                                <div class="inline-flex rounded-lg border border-fite-border bg-white p-[3px]" role="group" aria-label="Keputusan berkas {{ $file->label }}">
                                    <button
                                        type="button"
                                        wire:click="tandaiBerkas('{{ $file->key }}', 'setujui')"
                                        aria-pressed="{{ $mark === 'setujui' ? 'true' : 'false' }}"
                                        @class([
                                            'min-h-[34px] rounded-md px-3 text-xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                                            'bg-[#F0FDF4] font-semibold text-[#166534]' => $mark === 'setujui',
                                            'font-medium text-fite-text-secondary hover:bg-[#F8FAFC]' => $mark !== 'setujui',
                                        ])
                                    >Setujui</button>

                                    <button
                                        type="button"
                                        wire:click="tandaiBerkas('{{ $file->key }}', 'tolak')"
                                        aria-pressed="{{ $mark === 'tolak' ? 'true' : 'false' }}"
                                        @class([
                                            'min-h-[34px] rounded-md px-3 text-xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                                            'bg-[#FFF1F2] font-semibold text-[#BE123C]' => $mark === 'tolak',
                                            'font-medium text-fite-text-secondary hover:bg-[#F8FAFC]' => $mark !== 'tolak',
                                        ])
                                    >Tolak</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Bar Aksi Bawah --}}
                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        wire:click="bukaModalSetujui"
                        @disabled(! $canApproveSubmission)
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#28A745] px-5 py-2.5 text-sm font-semibold leading-5 text-white transition-colors hover:bg-[#1F8A38] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:bg-fite-disabled disabled:text-fite-text-secondary disabled:hover:bg-fite-disabled"
                    >
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12l5 5L20 7" />
                        </svg>
                        <span>Setujui Layak/Siap Maju</span>
                    </button>

                    <button
                        type="button"
                        wire:click="bukaModalTolak"
                        @disabled(! $canRejectSubmission)
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-fite-primary bg-white px-5 py-2.5 text-sm font-semibold leading-5 text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:border-transparent disabled:bg-fite-disabled disabled:text-fite-text-secondary disabled:hover:bg-fite-disabled"
                    >
                        <span>Tolak pengajuan</span>
                    </button>

                    <button
                        type="button"
                        wire:click="tandaiSemuaSetujui"
                        class="inline-flex h-9 items-center justify-center rounded-lg px-3 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                    >
                        Tandai semua setujui
                    </button>
                </div>

                {{-- Keterangan Status Pemeriksaan Berkas --}}
                <p class="mt-2 text-xs leading-4 text-fite-text-secondary">
                    @if ($rejectedCount > 0)
                        {{ $rejectedCount }} berkas ditandai tolak. Catatan wajib diisi saat mengembalikan.
                    @elseif ($allMarked)
                        Semua berkas sudah diperiksa.
                    @else
                        Buka dan tandai setiap berkas ({{ $markedCount }}/{{ $totalFiles }}).
                    @endif
                </p>
            </section>

            {{-- Modal Konfirmasi Setujui Layak/Siap Maju (F06.3) --}}
            @if ($modalKeputusan === 'setujui')
                <div
                    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
                    x-data
                    x-on:keydown.escape.window="$wire.tutupModalKeputusan()"
                    wire:click.self="tutupModalKeputusan"
                >
                    <div
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="judul-modal-setujui"
                        class="w-full max-w-[500px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]"
                    >
                        <h3 id="judul-modal-setujui" class="text-lg font-semibold leading-7 text-fite-text">
                            Setujui Layak/Siap Maju?
                        </h3>

                        <div class="mt-2.5 text-sm leading-5 text-fite-text-secondary">
                            <p>
                                <strong class="font-semibold text-fite-text">{{ $detailItem->groupCode }}</strong> · {{ $detailItem->title }}
                            </p>
                            <p class="mt-0.5">Semua berkas ditandai disetujui.</p>
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                            <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="tutupModalKeputusan">
                                Batal
                            </x-ui.button>
                            <button
                                type="button"
                                wire:click="konfirmasiSetujui"
                                wire:loading.attr="disabled"
                                wire:target="konfirmasiSetujui"
                                class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-[#28A745] px-5 text-sm font-semibold leading-5 text-white transition-colors hover:bg-[#1F8A38] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto"
                            >
                                <span wire:loading.remove wire:target="konfirmasiSetujui">Ya, kirim</span>
                                <span wire:loading wire:target="konfirmasiSetujui">Menyimpan...</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Modal Konfirmasi Tolak Pengajuan Bercatatan Wajib (F06.5) --}}
            @if ($modalKeputusan === 'tolak')
                <div
                    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
                    x-data
                    x-on:keydown.escape.window="$wire.tutupModalKeputusan()"
                    wire:click.self="tutupModalKeputusan"
                >
                    <div
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="judul-modal-tolak"
                        class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]"
                    >
                        <h3 id="judul-modal-tolak" class="text-lg font-semibold leading-7 text-fite-text">
                            Tolak pengajuan?
                        </h3>

                        <p class="mt-2 text-sm leading-5 text-fite-text-secondary">
                            Berkas ditandai tolak: <strong class="font-semibold text-fite-text">{{ implode(', ', $rejectedFileLabels) }}</strong>
                        </p>

                        <div class="mt-4">
                            <label for="catatanPenolakan" class="block text-sm font-medium leading-5 text-fite-text">
                                Catatan untuk mahasiswa <span class="text-fite-danger">*</span>
                            </label>
                            <textarea
                                id="catatanPenolakan"
                                rows="3"
                                wire:model="catatanPenolakan"
                                placeholder="Tuliskan bagian berkas yang perlu diperbaiki mahasiswa sebelum mengajukan ulang..."
                                @class([
                                    'mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm leading-5 text-fite-text placeholder:text-[#9CA3AF] focus:outline-hidden',
                                    'border-fite-danger ring-2 ring-fite-danger/15' => $errors->has('catatanPenolakan'),
                                    'border-[#9AA3AF] focus:border-2 focus:border-fite-primary' => ! $errors->has('catatanPenolakan'),
                                ])
                            ></textarea>
                            @error('catatanPenolakan')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end sm:gap-3">
                            <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="tutupModalKeputusan">
                                Batal
                            </x-ui.button>
                            <x-ui.button
                                variant="danger"
                                class="w-full sm:w-auto"
                                wire:click="konfirmasiTolak"
                                wire:loading.attr="disabled"
                                wire:target="konfirmasiTolak"
                            >
                                <span wire:loading.remove wire:target="konfirmasiTolak">Kembalikan</span>
                                <span wire:loading wire:target="konfirmasiTolak">Mengirim...</span>
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    @endif

    {{-- Modal Tinjau Riwayat Keputusan (F06.6) --}}
    @if ($tinjauDecision)
        <div
            class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
            x-data
            x-on:keydown.escape.window="$wire.tutupTinjauRiwayat()"
            wire:click.self="tutupTinjauRiwayat"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="judul-modal-tinjau"
                class="max-h-[90vh] w-full max-w-[740px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]"
            >
                <h3 id="judul-modal-tinjau" class="text-lg font-semibold leading-7 text-fite-text">
                    Tinjau · {{ $tinjauDecision->groupCode }} · {{ $tinjauDecision->stageName }}
                </h3>

                <div class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <p class="text-xs text-fite-text-secondary">Kelompok</p>
                        <p class="mt-0.5 text-sm font-medium text-fite-text">
                            <strong class="font-semibold">{{ $tinjauDecision->groupCode }}</strong> · {{ $tinjauDecision->title }}
                        </p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs text-fite-text-secondary">Anggota</p>
                        <p class="mt-0.5 text-sm font-medium text-fite-text">{{ implode(', ', $tinjauDecision->memberNames) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-fite-text-secondary">Kegiatan</p>
                        <p class="mt-0.5 text-sm font-medium text-fite-text">{{ $tinjauDecision->stageName }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-fite-text-secondary">Hasil</p>
                        <div class="mt-0.5">
                            @if ($tinjauDecision->approved)
                                <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium leading-4 text-[#166534]">
                                    Disetujui
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-1 text-xs font-medium leading-4 text-[#BE123C]">
                                    Ditolak
                                </span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <p class="text-xs text-fite-text-secondary">Diproses oleh</p>
                        <p class="mt-0.5 text-sm font-medium text-fite-text">{{ $tinjauDecision->decidedByName }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-fite-text-secondary">Waktu</p>
                        <p class="mt-0.5 text-sm font-medium text-fite-text">{{ TanggalWib::tanggalWaktu($tinjauDecision->decidedAt) }}</p>
                    </div>
                </div>

                @if ($tinjauDecision->files !== [])
                    <p class="mt-5 text-sm font-medium text-fite-text">Berkas yang diperiksa</p>
                    <div class="mt-2.5 space-y-2">
                        {{-- Formulir bimbingan tidak dipakai lagi (13 Des 2026): baris lamanya tidak ditampilkan di riwayat. --}}
                        @foreach (collect($tinjauDecision->files)->reject(fn ($f) => $f->key === 'formulir_bimbingan') as $file)
                            @php
                                $wasApproved = ($tinjauDecision->fileMarks[$file->key] ?? 'setujui') !== 'tolak';
                            @endphp
                            <div class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-2.5 sm:flex-nowrap">
                                <span @class([
                                    'flex size-8 shrink-0 items-center justify-center rounded-lg',
                                    'bg-[#F0FDF4] text-[#166534]' => $wasApproved,
                                    'bg-[#FFF1F2] text-[#BE123C]' => ! $wasApproved,
                                ])>
                                    @if ($wasApproved)
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M5 12l5 5L20 7" />
                                        </svg>
                                    @else
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M6 6l12 12M18 6L6 18" />
                                        </svg>
                                    @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-fite-text">{{ $file->label }}</p>
                                    <p class="break-all text-xs text-fite-text-secondary sm:truncate">{{ $file->fileName }} · {{ $file->sizeLabel }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        wire:click="bukaPratinjauBerkas('{{ $file->key }}')"
                                        class="inline-flex h-8 items-center justify-center gap-1 rounded-lg px-2.5 text-xs font-semibold text-fite-primary hover:bg-[#E6F0FB]"
                                    >
                                        <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <span>Lihat</span>
                                    </button>
                                    @if ($wasApproved)
                                        <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-0.5 text-xs font-medium text-[#166534]">
                                            Disetujui
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-0.5 text-xs font-medium text-[#BE123C]">
                                            Ditolak
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($tinjauDecision->note)
                    <div class="mt-4 rounded-lg border border-[#FECDD3] bg-[#FFF1F2] px-3.5 py-3 text-[13px] leading-5 text-[#9F1239]">
                        <span class="font-semibold">Catatan:</span> {{ $tinjauDecision->note }}
                    </div>
                @endif

                <div class="mt-5 flex justify-end border-t border-fite-border pt-4">
                    <x-ui.button variant="secondary" wire:click="tutupTinjauRiwayat">Tutup</x-ui.button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Pratinjau Berkas ("Lihat") --}}
    @if ($pratinjauFile)
        <div
            class="fixed inset-0 z-[70] flex items-center justify-center bg-black/40 p-4"
            x-data
            x-on:keydown.escape.window="$wire.tutupPratinjauBerkas()"
            wire:click.self="tutupPratinjauBerkas"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="judul-pratinjau-berkas-pbb"
                class="max-h-[90vh] w-full max-w-[640px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 id="judul-pratinjau-berkas-pbb" class="text-lg font-semibold leading-7 text-fite-text">
                            {{ $pratinjauFile->label }}
                        </h3>
                        <p class="mt-0.5 break-all text-xs text-fite-text-secondary">
                            {{ $pratinjauFile->fileName }} · {{ $pratinjauFile->sizeLabel }}
                        </p>
                    </div>
                    <x-ui.badge-status status="diproses">Pratinjau Dokumen</x-ui.badge-status>
                </div>

                <div class="mt-4 rounded-lg bg-[#F1F4F8] p-4 sm:p-5">
                    <div class="mx-auto max-w-[520px] rounded bg-white p-6 shadow-[0_4px_18px_rgba(16,24,40,0.10)]">
                        <p class="border-b border-fite-border pb-2.5 text-center text-xs font-semibold tracking-wide text-fite-text">
                            INSTITUT TEKNOLOGI DEL · FAKULTAS INFORMATIKA DAN TEKNIK ELEKTRO
                        </p>
                        <p class="mt-4 text-center text-sm font-semibold text-fite-text">
                            {{ strtoupper($pratinjauFile->label) }}
                        </p>
                        <p class="mt-1 text-center text-xs text-fite-text-secondary">
                            {{ $detailItem?->groupCode ?? $tinjauDecision?->groupCode }} · {{ $detailItem?->title ?? $tinjauDecision?->title }}
                        </p>
                        @foreach ([92, 100, 86, 100, 70, 96, 100, 60] as $lebar)
                            <div class="mt-2.5 h-2 rounded bg-[#E5E9F0]" style="width: {{ $lebar }}%"></div>
                        @endforeach
                        <p class="mt-4 text-center text-xs text-fite-text-secondary">Halaman 1</p>
                    </div>
                </div>

                <div class="mt-5 flex justify-end border-t border-fite-border pt-4">
                    <x-ui.button variant="secondary" wire:click="tutupPratinjauBerkas">Tutup</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
