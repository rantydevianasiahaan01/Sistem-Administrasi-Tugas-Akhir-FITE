{{--
    Header global.
    Figma "figma-proyek" > Header (M01/B02/K01/D01).
    Logo, nama sistem, notifikasi, nama pengguna + identitas. Dropdown akun: Profil dan Logout.
--}}
@props(['unread' => 0])

@php
    $user = auth()->user();
    $role = \App\Shared\Navigation\CurrentRole::for($user);
    $identitas = \App\Shared\Navigation\CurrentRole::identitas($user);
    // Profil dari fitur Auth (m1.profile.show); logout sesi web dari Fortify (POST /logout).
    $profilUrl = \Illuminate\Support\Facades\Route::has('m1.profile.show') ? route('m1.profile.show') : '#';
    $logoutUrl = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : null;
    $initials = \App\Shared\Navigation\Menu::initials($user->name);
    $periodeKoor = \App\Shared\Navigation\CurrentRole::periodeKoordinator($user);
@endphp

{{-- Warna bilah atas dari variabel --fite-kepala (dipasang partials/tema; mode gelap memakai versi gelap warna pilihan). --}}
<header {{ $attributes->class('sticky top-0 z-40 text-white transition-colors dark:shadow-[0_1px_0_#1E3A5F]') }} style="background-color: var(--fite-kepala, #0066CC)">
    {{-- Figma "figma-proyek" > Header: tinggi 72 px, logo 40×44, judul dua baris 17/600,
         tombol menu tepat di tepi kanan sidebar (260 px), lonceng + menu akun di kanan. --}}
    <div class="flex h-16 items-center gap-2 px-4 lg:h-[72px] lg:gap-4 lg:ps-5 lg:pe-5">
        {{-- Saat sidebar diciutkan (desktop), area judul ikut menyempit ke lebar rail 72 px: hanya logo Del yang tampil
             dan tombol menu bergeser ke tepi rail (masukan 7 Des 2026 no. 2). --}}
        <a href="{{ route('m1.dashboard') }}" wire:navigate
            class="flex shrink-0 items-center gap-2.5 overflow-hidden transition-[width] duration-200 lg:w-[227px]"
            :class="ciut && 'lg:w-[40px]! lg:gap-0'">
            {{-- 12 Des 2026: judul dua baris rapi (sebelumnya terpotong menjadi tiga baris); logo Del tetap apa adanya. --}}
            <x-modul1.logo class="h-9 shrink-0 lg:h-11" />
            <span class="leading-tight transition-opacity duration-150" :class="ciut && 'lg:w-0 lg:opacity-0'">
                <span class="block whitespace-nowrap text-[14px] font-semibold tracking-[-0.01em]">Sistem Administrasi TA</span>
                <span class="mt-0.5 block whitespace-nowrap text-[11px] font-medium text-white/75">FITE · Institut Teknologi Del</span>
            </span>
        </a>

        {{-- Desktop (>= 1024px): ciutkan / lebarkan sidebar. Layar kecil: buka drawer menu (dari layout Kelompok 5, PR #56).
             State `ciut` dan `mobileSidebarOpen` dipegang x-data di <body> layout. --}}
        <button
            type="button"
            x-on:click="window.innerWidth >= 1024 ? (ciut = !ciut) : (mobileSidebarOpen = !mobileSidebarOpen)"
            class="flex size-9 items-center justify-center rounded hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white"
            :aria-label="window.innerWidth >= 1024 ? (ciut ? 'Lebarkan menu' : 'Ciutkan menu') : 'Buka menu'"
            aria-label="Menu"
        >
            <flux:icon.bars-3 variant="outline" class="size-5" />
        </button>

        <div class="flex-1"></div>

        {{-- Figma K01–K42: penanda prodi · periode untuk Koordinator TA --}}
        @if ($periodeKoor)
            <flux:dropdown position="bottom" align="end" class="me-4 hidden md:block">
                <button type="button" class="flex h-9 items-center gap-2 rounded-lg border border-white/30 bg-white/10 px-3 text-[13px] font-medium hover:bg-white/15">
                    {{ $periodeKoor['label'] }}
                    <flux:icon.chevron-down variant="micro" class="size-4" />
                </button>
                <flux:menu>
                    @foreach ($periodeKoor['periods'] ?: [$periodeKoor['label']] as $p)
                        <flux:menu.item :icon="$p === $periodeKoor['label'] ? 'check' : null">{{ $p }}</flux:menu.item>
                    @endforeach
                </flux:menu>
            </flux:dropdown>
        @endif

        {{-- Mode terang/gelap (partials/tema) --}}
        <button
            type="button"
            x-data="{ gelap: window.FiteTema?.isDark() ?? false }"
            x-on:fite-tema.window="gelap = window.FiteTema.isDark()"
            x-on:click="window.FiteTema.toggle()"
            class="me-1 flex size-9 items-center justify-center rounded-md hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white lg:me-3"
            :aria-label="gelap ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
            :title="gelap ? 'Mode terang' : 'Mode gelap'"
            aria-label="Ganti mode tampilan"
        >
            <flux:icon.moon variant="outline" class="size-[22px]" x-show="! gelap" />
            <flux:icon.sun variant="outline" class="size-[22px]" x-show="gelap" x-cloak />
        </button>

        {{-- Notifikasi: lonceng asli dari fitur Notifications (FR-M00-07); placeholder bila fitur tidak terpasang --}}
        @if (\Illuminate\Support\Facades\Route::has('m1.notifications.index'))
            <livewire:modul1-notifications::bell />
        @else
        <flux:dropdown position="bottom" align="end">
            <button type="button" class="relative flex size-8 items-center justify-center rounded-md hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white" aria-label="Notifikasi{{ $unread ? ", $unread belum dibaca" : '' }}">
                <flux:icon.bell variant="outline" class="size-6" />
                @if ($unread > 0)
                    <span class="absolute -top-1 left-5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-fite-danger px-1 text-[10px] font-bold leading-none">{{ $unread > 9 ? '9+' : $unread }}</span>
                @endif
            </button>
            <flux:menu class="w-72">
                <div class="px-3 py-2 text-sm font-semibold text-fite-text">Notifikasi</div>
                <flux:menu.separator />
                <div class="px-3 py-6 text-center text-sm text-fite-text-secondary">Belum ada notifikasi.</div>
            </flux:menu>
        </flux:dropdown>
        @endif

        {{-- Akun pengguna (Figma "Akun · <peran>"): nama 14/600, identitas 12 #DBEAFE, chevron 20 px --}}
        <flux:dropdown position="bottom" align="end">
            <button type="button" class="flex h-11 items-center gap-3 rounded-md text-start hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white lg:ms-6 lg:min-w-[220px] lg:max-w-[300px] lg:px-1">
                <flux:avatar size="sm" :name="$user->name" :initials="$initials" class="lg:hidden" />
                <span class="hidden min-w-0 flex-1 lg:block">
                    <span class="block truncate text-sm font-semibold leading-[22px]">{{ $user->name }}</span>
                    <span class="block truncate text-xs leading-[18px] text-fite-header-sub">{{ $identitas }}</span>
                </span>
                <flux:icon.chevron-down variant="outline" class="hidden size-5 shrink-0 lg:block" />
            </button>

            {{-- 12 Des 2026: menu akun ditata ulang: kepala berisi avatar + nama + identitas, pilihan tampilan berjajar,
                 warna bilah atas berupa lingkaran bertanda centang, Logout berwarna merah. --}}
            <flux:menu class="w-72">
                <div class="flex items-center gap-3 px-3 pb-3 pt-2">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#E6F0FB] text-sm font-semibold text-fite-primary" aria-hidden="true">{{ $initials }}</span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold text-fite-text">{{ $user->name }}</span>
                        <span class="block truncate text-xs text-fite-text-secondary">{{ $identitas }}</span>
                    </span>
                </div>
                <flux:menu.item icon="user" :href="$profilUrl" wire:navigate>Profil Saya</flux:menu.item>
                <flux:menu.separator />
                <div class="space-y-3 px-3 pb-3 pt-2">
                    <div x-data="{ t: window.FiteTema?.get() ?? 'light' }" x-on:fite-tema.window="t = $event.detail">
                        <p class="mb-1.5 text-xs font-medium text-fite-text-secondary">Tampilan</p>
                        <div class="grid grid-cols-2 gap-1 rounded-lg bg-fite-subtle p-1" role="radiogroup" aria-label="Tampilan">
                            @foreach (['light' => ['sun', 'Terang'], 'dark' => ['moon', 'Gelap']] as $nilai => [$ikon, $label])
                                {{-- Bukan <button>: Flux menjadikan setiap tombol di dalam menu "menuitem" yang menutup menu saat diklik. --}}
                                <div role="radio" tabindex="0" x-on:click.stop="window.FiteTema.set('{{ $nilai }}')"
                                    x-on:keydown.enter.prevent.stop="window.FiteTema.set('{{ $nilai }}')" x-on:keydown.space.prevent.stop="window.FiteTema.set('{{ $nilai }}')"
                                    :aria-checked="t === '{{ $nilai }}'"
                                    :class="t === '{{ $nilai }}' ? 'bg-fite-card text-fite-primary shadow-fite-card' : 'text-fite-text-secondary hover:text-fite-text'"
                                    class="flex cursor-pointer select-none items-center justify-center gap-1.5 rounded-md py-1.5 text-xs font-medium focus-visible:outline-2 focus-visible:outline-fite-primary">
                                    <flux:icon :icon="$ikon" variant="micro" class="size-4" />{{ $label }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                    {{-- Warna bilah atas (9 Des 2026), seperti pilihan warna di CIS IT Del. --}}
                    <div x-data="{ w: window.FiteWarnaKepala?.get() ?? 'biru' }" x-on:fite-warna-kepala.window="w = $event.detail">
                        <p class="mb-1.5 text-xs font-medium text-fite-text-secondary">Warna bilah atas</p>
                        <div class="flex items-center justify-between" role="radiogroup" aria-label="Warna bilah atas">
                            @foreach (['biru' => ['#0066CC', 'Biru'], 'merah' => ['#C0392B', 'Merah'], 'hitam' => ['#1F2937', 'Hitam'], 'hijau' => ['#0F7A5C', 'Hijau'], 'ungu' => ['#5B4B9E', 'Ungu']] as $nilai => [$hex, $label])
                                <div role="radio" tabindex="0" title="{{ $label }}" aria-label="{{ $label }}"
                                    x-on:click.stop="window.FiteWarnaKepala.set('{{ $nilai }}')"
                                    x-on:keydown.enter.prevent.stop="window.FiteWarnaKepala.set('{{ $nilai }}')" x-on:keydown.space.prevent.stop="window.FiteWarnaKepala.set('{{ $nilai }}')"
                                    :aria-checked="w === '{{ $nilai }}'"
                                    :class="w === '{{ $nilai }}' ? 'ring-2 ring-offset-2 ring-fite-primary/60 dark:ring-offset-fite-card' : 'hover:scale-110'"
                                    class="flex size-8 cursor-pointer items-center justify-center rounded-full text-white shadow-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary" style="background-color: {{ $hex }}">
                                    <flux:icon.check variant="micro" class="size-4" x-show="w === '{{ $nilai }}'" />
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <flux:menu.separator />
                @if ($logoutUrl)
                    <form method="POST" action="{{ $logoutUrl }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" variant="danger" class="w-full">Logout</flux:menu.item>
                    </form>
                @else
                    <flux:menu.item icon="arrow-right-start-on-rectangle" disabled>Logout</flux:menu.item>
                @endif
            </flux:menu>
        </flux:dropdown>
    </div>
</header>
