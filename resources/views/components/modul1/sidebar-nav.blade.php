{{--
    Sidebar desktop per jenis akun.
    Figma: FITE M1 / 03 · Navigation & actors > 02 / Sidebars by actor (260 px).
--}}
@php
    $role = \App\Shared\Navigation\CurrentRole::for(auth()->user());
    $roleLabel = config("modul1.roles.$role", ucfirst($role));
    $items = \App\Shared\Navigation\Menu::for($role);
@endphp

<nav
    x-data="{ ciut: localStorage.getItem('fite-sidebar-ciut') === '1' }"
    x-init="$watch('ciut', v => localStorage.setItem('fite-sidebar-ciut', v ? '1' : '0'))"
    :class="ciut ? 'w-[72px]' : 'w-[260px]'"
    aria-label="Menu {{ $roleLabel }}"
    {{ $attributes->class('flex flex-col gap-2 bg-white px-3 py-5 transition-[width] duration-200') }}
>
    <div class="flex items-center gap-2 px-2" :class="ciut && 'justify-center'">
        <p x-show="!ciut" class="flex-1 truncate text-sm font-semibold text-fite-text">{{ $roleLabel }}</p>
        <button
            type="button"
            x-on:click="ciut = !ciut"
            class="rounded-md p-0.5 text-fite-text-secondary hover:bg-fite-bg focus-visible:outline-2 focus-visible:outline-fite-primary"
            :aria-label="ciut ? 'Lebarkan menu' : 'Ciutkan menu'"
        >
            <flux:icon.bars-3 variant="outline" class="size-5" />
        </button>
    </div>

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
            :class="ciut && 'justify-center px-0'"
        >
            <flux:icon :name="$item['icon']" variant="outline" class="size-5 shrink-0" />
            <span x-show="!ciut" class="truncate">{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
