{{--
    Beranda Koordinator TA (Figma K01 / GABUNGAN K-00): "Perlu tindakan Anda" dan "Seminar & Sidang · perlu tindakan".
    Tombol biru bila ada yang perlu ditindaklanjuti, putih bila 0. Angka dari DashboardBuilder.
--}}
@foreach ([['Perlu tindakan Anda', $actions], ['Seminar & Sidang · perlu tindakan', $m2Actions]] as [$judul, $daftar])
    <x-ui.card class="p-6">
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">{{ $judul }}</h2>
        <ul class="mt-4 space-y-3">
            @foreach ($daftar as $a)
                <li class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-fite-border px-4 py-3.5">
                    <div class="min-w-0">
                        <p class="flex items-center gap-2 text-sm font-medium text-fite-text">
                            {{ $a['label'] }}
                            <span @class(['inline-flex min-w-6 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold',
                                'bg-[#FFFBEB] text-[#973C00]' => $a['count'] > 0,
                                'bg-fite-subtle text-fite-text-secondary' => $a['count'] === 0])>{{ $a['count'] }}</span>
                        </p>
                        @if ($a['description'] !== '')
                            <p class="mt-1 text-xs text-fite-text-secondary">{{ $a['description'] }}</p>
                        @endif
                    </div>
                    @if ($a['url'])
                        <x-ui.button size="sm" :variant="$a['count'] > 0 ? 'primary' : 'secondary'" :href="$a['url']" wire:navigate>{{ $a['button'] }}</x-ui.button>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-ui.card>
@endforeach
