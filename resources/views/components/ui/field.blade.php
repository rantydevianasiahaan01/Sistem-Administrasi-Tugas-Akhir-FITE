{{--
    Isian filter/form tampilan (Figma: label 13/500, kotak 40 px border #D1D5DB radius 8).
    <x-ui.field label="Cari" placeholder="Username atau nama" />
    <x-ui.field label="Peran" :options="['Semua', 'Mahasiswa']" />
    <x-ui.field label="Catatan" type="textarea" />
--}}
@props(['label' => null, 'placeholder' => '', 'options' => null, 'type' => 'text', 'value' => null, 'required' => false])

@php($id = 'f-'.\Illuminate\Support\Str::random(6))
<div {{ $attributes->class('flex flex-col gap-2') }}>
    @if ($label)
        <label for="{{ $id }}" class="text-[13px] font-medium text-fite-text">{{ $label }}@if ($required) <span class="text-fite-danger">*</span>@endif</label>
    @endif
    @if ($options !== null)
        <select id="{{ $id }}" class="h-10 w-full rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text focus:border-fite-primary focus:outline-none focus:ring-2 focus:ring-fite-primary/20">
            @foreach ($options as $o)
                <option @selected($o === $value)>{{ $o }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" rows="3" placeholder="{{ $placeholder }}" class="w-full rounded-lg border border-fite-input bg-white px-3 py-2 text-sm text-fite-text placeholder:text-fite-placeholder focus:border-fite-primary focus:outline-none focus:ring-2 focus:ring-fite-primary/20">{{ $value }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" value="{{ $value }}" placeholder="{{ $placeholder }}" class="h-10 w-full rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text placeholder:text-fite-placeholder focus:border-fite-primary focus:outline-none focus:ring-2 focus:ring-fite-primary/20" />
    @endif
</div>
