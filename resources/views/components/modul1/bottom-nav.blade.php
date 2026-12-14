{{--
    Bottom navigation mobile (maks. 5 tujuan utama).
    Figma: FITE M1 / 03 · Navigation & actors > 04 / Bottom navigation.
--}}
@php
    $role = \App\Shared\Navigation\CurrentRole::for(auth()->user());
    $items = \App\Shared\Navigation\Menu::for($role)->take(5);
@endphp

<nav aria-label="Menu utama" {{ $attributes->class('fixed inset-x-0 bottom-0 z-30 border-t border-fite-border bg-white pb-[env(safe-area-inset-bottom)] lg:hidden') }}>
    <ul class="grid h-[78px]" style="grid-template-columns: repeat({{ max($items->count(), 1) }}, minmax(0, 1fr))">
        @foreach ($items as $item)
            <li>
                <a
                    href="{{ $item['href'] }}"
                    @if ($item['ready']) wire:navigate @else aria-disabled="true" tabindex="-1" @endif
                    @if ($item['current']) aria-current="page" @endif
                    @class([
                        'flex h-full flex-col items-center justify-center gap-1 px-1 text-center text-xs',
                        'font-medium text-fite-primary' => $item['current'],
                        'text-fite-text-secondary' => ! $item['current'],
                        'pointer-events-none opacity-50' => ! $item['ready'],
                    ])
                >
                    <flux:icon :name="$item['icon']" variant="outline" class="size-5" />
                    <span class="line-clamp-1">{{ $item['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
