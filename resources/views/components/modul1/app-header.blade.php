{{--
    Header global.
    Figma: FITE M1 / 03 · Navigation & actors > 01 / Global header.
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
    <div class="flex h-16 items-center gap-2 px-4 lg:h-[72px] lg:gap-6 lg:px-6">
        <a href="{{ route('m1.dashboard') }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-2 lg:gap-6">
            <x-modul1.logo class="size-8 lg:size-10" />
            <span class="truncate text-xs font-medium lg:text-[17px] lg:font-semibold lg:leading-7">Sistem Administrasi TA FITE</span>
        </a>

        {{-- Notifikasi: lonceng asli dari fitur Notifications (FR-M00-07); placeholder bila fitur tidak terpasang --}}
        @if (\Illuminate\Support\Facades\Route::has('m1.notifications.index'))
            <livewire:modul1-notifications::bell />
        @else
        <flux:dropdown position="bottom" align="end">
            <button type="button" class="flex items-center gap-1 rounded-md p-1 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white" aria-label="Notifikasi{{ $unread ? ", $unread belum dibaca" : '' }}">
                <flux:icon.bell variant="outline" class="size-5" />
                @if ($unread > 0)
                    <span class="rounded-full bg-fite-danger px-1.5 py-0.5 text-xs font-medium leading-4">{{ $unread > 9 ? '9+' : $unread }}</span>
                @endif
            </button>
            <flux:menu class="w-72">
                <div class="px-3 py-2 text-sm font-semibold text-fite-text">Notifikasi</div>
                <flux:menu.separator />
                <div class="px-3 py-6 text-center text-sm text-fite-text-secondary">Belum ada notifikasi.</div>
            </flux:menu>
        </flux:dropdown>
        @endif

        {{-- Akun pengguna --}}
        <flux:dropdown position="bottom" align="end">
            <button type="button" class="flex h-11 items-center gap-1 rounded-md text-start hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white lg:w-[196px] lg:px-1">
                <flux:avatar size="sm" :name="$user->name" :initials="$initials" class="lg:hidden" />
                <span class="hidden min-w-0 flex-1 lg:block">
                    <span class="block truncate text-sm font-medium leading-[22px]">{{ $user->name }}</span>
                    <span class="block truncate text-xs leading-[18px]">{{ $identitas }}</span>
                </span>
                <flux:icon.chevron-down variant="outline" class="hidden size-5 lg:block" />
            </button>

            <flux:menu class="w-60">
                <div class="px-3 py-1 text-xs text-fite-text-secondary">Akun pengguna</div>
                <flux:menu.item icon="users" :href="$profilUrl" wire:navigate>Profil Saya</flux:menu.item>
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
