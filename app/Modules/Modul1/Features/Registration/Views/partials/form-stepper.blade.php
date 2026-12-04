{{-- Langkah pendaftaran (Figma M-01): Daftar · Verifikasi · Layak · Dipetakan. $status = status pendaftaran atau null. --}}
@php
    $langkah = match ($status) {
        'pending' => [['Daftar', 'done'], ['Verifikasi', 'current'], ['Layak', 'todo'], ['Dipetakan', 'todo']],
        'needs_fix' => [['Daftar', 'done'], ['Perlu perbaikan', 'warn'], ['Layak', 'todo'], ['Dipetakan', 'todo']],
        'eligible' => [['Daftar', 'done'], ['Verifikasi', 'done'], ['Layak', 'done'], ['Dipetakan', 'todo']],
        'mapped' => [['Daftar', 'done'], ['Verifikasi', 'done'], ['Layak', 'done'], ['Dipetakan', 'done']],
        'ineligible' => [['Daftar', 'done'], ['Verifikasi', 'done'], ['Tidak layak', 'warn'], ['Dipetakan', 'todo']],
        default => [['Daftar', 'current'], ['Verifikasi', 'todo'], ['Layak', 'todo'], ['Dipetakan', 'todo']],
    };
@endphp
<ol class="flex items-center gap-2" aria-label="Langkah pendaftaran">
    @foreach ($langkah as $i => [$label, $state])
        <li @class(['flex items-center gap-2', 'flex-1' => ! $loop->last])>
            <span @class(['flex size-6 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold',
                'bg-fite-success text-white' => $state === 'done',
                'bg-fite-primary text-white' => $state === 'current',
                'bg-[#F0B100] text-white' => $state === 'warn',
                'border border-fite-input text-fite-text-secondary' => $state === 'todo'])>{{ $state === 'done' ? '✓' : ($state === 'warn' ? '!' : $i + 1) }}</span>
            <span @class(['whitespace-nowrap text-xs', 'font-semibold text-fite-text' => $state !== 'todo', 'text-fite-text-secondary' => $state === 'todo'])>{{ $label }}</span>
            @unless ($loop->last)
                <span @class(['h-px flex-1', 'bg-fite-success' => $state === 'done', 'bg-fite-divider' => $state !== 'done'])></span>
            @endunless
        </li>
    @endforeach
</ol>
