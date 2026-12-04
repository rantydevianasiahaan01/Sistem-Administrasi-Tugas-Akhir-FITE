{{-- Badge kategori pengumuman [FITE] / [BAAF] / [Koordinator TA] / [Info] (Figma M01/B12). --}}
@php
    $tone = [
        'fite' => 'bg-[#EFF6FF] text-fite-primary-dark',
        'baaf' => 'bg-[#FFFBEB] text-[#973C00]',
        'coordinator' => 'bg-[#ECFEFF] text-[#005F78]',
        'info' => 'bg-[#F1F5F9] text-[#314158]',
    ][$category->value] ?? 'bg-[#F1F5F9] text-[#314158]';
@endphp
<span class="inline-flex h-[22px] items-center whitespace-nowrap rounded-md px-2.5 text-xs font-semibold shadow-fite-card {{ $tone }}">[{{ $category->label() }}]</span>
