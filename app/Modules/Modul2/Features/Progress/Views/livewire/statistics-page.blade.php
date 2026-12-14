{{-- F12.6 Monitoring & Statistik (Figma K16): angka agregat saja, tanpa data pribadi prodi lain. --}}
@php
    $select = 'h-9 rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text focus:outline-2 focus:outline-offset-1 focus:outline-fite-primary';
    $adaKelompok = collect($lintasProdi)->sum('total') > 0;
@endphp
<div>
    <x-ui.page-header class="border-b-0! pb-0!" title="Monitoring & Statistik" description="Statistik lintas prodi dan periode dalam bentuk agregat (tanpa data pribadi prodi lain)." />

    <x-ui.card class="p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-[17px] font-semibold text-fite-text">Lintas prodi · {{ $periode ?: '—' }}</h2>
                <p class="mt-1 text-[12.5px] text-fite-text-secondary">Jumlah kelompok, yang sudah terjadwal/selesai, dan yang perlu perhatian</p>
            </div>
            <label class="text-[12.5px] text-fite-text-secondary">Periode
                <select wire:model.live="periode" class="{{ $select }} ms-2" aria-label="Periode">
                    @foreach ($periods as $nama)
                        <option value="{{ $nama }}">{{ $nama }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        @if (! $adaKelompok)
            <p class="mt-4 text-sm text-fite-text-secondary">Belum ada data kelompok pada periode {{ $periode ?: 'ini' }}.</p>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($lintasProdi as $p)
                    <li wire:key="prodi-{{ $p['code'] }}" class="grid grid-cols-[48px_1fr_auto] items-center gap-4 text-sm">
                        <span class="font-semibold text-fite-text">{{ $p['code'] }}</span>
                        <span class="h-2.5 rounded-full bg-fite-subtle"><span class="block h-2.5 rounded-full bg-fite-success" style="width: {{ $p['total'] ? round($p['progressed'] / $p['total'] * 100) : 0 }}%"></span></span>
                        <span class="text-xs text-fite-text-secondary">{{ $p['progressed'] }}/{{ $p['total'] }} terjadwal/selesai · {{ $p['graduated'] }} lulus · {{ $p['attention'] }} perhatian</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>

    <div class="mt-5 mb-2 flex justify-end">
        <label class="text-[12.5px] text-fite-text-secondary">Program studi
            <select wire:model.live="prodi" class="{{ $select }} ms-2" aria-label="Program studi">
                @foreach ($programs as $id => $kode)
                    <option value="{{ $id }}">{{ $kode }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <x-ui.panel-table :title="'Lintas periode · '.$kodeProdi" description="Persentase lulus tepat waktu (arsip periode sebelumnya)"
        :headers="['Periode', 'Kelompok', 'Lulus tepat waktu', 'Persentase']">
        @forelse ($lintasPeriode as $r)
            <tr wire:key="periode-{{ $r['period'] }}">
                <td>{{ $r['period'] }}</td>
                <td class="tabular-nums">{{ $r['running'] ? '—' : $r['total'] }}</td>
                <td class="tabular-nums">{{ $r['running'] ? '—' : $r['onTime'] }}</td>
                <td @class(['tabular-nums', 'text-xs text-fite-text-secondary' => $r['running'] || $r['percent'] === null])>{{ $r['running'] ? 'Berjalan' : ($r['percent'] === null ? 'Tidak ada kelompok' : $r['percent'].'%') }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="py-6 text-center text-sm text-fite-text-secondary">Belum ada periode untuk prodi ini.</td></tr>
        @endforelse
    </x-ui.panel-table>
</div>
