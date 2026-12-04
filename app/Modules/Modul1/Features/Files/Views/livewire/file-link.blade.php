<span class="inline-flex flex-col gap-1">
    <x-ui.button variant="secondary" size="sm" :icon="$preview ? 'eye' : 'arrow-down-tray'" wire:click="open" wire:loading.attr="disabled">
        {{ $label }}
    </x-ui.button>
    @if ($problem)
        <span class="text-xs text-fite-danger" role="alert">{{ $problem }}</span>
    @endif
</span>
