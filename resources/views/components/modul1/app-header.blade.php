{{--
    Header global biru (Navigasi 01).
    Kiri: Logo IT Del, teks dua baris "Sistem Administrasi" / "TA FITE", dan tombol hamburger.
    Kanan: Lonceng notifikasi + badge bulat merah, nama pengguna + subteks NIM & Peserta TA, serta dropdown Profil Saya & Logout.
--}}
@props(['unread' => null])

@php
    $user = auth()->user();
    $role = \App\Shared\Navigation\CurrentRole::for($user);
    $identitas = \App\Shared\Navigation\CurrentRole::identitas($user);
    $profilUrl = \Illuminate\Support\Facades\Route::has('m1.profile.show') ? route('m1.profile.show') : '#';
    $logoutUrl = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : null;
    $berandaUrl = \Illuminate\Support\Facades\Route::has('m1.dashboard') ? route('m1.dashboard') : '/';

    $periodeLabel = '2026/2027';
    $prodiCode = null;
    if ($user) {
        try {
            $periodReader = app(\App\Contracts\Modul1\MasterData\PeriodReader::class);
            $studyProgramId = (int) ($user->study_program_id ?? 1);
            $activePeriod = $periodReader->activePeriod($studyProgramId);
            if ($activePeriod !== null && filled($activePeriod->name)) {
                $periodeLabel = $activePeriod->name;
            }
            if ($user->study_program_id !== null) {
                $studyProgram = $periodReader->studyProgram((int) $user->study_program_id);
                if (filled($studyProgram->code)) {
                    $prodiCode = $studyProgram->code;
                }
            }
        } catch (\Throwable) {
            // Fallback ke periode aktif default bila database belum tersedia.
        }
    }

    $subIdentitas = $identitas;
    if ($role === 'mahasiswa' && $user) {
        $nimText = filled($user->username ?? null) ? strtoupper((string) $user->username) : '';
        if ($nimText !== '' && ! str_contains($identitas, 'Peserta TA')) {
            $subIdentitas = "NIM {$nimText} · Peserta TA {$periodeLabel}";
        } elseif (! str_contains($identitas, 'Peserta TA') && filled($identitas)) {
            $subIdentitas = "{$identitas} · Peserta TA {$periodeLabel}";
        }
    } elseif ($role === 'dosen' && $prodiCode !== null && filled($identitas) && ! str_contains($identitas, $prodiCode)) {
        $subIdentitas = "{$identitas} · {$prodiCode}";
    }

    $notifCount = $unread !== null ? (int) $unread : 0;
    $notifPreviewTitle = null;
    $notifPreviewBody = null;
    $notifPreviewHref = \Illuminate\Support\Facades\Route::has('m2.submissions.index')
        ? route('m2.submissions.index')
        : '#';

    if ($unread === null && $user) {
        try {
            $notifCount = app(\App\Contracts\Modul1\Notifications\NotificationService::class)
                ->unreadCount((int) $user->id);
        } catch (\Throwable) {
            $notifCount = 0;
        }

        if (
            $user instanceof \App\Models\User
            && class_exists(\App\Modules\Modul2\Features\Submissions\Services\SubmissionService::class)
        ) {
            try {
                $subService = app(\App\Modules\Modul2\Features\Submissions\Services\SubmissionService::class);
                if ($role === 'mahasiswa') {
                    $studentGroup = $subService->resolveStudentGroup($user);
                    if ($studentGroup !== null) {
                        $activeStage = $subService->activeStageForGroup($studentGroup);
                        $existingSub = $activeStage->isBackedByContract
                            ? $subService->findSubmission($studentGroup->id, $activeStage->id)
                            : null;
                        $gateInfo = ($activeStage->isActive() && $activeStage->isBackedByContract)
                            ? $subService->evaluateGate($studentGroup->id, $activeStage->id)
                            : null;

                        if ($existingSub === null && $gateInfo !== null && $gateInfo->passed) {
                            $notifCount = max($notifCount, 1);
                            $notifPreviewTitle = "Siap mengajukan {$activeStage->name}";
                            $notifPreviewBody = "Seluruh syarat maju telah terpenuhi. Periksa berkas dan ajukan {$activeStage->name}.";
                        } elseif ($existingSub?->status === \App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus::Rejected) {
                            $notifCount = max($notifCount, 1);
                            $notifPreviewTitle = "Pengajuan {$activeStage->name} perlu perbaikan";
                            $notifPreviewBody = 'Baca catatan penolakan dan ajukan ulang berkas perbaikan Anda.';
                        }
                    }
                } elseif ($role === 'dosen') {
                    $pendingApprovals = $subService->supervisorPendingCount($user);
                    if ($pendingApprovals > 0) {
                        $notifCount = max($notifCount, $pendingApprovals);
                        $notifPreviewTitle = "{$pendingApprovals} pengajuan menunggu persetujuan";
                        $notifPreviewBody = 'Periksa berkas pengajuan seminar/sidang kelompok bimbingan Anda.';
                        $notifPreviewHref = \Illuminate\Support\Facades\Route::has('m2.submissions.approvals')
                            ? route('m2.submissions.approvals')
                            : '#';
                    }
                }
            } catch (\Throwable) {
                // Abaikan bila layanan kesiapan sedang diuji untuk kondisi gangguan.
            }
        }
    }
@endphp

<header {{ $attributes->class('sticky top-0 z-40 w-full bg-fite-primary text-white') }}>
    <div class="flex h-16 w-full items-center justify-between px-3 sm:px-5 md:h-[72px]">
        {{-- Kiri: Logo IT Del + Nama Sistem 2 Baris + Tombol Hamburger --}}
        <div class="flex min-w-0 items-center">
            <a href="{{ $berandaUrl }}" wire:navigate class="flex min-w-0 items-center gap-2.5 rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:gap-3">
                <x-modul1.logo class="h-9 w-8 shrink-0 sm:h-11 sm:w-10" />
                <span class="block text-[13px] font-semibold leading-[1.18] text-white sm:text-[17px]">
                    <span class="block whitespace-nowrap">Sistem Administrasi</span>
                    <span class="block whitespace-nowrap">TA FITE</span>
                </span>
            </a>

            <button
                type="button"
                x-data
                x-on:click="window.innerWidth >= 1024 ? $dispatch('fite-toggle-sidebar') : $dispatch('fite-toggle-mobile-sidebar')"
                class="ms-2 inline-flex size-9 shrink-0 items-center justify-center rounded-md text-white transition-colors hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white sm:ms-7"
                aria-label="Ciutkan atau buka menu navigasi"
            >
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>

        {{-- Kanan: Lonceng Notifikasi + Identitas Pengguna & Dropdown Akun --}}
        <div class="ms-auto flex min-w-0 shrink-0 items-center gap-1.5 sm:gap-5 md:gap-7">
            <flux:dropdown position="bottom" align="end">
                <button
                    type="button"
                    class="relative inline-flex size-9 shrink-0 items-center justify-center rounded-md text-white transition-colors hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white"
                    aria-label="Notifikasi{{ $notifCount > 0 ? ", {$notifCount} belum dibaca" : '' }}"
                >
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4zM10 20a2 2 0 0 0 4 0" />
                    </svg>
                    @if ($notifCount > 0)
                        <span class="absolute -top-0.5 -right-1 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-fite-danger px-1 text-[10px] font-bold leading-none text-white">
                            {{ $notifCount > 9 ? '9+' : $notifCount }}
                        </span>
                    @endif
                </button>

                <flux:menu class="w-80">
                    <div class="px-3 py-2 text-sm font-semibold text-fite-text">Notifikasi</div>
                    <flux:menu.separator />
                    @if ($notifPreviewTitle)
                        <a href="{{ $notifPreviewHref }}" wire:navigate class="block rounded-md px-3 py-2.5 text-start transition-colors hover:bg-fite-bg">
                            <p class="text-xs font-semibold text-fite-text">{{ $notifPreviewTitle }}</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-fite-text-secondary">{{ $notifPreviewBody }}</p>
                        </a>
                    @else
                        <div class="px-3 py-6 text-center text-sm text-fite-text-secondary">Belum ada notifikasi.</div>
                    @endif
                </flux:menu>
            </flux:dropdown>

            @if ($user)
                <flux:dropdown position="bottom" align="end">
                    <button
                        type="button"
                        class="flex min-h-11 max-w-[104px] items-center gap-1.5 rounded-md px-1.5 py-1 text-start text-white transition-colors hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white sm:max-w-none sm:gap-5 md:gap-7"
                        aria-haspopup="menu"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-xs font-semibold leading-4 text-white sm:text-sm sm:leading-5">{{ $user->name }}</span>
                            <span class="block truncate text-[10px] leading-3.5 text-[#DBEAFE] sm:text-xs sm:leading-4">{{ $subIdentitas }}</span>
                        </span>
                        <svg class="size-4 shrink-0 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9l6 6 6-6" />
                        </svg>
                    </button>

                    <flux:menu class="w-56 !rounded-xl !border-fite-border !p-1.5 !shadow-[0_10px_30px_rgba(0,0,0,0.12)]">
                        <a
                            href="{{ $profilUrl }}"
                            wire:navigate
                            class="flex items-center gap-2.5 rounded-lg px-3.5 py-2.5 text-sm font-normal text-fite-text transition-colors hover:bg-[#F8FAFC]"
                        >
                            <svg class="size-4 shrink-0 text-fite-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="8" r="4" /><path d="M4 21c0-4 4-6 8-6s8 2 8 6" />
                            </svg>
                            <span>Profil Saya</span>
                        </a>

                        @if ($logoutUrl)
                            <form method="POST" action="{{ $logoutUrl }}" class="w-full">
                                @csrf
                                <button
                                    type="submit"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2.5 text-start text-sm font-normal text-fite-danger transition-colors hover:bg-[#FFF1F2]/70"
                                >
                                    <svg class="size-4 shrink-0 text-fite-danger" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 17l5-5-5-5M15 12H3" />
                                    </svg>
                                    <span>Logout</span>
                                </button>
                            </form>
                        @else
                            <span class="flex cursor-not-allowed items-center gap-2.5 rounded-lg px-3.5 py-2.5 text-sm text-fite-danger/60">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 17l5-5-5-5M15 12H3" />
                                </svg>
                                <span>Logout</span>
                            </span>
                        @endif
                    </flux:menu>
                </flux:dropdown>
            @endif
        </div>
    </div>
</header>
