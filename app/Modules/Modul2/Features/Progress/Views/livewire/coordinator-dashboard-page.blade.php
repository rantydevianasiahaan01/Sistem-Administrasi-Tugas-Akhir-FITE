{{-- F12.3 Dashboard Koordinator TA + F12.5 peringatan dini. Figma K11. --}}
@php
    $statusWarna = fn (string $key) => match ($key) {
        'graduated', 'completed', 'scheduled' => 'bg-[#F0FDF4] text-[#166534]',
        'supervisor_approved', 'submitted', 'gate_passed', 'ready_to_schedule' => 'bg-[#FFFBEB] text-[#92400E]',
        'revision', 'rejected' => 'bg-[#FEF2F2] text-[#9F0712]',
        default => 'bg-fite-tint text-fite-text-secondary',
    };
@endphp
<div>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-ui.page-header class="flex-1 border-b-0! pb-0!" :title="'Dashboard Koordinator TA · '.$programCode" description="Progres per kelompok dan tahap, penanda keterlambatan, dan peringatan dini." />
        <p class="pt-1 text-[12.5px] text-fite-text-secondary">Hari ini: <span class="font-semibold text-fite-text">{{ $todayLabel }}</span></p>
    </div>

    @if ($stale !== null)
        <x-ui.alert variant="warning" class="mb-4">Data Modul 1 sedang tidak tersedia. Menampilkan data terakhir yang tersimpan ({{ $stale }}).</x-ui.alert>
    @endif
    @if ($pesan)
        <x-ui.alert class="mb-4">{{ $pesan }}</x-ui.alert>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['Kelompok aktif', $kpis['aktif']], ['Menunggu approval', $kpis['menungguApproval']], ['Terjadwal', $kpis['terjadwal']], ['Terlambat / peringatan', $kpis['peringatan']]] as [$label, $n])
            <x-ui.card class="px-5 py-5">
                <p class="text-[12.5px] text-fite-text-secondary">{{ $label }}</p>
                <p class="mt-2 text-2xl font-semibold text-fite-text">{{ $n }}</p>
            </x-ui.card>
        @endforeach
    </div>

    <div class="mb-3 flex gap-2" role="group" aria-label="Saring kelompok">
        @foreach (['semua' => 'Semua kelompok', 'perhatian' => 'Perlu perhatian ('.$kpis['peringatan'].')'] as $nilai => $label)
            <button type="button" wire:click="$set('saring', '{{ $nilai }}')" @class(['h-8 rounded-full border px-3 text-[13px] font-medium',
                'border-[#0066CC] bg-fite-tint text-[#0066CC]' => $saring === $nilai, 'border-fite-border bg-white text-fite-text-secondary' => $saring !== $nilai])>{{ $label }}</button>
        @endforeach
    </div>

    <x-ui.panel-table title="Progres per kelompok dan tahap" :description="'Data bimbingan dari API Modul 1 · hanya kelompok '.$programCode"
        :headers="['Kelompok', 'Judul', 'Pembimbing 1', 'Tahap', 'Status', 'Bimbingan valid', 'Penanda']">
        @forelse ($tampil as $r)
            <tr wire:key="kelompok-{{ $r['groupId'] }}">
                <td class="font-semibold whitespace-nowrap">{{ $r['code'] }}</td>
                <td class="min-w-[220px]"><p>{{ $r['title'] }}</p><p class="mt-1 text-xs text-fite-text-secondary">{{ implode(', ', $r['members']) }}</p></td>
                <td class="min-w-[130px] text-[13px]">{{ $r['supervisor'] ?? '— (belum ditetapkan)' }}</td>
                <td class="whitespace-nowrap">{{ $r['stage'] }}</td>
                <td><span class="inline-block rounded-md px-2 py-1 text-xs font-medium {{ $statusWarna($r['statusKey']) }}">{{ $r['status'] }}</span></td>
                <td class="text-end tabular-nums">{{ $r['guidance'] }}</td>
                <td class="min-w-[170px]">
                    @if ($r['flag'])
                        <span @class(['inline-block rounded-md px-2 py-1 text-xs font-semibold leading-4',
                            'bg-[#FFFBEB] text-[#973C00]' => $r['flag']['level'] === 'warning',
                            'bg-[#FEF2F2] text-[#9F0712]' => $r['flag']['level'] === 'danger'])>{{ $r['flag']['text'] }}</span>
                    @else
                        —
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-6 text-center text-sm text-fite-text-secondary">{{ $saring === 'perhatian' ? 'Tidak ada kelompok yang perlu perhatian.' : 'Belum ada kelompok di prodi ini.' }}</td></tr>
        @endforelse
    </x-ui.panel-table>

    <x-ui.card class="mt-6 p-6">
        <h2 class="text-[17px] font-semibold text-fite-text">Peringatan dini &amp; eskalasi</h2>
        <p class="mt-1 text-[12.5px] text-fite-text-secondary">Kelompok tertinggal timeline, kurang bimbingan, atau lewat tenggat revisi</p>
        @if ($warnings === [])
            <p class="mt-4 text-sm text-fite-text-secondary">Tidak ada peringatan.</p>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($warnings as $w)
                    <li wire:key="peringatan-{{ $w['groupId'] }}" class="flex items-start justify-between gap-4 rounded-lg border border-fite-divider px-4 py-3">
                        <div class="flex items-start gap-3">
                            <flux:icon.exclamation-triangle variant="solid" @class(['mt-0.5 size-5 shrink-0', 'text-[#F0B100]' => $w['flag']['level'] === 'warning', 'text-fite-danger' => $w['flag']['level'] === 'danger']) />
                            <div>
                                <p class="text-sm font-semibold text-fite-text">{{ $w['code'] }} · {{ $w['flag']['text'] }}</p>
                                <p class="text-xs text-fite-text-secondary">{{ $w['title'] }}</p>
                            </div>
                        </div>
                        <x-ui.button size="sm" variant="ghost" class="text-fite-primary!" wire:click="kirimPengingat({{ $w['groupId'] }})">Kirim pengingat</x-ui.button>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>
