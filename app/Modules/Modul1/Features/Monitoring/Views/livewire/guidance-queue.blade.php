{{--
    Koordinator TA · Validasi MoM & LA (Figma K09; tata letak disamakan dengan Beranda Koordinator, 11 Des 2026).
    1. Ringkasan empat angka.
    2. Tab LA mingguan / MoM bimbingan: satu tabel per tab, kelompok yang menunggu tindakan di urutan teratas.
    Tindakan (feedback LA, pembatalan MoM/LA) dilakukan di halaman LA atau MoM kelompok.
--}}
@php
    $pembimbingUtama = function ($group): string {
        foreach ($group->lecturers as $l) {
            if ($l->role === \App\Contracts\Modul1\Groups\GroupRole::PrimarySupervisor) {
                return $l->name;
            }
        }

        return '—';
    };
    $sum = fn (string $key): int => (int) array_sum(array_column($rows, $key));
    $urutLa = $rows;
    usort($urutLa, fn ($a, $b) => [$b['without_feedback'] > 0, $b['late'] > 0, $b['pending']] <=> [$a['without_feedback'] > 0, $a['late'] > 0, $a['pending']]);
    $urutMom = $rows;
    usort($urutMom, fn ($a, $b) => [$b['moms_pending'] ?? 0, $b['forms_pending']] <=> [$a['moms_pending'] ?? 0, $a['forms_pending']]);
    $kelasAngka = fn (int $n, string $nada): string => $n === 0 ? 'text-fite-text-secondary' : match ($nada) {
        'primary' => 'font-semibold text-fite-primary',
        'danger' => 'font-semibold text-fite-danger',
        default => 'font-semibold text-fite-text',
    };
@endphp

<div class="space-y-6" x-data="{ tab: $wire.entangle('tab').live }">
    <x-ui.page-header
        title="Validasi MoM & LA"
        description="Pemantauan MoM bimbingan dan Laporan Kegiatan (LA) mingguan untuk kelompok yang pembimbingnya sudah dipublikasikan."
    />

    <section aria-label="Ringkasan" class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
        <dl class="grid grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Kelompok dipantau', count($rows), 'tahap bimbingan'],
                ['LA belum diberi feedback', $total['without_feedback'], 'menunggu feedback Koordinator'],
                ['LA terlambat', $sum('late'), 'dikirim melewati tenggat'],
                ['MoM disetujui', $total['moms'], 'dihitung bimbingan valid'],
            ] as $i => [$label, $nilai, $keterangan])
                <div @class(['px-6 py-5', 'border-l border-fite-border' => $i % 2 === 1, 'lg:border-l' => $i > 0, 'border-t border-fite-border lg:border-t-0' => $i > 1])>
                    <dt class="text-[13px] text-fite-text-secondary">{{ $label }}</dt>
                    <dd @class([
                        'mt-1 text-2xl font-semibold tabular-nums',
                        'text-fite-primary' => $i === 1 && $nilai > 0,
                        'text-fite-heading' => ! ($i === 1 && $nilai > 0),
                    ])>{{ $nilai }}</dd>
                    <p class="mt-1 text-xs text-fite-text-secondary">{{ $keterangan }}</p>
                </div>
            @endforeach
        </dl>
    </section>

    <x-ui.tabs
        :tabs="['la' => 'LA mingguan ('.$total['without_feedback'].')', 'mom' => 'MoM bimbingan ('.$sum('moms_pending').')']"
        model="tab"
    />

    @if ($tab === 'la')
        <section class="space-y-3">
            <div>
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Laporan Kegiatan mingguan</h2>
                <p class="mt-1 text-[13px] text-fite-text-secondary">
                    Berikan feedback pada LA yang sudah dikirim kelompok. LA yang tidak sesuai dapat dibatalkan dari halaman LA kelompok.
                </p>
            </div>
            <x-ui.table
                :headers="['Kelompok', 'Pembimbing Utama', 'Menunggu Pembimbing', 'Belum diberi feedback', 'Terlambat', '']"
                :empty="$rows === []"
                empty-title="Belum ada kelompok tahap bimbingan"
                empty-description="Kelompok muncul di sini setelah pembimbingnya dipublikasikan."
            >
                @foreach ($urutLa as $r)
                    <tr wire:key="gq-la-{{ $r['group']->id }}">
                        <td>
                            <div class="font-medium text-fite-text">{{ $r['group']->name }}</div>
                            <div class="text-xs text-fite-text-secondary">{{ $r['group']->currentTitle ?? 'Judul belum ditetapkan' }}</div>
                        </td>
                        <td class="text-fite-text-secondary">{{ $pembimbingUtama($r['group']) }}</td>
                        <td class="tabular-nums"><span class="{{ $kelasAngka($r['pending'], 'text') }}">{{ $r['pending'] }}</span></td>
                        <td class="tabular-nums"><span class="{{ $kelasAngka($r['without_feedback'], 'primary') }}">{{ $r['without_feedback'] }}</span></td>
                        <td class="tabular-nums"><span class="{{ $kelasAngka($r['late'], 'danger') }}">{{ $r['late'] }}</span></td>
                        <td class="whitespace-nowrap text-end">
                            <x-ui.button size="sm" :variant="$r['without_feedback'] > 0 ? 'primary' : 'secondary'" :href="route('m1.groups.weekly-reports', ['group' => $r['group']->id])" wire:navigate>
                                {{ $r['without_feedback'] > 0 ? 'Beri feedback' : 'Buka LA' }}
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </section>
    @else
        <section class="space-y-3">
            <div>
                <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">MoM bimbingan</h2>
                <p class="mt-1 text-[13px] text-fite-text-secondary">
                    MoM yang disetujui Pembimbing Utama dihitung sebagai bimbingan valid. MoM yang tidak sesuai dapat dibatalkan dari halaman MoM kelompok dan tidak lagi dihitung.
                </p>
            </div>
            <x-ui.table
                :headers="['Kelompok', 'Pembimbing Utama', 'Menunggu Pembimbing', 'Disetujui', 'Formulir menunggu', '']"
                :empty="$rows === []"
                empty-title="Belum ada kelompok tahap bimbingan"
                empty-description="Kelompok muncul di sini setelah pembimbingnya dipublikasikan."
            >
                @foreach ($urutMom as $r)
                    <tr wire:key="gq-mom-{{ $r['group']->id }}">
                        <td>
                            <div class="font-medium text-fite-text">{{ $r['group']->name }}</div>
                            <div class="text-xs text-fite-text-secondary">{{ $r['group']->currentTitle ?? 'Judul belum ditetapkan' }}</div>
                        </td>
                        <td class="text-fite-text-secondary">{{ $pembimbingUtama($r['group']) }}</td>
                        <td class="tabular-nums"><span class="{{ $kelasAngka($r['moms_pending'] ?? 0, 'text') }}">{{ $r['moms_pending'] ?? 0 }}</span></td>
                        <td class="tabular-nums">{{ $r['moms_approved'] }}</td>
                        <td class="tabular-nums"><span class="{{ $kelasAngka($r['forms_pending'], 'text') }}">{{ $r['forms_pending'] }}</span></td>
                        <td class="whitespace-nowrap text-end">
                            <x-ui.button size="sm" variant="secondary" :href="route('m1.groups.moms', ['group' => $r['group']->id])" wire:navigate>Buka MoM</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </section>
    @endif
</div>
