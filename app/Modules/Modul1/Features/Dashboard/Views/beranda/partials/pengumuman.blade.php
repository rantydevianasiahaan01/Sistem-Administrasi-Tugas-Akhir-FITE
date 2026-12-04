{{-- Pengumuman Beranda (FR-M00-13 lewat AnnouncementFeed): maks. 5, disematkan di atas, filter kategori --}}
@php
    $warna = [
        'fite' => 'bg-fite-tint text-fite-primary',
        'baaf' => 'bg-[#FFF6D6] text-[#8A6100]',
        'coordinator' => 'bg-[#E3F5F8] text-[#0F6674]',
        'info' => 'bg-[#EEF0F3] text-[#4B5563]',
    ];
    $kategori = collect($pengumuman)->mapWithKeys(fn ($p) => [$p['category'] => $p['category_label']]);
@endphp

<section x-data="{ kategori: '' }" class="space-y-3">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="flex items-center gap-2 text-lg font-semibold text-fite-text">
                <flux:icon.megaphone variant="outline" class="size-5 text-fite-primary" /> Pengumuman
            </h2>
            <p class="mt-1 text-xs text-fite-text-secondary">
                Informasi akademik dan administrasi terkini.
                @if (Route::has('m1.announcements.index'))
                    <a href="{{ route('m1.announcements.index') }}" wire:navigate class="font-medium text-fite-primary hover:underline">Lihat semua</a>
                @endif
            </p>
        </div>

        @if ($kategori->count() > 1)
            <label class="block text-xs text-fite-text-secondary sm:w-[230px]">
                Kategori
                <select x-model="kategori" class="mt-1 h-11 w-full rounded-lg border border-fite-border bg-white px-3 text-sm text-fite-text focus:border-fite-primary focus:outline-none">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </div>

    @if ($pengumuman === [])
        <x-ui.empty-state
            title="Belum ada pengumuman"
            :description="($tersedia ?? false) ? 'Pengumuman dari Koordinator TA, BAAF, dan fakultas akan muncul di sini.' : 'Fitur pengumuman sedang dikembangkan.'"
        />
    @endif

    @foreach ($pengumuman as $p)
        <article
            x-show="kategori === '' || kategori === @js($p['category'])"
            @class([
                'rounded-xl border border-fite-border bg-white p-5',
                'border-l-[3px] border-l-fite-primary' => $p['pinned'],
            ])
        >
            <div class="flex flex-wrap items-center gap-3">
                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $warna[$p['category']] ?? $warna['info'] }}">{{ $p['category_label'] }}</span>
                @if ($p['pinned'])
                    <span class="text-xs font-medium text-fite-primary">Disematkan</span>
                @endif
                <span class="text-xs text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::tanggal($p['published_at']) }}</span>
            </div>
            <h3 class="mt-3 text-lg font-semibold text-fite-text">
                <a href="{{ $p['url'] }}" wire:navigate class="hover:underline">{{ $p['title'] }}</a>
            </h3>
            <p class="mt-2 whitespace-pre-line text-sm text-fite-text-secondary">{{ $p['excerpt'] }}</p>

            @if ($p['attachment'])
                <div class="mt-4 flex items-center gap-3 rounded-lg bg-fite-bg p-3">
                    <flux:icon.document-text variant="outline" class="size-5 shrink-0 text-fite-primary" />
                    <div class="min-w-0 flex-1 text-xs">
                        <p class="truncate text-fite-primary">{{ $p['attachment']['name'] }}</p>
                        <p class="text-fite-primary">{{ \App\Shared\Support\UkuranBerkas::format((int) $p['attachment']['size']) }}</p>
                    </div>
                    <livewire:modul1-files::file-link :file-id="$p['attachment']['file_id']" label="Unduh PDF" wire:key="beranda-att-{{ $p['attachment']['file_id'] }}" />
                </div>
            @endif
        </article>
    @endforeach
</section>
