<div class="space-y-6">
    <a href="{{ route('m1.announcements.index') }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-fite-primary hover:underline">
        <flux:icon.arrow-left variant="micro" class="size-4" /> Semua pengumuman
    </a>

    <article class="rounded-xl border border-fite-border bg-white p-6">
        <div class="flex flex-wrap items-center gap-2 text-xs text-fite-text-secondary">
            <x-ui.badge-status status="diproses">{{ $a['category_label'] }}</x-ui.badge-status>
            @if ($a['is_pinned'])
                <span class="inline-flex items-center gap-1 font-medium text-fite-primary"><flux:icon.bookmark variant="micro" class="size-3.5" /> Disematkan</span>
            @endif
            @if ($a['status'] === 'draft')
                <x-ui.badge-status status="draf" />
            @elseif ($a['status'] === 'expired')
                <x-ui.badge-status status="nonaktif">Kedaluwarsa</x-ui.badge-status>
            @endif
        </div>

        <h1 class="mt-3 text-2xl font-semibold text-fite-text">{{ $a['title'] !== '' ? $a['title'] : '(tanpa judul)' }}</h1>

        <p class="mt-1 text-sm text-fite-text-secondary">
            {{ $a['created_by']['name'] ?? '' }}
            @if ($publishedAt)
                · Diterbitkan di {{ $a['published_place'] }}, {{ \App\Shared\Support\TanggalWib::tanggalWaktu($publishedAt) }}
            @endif
            · Berlaku sampai {{ \App\Shared\Support\TanggalWib::tanggal($expiresAt) }}
        </p>

        <div class="mt-5 whitespace-pre-line text-sm leading-6 text-fite-text">{{ $a['body'] }}</div>

        @if ($a['attachment'])
            <div class="mt-6 flex flex-wrap items-center gap-3 rounded-lg bg-fite-bg p-3">
                <flux:icon.document-text variant="outline" class="size-5 shrink-0 text-fite-primary" />
                <div class="min-w-0 flex-1 text-xs">
                    <p class="truncate font-medium text-fite-primary">{{ $a['attachment']['original_name'] }}</p>
                    <p class="text-fite-text-secondary">{{ \App\Shared\Support\UkuranBerkas::format($a['attachment']['size']) }}</p>
                </div>
                <livewire:modul1-files::file-link :file-id="$a['attachment']['file_id']" label="Lihat" :preview="true" wire:key="att-prev-{{ $a['attachment']['file_id'] }}" />
                <livewire:modul1-files::file-link :file-id="$a['attachment']['file_id']" label="Unduh PDF" wire:key="att-dl-{{ $a['attachment']['file_id'] }}" />
            </div>
        @endif

        @if ($a['can_edit'])
            <div class="mt-6">
                <x-ui.button variant="secondary" size="sm" icon="pencil-square" href="{{ route('m1.announcements.manage') }}">Kelola pengumuman</x-ui.button>
            </div>
        @endif
    </article>
</div>
