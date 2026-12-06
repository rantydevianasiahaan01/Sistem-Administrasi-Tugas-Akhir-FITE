{{--
    Tombol baku FITE M1. Figma "figma-proyek" > Button: tinggi 40 px, radius 8 px, Inter 14/600.
    Varian: primary (biru) | secondary (putih, border #D1D5DB) | outline (border biru) |
            danger (merah) | ghost (teks #374151, aksi baris tabel) | ghost-danger (teks merah).
    Ukuran: md (40 px) | sm (34 px, aksi di baris tabel).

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
    $base = 'inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 text-sm font-semibold leading-5 transition-colors '
        .'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary '
        .'disabled:cursor-not-allowed disabled:border-transparent disabled:bg-fite-disabled disabled:text-fite-text-secondary '
        .'aria-disabled:pointer-events-none aria-disabled:border-transparent aria-disabled:bg-fite-disabled aria-disabled:text-fite-text-secondary';

    $sizes = ['md' => 'h-10', 'sm' => 'h-[34px] px-2.5'];

    $variants = [
        'primary' => 'bg-fite-primary text-white hover:bg-fite-primary-dark',
        'secondary' => 'border border-fite-input bg-white text-fite-text hover:bg-fite-subtle',
        'outline' => 'border border-fite-primary bg-white text-fite-primary hover:bg-fite-tint',
        'danger' => 'bg-fite-danger text-white hover:bg-fite-danger-dark',
        'success' => 'bg-[#1E7E34] text-white hover:bg-[#176428]',
        'link' => 'text-fite-primary hover:bg-fite-tint',
        'ghost' => 'text-fite-nav hover:bg-fite-bg',
        'ghost-danger' => 'text-fite-danger hover:bg-[#FEF2F2]',
    ];

    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $disabled ? '#' : $href }}" @if ($disabled) aria-disabled="true" tabindex="-1" @endif {{ $attributes->class($classes) }}>
        @if ($icon) <flux:icon :name="$icon" variant="outline" class="size-4" /> @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->class($classes) }}>
        @if ($icon) <flux:icon :name="$icon" variant="outline" class="size-4" /> @endif
        {{ $slot }}
    </button>
@endif
