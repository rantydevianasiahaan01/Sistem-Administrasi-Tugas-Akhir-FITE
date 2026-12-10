@php($tautan = str_starts_with($variant, 'tautan'))
<span @class(['inline-flex gap-1', 'flex-col' => ! $tautan, 'flex-wrap items-center gap-x-4' => $tautan])>
    @if ($tautan)
        {{-- Figma K-01b / M-02: "Pratinjau" (ikon mata) membuka jendela pratinjau, "Unduh" mengunduh. --}}
        <button type="button" wire:click="open" wire:loading.attr="disabled"
                class="inline-flex items-center gap-1.5 rounded-md px-1.5 py-1 text-sm font-medium text-fite-primary hover:bg-fite-tint focus-visible:outline-2 focus-visible:outline-fite-primary">
            <flux:icon.eye variant="outline" class="size-4" /> {{ $labelPratinjau }}
        </button>
        @if ($variant === 'tautan')
            <button type="button" wire:click="unduh" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 rounded-md px-1.5 py-1 text-sm font-medium text-fite-primary hover:bg-fite-tint focus-visible:outline-2 focus-visible:outline-fite-primary">
                <flux:icon.arrow-down-tray variant="outline" class="size-4" /> Unduh
            </button>
        @endif
    @else
        <x-ui.button variant="secondary" size="sm" :icon="$preview ? 'eye' : 'arrow-down-tray'" wire:click="open" wire:loading.attr="disabled">
            {{ $label }}
        </x-ui.button>
    @endif
    @if ($problem)
        <span class="text-xs text-fite-danger" role="alert">{{ $problem }}</span>
    @endif

    {{-- Jendela pratinjau (Figma "Modal · Pratinjau dokumen"): berkas tampil di halaman, tidak diunduh.
         PDF dirender PDF.js, jadi tetap tampil walau browser diatur untuk mengunduh PDF. Esc / klik latar = tutup. --}}
    @if ($previewUrl)
        <template x-teleport="body">
            <div class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Pratinjau {{ $previewName }}"
                 x-data x-on:keydown.escape.window="$wire.closePreview()" wire:key="pratinjau-{{ $fileId }}-{{ md5($previewUrl) }}">
                <div class="absolute inset-0 bg-[#0F172A]/60" wire:click="closePreview"></div>
                <div class="relative flex h-[min(90vh,900px)] w-full max-w-[1024px] flex-col overflow-hidden rounded-xl bg-white shadow-2xl dark:bg-[#111C2E]">
                    <div class="flex items-start justify-between gap-3 border-b border-fite-divider px-5 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-fite-text">{{ $previewName ?: 'Pratinjau dokumen' }}</p>
                            <p class="mt-0.5 text-xs text-fite-text-secondary">Dibuka lewat tautan sementara setelah hak akses diperiksa (BR-42) · berlaku 5 menit</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            @if ($downloadUrl)
                                <x-ui.button size="sm" variant="secondary" icon="arrow-down-tray" :href="$downloadUrl">Unduh</x-ui.button>
                            @endif
                            <button type="button" wire:click="closePreview" class="rounded p-1.5 text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text" aria-label="Tutup pratinjau">
                                <flux:icon.x-mark class="size-5" />
                            </button>
                        </div>
                    </div>
                    <div class="min-h-0 flex-1 overflow-auto bg-fite-subtle">
                        @if ($previewKind === 'pdf')
                            <div data-src="{{ $previewUrl }}" data-pdfjs="{{ asset('vendor/pdfjs/pdf.min.js') }}" data-worker="{{ asset('vendor/pdfjs/pdf.worker.min.js') }}"
                                 x-data="pratinjauPdf({ ...$el.dataset })" class="h-full">
                                <p x-show="memuat" class="p-6 text-center text-sm text-fite-text-secondary">Memuat pratinjau…</p>
                                <p x-show="gagal" x-cloak class="p-6 text-center text-sm text-fite-danger">Pratinjau tidak dapat ditampilkan. Gunakan tombol Unduh.</p>
                                <div x-ref="halaman" class="px-4 py-4"></div>
                            </div>
                        @elseif ($previewKind === 'docx')
                            <div x-data="pratinjauDocx(@js($previewUrl))" class="h-full">
                                <p x-show="memuat" class="p-6 text-center text-sm text-fite-text-secondary">Memuat pratinjau dokumen Word…</p>
                                <p x-show="gagal" x-cloak class="p-6 text-center text-sm text-fite-danger">Pratinjau tidak dapat ditampilkan. Gunakan tombol Unduh.</p>
                                <div x-ref="halaman" class="fite-docx px-2 py-4"></div>
                            </div>
                        @elseif ($previewKind === 'image')
                            <div class="flex h-full items-center justify-center p-4">
                                <img src="{{ $previewUrl }}" alt="Pratinjau {{ $previewName }}" class="max-h-full max-w-full object-contain" />
                            </div>
                        @else
                            <p class="p-6 text-center text-sm text-fite-text-secondary">Berkas jenis ini tidak bisa dipratinjau. Gunakan tombol Unduh.</p>
                        @endif
                    </div>
                </div>
            </div>
        </template>
    @endif
</span>
