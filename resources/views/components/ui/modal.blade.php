{{--
    Modal baku (Figma "Modal · …", HTML v6 modal()): judul + ✕, isi, kaki dengan tombol di kanan.
    Buka:  x-on:click="$dispatch('buka-modal', 'nama')"   atau dari Livewire: $this->dispatch('buka-modal', 'nama')
    Tutup: $dispatch('tutup-modal', 'nama'), tombol ✕, Esc, atau klik latar.
    <x-ui.modal name="kembalikan" title="Kembalikan untuk perbaikan"> isi … <x-slot:footer> tombol … </x-slot:footer> </x-ui.modal>
--}}
@props(['name', 'title' => '', 'width' => 'max-w-[512px]'])

<div x-data="{ buka: false, cocok(d) { return d === @js($name) || d?.[0] === @js($name) || d?.name === @js($name) } }"
     x-on:buka-modal.window="if (cocok($event.detail)) buka = true"
     x-on:tutup-modal.window="if (cocok($event.detail) || ! $event.detail || Object.keys($event.detail).length === 0) buka = false"
     x-on:keydown.escape.window="buka = false">
    <template x-teleport="body">
        <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="{{ $title }}">
            <div class="absolute inset-0 bg-[#0F172A]/45" x-on:click="buka = false"></div>
            <div {{ $attributes->class('relative w-full overflow-hidden rounded-xl bg-white shadow-2xl dark:bg-[#111C2E] '.$width) }} x-trap.noscroll="buka">
                <div class="flex items-center justify-between gap-3 border-b border-fite-divider px-6 py-5">
                    <h2 class="text-lg font-semibold text-fite-text">{{ $title }}</h2>
                    <button type="button" x-on:click="buka = false" class="rounded p-1 text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text" aria-label="Tutup">
                        <flux:icon.x-mark class="size-5" />
                    </button>
                </div>
                <div class="px-6 py-5 text-sm text-fite-text">{{ $slot }}</div>
                @isset($footer)
                    <div class="flex justify-end gap-3 border-t border-fite-divider px-6 py-3">{{ $footer }}</div>
                @endisset
            </div>
        </div>
    </template>
</div>
