{{--
    Beranda Koordinator TA (Figma K01, revisi 9 Des 2026): formal dan sederhana untuk pemakaian institusi.
    1. Ringkasan periode (empat angka).
    2. "Perlu tindakan Anda": satu tabel, tugas yang menunggu di urutan teratas.
    3. "Seminar & Sidang · perlu tindakan": tabel yang sama bentuknya.
--}}
@php
    $menunggu = count(array_filter($actions, fn ($a) => $a['count'] > 0));
    $urut = $actions;
    usort($urut, fn ($a, $b) => ($b['count'] > 0) <=> ($a['count'] > 0));
    $o = $overview ?? null;
    $status = $o['status'] ?? ['aktif' => 0, 'peringatan' => 0, 'tidak_aktif' => 0];
@endphp

@if ($o)
    <section aria-label="Ringkasan periode" class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
        <dl class="grid grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Tugas menunggu', $menunggu, 'dari '.count($actions).' jenis tugas', null],
                ['Mahasiswa Layak', $o['eligible'], $o['grouped'].' sudah berkelompok', null],
                ['Kelompok TA', $o['groups'], $o['published'].' pembimbing terpublikasi', null],
                ['Perlu perhatian', $status['peringatan'] + $status['tidak_aktif'], $status['peringatan'].' peringatan · '.$status['tidak_aktif'].' tidak aktif', $o['monitoring_url']],
            ] as $i => [$label, $angka, $keterangan, $tautan])
                <div @class(['group relative px-6 py-5 transition', 'hover:bg-fite-bg' => $tautan, 'border-l border-fite-border' => $i % 2 === 1, 'lg:border-l' => $i > 0, 'border-t border-fite-border lg:border-t-0' => $i > 1])>
                    <div class="flex items-start justify-between gap-2">
                        <dt class="text-[13px] font-medium text-fite-text-secondary">{{ $label }}</dt>
                        @if ($tautan)
                            <flux:icon.arrow-up-right variant="micro" class="size-4 shrink-0 text-fite-muted transition group-hover:text-fite-primary" aria-hidden="true" />
                        @endif
                    </div>
                    <dd class="mt-2 text-[28px] font-semibold leading-none tabular-nums text-fite-heading">{{ $angka }}</dd>
                    <dd class="mt-2 text-xs text-fite-text-secondary">{{ $keterangan }}</dd>
                    @if ($tautan)
                        <a href="{{ $tautan }}" wire:navigate class="absolute inset-0 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-fite-primary"><span class="sr-only">Buka {{ $label }}</span></a>
                    @endif
                </div>
            @endforeach
        </dl>
    </section>
@endif

<section class="space-y-3">
    <div class="flex items-end justify-between gap-3">
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Perlu tindakan Anda</h2>
        <span class="text-sm text-fite-text-secondary">{{ $menunggu > 0 ? $menunggu.' jenis tugas menunggu' : 'Tidak ada tugas yang menunggu' }}</span>
    </div>
    <x-ui.table :headers="['Tugas', 'Keterangan', 'Menunggu', '']">
        @foreach ($urut as $a)
            <tr>
                <td class="whitespace-nowrap font-medium">{{ $a['label'] }}</td>
                <td class="text-fite-text-secondary">{{ $a['description'] }}</td>
                <td class="tabular-nums">
                    <span @class(['font-semibold text-fite-primary' => $a['count'] > 0, 'text-fite-text-secondary' => $a['count'] === 0])>{{ $a['count'] }}</span>
                </td>
                <td class="whitespace-nowrap text-end">
                    @if ($a['url'])
                        <x-ui.button size="sm" :variant="$a['count'] > 0 ? 'primary' : 'secondary'" :href="$a['url']" wire:navigate>{{ $a['button'] }}</x-ui.button>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</section>

@if ($m2Actions !== [])
    <section class="space-y-3">
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Seminar &amp; Sidang · perlu tindakan</h2>
        <x-ui.table :headers="['Kegiatan', 'Menunggu', '']">
            @foreach ($m2Actions as $a)
                <tr>
                    <td class="font-medium">{{ $a['label'] }}</td>
                    <td class="tabular-nums">
                        <span @class(['font-semibold text-fite-primary' => $a['count'] > 0, 'text-fite-text-secondary' => $a['count'] === 0])>{{ $a['count'] }}</span>
                    </td>
                    <td class="whitespace-nowrap text-end">
                        @if ($a['url'])
                            <x-ui.button size="sm" variant="secondary" :href="$a['url']" wire:navigate>Buka</x-ui.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>
@endif
