{{--
    Beranda Koordinator TA (Figma K01, revisi 9 Des 2026): tampilan formal namun tertata.
    1. Pita ringkasan periode (angka netral, tanpa warna mencolok).
    2. "Perlu tindakan Anda": tugas yang menunggu di atas (penanda garis biru + tombol utama),
       tugas tanpa antrean diringkas di bawahnya.
    3. Kolom samping: "Seminar & Sidang" dan status bimbingan kelompok (rincian di Pemantauan Kelompok).
--}}
@php
    $menunggu = array_values(array_filter($actions, fn ($a) => $a['count'] > 0));
    $tuntas = array_values(array_filter($actions, fn ($a) => $a['count'] === 0));
    $o = $overview ?? null;
    $status = $o['status'] ?? ['aktif' => 0, 'peringatan' => 0, 'tidak_aktif' => 0];
    $perhatian = $status['peringatan'] + $status['tidak_aktif'];
@endphp

@if ($o)
    <section aria-label="Ringkasan periode" class="overflow-hidden rounded-xl border border-fite-border border-t-[3px] border-t-fite-primary bg-white shadow-fite-card">
        <dl class="grid grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Tugas menunggu', count($menunggu), 'dari '.count($actions).' jenis tugas Koordinator'],
                ['Mahasiswa Layak', $o['eligible'], $o['grouped'].' sudah berkelompok'],
                ['Kelompok TA', $o['groups'], $o['published'].' dengan pembimbing terpublikasi'],
                ['Perlu perhatian', $perhatian, 'kelompok peringatan / tidak aktif'],
            ] as $i => [$label, $angka, $keterangan])
                <div @class(['px-6 py-5', 'border-l border-fite-border' => $i % 2 === 1, 'lg:border-l' => $i > 0, 'border-t border-fite-border lg:border-t-0' => $i > 1])>
                    <dt class="text-xs font-medium uppercase tracking-wider text-fite-text-secondary">{{ $label }}</dt>
                    <dd class="mt-2 text-[28px] font-semibold leading-none tabular-nums text-fite-heading">{{ $angka }}</dd>
                    <p class="mt-2 text-xs text-fite-text-secondary">{{ $keterangan }}</p>
                </div>
            @endforeach
        </dl>
    </section>
@endif

<div class="grid items-start gap-6 lg:grid-cols-3">
    {{-- Perlu tindakan Anda --}}
    <x-ui.card class="p-0 lg:col-span-2">
        <div class="flex items-center justify-between gap-3 border-b border-fite-border px-6 py-4">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Perlu tindakan Anda</h2>
            <span class="text-sm text-fite-text-secondary">{{ count($menunggu) > 0 ? count($menunggu).' jenis tugas menunggu' : 'Tidak ada yang menunggu' }}</span>
        </div>

        @if ($menunggu === [])
            <div class="flex items-center gap-3 px-6 py-5 text-sm text-fite-text-secondary">
                <flux:icon.check-circle class="size-5 text-fite-success" /> Seluruh antrean Koordinator telah ditindaklanjuti.
            </div>
        @else
            <ul class="divide-y divide-fite-border">
                @foreach ($menunggu as $a)
                    <li class="flex flex-wrap items-center justify-between gap-3 border-l-[3px] border-fite-primary px-6 py-4">
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 text-sm font-semibold text-fite-text">
                                {{ $a['label'] }}
                                <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-fite-primary px-1.5 text-[11px] font-semibold text-white">{{ $a['count'] }}</span>
                            </p>
                            @if ($a['description'] !== '')
                                <p class="mt-1 text-[13px] text-fite-text-secondary">{{ $a['description'] }}</p>
                            @endif
                        </div>
                        @if ($a['url'])
                            <x-ui.button size="sm" :href="$a['url']" wire:navigate>{{ $a['button'] }}</x-ui.button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($tuntas !== [])
            <div class="border-t border-fite-border bg-fite-subtle px-6 py-4">
                <p class="text-xs font-medium uppercase tracking-wider text-fite-text-secondary">Tidak ada antrean</p>
                <ul class="mt-2 grid gap-x-6 sm:grid-cols-2">
                    @foreach ($tuntas as $a)
                        <li class="flex items-center justify-between gap-3 border-b border-fite-border py-2.5 text-sm last:border-b-0 sm:[&:nth-last-child(2):nth-child(odd)]:border-b-0">
                            <span class="flex min-w-0 items-center gap-2 text-fite-text">
                                <flux:icon.check class="size-4 shrink-0 text-fite-success" />
                                <span class="truncate">{{ $a['label'] }}</span>
                            </span>
                            @if ($a['url'])
                                <a href="{{ $a['url'] }}" wire:navigate class="shrink-0 text-[13px] font-medium text-fite-primary hover:underline">Buka</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-ui.card>

    <div class="space-y-6">
        {{-- Seminar & Sidang --}}
        <x-ui.card class="p-0">
            <h2 class="border-b border-fite-border px-6 py-4 text-[17px] font-semibold leading-[21px] text-fite-heading">Seminar &amp; Sidang · perlu tindakan</h2>
            <ul class="divide-y divide-fite-border">
                @foreach ($m2Actions as $a)
                    <li>
                        <a @if ($a['url']) href="{{ $a['url'] }}" wire:navigate @endif
                           class="flex items-center justify-between gap-3 px-6 py-3 text-sm text-fite-text hover:bg-fite-subtle">
                            <span class="min-w-0">{{ $a['label'] }}</span>
                            <span class="flex shrink-0 items-center gap-2">
                                <span @class(['inline-flex min-w-6 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold',
                                    'bg-fite-primary text-white' => $a['count'] > 0,
                                    'bg-fite-subtle text-fite-text-secondary ring-1 ring-fite-border' => $a['count'] === 0])>{{ $a['count'] }}</span>
                                <flux:icon.chevron-right class="size-4 text-fite-muted" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>

        {{-- Status bimbingan kelompok --}}
        @if ($o)
            <x-ui.card class="p-0">
                <div class="border-b border-fite-border px-6 py-4">
                    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Status bimbingan kelompok</h2>
                    <p class="mt-1 text-xs text-fite-text-secondary">{{ $o['published'] }} kelompok dengan pembimbing terpublikasi</p>
                </div>
                <dl class="divide-y divide-fite-border">
                    @foreach ([['aktif', 'Aktif', 'bg-fite-success'], ['peringatan', 'Peringatan', 'bg-fite-warning'], ['tidak_aktif', 'Tidak aktif', 'bg-fite-danger']] as [$k, $label, $warna])
                        <div class="flex items-center justify-between px-6 py-3 text-sm">
                            <dt class="flex items-center gap-2.5 text-fite-text"><span class="size-2 rounded-full {{ $warna }}"></span>{{ $label }}</dt>
                            <dd class="font-semibold tabular-nums text-fite-heading">{{ $status[$k] }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($o['monitoring_url'])
                    <a href="{{ $o['monitoring_url'] }}" wire:navigate class="flex items-center justify-between border-t border-fite-border px-6 py-3 text-sm font-medium text-fite-primary hover:bg-fite-subtle">
                        Lihat Pemantauan Kelompok <flux:icon.arrow-right class="size-4" />
                    </a>
                @endif
            </x-ui.card>
        @endif
    </div>
</div>
