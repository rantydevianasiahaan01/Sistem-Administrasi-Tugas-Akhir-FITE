<span class="inline-flex flex-col gap-1">
    <x-ui.button variant="secondary" size="sm" :icon="$preview ? 'eye' : 'arrow-down-tray'" wire:click="open" wire:loading.attr="disabled">
        {{ $label }}
    </x-ui.button>
    @if ($problem)
        <span class="text-xs text-fite-danger" role="alert">{{ $problem }}</span>
    @endif

    {{-- Jendela pratinjau: berkas ditampilkan di halaman, tidak diunduh. Esc atau klik latar = tutup. --}}
    @if ($previewUrl)
        <template x-teleport="body">
            <div class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Pratinjau {{ $previewName }}"
                 x-data x-on:keydown.escape.window="$wire.closePreview()">
                <div class="absolute inset-0 bg-[#0F172A]/60" wire:click="closePreview"></div>
                <div class="relative flex h-[min(88vh,900px)] w-full max-w-[960px] flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
                    <div class="flex items-center justify-between gap-3 border-b border-fite-divider px-5 py-3">
                        <p class="min-w-0 truncate text-sm font-semibold text-fite-text">{{ $previewName ?: 'Pratinjau dokumen' }}</p>
                        <div class="flex shrink-0 items-center gap-2">
                            @if ($downloadUrl)
                                <x-ui.button size="sm" variant="secondary" icon="arrow-down-tray" :href="$downloadUrl">Unduh</x-ui.button>
                            @endif
                            <button type="button" wire:click="closePreview" class="rounded p-1.5 text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text" aria-label="Tutup pratinjau">
                                <flux:icon.x-mark class="size-5" />
                            </button>
                        </div>
                    </div>
                    <div class="flex min-h-0 flex-1 items-center justify-center bg-fite-subtle">
                        @if ($previewKind === 'pdf')
                            <iframe src="{{ $previewUrl }}" title="Pratinjau {{ $previewName }}" class="h-full w-full border-0 bg-white"></iframe>
                        @elseif ($previewKind === 'image')
                            <img src="{{ $previewUrl }}" alt="Pratinjau {{ $previewName }}" class="max-h-full max-w-full object-contain p-4" />
                        @else
                            <p class="p-6 text-sm text-fite-text-secondary">Berkas jenis ini tidak bisa dipratinjau. Gunakan tombol Unduh.</p>
                        @endif
                    </div>
                </div>
            </div>
        </template>
    @endif
</span>
