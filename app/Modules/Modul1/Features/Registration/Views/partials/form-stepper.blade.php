{{-- Langkah pendaftaran (Figma M-01): Daftar · Verifikasi · Layak · Dipetakan. $status = status pendaftaran atau null. --}}
@php
    $langkah = match ($status) {
        'pending' => [['Daftar', 'done'], ['Verifikasi', 'current'], ['Layak', 'todo'], ['Dipetakan', 'todo']],
        'needs_fix' => [['Daftar', 'done'], ['Perlu perbaikan', 'warn'], ['Layak', 'todo'], ['Dipetakan', 'todo']],
        'eligible' => [['Daftar', 'done'], ['Verifikasi', 'done'], ['Layak', 'done'], ['Dipetakan', 'current']],
        'mapped' => [['Daftar', 'done'], ['Verifikasi', 'done'], ['Layak', 'done'], ['Dipetakan', 'done']],
        'ineligible' => [['Daftar', 'done'], ['Verifikasi', 'done'], ['Tidak layak', 'warn'], ['Dipetakan', 'todo']],
        default => [['Daftar', 'current'], ['Verifikasi', 'todo'], ['Layak', 'todo'], ['Dipetakan', 'todo']],
    };
@endphp
<ol class="flex flex-wrap items-center gap-x-3 gap-y-2" aria-label="Langkah pendaftaran">
    @foreach ($langkah as $i => [$label, $state])
        <li @class(['flex items-center gap-2', 'sm:flex-1' => ! $loop->last]) @if ($state === 'current') aria-current="step" @endif>
            <span @class(['flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                'bg-fite-success text-white' => $state === 'done',
                'bg-fite-primary text-white' => $state === 'current',
                'border border-[#FDA4AF] bg-[#FFF1F2] text-[#BE123C]' => $state === 'warn',
                'border border-fite-input bg-white text-fite-text-secondary' => $state === 'todo'])>
                @if ($state === 'done')<flux:icon.check variant="micro" class="size-3.5" />@else{{ $state === 'warn' ? '!' : $i + 1 }}@endif
            </span>
            <span @class(['whitespace-nowrap text-[13px]', 'font-medium text-fite-text' => $state !== 'todo', 'text-fite-text-secondary' => $state === 'todo'])>{{ $label }}</span>
            @unless ($loop->last)
                <span aria-hidden="true" @class(['hidden h-px flex-1 sm:block', 'bg-fite-success' => $state === 'done', 'bg-fite-divider' => $state !== 'done'])></span>
            @endunless
        </li>
    @endforeach
</ol>
