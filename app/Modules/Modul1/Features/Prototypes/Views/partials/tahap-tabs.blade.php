{{-- Tab tahap asesmen (Seminar Proposal · Sidang TA-I · Seminar Hasil · Sidang TA-II), ?tahap= di URL. --}}
<div class="flex gap-1 overflow-x-auto border-b border-fite-divider" role="tablist">
    @foreach ($tahapList as $key => $label)
        <a href="{{ request()->fullUrlWithQuery(['tahap' => $key]) }}" wire:navigate role="tab" aria-selected="{{ $tahap === $key ? 'true' : 'false' }}"
           @class(['-mb-px flex h-11 shrink-0 items-center whitespace-nowrap border-b-2 px-3 text-sm',
                   'border-fite-primary font-medium text-fite-primary' => $tahap === $key,
                   'border-transparent text-fite-text-secondary hover:text-fite-text' => $tahap !== $key])>{{ $label }}</a>
    @endforeach
</div>
