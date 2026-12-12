{{-- Dashboard Dosen / Ringkasan Asesmen (HTML v6 #/m2/dsn-dash), route m2.overview untuk Dosen. --}}
@php
    $kpiCards = [
        ['label' => 'Anak bimbingan', 'value' => $kpis['supervisedGroups'].' kelompok'],
        ['label' => 'Anak penguji', 'value' => $kpis['examinedActivities'].' kegiatan'],
        ['label' => 'Approval menunggu', 'value' => (string) $kpis['pendingApprovals']],
        ['label' => 'Berita acara perlu dikonfirmasi', 'value' => (string) $kpis['pendingMinutes']],
    ];
@endphp

<x-layouts::app title="Dashboard Dosen">
    <div class="mx-auto w-full max-w-[1056px] space-y-6">
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-6">
            <x-ui.page-header
                class="mb-0! max-w-[808px] flex-1 border-b-0! pb-0! [&_h1]:text-2xl! [&_p]:text-sm! [&_p]:leading-5!"
                title="Dashboard Dosen"
                description="Satu akun dosen. Peran pembimbing atau penguji ditentukan per kelompok, sehingga tidak perlu login ulang atau berganti peran."
            />
            <p class="shrink-0 pt-1 text-xs text-fite-text-secondary">
                {{ $simulated ? 'Hari ini (simulasi):' : 'Hari ini:' }}
                <span class="font-bold text-fite-text">{{ $todayLabel }}</span>
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($kpiCards as $card)
                <x-ui.card class="px-5 py-5">
                    <p class="text-xs text-fite-text-secondary">{{ $card['label'] }}</p>
                    <p class="mt-2 text-[28px] font-semibold leading-[34px] tracking-[-0.28px] text-fite-text">{{ $card['value'] }}</p>
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.card class="p-6">
            <h2 class="text-lg font-semibold text-fite-text">Perlu tindakan</h2>
            <p class="mt-1 text-xs text-fite-text-secondary">Approval dan tugas yang menunggu Anda</p>

            @if ($actions === [])
                <p class="mt-4 text-sm text-fite-text-secondary">Tidak ada tindakan yang menunggu.</p>
            @else
                <ul class="mt-4 divide-y divide-fite-divider">
                    @foreach ($actions as $action)
                        <li class="flex flex-wrap items-center justify-between gap-4 py-3.5 first:pt-0 last:pb-0">
                            <div class="flex min-w-0 flex-1 items-start gap-3.5">
                                @if ($action['type'] === 'minutes')
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#FFFBEB] text-[#B45309]">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                            <polyline points="14 2 14 8 20 8" />
                                            <path d="m9 15 2 2 4-4" />
                                        </svg>
                                    </span>
                                @else
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-fite-tint text-fite-primary">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M9 11l3 3L22 4" />
                                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                        </svg>
                                    </span>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-fite-text">{{ $action['groupCode'] }}</span>
                                        <span @class([
                                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium leading-4',
                                            'bg-[#FFFBEB] text-[#92400E]' => str_starts_with($action['roleLabel'], 'Penguji'),
                                            'bg-[#EFF6FF] text-[#1D4ED8]' => ! str_starts_with($action['roleLabel'], 'Penguji'),
                                        ])>
                                            {{ $action['roleLabel'] }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs font-medium leading-4 text-fite-text">{{ $action['title'] }}</p>
                                    <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ $action['meta'] }}</p>
                                </div>
                            </div>

                            <a
                                href="{{ $action['url'] }}"
                                wire:navigate
                                class="inline-flex h-[34px] shrink-0 items-center justify-center rounded-lg border border-[#0066CC] bg-white px-3.5 text-xs font-semibold text-[#0066CC] transition-colors hover:bg-fite-tint focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                            >
                                {{ $action['actionLabel'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card class="p-6">
            <h2 class="text-lg font-semibold text-fite-text">Sebagai pembimbing</h2>

            @if ($supervisedGroups === [])
                <p class="mt-3 text-sm text-fite-text-secondary">Tidak ada.</p>
            @else
                <ul class="mt-3 divide-y divide-fite-divider">
                    @foreach ($supervisedGroups as $group)
                        <li class="flex items-start gap-3.5 py-3.5 first:pt-1 last:pb-0">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-fite-tint text-fite-primary">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-fite-text">{{ $group['groupCode'] }}</span>
                                    <span class="inline-flex items-center rounded-full bg-[#EFF6FF] px-2.5 py-0.5 text-xs font-medium leading-4 text-[#1D4ED8]">
                                        {{ $group['roleLabel'] }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs leading-4 text-fite-text-secondary">{{ $group['title'] }}</p>
                                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ $group['meta'] }}</p>
                            </div>

                            @if ($group['url'] !== null)
                                <a
                                    href="{{ $group['url'] }}"
                                    wire:navigate
                                    class="shrink-0 self-center text-xs font-semibold text-fite-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                >
                                    Buka
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card class="p-6">
            <h2 class="text-lg font-semibold text-fite-text">Sebagai penguji</h2>

            @if ($examinedActivities === [])
                <p class="mt-3 text-sm text-fite-text-secondary">Tidak ada.</p>
            @else
                <ul class="mt-4 divide-y divide-fite-divider border-t border-fite-divider">
                    @foreach ($examinedActivities as $activity)
                        <li class="py-3.5 last:pb-0">
                            @if ($activity['roomUrl'] !== null)
                                <a
                                    href="{{ $activity['roomUrl'] }}"
                                    wire:navigate
                                    class="-mx-2 flex items-start gap-3 rounded-lg px-2 py-1 transition-colors hover:bg-fite-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                >
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-[10px] bg-[#FFFBEB] text-[#B45309]">
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                                        </svg>
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-medium text-fite-text">{{ $activity['groupCode'] }}</span>
                                            <span class="inline-flex items-center rounded-full bg-[#FFFBEB] px-2.5 py-0.5 text-xs font-medium leading-4 text-[#92400E]">
                                                {{ $activity['roleLabel'] }}
                                            </span>
                                        </div>
                                        <p class="mt-1 text-xs leading-4 text-fite-text-secondary">{{ $activity['title'] }}</p>
                                        <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ $activity['meta'] }}</p>
                                    </div>
                                </a>
                            @else
                                <div class="flex items-start gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-[10px] bg-[#FFFBEB] text-[#B45309]">
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                                        </svg>
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-medium text-fite-text">{{ $activity['groupCode'] }}</span>
                                            <span class="inline-flex items-center rounded-full bg-[#FFFBEB] px-2.5 py-0.5 text-xs font-medium leading-4 text-[#92400E]">
                                                {{ $activity['roleLabel'] }}
                                            </span>
                                        </div>
                                        <p class="mt-1 text-xs leading-4 text-fite-text-secondary">{{ $activity['title'] }}</p>
                                        <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ $activity['meta'] }}</p>
                                    </div>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
</x-layouts::app>
