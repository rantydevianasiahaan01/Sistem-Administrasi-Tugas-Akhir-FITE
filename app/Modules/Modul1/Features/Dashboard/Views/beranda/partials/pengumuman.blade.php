{{-- Daftar pengumuman + filter kategori --}}
@php
    $warna = [
        'Akademik' => 'bg-fite-tint text-fite-primary',
        'Bimbingan' => 'bg-[#E3F5F8] text-[#0F6674]',
        'Administrasi' => 'bg-[#FFF6D6] text-[#8A6100]',
    ];
    $kategori = collect($pengumuman)->pluck('kategori')->unique()->values();
@endphp

<section x-data="{ kategori: '' }" class="space-y-3">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="flex items-center gap-2 text-lg font-semibold text-fite-text">
                <flux:icon.megaphone variant="outline" class="size-5 text-fite-primary" /> Pengumuman
            </h2>
            <p class="mt-1 text-xs text-fite-text-secondary">Informasi akademik dan administrasi terkini.</p>
        </div>

        <label class="block text-xs text-fite-text-secondary sm:w-[230px]">
            Kategori
            <select x-model="kategori" class="mt-1 h-11 w-full rounded-lg border border-fite-border bg-white px-3 text-sm text-fite-text focus:border-fite-primary focus:outline-none">
                <option value="">Semua kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k }}">{{ $k }}</option>
                @endforeach
            </select>
        </label>
    </div>

    @if ($pengumuman === [])
        <x-ui.empty-state
            title="Belum ada pengumuman"
            :description="($tersedia ?? false) ? 'Pengumuman dari Koordinator TA, BAAF, dan fakultas akan muncul di sini.' : 'Fitur pengumuman sedang dikembangkan.'"
        />
    @endif

    @foreach ($pengumuman as $i => $p)
        <article
            x-show="kategori === '' || kategori === @js($p['kategori'])"
            @class([
                'rounded-xl border border-fite-border bg-white p-5',
                'border-l-[3px] border-l-fite-primary' => $i === 0,
            ])
        >
            <div class="flex items-center gap-3">
                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $warna[$p['kategori']] ?? 'bg-[#EEF0F3] text-[#4B5563]' }}">{{ $p['kategori'] }}</span>
                <span class="text-xs text-fite-text-secondary">{{ $p['tanggal'] }}</span>
            </div>
            <h3 class="mt-3 text-lg font-semibold text-fite-text">{{ $p['judul'] }}</h3>
            <p class="mt-2 text-sm text-fite-text-secondary">{{ $p['isi'] }}</p>

            @if ($p['lampiran'])
                <div class="mt-4 flex items-center gap-3 rounded-lg bg-fite-bg p-3">
                    <flux:icon.document-text variant="outline" class="size-5 shrink-0 text-fite-primary" />
                    <div class="min-w-0 flex-1 text-xs">
                        <p class="truncate text-fite-primary underline">{{ $p['lampiran']['nama'] }}</p>
                        <p class="text-fite-primary">{{ $p['lampiran']['ukuran'] }}</p>
                    </div>
                    <x-ui.button variant="secondary" size="sm" class="bg-white">Unduh PDF</x-ui.button>
                </div>
            @endif
        </article>
    @endforeach
</section>
