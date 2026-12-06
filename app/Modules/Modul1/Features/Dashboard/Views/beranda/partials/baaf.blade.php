{{--
    Beranda BAAF (Figma "PERUBAHAN · HTML v6" B01): empat kartu angka 520×86 (label 12.5 #4B5563,
    angka 24/600) lalu kartu "Seminar, Sidang & Kelulusan · perlu tindakan" berisi tiga tautan.
--}}
<div class="grid gap-4 sm:grid-cols-2">
    @foreach ($stats as $s)
        <x-ui.card class="px-5 py-[21px]">
            <p class="text-[12.5px] text-fite-text-secondary">{{ $s['label'] }}</p>
            <p class="mt-1 text-2xl font-semibold leading-7 text-fite-text">{{ number_format($s['value'], 0, ',', '.') }}</p>
        </x-ui.card>
    @endforeach
</div>

<x-ui.card class="p-6">
    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Seminar, Sidang &amp; Kelulusan · perlu tindakan</h2>
    <div class="mt-4 grid gap-3 sm:grid-cols-3">
        @foreach ($actions as $a)
            <a href="{{ $a['url'] ?? '#' }}" @if ($a['url']) wire:navigate @endif
               class="block rounded-lg border border-fite-divider px-4 py-4 transition-colors hover:border-fite-primary">
                <p class="text-[12.5px] text-fite-text-secondary">{{ $a['label'] }}</p>
                <p class="mt-1 text-[22px] font-semibold leading-7 text-fite-text">{{ $a['value'] }}</p>
            </a>
        @endforeach
    </div>
</x-ui.card>
