{{--
    Kartu baku. Figma "figma-proyek" > Card: latar putih, border #E5E7EB, radius 12 px,
    bayangan 0 2 4 rgba(15,23,41,.08).
    <x-ui.card class="p-6">...</x-ui.card>
--}}
<div {{ $attributes->class('rounded-xl border border-fite-border bg-white shadow-fite-card') }}>
    {{ $slot }}
</div>
