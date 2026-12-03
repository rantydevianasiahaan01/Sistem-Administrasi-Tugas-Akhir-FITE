{{-- "Ringkasan tanggung jawab" (Dosen, Koordinator TA, BAAF) --}}
<section class="space-y-3">
    <h2 class="text-lg font-semibold text-fite-text">Ringkasan tanggung jawab</h2>

    @foreach ($ringkasan as $r)
        @php $ada = Route::has($r['route']); @endphp
        <a
            href="{{ $ada ? route($r['route']) : '#' }}"
            @if ($ada) wire:navigate @else aria-disabled="true" @endif
            @class([
                'block rounded-xl border border-fite-border bg-white p-5 shadow-[0_4px_8px_rgba(26,43,77,0.06)] transition-colors',
                'hover:border-fite-primary' => $ada,
                'pointer-events-none' => ! $ada,
            ])
        >
            <p class="text-lg font-semibold text-fite-text">{{ $r['judul'] }}</p>
            <p class="mt-2 text-sm text-fite-text-secondary">{{ $r['keterangan'] }}</p>
        </a>
    @endforeach
</section>
