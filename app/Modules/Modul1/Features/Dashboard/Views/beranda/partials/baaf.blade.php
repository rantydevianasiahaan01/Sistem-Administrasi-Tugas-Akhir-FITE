{{--
    Beranda BAAF (Figma B01, revisi 9 Des 2026): formal dan sederhana, seragam dengan Beranda Koordinator dan Dosen.
    1. Ringkasan akun dan pendaftaran (empat angka, tautan ke halaman terkait).
    2. Program studi yang dinaungi: periode aktif dan jumlah kelompok TA.
    3. "Seminar, Sidang & Kelulusan · perlu tindakan" (halaman BAAF Modul 2).
--}}
<section aria-label="Ringkasan akun dan pendaftaran" class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
    <dl class="grid grid-cols-2 lg:grid-cols-4">
        @foreach ($stats as $i => $s)
            <div @class(['group relative px-6 py-5 transition', 'hover:bg-fite-bg' => $s['url'] ?? null, 'border-l border-fite-border' => $i % 2 === 1, 'lg:border-l' => $i > 0, 'border-t border-fite-border lg:border-t-0' => $i > 1])>
                <div class="flex items-start justify-between gap-2">
                    <dt class="text-[13px] font-medium text-fite-text-secondary">{{ $s['label'] }}</dt>
                    @if ($s['url'] ?? null)
                        <flux:icon.arrow-up-right variant="micro" class="size-4 shrink-0 text-fite-muted transition group-hover:text-fite-primary" aria-hidden="true" />
                    @endif
                </div>
                <dd class="mt-2 text-[28px] font-semibold leading-none tabular-nums text-fite-heading">{{ number_format($s['value'], 0, ',', '.') }}</dd>
                <dd class="mt-2 text-xs text-fite-text-secondary">{{ $s['note'] }}</dd>
                @if ($s['url'] ?? null)
                    <a href="{{ $s['url'] }}" wire:navigate class="absolute inset-0 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-fite-primary"><span class="sr-only">Buka {{ $s['label'] }}</span></a>
                @endif
            </div>
        @endforeach
    </dl>
</section>

@if ($programs !== [])
    <section class="space-y-3">
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Program studi</h2>
        <x-ui.table :headers="['Kode', 'Program studi', 'Periode aktif', 'Kelompok TA']">
            @foreach ($programs as $p)
                <tr>
                    <td class="whitespace-nowrap font-medium">{{ $p['code'] }}</td>
                    <td>{{ $p['name'] }}</td>
                    <td class="whitespace-nowrap">{{ $p['active_period'] ?? 'Belum ada periode aktif' }}</td>
                    <td class="tabular-nums">{{ $p['group_count'] }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>
@endif

<section class="space-y-3">
    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Seminar, Sidang &amp; Kelulusan · perlu tindakan</h2>
    <x-ui.table :headers="['Kegiatan', 'Menunggu', '']">
        @foreach ($actions as $a)
            <tr>
                <td class="font-medium">{{ $a['label'] }}</td>
                <td class="tabular-nums">
                    <span @class(['font-semibold text-fite-primary' => $a['value'] > 0, 'text-fite-text-secondary' => $a['value'] === 0])>{{ $a['value'] }}</span>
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
