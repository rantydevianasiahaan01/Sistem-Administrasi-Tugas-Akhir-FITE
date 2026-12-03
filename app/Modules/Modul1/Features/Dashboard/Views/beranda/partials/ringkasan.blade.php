{{-- "Ringkasan tanggung jawab" (Dosen, Koordinator TA, BAAF). Kartu tanpa url = halaman tujuan belum tersedia. --}}
<section class="space-y-3">
    <h2 class="text-lg font-semibold text-fite-text">Ringkasan tanggung jawab</h2>

    <div class="grid gap-3 sm:grid-cols-2">
        @foreach ($ringkasan as $r)
            <a
                href="{{ $r['url'] ?? '#' }}"
                @if ($r['url']) wire:navigate @else aria-disabled="true" @endif
                @class([
                    'block rounded-xl border border-fite-border bg-white p-5 shadow-[0_4px_8px_rgba(26,43,77,0.06)] transition-colors',
                    'hover:border-fite-primary' => $r['url'],
                    'pointer-events-none' => ! $r['url'],
                ])
            >
                <p class="text-lg font-semibold text-fite-text">{{ $r['title'] }}</p>
                <p class="mt-2 text-sm text-fite-text-secondary">{{ $r['description'] }}</p>
            </a>
        @endforeach
    </div>
</section>
