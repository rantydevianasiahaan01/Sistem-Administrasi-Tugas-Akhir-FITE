{{--
    Langkah status horizontal (Figma M02: Daftar → Verifikasi → Layak → Dipetakan).
    <x-ui.stepper :steps="[['label' => 'Daftar', 'state' => 'done'], ['label' => 'Verifikasi', 'state' => 'current'], ...]" />
    state: done (hijau ✓) | current (biru) | todo (abu)
--}}
@props(['steps' => []])

<ol {{ $attributes->class('flex flex-wrap items-center gap-x-3 gap-y-2') }}>
    @foreach ($steps as $s)
        <li class="flex items-center gap-2 {{ $loop->last ? '' : 'sm:flex-1' }}" @if ($s['state'] === 'current') aria-current="step" @endif>
            <span @class([
                'flex size-5 shrink-0 items-center justify-center rounded-full text-[10px] font-semibold',
                'bg-fite-success text-white' => $s['state'] === 'done',
                'bg-fite-primary text-white' => $s['state'] === 'current',
                'border border-fite-input bg-white text-fite-text-secondary' => $s['state'] === 'todo',
            ])>@if ($s['state'] === 'done')<flux:icon.check variant="micro" class="size-3" />@else{{ $loop->iteration }}@endif</span>
            <span class="whitespace-nowrap text-xs text-fite-text">{{ $s['label'] }}</span>
            @unless ($loop->last)
                <span class="hidden h-px flex-1 bg-fite-border sm:block" aria-hidden="true"></span>
            @endunless
        </li>
    @endforeach
</ol>
