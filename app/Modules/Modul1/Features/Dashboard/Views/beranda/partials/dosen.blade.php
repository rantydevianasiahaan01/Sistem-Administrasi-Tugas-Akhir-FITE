{{--
    Beranda Dosen (Figma D01, revisi 9 Des 2026): formal dan sederhana, seragam dengan Beranda Koordinator.
    1. Ringkasan tanggung jawab (empat angka).
    2. "Perlu persetujuan Anda": MoM/LA yang menunggu Pembimbing Utama (hanya tampil bila ada).
    3. "Kelompok Anda": tabel kelompok dengan minggu berjalan, bimbingan terakhir, dan status.
--}}
@php
    $menunggu = array_values(array_filter($groups, fn ($g) => $g['moms_pending'] + $g['las_pending'] > 0));
    $totalMenunggu = array_sum(array_map(fn ($g) => $g['moms_pending'] + $g['las_pending'], $groups));
    $status = ['aktif' => ['Aktif', 'bg-fite-success'], 'peringatan' => ['Peringatan', 'bg-fite-warning'],
        'tidak_aktif' => ['Tidak aktif', 'bg-fite-danger'], 'belum' => ['Belum mulai', 'bg-fite-muted']];
@endphp

<section aria-label="Ringkasan tanggung jawab" class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
    <dl class="grid grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['Kelompok bimbingan', $cards[0] ?? null, 'sebagai Pembimbing 1 / 2'],
            ['Kelompok uji', $cards[1] ?? null, 'sebagai Penguji'],
            ['Usulan judul', $cards[2] ?? null, 'menunggu diambil dosen'],
            ['Persetujuan menunggu', ['count' => $totalMenunggu, 'url' => null], 'MoM dan LA'],
        ] as $i => [$label, $kartu, $keterangan])
            <div @class(['px-6 py-5', 'border-l border-fite-border' => $i % 2 === 1, 'lg:border-l' => $i > 0, 'border-t border-fite-border lg:border-t-0' => $i > 1])>
                <dt class="text-[13px] text-fite-text-secondary">{{ $label }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums text-fite-heading">{{ $kartu['count'] ?? 0 }}</dd>
                <p class="mt-1 text-xs text-fite-text-secondary">
                    @if ($kartu['url'] ?? null)
                        <a href="{{ $kartu['url'] }}" wire:navigate class="text-fite-primary hover:underline">{{ $keterangan }}</a>
                    @else
                        {{ $keterangan }}
                    @endif
                </p>
            </div>
        @endforeach
    </dl>
</section>

@if ($menunggu !== [])
    <section class="space-y-3">
        <div class="flex items-end justify-between gap-3">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Perlu persetujuan Anda</h2>
            <span class="text-sm text-fite-text-secondary">{{ $totalMenunggu }} dokumen menunggu</span>
        </div>
        <x-ui.table :headers="['Kelompok', 'Judul', 'MoM', 'LA', '']">
            @foreach ($menunggu as $g)
                <tr>
                    <td class="whitespace-nowrap font-medium">{{ $g['name'] }}</td>
                    <td class="text-fite-text-secondary">{{ $g['title'] ?? '—' }}</td>
                    <td class="tabular-nums">{{ $g['moms_pending'] ?: '—' }}</td>
                    <td class="tabular-nums">{{ $g['las_pending'] ?: '—' }}</td>
                    <td class="whitespace-nowrap text-end">
                        @if ($g['moms_pending'] > 0 && $g['moms_url'])
                            <x-ui.button size="sm" :href="$g['moms_url']" wire:navigate>Tinjau {{ $g['moms_pending'] }} MoM</x-ui.button>
                        @endif
                        @if ($g['las_pending'] > 0 && $g['las_url'])
                            <x-ui.button size="sm" :href="$g['las_url']" wire:navigate>Tinjau {{ $g['las_pending'] }} LA</x-ui.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>
@endif

@if ($groups !== [])
    <section class="space-y-3">
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Kelompok Anda</h2>
        <x-ui.table :headers="['Kelompok', 'Judul', 'Peran', 'Minggu', 'Bimbingan terakhir', 'Status', '']">
            @foreach ($groups as $g)
                <tr>
                    <td class="whitespace-nowrap font-medium">{{ $g['name'] }}</td>
                    <td>{{ $g['title'] ?? '—' }}</td>
                    <td class="whitespace-nowrap">{{ $g['role_label'] }}</td>
                    <td class="whitespace-nowrap">{{ $g['week'] ? 'ke-'.$g['week'] : '—' }}</td>
                    <td class="whitespace-nowrap">{{ $g['last_meeting'] ?? '—' }}</td>
                    <td class="whitespace-nowrap">
                        @if ($g['activity'] && isset($status[$g['activity']]))
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full {{ $status[$g['activity']][1] }}"></span>{{ $status[$g['activity']][0] }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-end">
                        @if ($g['url'])
                            <x-ui.button size="sm" variant="ghost" :href="$g['url']" wire:navigate>Buka ruang</x-ui.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>
@endif
