{{--
    Beranda Dosen (Figma D01, revisi 9 Des 2026): formal dan sederhana, seragam dengan Beranda Koordinator.
    1. Ringkasan tanggung jawab (empat angka).
    2. "Perlu persetujuan Anda": MoM yang menunggu Pembimbing Utama (hanya tampil bila ada).
       LA Mingguan tidak dipakai lagi (dihapus 12 Des 2026), jadi tidak ada kolom/tombol LA.
    3. "Kelompok Anda": tabel kelompok dengan minggu berjalan, bimbingan terakhir, dan status.
--}}
@php
    $menunggu = array_values(array_filter($groups, fn ($g) => $g['moms_pending'] > 0));
    $totalMenunggu = array_sum(array_column($groups, 'moms_pending'));
    $status = ['aktif' => ['Aktif', 'bg-fite-success'], 'peringatan' => ['Peringatan', 'bg-fite-warning'],
        'tidak_aktif' => ['Tidak aktif', 'bg-fite-danger'], 'belum' => ['Belum mulai', 'bg-fite-muted']];
@endphp

<section aria-label="Ringkasan tanggung jawab" class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
    <dl class="grid grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['Kelompok bimbingan', $cards[0] ?? null],
            ['Kelompok uji', $cards[1] ?? null],
            ['Usulan judul menunggu', $cards[2] ?? null],
            ['MoM menunggu persetujuan', ['count' => $totalMenunggu, 'url' => null]],
        ] as $i => [$label, $kartu])
            @php
                $tautan = $kartu['url'] ?? null;
            @endphp
            <div @class(['group relative px-6 py-5 transition', 'hover:bg-fite-bg' => $tautan, 'border-l border-fite-border' => $i % 2 === 1, 'lg:border-l' => $i > 0, 'border-t border-fite-border lg:border-t-0' => $i > 1])>
                <div class="flex items-start justify-between gap-2">
                    <dt class="text-[13px] font-medium text-fite-text-secondary">{{ $label }}</dt>
                    @if ($tautan)
                        <flux:icon.arrow-up-right variant="micro" class="size-4 shrink-0 text-fite-muted transition group-hover:text-fite-primary" aria-hidden="true" />
                    @endif
                </div>
                <dd class="mt-2 text-[28px] font-semibold leading-none tabular-nums text-fite-heading">{{ $kartu['count'] ?? 0 }}</dd>
                @if ($tautan)
                    <a href="{{ $tautan }}" wire:navigate class="absolute inset-0 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-fite-primary"><span class="sr-only">Buka {{ $label }}</span></a>
                @endif
            </div>
        @endforeach
    </dl>
</section>

@if ($menunggu !== [])
    <section class="space-y-3">
        <div class="flex items-end justify-between gap-3">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Perlu persetujuan Anda</h2>
            <span class="text-sm text-fite-text-secondary">{{ $totalMenunggu }} MoM menunggu</span>
        </div>
        <x-ui.table :headers="['Kelompok', 'Judul', 'MoM menunggu', '']">
            @foreach ($menunggu as $g)
                <tr>
                    <td class="whitespace-nowrap font-medium">{{ $g['name'] }}</td>
                    <td class="text-fite-text-secondary">{{ $g['title'] ?? '—' }}</td>
                    <td class="tabular-nums">{{ $g['moms_pending'] }}</td>
                    <td class="whitespace-nowrap text-end">
                        @if ($g['moms_url'])
                            <x-ui.button size="sm" :href="$g['moms_url']" wire:navigate>Tinjau {{ $g['moms_pending'] }} MoM</x-ui.button>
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
