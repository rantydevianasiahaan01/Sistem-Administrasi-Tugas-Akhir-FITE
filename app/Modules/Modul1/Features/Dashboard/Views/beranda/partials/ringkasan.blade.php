{{--
    "Ringkasan tanggung jawab" (Dosen, Koordinator TA, BAAF). Kartu tanpa url = halaman tujuan belum tersedia.
    Figma D01/K01/B01: kartu ringkas 12 px, judul 17/600, keterangan 12.5 #4B5563.
--}}
<section class="space-y-3">
    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Ringkasan tanggung jawab</h2>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($ringkasan as $r)
            <a
                href="{{ $r['url'] ?? '#' }}"
                @if ($r['url']) wire:navigate @else aria-disabled="true" @endif
                @class([
                    'block rounded-xl border border-fite-border bg-white shadow-fite-card p-5 shadow-fite-card transition-colors',
                    'hover:border-fite-primary' => $r['url'],
                    'pointer-events-none' => ! $r['url'],
                ])
            >
                <p class="text-[17px] font-semibold leading-[21px] text-fite-text">{{ $r['title'] }}</p>
                <p class="mt-2 text-[12.5px] leading-[18px] text-fite-text-secondary">{{ $r['description'] }}</p>
                @if ($r['url'])
                    <p class="mt-3 text-[12.5px] font-medium text-fite-primary">Buka →</p>
                @endif
            </a>
        @endforeach
    </div>
</section>
