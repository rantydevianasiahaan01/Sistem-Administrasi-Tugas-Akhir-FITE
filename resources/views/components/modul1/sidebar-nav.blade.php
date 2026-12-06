{{--
    Sidebar navigasi kiri per peran (260 px pada desktop, 72 px saat diciutkan, serta drawer pada layar kecil).
    Untuk peran Mahasiswa, susunan menu dan submenu terintegrasi mengikuti prototipe Modul 1 + Modul 2.
--}}
@php
    use Illuminate\Support\Facades\Route;

    $user = auth()->user();
    $role = \App\Shared\Navigation\CurrentRole::for($user);
    $roleLabel = config("modul1.roles.$role", ucfirst($role));
    $items = in_array($role, ['mahasiswa', 'dosen'], true)
        ? collect()
        : \App\Shared\Navigation\Menu::for($role);

    $ajuanBadgeCount = 0;
    $dosenPendingCount = 0;
    $studentGroupId = null;
    $revisiBadgeCount = 0;
    $dosenRevisiCount = 0;

    if (
        $user instanceof \App\Models\User
        && class_exists(\App\Modules\Modul2\Features\Submissions\Services\SubmissionService::class)
    ) {
        try {
            $subSvc = app(\App\Modules\Modul2\Features\Submissions\Services\SubmissionService::class);
            if ($role === 'mahasiswa') {
                $studentGroup = $subSvc->resolveStudentGroup($user);
                if ($studentGroup !== null) {
                    $studentGroupId = $studentGroup->id;
                    $activeStage = $subSvc->activeStageForGroup($studentGroup);
                    $existingSub = $activeStage->isBackedByContract
                        ? $subSvc->findSubmission($studentGroup->id, $activeStage->id)
                        : null;
                    $gateCheck = ($activeStage->isActive() && $activeStage->isBackedByContract)
                        ? $subSvc->evaluateGate($studentGroup->id, $activeStage->id)
                        : null;

                    if (
                        ($existingSub === null && $gateCheck !== null && $gateCheck->passed)
                        || $existingSub?->status === \App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus::Rejected
                    ) {
                        $ajuanBadgeCount = 1;
                    }
                }
            } elseif ($role === 'dosen') {
                $dosenPendingCount = $subSvc->supervisorPendingCount($user);
            }
        } catch (\Throwable) {
            // Biarkan badge 0 bila layanan kesiapan sedang tidak tersedia.
        }
    }

    // F09.2: tandai menu Revisi bila mahasiswa masih harus mengunggah revisi.
    if ($role === 'mahasiswa' && $studentGroupId !== null && Route::has('m2.revisions.index')) {
        try {
            $revisiBadgeCount = app(\App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace::class)->needsUploadForGroup($studentGroupId) ? 1 : 0;
        } catch (\Throwable) {
            $revisiBadgeCount = 0;
        }
    }

    // F09.3: jumlah revisi yang menunggu keputusan dosen yang login.
    if ($role === 'dosen' && $user instanceof \App\Models\User && Route::has('m2.revisions.approvals')) {
        try {
            $dosenRevisiCount = app(\App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace::class)->pendingCountFor($user->id);
        } catch (\Throwable) {
            $dosenRevisiCount = 0;
        }
    }

    $isKelompokActive = request()->routeIs('m1.kelompok.*', 'm1.groups.*', 'm1.bimbingan.*', 'm1.dokumen.*', 'm1.topik.*');
    $isAsesmenActive = request()->routeIs('m2.submissions.*', 'm2.asesmen.*', 'm2.schedules.*', 'm2.jadwal.*', 'm2.revisions.*', 'm2.revisi.*');
    $isSubmissionsActive = request()->routeIs('m2.submissions.*');
    $isJadwalReady = Route::has('m2.schedules.index') || Route::has('m2.jadwal.index');
    $jadwalHref = Route::has('m2.schedules.index')
        ? route('m2.schedules.index')
        : (Route::has('m2.jadwal.index') ? route('m2.jadwal.index') : '#');
    $isRevisiReady = Route::has('m2.revisions.index') || Route::has('m2.revisi.index');
    $revisiHref = Route::has('m2.revisions.index')
        ? route('m2.revisions.index')
        : (Route::has('m2.revisi.index') ? route('m2.revisi.index') : '#');
    $isKelulusanReady = Route::has('m2.graduation.index') || Route::has('m2.grades.index');
    $kelulusanHref = Route::has('m2.graduation.index')
        ? route('m2.graduation.index')
        : (Route::has('m2.grades.index') ? route('m2.grades.index') : '#');
@endphp

<nav
    x-data="{
        ciut: localStorage.getItem('fite-sidebar-ciut') === '1',
        openKelompok: @js($isKelompokActive),
        openAsesmen: @js($isAsesmenActive || $ajuanBadgeCount > 0 || $dosenPendingCount > 0 || $dosenRevisiCount > 0),
    }"
    x-init="$watch('ciut', v => localStorage.setItem('fite-sidebar-ciut', v ? '1' : '0'))"
    x-on:fite-toggle-sidebar.window="ciut = !ciut"
    :class="ciut ? 'lg:w-[72px] w-[260px]' : 'w-[260px]'"
    aria-label="Menu {{ $roleLabel }}"
    {{ $attributes->class('flex flex-col gap-1 bg-white px-3 py-4 transition-[width] duration-200') }}
>
    {{-- Judul Peran di Atas Sidebar --}}
    <div x-show="!ciut" class="px-3 pb-3 pt-1">
        <p class="truncate text-[15px] font-semibold leading-5 text-fite-text">{{ $roleLabel }}</p>
    </div>

    @if ($role === 'mahasiswa')
        {{-- 1. Beranda --}}
        @php
            $berandaReady = Route::has('m1.dashboard');
            $berandaCurrent = $berandaReady && request()->routeIs('m1.dashboard');
        @endphp
        <a
            href="{{ $berandaReady ? route('m1.dashboard') : '#' }}"
            @if ($berandaReady) wire:navigate @endif
            @if ($berandaCurrent) aria-current="page" @endif
            title="Beranda"
            @class([
                'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                'bg-[#EEF5FD] font-semibold text-[#004C99]' => $berandaCurrent,
                'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $berandaCurrent,
            ])
            :class="ciut && 'lg:justify-center lg:px-0'"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
            </svg>
            <span x-show="!ciut" class="truncate">Beranda</span>
        </a>

        {{-- 2. Pendaftaran TA --}}
        @php
            $pendaftaranRoute = Route::has('m1.registration.form') ? 'm1.registration.form' : 'm1.pendaftaran.index';
            $pendaftaranReady = Route::has($pendaftaranRoute);
            $pendaftaranCurrent = $pendaftaranReady && request()->routeIs('m1.registration.*', 'm1.pendaftaran.*');
        @endphp
        <a
            href="{{ $pendaftaranReady ? route($pendaftaranRoute) : '#' }}"
            @if ($pendaftaranReady) wire:navigate @endif
            @if ($pendaftaranCurrent) aria-current="page" @endif
            title="Pendaftaran TA"
            @class([
                'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                'bg-[#EEF5FD] font-semibold text-[#004C99]' => $pendaftaranCurrent,
                'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $pendaftaranCurrent,
            ])
            :class="ciut && 'lg:justify-center lg:px-0'"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z" />
                <path d="M14 3v5h5M8 13h8M8 17h6" />
            </svg>
            <span x-show="!ciut" class="truncate">Pendaftaran TA</span>
        </a>

        {{-- 3. Kelompok TA (Dropdown) --}}
        <div>
            <button
                type="button"
                x-on:click="if (ciut) { ciut = false; openKelompok = true; } else { openKelompok = !openKelompok; }"
                :aria-expanded="openKelompok.toString()"
                title="Kelompok TA"
                @class([
                    'flex min-h-[42px] w-full items-center gap-3 rounded-lg px-3 text-start text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'font-semibold text-[#004C99]' => $isKelompokActive,
                    'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $isKelompokActive,
                ])
                :class="ciut && 'lg:justify-center lg:px-0'"
            >
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="8" r="3.5" />
                    <path d="M2 20c0-3.5 3-6 7-6s7 2.5 7 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14c2.5.6 4 2.8 4 6" />
                </svg>
                <span x-show="!ciut" class="flex-1 truncate">Kelompok TA</span>
                <svg
                    x-show="!ciut"
                    :class="openKelompok && 'rotate-180'"
                    class="size-4 shrink-0 transition-transform duration-150"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M6 9l6 6 6-6" />
                </svg>
            </button>

            <div
                x-show="openKelompok && !ciut"
                x-cloak
                role="group"
                aria-label="Kelompok TA"
                class="ms-[22px] mt-1 mb-1.5 space-y-0.5 border-s border-[#E5E7EB] ps-3"
            >
                @php
                    $kelompokSubItems = [
                        ['label' => 'Ringkasan', 'ready' => Route::has('m1.kelompok.index'), 'href' => Route::has('m1.kelompok.index') ? route('m1.kelompok.index') : '#', 'current' => request()->routeIs('m1.kelompok.*')],
                        ['label' => 'Usulan Judul', 'ready' => $studentGroupId !== null && Route::has('m1.groups.title'), 'href' => ($studentGroupId !== null && Route::has('m1.groups.title')) ? route('m1.groups.title', ['group' => $studentGroupId]) : '#', 'current' => request()->routeIs('m1.groups.title')],
                        ['label' => 'Bimbingan & MoM', 'ready' => Route::has('m1.bimbingan.index'), 'href' => Route::has('m1.bimbingan.index') ? route('m1.bimbingan.index') : '#', 'current' => request()->routeIs('m1.bimbingan.*')],
                        ['label' => 'Dokumen & Kesiapan Maju', 'ready' => Route::has('m1.dokumen.index'), 'href' => Route::has('m1.dokumen.index') ? route('m1.dokumen.index') : '#', 'current' => request()->routeIs('m1.dokumen.*')],
                    ];
                @endphp
                @foreach ($kelompokSubItems as $sub)
                    <a
                        href="{{ $sub['href'] }}"
                        @if ($sub['ready']) wire:navigate @endif
                        @class([
                            'flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm transition-colors',
                            'bg-[#EEF5FD] font-semibold text-[#004C99]' => $sub['current'],
                            'text-[#4B5563] hover:bg-[#F3F4F6] hover:text-fite-text' => ! $sub['current'],
                        ])
                    >
                        <span class="flex-1">{{ $sub['label'] }}</span>
                    </a>
                @endforeach
                <div class="my-1.5 border-t border-fite-border"></div>
                <a
                    href="{{ Route::has('m1.topik.index') ? route('m1.topik.index') : '#' }}"
                    @if (Route::has('m1.topik.index')) wire:navigate @endif
                    class="flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-[#4B5563] transition-colors hover:bg-[#F3F4F6] hover:text-fite-text"
                >
                    <span class="flex-1">Topik Dosen</span>
                </a>
            </div>
        </div>

        {{-- 4. Seminar & Sidang (Dropdown Aktif pada Modul 2 Asesmen) --}}
        <div>
            <button
                type="button"
                x-on:click="if (ciut) { ciut = false; openAsesmen = true; } else { openAsesmen = !openAsesmen; }"
                :aria-expanded="openAsesmen.toString()"
                title="Seminar & Sidang"
                @class([
                    'flex min-h-[42px] w-full items-center gap-3 rounded-lg px-3 text-start text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'font-semibold text-[#004C99]' => $isAsesmenActive,
                    'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $isAsesmenActive,
                ])
                :class="ciut && 'lg:justify-center lg:px-0'"
            >
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 2L11 13" />
                    <path d="M22 2L15 22l-4-9-9-4z" />
                </svg>
                <span x-show="!ciut" class="flex-1 truncate">Seminar &amp; Sidang</span>
                @if ($ajuanBadgeCount > 0)
                    <span
                        x-show="!ciut && !openAsesmen"
                        class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white"
                    >
                        {{ $ajuanBadgeCount }}
                    </span>
                @endif
                <svg
                    x-show="!ciut"
                    :class="openAsesmen && 'rotate-180'"
                    class="size-4 shrink-0 transition-transform duration-150"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M6 9l6 6 6-6" />
                </svg>
            </button>

            <div
                x-show="openAsesmen && !ciut"
                role="group"
                aria-label="Seminar & Sidang"
                class="ms-[22px] mt-1 mb-1.5 space-y-0.5 border-s border-[#E5E7EB] ps-3"
            >
                {{-- Ringkasan Asesmen --}}
                @php
                    $ringkasanAsesmenReady = Route::has('m2.asesmen.index') || Route::has('m2.dashboard');
                    $ringkasanAsesmenHref = Route::has('m2.asesmen.index')
                        ? route('m2.asesmen.index')
                        : (Route::has('m2.dashboard') ? route('m2.dashboard') : '#');
                    $ringkasanAsesmenCurrent = $ringkasanAsesmenReady && request()->routeIs('m2.asesmen.*', 'm2.dashboard');
                @endphp
                <a
                    href="{{ $ringkasanAsesmenHref }}"
                    @if ($ringkasanAsesmenReady) wire:navigate @endif
                    @if ($ringkasanAsesmenCurrent) aria-current="page" @endif
                    @class([
                        'flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm transition-colors',
                        'bg-[#EEF5FD] font-semibold text-[#004C99]' => $ringkasanAsesmenCurrent,
                        'text-[#4B5563] hover:bg-[#F3F4F6] hover:text-fite-text' => ! $ringkasanAsesmenCurrent,
                    ])
                >
                    <span class="flex-1">Ringkasan Asesmen</span>
                </a>

                {{-- Pengajuan Seminar/Sidang --}}
                <a
                    href="{{ Route::has('m2.submissions.index') ? route('m2.submissions.index') : '#' }}"
                    @if (Route::has('m2.submissions.index')) wire:navigate @endif
                    @if ($isSubmissionsActive) aria-current="page" @endif
                    @class([
                        'flex min-h-9 items-center gap-2 rounded-md px-2.5 py-2 text-sm leading-5 transition-colors',
                        'bg-[#EEF5FD] font-semibold text-[#004C99]' => $isSubmissionsActive,
                        'text-[#4B5563] hover:bg-[#F3F4F6] hover:text-fite-text' => ! $isSubmissionsActive,
                    ])
                >
                    <span class="flex-1">Pengajuan Seminar/Sidang</span>
                    @if ($ajuanBadgeCount > 0)
                        <span
                            class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white"
                            aria-label="{{ $ajuanBadgeCount }} perlu tindakan"
                        >
                            {{ $ajuanBadgeCount }}
                        </span>
                    @endif
                </a>

                {{-- Jadwal (terkunci bila belum tersedia) --}}
                @if ($isJadwalReady)
                    <a
                        href="{{ $jadwalHref }}"
                        wire:navigate
                        @class([
                            'flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm transition-colors',
                            'bg-[#EEF5FD] font-semibold text-[#004C99]' => request()->routeIs('m2.schedules.*', 'm2.jadwal.*'),
                            'text-[#4B5563] hover:bg-[#F3F4F6] hover:text-fite-text' => ! request()->routeIs('m2.schedules.*', 'm2.jadwal.*'),
                        ])
                    >
                        <span class="flex-1">Jadwal</span>
                    </a>
                @else
                    <span
                        class="flex min-h-9 cursor-not-allowed items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-[#9CA3AF]"
                        aria-disabled="true"
                        title="Tersedia setelah jadwal seminar/sidang ditetapkan"
                    >
                        <span class="flex-1">Jadwal</span>
                        <svg class="size-3.5 shrink-0 text-[#9CA3AF]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="5" y="11" width="14" height="9" rx="2" />
                            <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                        </svg>
                    </span>
                @endif

                {{-- Revisi (terkunci bila belum tersedia) --}}
                @if ($isRevisiReady)
                    <a
                        href="{{ $revisiHref }}"
                        wire:navigate
                        @class([
                            'flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm transition-colors',
                            'bg-[#EEF5FD] font-semibold text-[#004C99]' => request()->routeIs('m2.revisions.*', 'm2.revisi.*'),
                            'text-[#4B5563] hover:bg-[#F3F4F6] hover:text-fite-text' => ! request()->routeIs('m2.revisions.*', 'm2.revisi.*'),
                        ])
                    >
                        <span class="flex-1">Revisi</span>
                        @if ($revisiBadgeCount > 0)
                            <span
                                class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white"
                                aria-label="{{ $revisiBadgeCount }} perlu tindakan"
                            >
                                {{ $revisiBadgeCount }}
                            </span>
                        @endif
                    </a>
                @else
                    <span
                        class="flex min-h-9 cursor-not-allowed items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-[#9CA3AF]"
                        aria-disabled="true"
                        title="Tersedia setelah pelaksanaan seminar/sidang"
                    >
                        <span class="flex-1">Revisi</span>
                        <svg class="size-3.5 shrink-0 text-[#9CA3AF]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="5" y="11" width="14" height="9" rx="2" />
                            <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                        </svg>
                    </span>
                @endif
            </div>
        </div>

        {{-- 5. Nilai & Kelulusan (Terkunci dengan ikon gembok) --}}
        @if ($isKelulusanReady)
            <a
                href="{{ $kelulusanHref }}"
                wire:navigate
                title="Nilai & Kelulusan"
                @class([
                    'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'bg-[#EEF5FD] font-semibold text-[#004C99]' => request()->routeIs('m2.graduation.*', 'm2.grades.*'),
                    'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! request()->routeIs('m2.graduation.*', 'm2.grades.*'),
                ])
                :class="ciut && 'lg:justify-center lg:px-0'"
            >
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 10L12 5 2 10l10 5 10-5z" />
                    <path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5" />
                    <path d="M22 10v6" />
                </svg>
                <span x-show="!ciut" class="flex-1 truncate">Nilai &amp; Kelulusan</span>
            </a>
        @else
            <div
                aria-disabled="true"
                title="Nilai & Kelulusan – tersedia setelah tahap penilaian dibuka"
                class="flex min-h-[42px] cursor-not-allowed items-center gap-3 rounded-lg px-3 text-sm text-[#9CA3AF]"
                :class="ciut && 'lg:justify-center lg:px-0'"
            >
                <svg class="size-5 shrink-0 text-[#9CA3AF]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 10L12 5 2 10l10 5 10-5z" />
                    <path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5" />
                    <path d="M22 10v6" />
                </svg>
                <span x-show="!ciut" class="flex-1 truncate">Nilai &amp; Kelulusan</span>
                <svg x-show="!ciut" class="size-4 shrink-0 text-[#9CA3AF]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="5" y="11" width="14" height="9" rx="2" />
                    <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                </svg>
            </div>
        @endif

        {{-- 6. Repositori TA --}}
        @php
            $repoReady = Route::has('m2.repository.index');
            $repoCurrent = $repoReady && request()->routeIs('m2.repository.*');
        @endphp
        <a
            href="{{ $repoReady ? route('m2.repository.index') : '#' }}"
            @if ($repoReady) wire:navigate @endif
            @if ($repoCurrent) aria-current="page" @endif
            title="Repositori TA"
            @class([
                'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                'bg-[#EEF5FD] font-semibold text-[#004C99]' => $repoCurrent,
                'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $repoCurrent,
            ])
            :class="ciut && 'lg:justify-center lg:px-0'"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7" />
                <path d="M20 20l-4-4" />
            </svg>
            <span x-show="!ciut" class="truncate">Repositori TA</span>
        </a>

        {{-- 7. Pengumuman --}}
        @php
            $pengumumanReady = Route::has('m1.pengumuman.index');
            $pengumumanCurrent = $pengumumanReady && request()->routeIs('m1.pengumuman.*');
        @endphp
        <a
            href="{{ $pengumumanReady ? route('m1.pengumuman.index') : '#' }}"
            @if ($pengumumanReady) wire:navigate @endif
            @if ($pengumumanCurrent) aria-current="page" @endif
            title="Pengumuman"
            @class([
                'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                'bg-[#EEF5FD] font-semibold text-[#004C99]' => $pengumumanCurrent,
                'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $pengumumanCurrent,
            ])
            :class="ciut && 'lg:justify-center lg:px-0'"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15 9a3 3 0 0 1 0 6M18 6a7 7 0 0 1 0 12" />
            </svg>
            <span x-show="!ciut" class="truncate">Pengumuman</span>
        </a>
    @elseif ($role === 'dosen')
        {{-- Menu peran Dosen mengikuti prototipe Modul 1 + Modul 2 (termasuk Seminar & Sidang > Persetujuan) --}}
        @php
            $berandaDsnReady = Route::has('m1.dashboard');
            $berandaDsnCurrent = $berandaDsnReady && request()->routeIs('m1.dashboard');
            $usulanDsnReady = Route::has('m1.title-proposals.index');
            $usulanDsnCurrent = $usulanDsnReady && request()->routeIs('m1.title-proposals.*');
            $bimbinganDsnRoute = Route::has('m1.lecturer.supervised') ? 'm1.lecturer.supervised' : 'm1.anak-bimbingan.index';
            $bimbinganDsnReady = Route::has($bimbinganDsnRoute);
            $bimbinganDsnCurrent = $bimbinganDsnReady && request()->routeIs('m1.lecturer.supervised*', 'm1.anak-bimbingan.*');
            $pengujiDsnRoute = Route::has('m1.lecturer.examined') ? 'm1.lecturer.examined' : 'm1.anak-penguji.index';
            $pengujiDsnReady = Route::has($pengujiDsnRoute);
            $persetujuanReady = Route::has('m2.submissions.approvals');
            $persetujuanCurrent = $persetujuanReady && request()->routeIs('m2.submissions.approvals');
            $topikDsnReady = Route::has('m1.topik.index');
            $topikDsnCurrent = $topikDsnReady && request()->routeIs('m1.topik.*');
            $repoDsnReady = Route::has('m2.repository.index');
            $repoDsnCurrent = $repoDsnReady && request()->routeIs('m2.repository.*');
            $pengumumanDsnReady = Route::has('m1.pengumuman.index');
            $pengumumanDsnCurrent = $pengumumanDsnReady && request()->routeIs('m1.pengumuman.*');
        @endphp

        {{-- 1. Beranda --}}
        <a
            href="{{ $berandaDsnReady ? route('m1.dashboard') : '#' }}"
            @if ($berandaDsnReady) wire:navigate @endif
            @if ($berandaDsnCurrent) aria-current="page" @endif
            title="Beranda"
            @class([
                'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                'bg-[#EEF5FD] font-semibold text-[#004C99]' => $berandaDsnCurrent,
                'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $berandaDsnCurrent,
            ])
            :class="ciut && 'lg:justify-center lg:px-0'"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
            </svg>
            <span x-show="!ciut" class="truncate">Beranda</span>
        </a>

        {{-- 2. Usulan Judul --}}
        <a
            href="{{ $usulanDsnReady ? route('m1.title-proposals.index') : '#' }}"
            @if ($usulanDsnReady) wire:navigate @endif
            @if ($usulanDsnCurrent) aria-current="page" @endif
            title="Usulan Judul"
            @class([
                'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                'bg-[#EEF5FD] font-semibold text-[#004C99]' => $usulanDsnCurrent,
                'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $usulanDsnCurrent,
            ])
            :class="ciut && 'lg:justify-center lg:px-0'"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z" />
                <path d="M14 3v5h5M8 13h8M8 17h6" />
            </svg>
            <span x-show="!ciut" class="flex-1 truncate">Usulan Judul</span>
        </a>

        {{-- 3. Kelompok Bimbingan --}}
        <a
            href="{{ $bimbinganDsnReady ? route($bimbinganDsnRoute) : '#' }}"
            @if ($bimbinganDsnReady) wire:navigate @endif
            @if ($bimbinganDsnCurrent) aria-current="page" @endif
            title="Kelompok Bimbingan"
            @class([
                'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                'bg-[#EEF5FD] font-semibold text-[#004C99]' => $bimbinganDsnCurrent,
                'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $bimbinganDsnCurrent,
            ])
            :class="ciut && 'lg:justify-center lg:px-0'"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="9" cy="8" r="3.5" />
                <path d="M2 20c0-3.5 3-6 7-6s7 2.5 7 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14c2.5.6 4 2.8 4 6" />
            </svg>
            <span x-show="!ciut" class="truncate">Kelompok Bimbingan</span>
        </a>

        {{-- 4. Seminar & Sidang (Dropdown Dosen) --}}
        <div>
            <button
                type="button"
                x-on:click="if (ciut) { ciut = false; openAsesmen = true; } else { openAsesmen = !openAsesmen; }"
                :aria-expanded="openAsesmen.toString()"
                title="Seminar & Sidang"
                @class([
                    'flex min-h-[42px] w-full items-center gap-3 rounded-lg px-3 text-start text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'font-semibold text-[#004C99]' => $isAsesmenActive,
                    'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $isAsesmenActive,
                ])
                :class="ciut && 'lg:justify-center lg:px-0'"
            >
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 2L11 13" />
                    <path d="M22 2L15 22l-4-9-9-4z" />
                </svg>
                <span x-show="!ciut" class="flex-1 truncate">Seminar &amp; Sidang</span>
                @if ($dosenPendingCount > 0)
                    <span
                        x-show="!ciut && !openAsesmen"
                        class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white"
                    >
                        {{ $dosenPendingCount }}
                    </span>
                @endif
                <svg
                    x-show="!ciut"
                    :class="openAsesmen && 'rotate-180'"
                    class="size-4 shrink-0 transition-transform duration-150"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M6 9l6 6 6-6" />
                </svg>
            </button>

            <div
                x-show="openAsesmen && !ciut"
                role="group"
                aria-label="Seminar & Sidang"
                class="ms-[22px] mt-1 mb-1.5 space-y-0.5 border-s border-[#E5E7EB] ps-3"
            >
                <a
                    href="{{ Route::has('m2.asesmen.index') ? route('m2.asesmen.index') : '#' }}"
                    @if (Route::has('m2.asesmen.index')) wire:navigate @endif
                    class="flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-[#4B5563] transition-colors hover:bg-[#F3F4F6] hover:text-fite-text"
                >
                    <span class="flex-1">Ringkasan Asesmen</span>
                </a>

                <a
                    href="{{ $persetujuanReady ? route('m2.submissions.approvals') : '#' }}"
                    @if ($persetujuanReady) wire:navigate @endif
                    @if ($persetujuanCurrent) aria-current="page" @endif
                    @class([
                        'flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm transition-colors',
                        'bg-[#EEF5FD] font-semibold text-[#004C99]' => $persetujuanCurrent,
                        'text-[#4B5563] hover:bg-[#F3F4F6] hover:text-fite-text' => ! $persetujuanCurrent,
                    ])
                >
                    <span class="flex-1">Persetujuan</span>
                    @if ($dosenPendingCount > 0)
                        <span
                            class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white"
                            aria-label="{{ $dosenPendingCount }} menunggu persetujuan"
                        >
                            {{ $dosenPendingCount }}
                        </span>
                    @endif
                </a>

                @if (Route::has('m2.revisions.approvals'))
                    <a
                        href="{{ route('m2.revisions.approvals') }}"
                        wire:navigate
                        @class([
                            'flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm transition-colors',
                            'bg-[#EEF5FD] font-semibold text-[#004C99]' => request()->routeIs('m2.revisions.approvals'),
                            'text-[#4B5563] hover:bg-[#F3F4F6] hover:text-fite-text' => ! request()->routeIs('m2.revisions.approvals'),
                        ])
                    >
                        <span class="flex-1">Persetujuan Revisi</span>
                        @if ($dosenRevisiCount > 0)
                            <span
                                class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white"
                                aria-label="{{ $dosenRevisiCount }} menunggu keputusan"
                            >
                                {{ $dosenRevisiCount }}
                            </span>
                        @endif
                    </a>
                @endif

                <a
                    href="{{ $pengujiDsnReady ? route($pengujiDsnRoute) : '#' }}"
                    @if ($pengujiDsnReady) wire:navigate @endif
                    class="flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-[#4B5563] transition-colors hover:bg-[#F3F4F6] hover:text-fite-text"
                >
                    <span class="flex-1">Anak Penguji</span>
                </a>

                <a
                    href="{{ $bimbinganDsnReady ? route($bimbinganDsnRoute) : '#' }}"
                    @if ($bimbinganDsnReady) wire:navigate @endif
                    class="flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-[#4B5563] transition-colors hover:bg-[#F3F4F6] hover:text-fite-text"
                >
                    <span class="flex-1">Anak Bimbingan</span>
                </a>

                <a
                    href="{{ $isJadwalReady ? $jadwalHref : '#' }}"
                    @if ($isJadwalReady) wire:navigate @endif
                    class="flex min-h-9 items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-[#4B5563] transition-colors hover:bg-[#F3F4F6] hover:text-fite-text"
                >
                    <span class="flex-1">Jadwal</span>
                </a>
            </div>
        </div>

        {{-- 5. Topik TA --}}
        <a
            href="{{ $topikDsnReady ? route('m1.topik.index') : '#' }}"
            @if ($topikDsnReady) wire:navigate @endif
            @if ($topikDsnCurrent) aria-current="page" @endif
            title="Topik TA"
            @class([
                'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                'bg-[#EEF5FD] font-semibold text-[#004C99]' => $topikDsnCurrent,
                'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $topikDsnCurrent,
            ])
            :class="ciut && 'lg:justify-center lg:px-0'"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 6a1 1 0 0 1 1-1h5l2 2h9a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z" />
            </svg>
            <span x-show="!ciut" class="truncate">Topik TA</span>
        </a>

        {{-- 6. Repositori TA --}}
        <a
            href="{{ $repoDsnReady ? route('m2.repository.index') : '#' }}"
            @if ($repoDsnReady) wire:navigate @endif
            @if ($repoDsnCurrent) aria-current="page" @endif
            title="Repositori TA"
            @class([
                'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                'bg-[#EEF5FD] font-semibold text-[#004C99]' => $repoDsnCurrent,
                'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $repoDsnCurrent,
            ])
            :class="ciut && 'lg:justify-center lg:px-0'"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7" />
                <path d="M20 20l-4-4" />
            </svg>
            <span x-show="!ciut" class="truncate">Repositori TA</span>
        </a>

        {{-- 7. Pengumuman --}}
        <a
            href="{{ $pengumumanDsnReady ? route('m1.pengumuman.index') : '#' }}"
            @if ($pengumumanDsnReady) wire:navigate @endif
            @if ($pengumumanDsnCurrent) aria-current="page" @endif
            title="Pengumuman"
            @class([
                'flex min-h-[42px] items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                'bg-[#EEF5FD] font-semibold text-[#004C99]' => $pengumumanDsnCurrent,
                'font-normal text-[#374151] hover:bg-[#F3F4F6]' => ! $pengumumanDsnCurrent,
            ])
            :class="ciut && 'lg:justify-center lg:px-0'"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15 9a3 3 0 0 1 0 6M18 6a7 7 0 0 1 0 12" />
            </svg>
            <span x-show="!ciut" class="truncate">Pengumuman</span>
        </a>
    @else
        {{-- Menu peran Koordinator TA dan BAAF dari konfigurasi Modul 1 --}}
        @foreach ($items as $item)
            <a
                href="{{ $item['href'] }}"
                @if ($item['ready']) wire:navigate @else aria-disabled="true" tabindex="-1" @endif
                @if ($item['current']) aria-current="page" @endif
                title="{{ $item['label'] }}"
                @class([
                    'flex h-11 items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'bg-fite-tint font-medium text-fite-primary' => $item['current'],
                    'text-fite-text hover:bg-fite-bg' => ! $item['current'] && $item['ready'],
                    'pointer-events-none text-fite-text opacity-50' => ! $item['ready'],
                ])
                :class="ciut && 'lg:justify-center lg:px-0'"
            >
                <flux:icon :name="$item['icon']" variant="outline" class="size-5 shrink-0" />
                <span x-show="!ciut" class="truncate">{{ $item['label'] }}</span>
            </a>
        @endforeach
    @endif
</nav>
