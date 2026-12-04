{{-- Lonceng notifikasi (FR-M00-07 AC1). Polling 30 detik; berhenti saat tab tidak terlihat. --}}
<div wire:poll.30s.visible>
    <flux:dropdown position="bottom" align="end">
        {{-- Figma: tombol 32 px, ikon lonceng 24 px, badge merah 18 px di pojok kanan atas --}}
        <button type="button" class="relative flex size-8 items-center justify-center rounded-md hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white"
            aria-label="Notifikasi{{ $unread ? ", $unread belum dibaca" : '' }}">
            <flux:icon.bell variant="outline" class="size-6" />
            @if ($unread > 0)
                <span class="absolute -top-1 left-5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-fite-danger px-1 text-[10px] font-bold leading-none text-white" data-testid="bell-count">{{ $unread > 9 ? '9+' : $unread }}</span>
            @endif
        </button>
        <flux:menu class="w-80">
            <div class="flex items-center justify-between px-3 py-2">
                <span class="text-sm font-semibold text-fite-text">Notifikasi</span>
                @if ($unread > 0)
                    <button type="button" wire:click="markAllRead" class="text-xs font-medium text-fite-primary hover:underline">Tandai semua dibaca</button>
                @endif
            </div>
            <flux:menu.separator />
            @forelse ($items as $n)
                <button type="button" wire:key="bell-{{ $n->id }}" wire:click="open('{{ $n->id }}')"
                    class="block w-full rounded-md px-3 py-2 text-start hover:bg-fite-tint {{ $n->read_at ? '' : 'bg-fite-tint/60' }}">
                    <span class="flex items-start gap-2">
                        @if (! $n->read_at)
                            <span class="mt-1.5 size-2 shrink-0 rounded-full bg-fite-primary" aria-hidden="true"></span>
                        @endif
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-medium text-fite-text">{{ $n->data['title'] ?? '' }}</span>
                            <span class="line-clamp-2 block text-xs text-fite-text-secondary">{{ $n->data['body'] ?? '' }}</span>
                            <span class="block text-xs text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::tanggalWaktu($n->created_at) }}</span>
                        </span>
                    </span>
                </button>
            @empty
                <div class="px-3 py-6 text-center text-sm text-fite-text-secondary">Belum ada notifikasi.</div>
            @endforelse
            <flux:menu.separator />
            <a href="{{ route('m1.notifications.index') }}" wire:navigate class="block px-3 py-2 text-center text-sm font-medium text-fite-primary hover:underline">Lihat semua notifikasi</a>
        </flux:menu>
    </flux:dropdown>
</div>
