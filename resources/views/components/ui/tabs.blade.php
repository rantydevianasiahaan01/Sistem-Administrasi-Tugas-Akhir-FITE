{{--
    Tab garis bawah. Figma B02/K03: tinggi 48 px, aktif 14/500 biru + garis 2 px, lainnya #6B7280.
    Tab berbasis Alpine (tanpa reload): <x-ui.tabs :tabs="['daftar' => 'Daftar akun', 'impor' => 'Impor']" model="tab" />
    Pembungkus harus punya x-data="{ tab: 'daftar' }".
--}}
@props(['tabs' => [], 'model' => 'tab'])

<div {{ $attributes->class('mb-6 flex gap-1 overflow-x-auto border-b border-fite-divider') }} role="tablist">
    @foreach ($tabs as $key => $label)
        <button
            type="button" role="tab"
            x-on:click="{{ $model }} = @js($key)"
            :aria-selected="({{ $model }} === @js($key)).toString()"
            :class="{{ $model }} === @js($key) ? 'border-fite-primary font-medium text-fite-primary' : 'border-transparent text-fite-neutral hover:text-fite-text'"
            class="-mb-px h-12 shrink-0 whitespace-nowrap border-b-2 px-4 text-sm"
        >{{ $label }}</button>
    @endforeach
</div>
