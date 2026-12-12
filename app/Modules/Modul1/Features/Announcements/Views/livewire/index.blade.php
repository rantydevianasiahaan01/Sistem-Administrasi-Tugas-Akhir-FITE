<div class="space-y-6">
    <x-ui.page-header title="Pengumuman" description="Pengumuman dari fakultas, BAAF, dan Koordinator TA untuk prodi Anda. Pengumuman yang disematkan tampil paling atas.">
        @if ($canManage)
            <x-ui.button variant="secondary" icon="pencil-square" href="{{ route('m1.announcements.manage') }}">Kelola pengumuman</x-ui.button>
        @endif
    </x-ui.page-header>

    <div class="w-56">
        <flux:select wire:model.live="category" aria-label="Kategori">
            <flux:select.option value="">Semua kategori</flux:select.option>
            @foreach ($categories as $key => $label)
                <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    @if ($rows === [])
        <x-ui.empty-state icon="megaphone" title="Belum ada pengumuman" description="Pengumuman yang berlaku untuk Anda akan muncul di sini." />
    @else
        <div class="space-y-3">
            @foreach ($rows as $p)
                <article wire:key="ann-{{ $p['id'] }}" @class([
                    'rounded-xl border border-fite-border bg-white p-5',
                    'border-l-[3px] border-l-fite-primary' => $p['is_pinned'],
                ])>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-fite-text-secondary">
                        <x-ui.badge-status status="diproses">{{ $p['category_label'] }}</x-ui.badge-status>
                        @if ($p['is_pinned'])
                            <span class="inline-flex items-center gap-1 font-medium text-fite-primary"><flux:icon.bookmark variant="micro" class="size-3.5" /> Disematkan</span>
                        @endif
                        <span>{{ \App\Shared\Support\TanggalWib::tanggal($p['published_at']) }}</span>
                    </div>
                    <h2 class="mt-2 text-lg font-semibold text-fite-text">
                        <a href="{{ route('m1.announcements.show', $p['id']) }}" wire:navigate class="hover:underline">{{ $p['title'] }}</a>
                    </h2>
                    <p class="mt-1 line-clamp-3 text-sm text-fite-text-secondary">{{ $p['body'] }}</p>
                    @if ($p['attachment'])
                        <p class="mt-2 inline-flex items-center gap-1 text-xs text-fite-primary"><flux:icon.paper-clip variant="micro" class="size-3.5" /> {{ $p['attachment']['original_name'] }}</p>
                    @endif
                </article>
            @endforeach
        </div>

        {{ $items->links() }}
    @endif
</div>
