{{--
    Pengumuman Beranda (FR-M00-13 lewat AnnouncementFeed): maks. 5, disematkan di atas.
    Tampilan HTML v6 AnnSection / Figma K01·M01: judul "Pengumuman" + tombol "Lihat Semua",
    kartu berlabel [Kategori] · Disematkan · Lampiran PDF, tanggal di kanan.
--}}
@php
    $warna = [
        'fite' => 'bg-[#EFF6FF] text-[#0B4F99]',
        'baaf' => 'bg-[#FFFBEB] text-[#973C00]',
        'coordinator' => 'bg-[#ECFEFF] text-[#0E6672]',
        'info' => 'bg-[#F1F5F9] text-[#314158]',
    ];
@endphp

<section>
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-fite-text">Pengumuman</h2>
        @if (Route::has('m1.announcements.index'))
            <x-ui.button variant="secondary" :href="route('m1.announcements.index')" wire:navigate>Lihat Semua</x-ui.button>
        @endif
    </div>

    @if ($pengumuman === [])
        <x-ui.empty-state class="mt-4"
            title="Belum ada pengumuman"
            :description="($tersedia ?? false) ? 'Pengumuman dari Koordinator TA, BAAF, dan fakultas akan muncul di sini.' : 'Fitur pengumuman sedang dikembangkan.'"
        />
    @endif

    <div class="mt-4 space-y-3">
        @foreach ($pengumuman as $p)
            <a href="{{ $p['url'] }}" wire:navigate class="block rounded-xl border border-fite-border bg-white p-5 shadow-fite-card transition-colors hover:border-fite-input">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge-status class="{{ $warna[$p['category']] ?? $warna['info'] }}" tone="none">[{{ $p['category_label'] }}]</x-ui.badge-status>
                        @if ($p['pinned'])
                            <x-ui.badge-status tone="muted">Disematkan</x-ui.badge-status>
                        @endif
                        @if ($p['attachment'])
                            <x-ui.badge-status tone="muted">Lampiran PDF</x-ui.badge-status>
                        @endif
                    </div>
                    <span class="text-xs text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::pendek($p['published_at']) }}</span>
                </div>
                <h3 class="mt-3 text-[15px] font-medium text-fite-text">{{ $p['title'] }}</h3>
                <p class="mt-1.5 line-clamp-2 whitespace-pre-line text-sm text-fite-text-secondary">{{ $p['excerpt'] }}</p>
            </a>
        @endforeach
    </div>
</section>
