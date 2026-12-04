{{--
    Daftar pengumuman. Figma M01 > "Pengumuman": judul 17/600 + tombol "Lihat Semua",
    kartu 12 px berisi badge kategori ([FITE] biru, [Info] abu, [BAAF] kuning,
    [Koordinator TA] cyan) + badge tambahan, tanggal di kanan, judul 14/500, isi 14 #4B5563.
--}}
@php
    $tone = [
        'FITE' => 'bg-[#EFF6FF] text-fite-primary-dark',
        'Akademik' => 'bg-[#EFF6FF] text-fite-primary-dark',
        'Info' => 'bg-[#F1F5F9] text-[#314158]',
        'BAAF' => 'bg-[#FFFBEB] text-[#973C00]',
        'Administrasi' => 'bg-[#FFFBEB] text-[#973C00]',
        'Koordinator TA' => 'bg-[#ECFEFF] text-[#005F78]',
        'Bimbingan' => 'bg-[#ECFEFF] text-[#005F78]',
    ];
    $semuaUrl = \Illuminate\Support\Facades\Route::has('m1.pengumuman.index') ? route('m1.pengumuman.index') : null;
@endphp

<section class="space-y-4 pt-4">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Pengumuman</h2>
        @if ($semuaUrl)
            <x-ui.button variant="secondary" :href="$semuaUrl" wire:navigate>Lihat Semua</x-ui.button>
        @endif
    </div>

    @if ($pengumuman === [])
        <x-ui.empty-state
            icon="megaphone"
            title="Belum ada pengumuman"
            :description="($tersedia ?? false) ? 'Pengumuman dari Koordinator TA, BAAF, dan fakultas akan muncul di sini.' : 'Fitur pengumuman sedang dikembangkan.'"
        />
    @endif

    @foreach ($pengumuman as $p)
        <x-ui.card class="p-5">
            <div class="flex items-start gap-2">
                <span class="inline-flex h-[22px] items-center rounded-md px-2.5 text-xs font-semibold shadow-fite-card {{ $tone[$p['kategori']] ?? $tone['Info'] }}">[{{ $p['kategori'] }}]</span>
                @if ($p['disematkan'] ?? false)
                    <x-ui.badge-status status="disematkan" />
                @endif
                @if ($p['lampiran'])
                    <x-ui.badge-status status="lampiran" tone="muted">Lampiran PDF</x-ui.badge-status>
                @endif
                <span class="ms-auto pt-0.5 text-[12.5px] leading-4 text-fite-text-secondary">{{ $p['tanggal'] }}</span>
            </div>
            <h3 class="mt-3.5 text-sm font-medium leading-[17px] text-fite-text">{{ $p['judul'] }}</h3>
            <p class="mt-2 line-clamp-3 whitespace-pre-line text-sm leading-5 text-fite-text-secondary">{{ $p['isi'] }}</p>

            @if ($p['lampiran'])
                <p class="mt-3 flex items-center gap-2 text-[12.5px] text-fite-primary">
                    <flux:icon.document-text variant="outline" class="size-4 shrink-0" />
                    <span class="truncate underline">{{ $p['lampiran']['nama'] }}</span>
                    <span class="text-fite-text-secondary">· {{ $p['lampiran']['ukuran'] }}</span>
                </p>
            @endif
        </x-ui.card>
    @endforeach
</section>
