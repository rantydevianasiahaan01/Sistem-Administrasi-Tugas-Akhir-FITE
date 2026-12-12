{{-- F10.4: Nilai mahasiswa. Figma: M10 › 143:3077 (terkunci sebelum publikasi), 143:3190 (nilai terbit; tanpa kartu hash dan rekap bertanda tangan). --}}
@php
    $waktu = fn ($nilai) => str_replace(', ', ' · ', \App\Shared\Support\TanggalWib::tanggalWaktu($nilai));
@endphp

<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-6">
    @if ($cards === [])
        <h1 class="text-2xl font-semibold text-fite-text">Nilai</h1>

        <x-ui.card class="flex flex-col items-center px-6 py-10 text-center">
            <span class="flex size-14 items-center justify-center rounded-full bg-fite-disabled">
                <img src="{{ asset('images/modul2/nilai-akhir/kunci-nonaktif.svg') }}" alt="" class="size-5">
            </span>
            <h2 class="mt-4 text-sm font-semibold text-fite-text">Menu terkunci</h2>
            <p class="mt-1.5 text-sm text-fite-text-secondary">Tersedia setelah nilai dipublikasikan Koordinator.</p>
            <x-ui.button class="mt-5 h-11!" variant="outline" :href="route('m1.dashboard')" wire:navigate>Kembali ke Dashboard</x-ui.button>
        </x-ui.card>
    @else
        <div>
            <h1 class="text-2xl font-semibold text-fite-text">Nilai Tugas Akhir</h1>
            <p class="mt-1 text-sm text-fite-text-secondary">Nilai ditampilkan setelah difinalisasi dan dipublikasikan Koordinator. Anda melihat grade dan total tiap fase; rincian per penilai hanya dilihat penilai yang bersangkutan dan Koordinator.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($cards as $kartu)
                <x-ui.card class="p-6" wire:key="nilai-{{ $kartu['phase']->value }}">
                    <h2 class="text-xs font-normal text-fite-text-secondary">Nilai akhir {{ $kartu['phase']->label() }}{{ $kartu['stages'] !== '' ? ' · '.$kartu['stages'] : '' }}</h2>
                    <p class="mt-2 flex items-center gap-4">
                        <span class="text-[28px] font-semibold leading-9 text-fite-text">{{ $kartu['score'] }}</span>
                        <span class="inline-flex h-7 items-center rounded-full bg-fite-tint px-3.5 text-base font-medium text-fite-primary-dark">Grade {{ $kartu['letter'] }}</span>
                        @if ($kartu['passed'] !== null)
                            {{-- Temuan demo 38: kartu hanya berisi nilai, grade, dan keterangan lulus. --}}
                            <span @class(['inline-flex h-7 items-center rounded-full px-3 text-sm font-medium', 'bg-[#F0FDF4] text-[#166534]' => $kartu['passed'], 'bg-[#FEF2F2] text-[#991B1B]' => ! $kartu['passed']])>{{ $kartu['passed'] ? 'Lulus' : 'Tidak lulus' }}</span>
                        @endif
                    </p>
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.card class="p-6">
            <h2 class="text-sm font-medium text-fite-text">Status nilai</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">
                @if ($cards[0]['finalizedAt'])
                    Nilai terkunci saat finalisasi {{ $waktu($cards[0]['finalizedAt']) }}.
                @endif
                Dipublikasikan {{ $waktu($cards[0]['publishedAt']) }}.
            </p>
        </x-ui.card>
    @endif
</div>
