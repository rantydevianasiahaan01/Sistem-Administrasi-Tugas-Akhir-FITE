@php
    use App\Contracts\Modul1\Documents\SubmissionStatus as DocStatus;
    use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
    use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
    use App\Shared\Support\TanggalWib;
@endphp

<div class="space-y-5 sm:space-y-6">
    {{-- 1. Header Halaman (PageMhsAjuan) --}}
    <div class="pt-4 pb-2">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">
            Pengajuan Seminar/Sidang
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            Ajukan seminar/sidang untuk tahap yang aktif, lalu pantau statusnya.
        </p>
    </div>

    @if (! $hasGroup)
        <x-ui.empty-state
            icon="user-group"
            title="Belum tergabung dalam kelompok TA"
            description="Anda belum dipetakan ke kelompok Tugas Akhir aktif pada periode ini. Pengajuan seminar/sidang tersedia setelah kelompok TA dibentuk."
        />
    @else
        @php
            $semesterLabel ??= $period ? ($period->semester === 'odd' ? 'Ganjil' : 'Genap').' '.$period->name : 'Ganjil 2026/2027';
            $jadwal ??= null;
            $isInProgress = $submission !== null && $submission->isActiveInProgress();
            $isRejected = $submission?->status === SubmissionStatus::Rejected;

            [$stageBadgeStatus, $stageBadgeText] = match (true) {
                $selectedStage->isCompleted() => ['disetujui', 'Selesai'],
                $selectedStage->isLocked() => ['draf', 'Belum dibuka'],
                // M07: setelah approval akhir Koordinator TA → menunggu jadwal Koordinator → menunggu ruang & Zoom BAAF.
                $jadwal !== null => ['diproses', $jadwal->badgeLabel()],
                $submission?->status === SubmissionStatus::Approved => ['disetujui', 'Disetujui · Siap Dijadwalkan'],
                $submission?->status === SubmissionStatus::PendingCoordinator => ['menunggu_validasi', 'Menunggu Koordinator TA'],
                $submission?->status === SubmissionStatus::PendingSupervisor => ['menunggu', 'Menunggu Dosen Pembimbing'],
                $submission?->status === SubmissionStatus::PendingBaaf => ['diproses', 'Menunggu Verifikasi BAAF'],
                $isRejected => ['ditolak', 'Ditolak · Perlu Perbaikan'],
                $gate !== null && ! $gate->serviceAvailable => ['perlu_perbaikan', 'Gangguan Layanan Gate'],
                default => ['draf', 'Siap diajukan'],
            };
        @endphp

        {{-- Banner Akses Baca Saja untuk Pembimbing / Koordinator --}}
        @if (! $canSubmit)
            <x-ui.alert variant="info" heading="Mode Pemantauan Pengajuan">
                Anda membuka halaman ini sebagai {{ $viewerRole === 'pembimbing' ? 'Dosen Pembimbing' : 'Koordinator TA' }} kelompok {{ $group->officialCode }}. Hanya mahasiswa anggota kelompok yang dapat mengirim berkas pengajuan.
            </x-ui.alert>
        @endif

        {{-- Bar Tab Horizontal (Pill Container Putih — 4 Tahap) --}}
        <nav aria-label="Tahapan asesmen Tugas Akhir">
            <div class="inline-flex max-w-full flex-wrap gap-1 rounded-lg border border-fite-border bg-white p-[3px]" role="tablist">
                @foreach ($stages as $stg)
                    @php
                        $isSelected = $selectedStage->id === $stg->id;
                        $tabSuffix = $stg->isActive() ? ' · aktif' : ($stg->isCompleted() ? ' · selesai' : '');
                    @endphp
                    <button
                        type="button"
                        role="tab"
                        wire:key="stage-tab-{{ $stg->id }}"
                        wire:click="selectStage({{ $stg->id }})"
                        aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                        @class([
                            'min-h-9 rounded-md px-3 py-1.5 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                            'bg-[#E6F0FB] font-semibold text-fite-primary' => $isSelected,
                            'font-medium text-fite-text-secondary hover:bg-fite-bg' => ! $isSelected,
                        ])
                    >{{ $stg->name }}{{ $tabSuffix }}</button>
                @endforeach
            </div>
        </nav>

        {{-- 2. Card Ringkasan Tahap Aktif --}}
        <section class="rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-2">
                <div class="min-w-0">
                    <p class="text-xs leading-4 text-fite-text-secondary">
                        @if ($selectedStage->isActive())
                            Tahap aktif · {{ $selectedStage->phaseLabel }} · {{ $semesterLabel }}
                        @elseif ($selectedStage->isCompleted())
                            Tahap selesai · {{ $selectedStage->phaseLabel }} · {{ $semesterLabel }}
                        @else
                            {{ $selectedStage->phaseLabel }} · {{ $semesterLabel }}
                        @endif
                    </p>
                    <h2 class="mt-1 text-xl font-semibold leading-7 text-fite-text">{{ $selectedStage->name }}</h2>
                </div>

                <div class="shrink-0">
                    <x-ui.badge-status :status="$stageBadgeStatus">{{ $stageBadgeText }}</x-ui.badge-status>
                </div>
            </div>

            <div class="mt-4">
                <p class="text-xs leading-4 text-fite-text-secondary">Jadwal pelaksanaan</p>
                @if ($jadwal?->isPublished())
                    <p class="mt-0.5 text-sm leading-5 text-fite-text">
                        {{ $jadwal->scheduleLabel() }}@if ($jadwal->room) · {{ $jadwal->room }}@endif
                    </p>
                @else
                    <p class="mt-0.5 text-sm leading-5 text-fite-text">Belum dijadwalkan</p>
                @endif
            </div>
        </section>

        {{-- Notifikasi Aksi Submit / Error --}}
        @if ($successBanner)
            <x-ui.alert variant="success" heading="Pengajuan Terkirim">
                {{ $successBanner }}
            </x-ui.alert>
        @endif

        @if ($errorBanner)
            <x-ui.alert variant="danger" heading="Pengajuan Tidak Dapat Diproses">
                <p>{{ $errorBanner }}</p>
                @if ($errorReasons !== [])
                    <ul class="mt-2 list-disc space-y-1 ps-5 text-sm">
                        @foreach ($errorReasons as $reasonText)
                            <li>{{ $reasonText }}</li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.alert>
        @endif

        {{-- =================================================================
             STATE 1: TAHAP BELUM DIBUKA (TERKUNCI)
             ================================================================= --}}
        @if ($selectedStage->isLocked())
            <x-ui.empty-state
                icon="clock"
                :title="$selectedStage->name.' belum dibuka'"
                description="Kegiatan berikutnya terbuka setelah kegiatan sebelumnya selesai. Saat ini hanya tahap aktif kelompok Anda yang dapat diajukan."
            >
                <x-ui.button variant="secondary" wire:click="selectStage({{ $activeStage->id }})">
                    Buka Tahap Aktif ({{ $activeStage->name }})
                </x-ui.button>
            </x-ui.empty-state>

        {{-- =================================================================
             STATE 2: TAHAP SUDAH SELESAI
             ================================================================= --}}
        @elseif ($selectedStage->isCompleted())
            <x-ui.alert variant="success" :heading="$selectedStage->name.' telah diselesaikan'">
                Kelompok Anda telah menyelesaikan rangkaian {{ $selectedStage->name }}. Silakan beralih ke tab <strong>{{ $activeStage->name }}</strong> untuk memproses tahap aktif saat ini.
            </x-ui.alert>

        {{-- =================================================================
             STATE 3a: PENJADWALAN M07 (approval akhir selesai, menunggu jadwal Koordinator / ruang & Zoom BAAF)
             ================================================================= --}}
        @elseif ($jadwal !== null)
            @if (! $successBanner)
                @if ($jadwal->isPublished())
                    <div class="rounded-xl bg-[#F0FDF4] px-5 py-5 text-[#14532D] sm:px-6" role="status">
                        <p class="text-base font-semibold leading-6">Jadwal {{ $selectedStage->name }} sudah terbit</p>
                        <p class="mt-1.5 text-sm leading-5">
                            Lihat ruang, tautan Zoom, dan dewan penguji di menu
                            @if (Route::has('m2.schedules.index'))
                                <a href="{{ route('m2.schedules.index') }}" wire:navigate class="font-semibold underline">Jadwal</a>.
                            @else
                                Jadwal.
                            @endif
                        </p>
                    </div>
                @else
                    <div class="rounded-xl bg-[#EAF2FC] px-5 py-5 sm:px-6" role="status">
                        <p class="text-base font-semibold leading-6 text-fite-primary-dark">Pengajuan {{ $selectedStage->name }} sedang diproses</p>
                        <p class="mt-1.5 text-sm leading-5 text-fite-primary-dark">Anda akan menerima notifikasi setiap kali status berubah.</p>
                    </div>
                @endif
            @endif

        {{-- =================================================================
             STATE 3: PENGAJUAN AKTIF SEDANG DIPROSES / DISETUJUI
             ================================================================= --}}
        @elseif ($isInProgress && $submission !== null)
            @if (! $successBanner)
                @if ($submission->status === SubmissionStatus::Approved)
                    <x-ui.alert variant="success" :heading="'Pengajuan '.$selectedStage->name.' telah disetujui'">
                        Dosen Pembimbing dan Koordinator TA telah menyetujui pengajuan Anda. Kelompok {{ $group->officialCode }} siap dijadwalkan oleh Koordinator TA dan BAAF.
                    </x-ui.alert>
                @else
                    <x-ui.alert variant="info" :heading="'Pengajuan '.$selectedStage->name.' sedang diproses'">
                        Dikirim oleh {{ $submission->submittedByName }} pada {{ TanggalWib::tanggalWaktu($submission->submittedAt) }} (Siklus #{{ $submission->cycle }}). Anda akan menerima notifikasi setiap kali status berubah.
                    </x-ui.alert>
                @endif
            @endif

            {{-- Pelacakan Status Pengajuan (ChainTracker dari PageMhsAjuan) --}}
            @php
                $stepSupervisorDone = in_array($submission->status, [SubmissionStatus::PendingCoordinator, SubmissionStatus::Approved], true);
                $stepSupervisorCurrent = $submission->status === SubmissionStatus::PendingSupervisor;
                $stepCoordinatorDone = $submission->status === SubmissionStatus::Approved;
                $stepCoordinatorCurrent = $submission->status === SubmissionStatus::PendingCoordinator;

                $trackerSteps = [
                    [
                        'title' => 'Pemeriksaan Otomatis Syarat Maju (Gate)',
                        'meta' => 'Lolos otomatis · '.TanggalWib::tanggalWaktu($submission->latestGateCheck()?->checkedAt ?? $submission->submittedAt).' · Siklus #'.$submission->cycle,
                        'state' => 'done',
                    ],
                    [
                        'title' => 'Persetujuan Layak/Siap Maju · Dosen Pembimbing',
                        'meta' => $stepSupervisorDone
                            ? 'Disetujui Dosen Pembimbing'
                            : 'Menunggu persetujuan '.($primarySupervisor ?? 'Dosen Pembimbing 1'),
                        'state' => $stepSupervisorDone ? 'done' : ($stepSupervisorCurrent ? 'current' : 'waiting'),
                    ],
                    [
                        'title' => 'Approval Koordinator TA',
                        'meta' => $stepCoordinatorDone
                            ? 'Disetujui Koordinator TA · Siap dijadwalkan'
                            : ($stepCoordinatorCurrent
                                ? 'Menunggu approval Koordinator TA'
                                : 'Diteruskan langsung setelah persetujuan Dosen Pembimbing'),
                        'state' => $stepCoordinatorDone ? 'done' : ($stepCoordinatorCurrent ? 'current' : 'waiting'),
                    ],
                    [
                        'title' => 'Penjadwalan Hari, Jam & Ruangan',
                        'meta' => $stepCoordinatorDone
                            ? 'Menunggu penetapan hari & jam oleh Koordinator TA serta ruangan oleh BAAF'
                            : 'Dibuka setelah approval Koordinator TA selesai',
                        'state' => $stepCoordinatorDone ? 'current' : 'waiting',
                    ],
                ];
            @endphp

            <section class="rounded-xl border border-fite-border bg-white p-5 sm:p-6">
                <div class="flex flex-col items-start justify-between gap-2 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="text-base font-semibold text-fite-text">Alur Persetujuan Pengajuan</h3>
                        <p class="text-xs text-fite-text-secondary">Posisi pengajuan terkini (Gate → Pembimbing → Koordinator).</p>
                    </div>
                    <span class="rounded-full bg-fite-tint px-2.5 py-1 text-xs font-semibold text-fite-primary">
                        Siklus #{{ $submission->cycle }}
                    </span>
                </div>

                <ol class="mt-5 space-y-4">
                    @foreach ($trackerSteps as $index => $item)
                        <li class="relative flex items-start gap-3.5">
                            @if (! $loop->last)
                                <span
                                    aria-hidden="true"
                                    @class([
                                        'absolute start-[13px] top-7 h-[calc(100%-10px)] w-0.5',
                                        'bg-[#28A745]' => $item['state'] === 'done',
                                        'bg-fite-border' => $item['state'] !== 'done',
                                    ])
                                ></span>
                            @endif

                            <span @class([
                                'relative z-10 flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                'bg-[#E6F4EA] text-[#1E7B34] ring-1 ring-[#B7E2C3]' => $item['state'] === 'done',
                                'bg-fite-primary text-white ring-4 ring-fite-tint' => $item['state'] === 'current',
                                'bg-[#EEF0F3] text-fite-text-secondary ring-1 ring-fite-border' => $item['state'] === 'waiting',
                            ])>
                                @if ($item['state'] === 'done')
                                    ✓
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </span>

                            <div class="min-w-0 flex-1 pt-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p @class([
                                        'text-sm font-semibold',
                                        'text-fite-primary' => $item['state'] === 'current',
                                        'text-fite-text' => $item['state'] !== 'current',
                                    ])>
                                        {{ $item['title'] }}
                                    </p>
                                    @if ($item['state'] === 'current')
                                        <x-ui.badge-status status="menunggu">Tahap berjalan</x-ui.badge-status>
                                    @elseif ($item['state'] === 'done')
                                        <x-ui.badge-status status="disetujui">Selesai</x-ui.badge-status>
                                    @endif
                                </div>
                                <p class="mt-0.5 break-words text-xs text-fite-text-secondary">{{ $item['meta'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Berkas yang Dikirim pada Pengajuan Aktif --}}
            <section class="rounded-xl border border-fite-border bg-white p-5 sm:p-6">
                <h3 class="text-lg font-semibold leading-7 text-fite-text">Berkas yang ikut diajukan</h3>

                <div class="mt-4 space-y-2.5">
                    @foreach ($submission->currentCycleFiles() as $file)
                        <div class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3 sm:flex-nowrap">
                            <flux:icon name="document-text" variant="outline" class="size-5 shrink-0 text-fite-text" />
                            <div class="min-w-0 flex-1">
                                <p class="break-all text-sm font-medium leading-5 text-fite-text sm:truncate">{{ $file->originalName }}</p>
                                <p class="text-xs leading-4 text-fite-text-secondary">{{ $file->formattedSize() }}</p>
                            </div>
                            <x-ui.badge-status status="disetujui">Terkirim</x-ui.badge-status>
                        </div>
                    @endforeach
                </div>

                @if ($submission->note)
                    <div class="mt-3 rounded-lg border border-fite-border bg-fite-bg px-3.5 py-2.5 text-xs text-fite-text">
                        <span class="font-semibold">Catatan pengajuan mahasiswa:</span> {{ $submission->note }}
                    </div>
                @endif
            </section>

        {{-- =================================================================
             STATE 4: TAHAP AKTIF — SIAP DIAJUKAN / BELUM MEMENUHI / DITOLAK
             ================================================================= --}}
        @else
            {{-- 3. Banner Status / Info Box di bawah Card Ringkasan --}}
            @if ($isRejected && $submission !== null)
                @php
                    $rejectedStepLabel = match ($submission->rejectedStep) {
                        ApprovalStep::Supervisor => 'Dosen Pembimbing',
                        ApprovalStep::Coordinator => 'Koordinator TA',
                        ApprovalStep::Baaf => 'BAAF',
                        null => 'Penyetuju',
                    };
                @endphp
                <x-ui.alert
                    variant="danger"
                    :heading="'Pengajuan ditolak oleh '.($submission->rejectedBy ?? $rejectedStepLabel).' ('.$rejectedStepLabel.') · '.TanggalWib::tanggalWaktu($submission->rejectedAt)"
                >
                    <p class="font-medium">Catatan penolakan: "{{ $submission->rejectionNote }}"</p>
                    <p class="mt-1 text-xs">Perbaiki sesuai catatan lalu ajukan ulang. Pemeriksaan gate otomatis dan alur approval akan dijalankan kembali dari awal.</p>
                </x-ui.alert>
            @elseif (! $errorBanner && $gate !== null)
                @if (! $gate->serviceAvailable)
                    <x-ui.alert variant="danger" heading="Layanan Kesiapan Maju Tidak Merespons">
                        {{ $gate->errorMessage }}
                    </x-ui.alert>
                @elseif ($gate->passed)
                    <div class="rounded-xl bg-[#F0FDF4] px-5 py-5 text-[#14532D] sm:px-6" role="status">
                        <p class="text-base font-semibold leading-6 text-[#14532D]">Siap diajukan · {{ $selectedStage->name }}</p>
                        <p class="mt-1.5 text-sm leading-5 text-[#14532D]">
                            @if ($bannerExaminer1 && $bannerExaminer2)
                                Dosen penguji telah ditetapkan Koordinator TA: <strong class="font-semibold">Penguji 1</strong> {{ $bannerExaminer1 }} · <strong class="font-semibold">Penguji 2</strong> {{ $bannerExaminer2 }}.
                            @endif
                            Berkas siap maju sudah lengkap dan seluruh syarat terpenuhi. Periksa berkas di bawah, lalu tekan <strong class="font-semibold">Ajukan {{ $selectedStage->name }}</strong>.
                        </p>
                    </div>
                @endif
            @endif

            {{-- Kartu 1: Pemeriksaan Otomatis Syarat Maju (F06.2 — mengikuti tampilan prototipe PageMhsAjuan) --}}
            @if ($gate !== null)
                <section class="rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-semibold leading-6 text-fite-text">Pemeriksaan Otomatis Syarat Maju</h3>

                        <div class="shrink-0">
                            @if (! $gate->serviceAvailable)
                                <x-ui.badge-status status="perlu_perbaikan">Layanan Tidak Merespons</x-ui.badge-status>
                            @elseif ($gate->passed)
                                <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium leading-4 text-[#166534]">
                                    Lolos
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-1 text-xs font-medium leading-4 text-[#BE123C]">
                                    Belum memenuhi
                                </span>
                            @endif
                        </div>
                    </div>

                    @if (! $gate->serviceAvailable)
                        <div class="mt-4 rounded-lg border border-[#FECDD3] bg-[#FFF1F2] p-4 text-sm text-[#B02A37]">
                            <p class="font-semibold">Tidak dapat memuat status kesiapan dari Modul 1</p>
                            <p class="mt-1 text-xs">{{ $gate->errorMessage }}</p>
                        </div>
                    @else
                        @php
                            $gateByCode = [];
                            foreach ($gate->items as $gateItem) {
                                $gateByCode[$gateItem->code] = $gateItem;
                            }

                            $docPassed = $gateByCode['documents_complete']->passed ?? $gate->documentsComplete;
                            $simPassed = $gateByCode['similarity_passed']->passed ?? $gate->similarityPassed;
                            $bimPassed = $gateByCode['guidance_sufficient']->passed ?? $gate->guidanceSufficient;
                            $formPassed = $gate->passed || ($docPassed && $bimPassed);
                            $examinerPassed = ($bannerExaminer1 !== null && $bannerExaminer2 !== null)
                                || ($group->supervisorsPublished && $gate->passed);

                            $gateDisplayItems = [
                                [
                                    'code' => 'documents_complete',
                                    'label' => 'Dokumen wajib '.$selectedStage->name,
                                    'passed' => $docPassed,
                                    'detail' => $gateByCode['documents_complete']->detail ?? '',
                                ],
                                [
                                    'code' => 'similarity_passed',
                                    'label' => 'Similarity lolos batas',
                                    'passed' => $simPassed,
                                    'detail' => $gateByCode['similarity_passed']->detail ?? '',
                                ],
                                [
                                    'code' => 'guidance_sufficient',
                                    'label' => 'Bimbingan valid cukup',
                                    'passed' => $bimPassed,
                                    'detail' => $gateByCode['guidance_sufficient']->detail ?? '',
                                ],
                                [
                                    'code' => 'guidance_form',
                                    'label' => 'Formulir bimbingan '.$selectedStage->phaseLabel,
                                    'passed' => $formPassed,
                                    'detail' => 'Formulir bimbingan '.$selectedStage->phaseLabel.' belum disetujui Koordinator TA.',
                                ],
                                [
                                    'code' => 'examiners_assigned',
                                    'label' => 'Dosen penguji ditetapkan',
                                    'passed' => $examinerPassed,
                                    'detail' => 'Koordinator TA belum menetapkan dan mempublikasikan dosen penguji.',
                                ],
                            ];
                        @endphp

                        {{-- Grid 2 Kolom (1 Kolom di layar kecil / 360px) untuk 5 Syarat Maju --}}
                        <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                            @foreach ($gateDisplayItems as $item)
                                <div
                                    wire:key="gate-item-{{ $item['code'] }}"
                                    @class([
                                        'flex items-center gap-3 rounded-lg border px-3.5 py-3',
                                        'border-fite-border bg-white' => $item['passed'],
                                        'border-[#FECDD3] bg-[#FFF1F2]' => ! $item['passed'],
                                    ])
                                >
                                    <span @class([
                                        'flex size-7 shrink-0 items-center justify-center rounded-full',
                                        'bg-[#F0FDF4] text-[#166534]' => $item['passed'],
                                        'bg-[#FFE4E6]/70 text-[#BE123C]' => ! $item['passed'],
                                    ])>
                                        @if ($item['passed'])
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
                                        <p class="text-sm font-medium leading-5 text-fite-text">{{ $item['label'] }}</p>
                                        @if (! $item['passed'] && $item['detail'] !== '')
                                            <p class="mt-0.5 break-words text-xs leading-4 text-[#9F1239]">
                                                {{ $item['detail'] }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Peringatan ringkas di bawah grid syarat saat Gate Gagal (tanpa mengulang daftar bullet) --}}
                        @if (! $gate->passed)
                            <div class="mt-4 rounded-lg border border-[#FECDD3] bg-[#FFF1F2] px-3.5 py-3 text-[13px] leading-5 text-[#9F1239]">
                                Pengajuan belum dapat dikirim. Lengkapi bagian yang kurang, lalu kembali ke halaman ini.
                            </div>
                        @endif
                    @endif
                </section>
            @endif

            {{-- 4. Card "Berkas yang ikut diajukan" --}}
            <section class="rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6">
                <h3 class="text-lg font-semibold leading-7 text-fite-text">Berkas yang ikut diajukan</h3>

                <div class="mt-4 space-y-2.5">
                    @forelse ($documentRows as $row)
                        <div
                            wire:key="stage-doc-{{ $row->key }}"
                            class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3 sm:flex-nowrap"
                        >
                            <flux:icon name="document-text" variant="outline" class="size-5 shrink-0 text-fite-text" />

                            <div class="min-w-0 flex-1">
                                <p class="break-all text-sm font-medium leading-5 text-fite-text sm:truncate">{{ $row->fileName }}</p>
                                <p @class([
                                    'text-xs leading-4',
                                    'text-fite-text-secondary' => $row->isUploaded(),
                                    'font-medium text-[#B02A37]' => ! $row->isUploaded(),
                                ])>{{ $row->sizeLabel }}</p>
                            </div>

                            @if ($row->isUploaded())
                                <x-ui.button size="sm" variant="ghost" icon="eye" wire:click="bukaPratinjau('{{ $row->key }}')">
                                    Lihat
                                </x-ui.button>
                            @else
                                <x-ui.badge-status status="tidak_layak">Belum ada</x-ui.badge-status>
                            @endif
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-fite-border px-4 py-6 text-center text-sm text-fite-text-secondary">
                            Belum ada berkas tahap {{ $selectedStage->name }} yang terdaftar di Modul 1.
                        </p>
                    @endforelse
                </div>

                @error('berkasPengajuan')
                    <p role="alert" class="mt-3 text-xs font-medium text-fite-danger">{{ $message }}</p>
                @enderror

                {{-- Unggahan perbaikan opsional saat pengajuan sebelumnya ditolak --}}
                @if ($isRejected && $canSubmit)
                    <div class="mt-4 grid grid-cols-1 gap-3 border-t border-fite-border pt-4 sm:grid-cols-2">
                        <div>
                            <label for="berkasPengajuan" class="block text-xs font-semibold text-fite-text">
                                Lampirkan berkas PDF perbaikan (opsional, maks. 10 MB)
                            </label>
                            <input
                                id="berkasPengajuan"
                                type="file"
                                wire:model="berkasPengajuan"
                                accept=".pdf,application/pdf"
                                class="mt-1.5 block w-full rounded-lg border border-fite-border bg-white px-3 py-2 text-xs text-fite-text file:me-3 file:rounded-md file:border-0 file:bg-fite-tint file:px-2.5 file:py-1 file:font-semibold file:text-fite-primary"
                            />
                        </div>
                        <div>
                            <label for="catatanPengajuan" class="block text-xs font-semibold text-fite-text">
                                Catatan perbaikan (opsional)
                            </label>
                            <input
                                id="catatanPengajuan"
                                type="text"
                                wire:model="catatanPengajuan"
                                maxlength="2000"
                                placeholder="Ringkasan perbaikan sesuai catatan penolakan"
                                class="mt-1.5 block h-10 w-full rounded-lg border border-fite-border bg-white px-3 text-sm text-fite-text placeholder:text-fite-text-secondary focus:border-fite-primary focus:outline-hidden"
                            />
                        </div>
                    </div>
                @endif
            </section>

            {{-- 5. Tombol Aksi di bawah Card Berkas (rata kiri, biru brand solid + ikon pesawat kertas diagonal) --}}
            @if ($canSubmit)
                <div class="flex flex-wrap items-center justify-start gap-3">
                    <button
                        type="button"
                        wire:click="mintaKonfirmasi"
                        @disabled($gate !== null && ! $gate->passed)
                        wire:loading.attr="disabled"
                        wire:target="mintaKonfirmasi,submit,berkasPengajuan"
                        class="inline-flex min-h-11 items-center justify-center gap-2.5 rounded-lg bg-fite-primary px-5 py-2.5 text-sm font-semibold leading-5 text-white transition-colors hover:bg-fite-primary-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:bg-fite-disabled disabled:text-fite-text-secondary disabled:hover:bg-fite-disabled"
                    >
                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 2L11 13" />
                            <path d="M22 2L15 22l-4-9-9-4z" />
                        </svg>
                        <span>{{ $isRejected ? 'Ajukan Ulang '.$selectedStage->name : 'Ajukan '.$selectedStage->name }}</span>
                    </button>
                </div>
            @endif
        @endif

        {{-- Riwayat Pengajuan (ditampilkan bila sudah ada aktivitas pengajuan/gate; terbaru di atas, waktu WIB) --}}
        @if (! $selectedStage->isLocked() && $history !== [])
            <section class="rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6">
                <h3 class="mb-4 text-lg font-semibold leading-7 text-fite-text">Riwayat pengajuan</h3>

                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Riwayat pengajuan, dapat digeser ke samping">
                    <table data-no-number class="min-w-full text-sm text-fite-text">
                        <thead class="bg-fite-subtle">
                            <tr>
                                @foreach (['Waktu', 'Oleh', 'Aksi', 'Catatan'] as $header)
                                    <th scope="col" class="h-11 px-4 text-start text-xs font-medium text-fite-text-secondary">{{ $header }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($history as $idx => $entry)
                                <tr wire:key="hist-{{ $idx }}" class="border-t border-fite-divider align-top">
                                    <td class="min-w-36 px-4 py-3">
                                        {{ \Carbon\Carbon::parse($entry->occurredAt)->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y · H.i') }} WIB
                                    </td>
                                    <td class="min-w-28 px-4 py-3">
                                        <div>{{ $entry->actorName }}</div>
                                        @if ($entry->stepLabel !== '' && $entry->stepLabel !== $entry->actorName)
                                            <div class="text-xs text-fite-text-secondary">{{ $entry->stepLabel }}</div>
                                        @endif
                                    </td>
                                    <td class="min-w-40 px-4 py-3">{{ $entry->action }}</td>
                                    <td class="min-w-56 break-words px-4 py-3">{{ $entry->note ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- Modal Konfirmasi Pengajuan ("Ajukan <Tahap>?" → Batal & Ya, ajukan) --}}
        @if ($tampilkanKonfirmasi && $canSubmit)
            <div
                class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
                x-data
                x-on:keydown.escape.window="$wire.batalKonfirmasi()"
                wire:click.self="batalKonfirmasi"
            >
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="judul-konfirmasi-pengajuan"
                    class="w-full max-w-[460px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]"
                >
                    <h3 id="judul-konfirmasi-pengajuan" class="text-lg font-semibold leading-7 text-fite-text">
                        {{ $isRejected ? 'Ajukan ulang '.$selectedStage->name.'?' : 'Ajukan '.$selectedStage->name.'?' }}
                    </h3>

                    <div class="mt-7 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end sm:gap-3">
                        <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="batalKonfirmasi">
                            Batal
                        </x-ui.button>
                        <x-ui.button class="w-full sm:w-auto" wire:click="submit" wire:loading.attr="disabled" wire:target="submit">
                            <span wire:loading.remove wire:target="submit">Ya, ajukan</span>
                            <span wire:loading wire:target="submit">Mengirim...</span>
                        </x-ui.button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Modal Pratinjau Berkas saat tombol "Lihat" diklik --}}
        @if ($pratinjauRow)
            <div
                class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
                x-data
                x-on:keydown.escape.window="$wire.tutupPratinjau()"
                wire:click.self="tutupPratinjau"
            >
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="judul-pratinjau-berkas"
                    class="max-h-[90vh] w-full max-w-[640px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 id="judul-pratinjau-berkas" class="text-lg font-semibold leading-7 text-fite-text">
                                {{ $pratinjauRow->documentName }}
                            </h3>
                            <p class="mt-0.5 break-all text-xs text-fite-text-secondary">
                                {{ $pratinjauRow->fileName }} · {{ $pratinjauRow->sizeLabel }}
                            </p>
                        </div>
                        <x-ui.badge-status status="diproses">Berkas Modul 1</x-ui.badge-status>
                    </div>

                    <div class="mt-4 rounded-lg bg-[#F1F4F8] p-4 sm:p-5">
                        <div class="mx-auto max-w-[520px] rounded bg-white p-6 shadow-[0_4px_18px_rgba(16,24,40,0.10)]">
                            <p class="border-b border-fite-border pb-2.5 text-center text-xs font-semibold tracking-wide text-fite-text">
                                INSTITUT TEKNOLOGI DEL · FAKULTAS INFORMATIKA DAN TEKNIK ELEKTRO
                            </p>
                            <p class="mt-4 text-center text-sm font-semibold text-fite-text">
                                {{ strtoupper($pratinjauRow->documentName) }}
                            </p>
                            <p class="mt-1 text-center text-xs text-fite-text-secondary">
                                {{ $group->officialCode }} · {{ $group->currentTitle ?? 'Judul Tugas Akhir' }}
                            </p>
                            @foreach ([92, 100, 86, 100, 70, 96, 100, 60] as $lebar)
                                <div class="mt-2.5 h-2 rounded bg-[#E5E9F0]" style="width: {{ $lebar }}%"></div>
                            @endforeach
                            <p class="mt-4 text-center text-xs text-fite-text-secondary">Halaman 1</p>
                        </div>
                    </div>

                    <div class="mt-5 flex justify-end border-t border-fite-border pt-4">
                        <x-ui.button variant="secondary" wire:click="tutupPratinjau">Tutup</x-ui.button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
