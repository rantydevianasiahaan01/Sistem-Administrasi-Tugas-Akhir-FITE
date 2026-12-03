{{--
    Tombol baku FITE M1. Figma: FITE M1 / 02 · Core components > 01 / Buttons.
    Tinggi 44 px, radius 8 px, Inter 14/600.
    Varian: primary | secondary | danger | ghost. Ukuran: md (44 px) | sm (36 px).

    <x-ui.button>Simpan perubahan</x-ui.button>
    <x-ui.button variant="secondary" href="{{ route('...') }}">Batal</x-ui.button>
    <x-ui.button variant="danger" type="submit" icon="trash">Hapus</x-ui.button>
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'disabled' => false,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg px-4 text-sm font-semibold leading-5 transition-colors '
        .'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary '
        .'disabled:cursor-not-allowed disabled:border-transparent disabled:bg-fite-disabled disabled:text-fite-text-secondary '
        .'aria-disabled:pointer-events-none aria-disabled:border-transparent aria-disabled:bg-fite-disabled aria-disabled:text-fite-text-secondary';

    $sizes = ['md' => 'h-11', 'sm' => 'h-9 px-3'];

    $variants = [
        'primary' => 'bg-fite-primary text-white hover:bg-fite-primary-dark',
        'secondary' => 'border border-fite-primary bg-white text-fite-primary hover:bg-fite-tint',
        'danger' => 'bg-fite-danger text-white hover:bg-fite-danger-dark',
        'ghost' => 'text-fite-primary hover:bg-fite-tint',
    ];

    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $disabled ? '#' : $href }}" @if ($disabled) aria-disabled="true" tabindex="-1" @endif {{ $attributes->class($classes) }}>
        @if ($icon) <flux:icon :name="$icon" variant="outline" class="size-5" /> @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->class($classes) }}>
        @if ($icon) <flux:icon :name="$icon" variant="outline" class="size-5" /> @endif
        {{ $slot }}
    </button>
@endif
