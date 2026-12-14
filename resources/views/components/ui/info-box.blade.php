{{-- Kotak label + nilai (Figma M02 "Status / Layak"). <x-ui.info-box label="Status" value="Layak" /> --}}
@props(['label', 'value' => null, 'subtle' => false])

<div {{ $attributes->class($subtle ? 'rounded-lg bg-fite-subtle px-3 py-3.5' : 'rounded-xl border border-fite-border bg-white px-4 py-4 shadow-fite-card') }}>
    <p class="text-xs text-fite-text-secondary">{{ $label }}</p>
    <p class="mt-2 text-sm font-medium text-fite-text">{{ $value ?? $slot }}</p>
</div>
