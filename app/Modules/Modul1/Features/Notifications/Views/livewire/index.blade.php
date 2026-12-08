<div class="space-y-6">
    <x-ui.page-header title="Notifikasi" description="Pemberitahuan untuk akun Anda. Klik notifikasi untuk membuka halaman terkait; notifikasi otomatis ditandai sudah dibaca.">
        @if ($unread > 0)
            <x-ui.button variant="secondary" icon="check" wire:loading.attr="disabled" wire:target="markAllRead" wire:click="markAllRead">Tandai semua dibaca</x-ui.button>
        @endif
    </x-ui.page-header>

    <div class="flex items-center gap-3">
        <flux:checkbox wire:model.live="unreadOnly" label="Hanya yang belum dibaca ({{ $unread }})" />
    </div>

    @if ($items->isEmpty())
        <x-ui.empty-state icon="bell" title="{{ $unreadOnly ? 'Semua notifikasi sudah dibaca' : 'Belum ada notifikasi' }}"
            description="Notifikasi muncul saat ada keputusan, undangan, atau perubahan yang menyangkut Anda." />
    @else
        <ul class="divide-y divide-fite-border overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
            @foreach ($items as $n)
                <li wire:key="notif-{{ $n->id }}">
                    <button type="button" wire:click="open('{{ $n->id }}')"
                        class="flex w-full items-start gap-3 px-4 py-3 text-start hover:bg-fite-tint {{ $n->read_at ? '' : 'bg-fite-tint/60' }}">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-transparent' : 'bg-fite-primary' }}" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-fite-text">{{ $n->data['title'] ?? '' }}</span>
                                @unless ($n->read_at)
                                    <x-ui.badge-status status="diproses">Belum dibaca</x-ui.badge-status>
                                @endunless
                            </span>
                            <span class="block text-sm text-fite-text-secondary">{{ $n->data['body'] ?? '' }}</span>
                            <x-ui.waktu :at="$n->created_at" class="block text-xs text-fite-text-secondary" />
                        </span>
                    </button>
                </li>
            @endforeach
        </ul>

        {{ $items->links() }}
    @endif
</div>
