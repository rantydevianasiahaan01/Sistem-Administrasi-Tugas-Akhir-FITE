{{--
    Filter berbentuk pil (Figma K04/K06/K07: "Menunggu 2 · Terverifikasi 3 · Semua").
    <x-ui.pills :pills="['menunggu' => ['Menunggu', 2], 'semua' => ['Semua', null]]" model="filter" />
    Pembungkus harus punya x-data="{ filter: 'menunggu' }".
--}}
@props(['pills' => [], 'model' => 'filter'])

<div {{ $attributes->class('flex flex-wrap gap-2') }}>
    @foreach ($pills as $key => [$label, $count])
        <button type="button" x-on:click="{{ $model }} = @js($key)"
            :class="{{ $model }} === @js($key) ? 'border-fite-primary bg-fite-tint font-medium text-fite-primary-dark' : 'border-fite-border bg-white text-fite-text-secondary hover:border-fite-input'"
            class="inline-flex h-8 items-center gap-1.5 rounded-full border px-3 text-xs">
            {{ $label }} @if ($count !== null)<span class="text-[11px]">{{ $count }}</span>@endif
        </button>
    @endforeach
</div>
