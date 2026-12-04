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
@endphp

<header {{ $attributes->class('sticky top-0 z-40 bg-fite-primary text-white') }}>
    {{-- Figma "figma-proyek" > Header: tinggi 72 px, logo 40×44, judul dua baris 17/600,
         tombol menu tepat di tepi kanan sidebar (260 px), lonceng + menu akun di kanan. --}}
    <div class="flex h-16 items-center gap-2 px-4 lg:h-[72px] lg:gap-4 lg:ps-5 lg:pe-5">
        <a href="{{ route('m1.dashboard') }}" wire:navigate class="flex min-w-0 items-center gap-3 lg:w-[227px] lg:shrink-0">
            <x-modul1.logo class="h-9 w-8 lg:h-11 lg:w-10" />
            <span class="truncate text-sm font-semibold leading-tight lg:whitespace-normal lg:text-[17px] lg:leading-[21px]">
                Sistem Administrasi<br class="hidden lg:block"> TA FITE
            </span>
        </a>

        {{-- Ciutkan / lebarkan sidebar (desktop). State dipegang x-data di <body> layout. --}}
        <button
            type="button"
            x-on:click="ciut = !ciut"
            class="hidden size-9 items-center justify-center rounded hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white lg:flex"
            :aria-label="ciut ? 'Lebarkan menu' : 'Ciutkan menu'"
            aria-label="Ciutkan menu"
        >
            <flux:icon.bars-3 variant="outline" class="size-5" />
        </button>

        <div class="flex-1"></div>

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

            <flux:menu class="w-60">
                <div class="px-3 py-1 text-xs text-fite-text-secondary">Akun pengguna</div>
                <flux:menu.item icon="user" :href="$profilUrl" wire:navigate>Profil Saya</flux:menu.item>
                @if ($logoutUrl)
                    <form method="POST" action="{{ $logoutUrl }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">Logout</flux:menu.item>
                    </form>
                @else
                    <flux:menu.item icon="arrow-right-start-on-rectangle" disabled>Logout</flux:menu.item>
                @endif
            </flux:menu>
        </flux:dropdown>
    </div>
</header>
