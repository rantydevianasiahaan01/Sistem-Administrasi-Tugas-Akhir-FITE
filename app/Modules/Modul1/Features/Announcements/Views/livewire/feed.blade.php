{{-- Daftar pengumuman (Figma M12/D13). --}}
<div class="space-y-4">
    <x-ui.page-header title="Pengumuman" description="Informasi dari fakultas, BAAF, dan Koordinator TA. Pengumuman yang disematkan tampil paling atas." />

    <div class="flex flex-wrap gap-3">
        <div class="w-full max-w-xs">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari pengumuman" aria-label="Cari pengumuman" />
        </div>
        <div class="w-48">
            <flux:select wire:model.live="category" aria-label="Kategori">
                <flux:select.option value="">Semua kategori</flux:select.option>
                @foreach ($categories as $c)
                    <flux:select.option value="{{ $c->value }}">{{ $c->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    @forelse ($items as $a)
        <x-ui.card wire:key="a-{{ $a->id }}" class="p-5">
            <div class="flex flex-wrap items-start gap-2">
                @include('modul1-announcements::partials.category', ['category' => $a->category])
                @if ($a->is_pinned) <x-ui.badge-status status="disematkan" /> @endif
                @isset($attachments[$a->id]) <x-ui.badge-status status="lampiran" tone="muted">Lampiran PDF</x-ui.badge-status> @endisset
                <span class="ms-auto pt-0.5 text-[12.5px] text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::tanggal($a->published_at) }} · {{ $a->published_place }}</span>
            </div>
            <h2 class="mt-3.5 text-sm font-medium text-fite-text">{{ $a->title }}</h2>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-fite-text-secondary">{{ $a->content }}</p>
            @isset($attachments[$a->id])
                <div class="mt-3 flex items-center gap-3 rounded-lg bg-fite-subtle px-3 py-2">
                    <flux:icon.document-text variant="outline" class="size-5 shrink-0 text-fite-primary" />
                    <span class="min-w-0 flex-1 truncate text-sm">{{ $attachments[$a->id]['nama'] }} <span class="text-xs text-fite-text-secondary">· {{ $attachments[$a->id]['ukuran'] }}</span></span>
                    <livewire:modul1-files::file-link :file-id="$attachments[$a->id]['file_id']" label="Unduh PDF" :key="'f-'.$a->id.'-'.$attachments[$a->id]['file_id']" />
                </div>
            @endisset
        </x-ui.card>
    @empty
        <x-ui.empty-state icon="megaphone" title="Belum ada pengumuman" description="Pengumuman dari Koordinator TA, BAAF, dan fakultas akan muncul di sini." />
    @endforelse
</div>
