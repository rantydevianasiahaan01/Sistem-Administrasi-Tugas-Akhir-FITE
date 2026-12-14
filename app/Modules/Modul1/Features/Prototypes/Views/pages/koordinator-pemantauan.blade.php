{{-- PROTOTIPE · Figma K08 · Koordinator TA · Pemantauan Kelompok. Data contoh. --}}
@php
    $rows = [
        ['TAIF-1', 'Bimbingan Proposal', 'TA-I', 'Dr. Rosni Panjaitan, M.T.', '0 mgg lalu', '0 mgg lalu', 'aktif', null],
        ['TAIF-2', 'Bimbingan Proposal', 'TA-I', 'Dr. Tiur Gultom, M.Sc.', '1 mgg lalu', '1 mgg lalu', 'peringatan', 'Peringatan · 1 mgg'],
        ['TAIF-4', 'Bimbingan Proposal', 'TA-I', 'Samuel Pardede, S.T., M.Kom.', '3 mgg lalu', '1 mgg lalu', 'tidak', 'Tidak aktif · 3 mgg'],
        ['TAIF-7', 'Bimbingan Proposal', 'TA-I', 'Dr. Rosni Panjaitan, M.T.', '5 mgg lalu', '4 mgg lalu', 'tidak', 'Tidak aktif · 5 mgg'],
        ['TAIF-8', 'Bimbingan Laporan', 'TA-II', 'Samuel Pardede, S.T., M.Kom.', '0 mgg lalu', '0 mgg lalu', 'aktif', null],
        ['TAIF-10', 'Bimbingan Laporan', 'TA-II', 'Dr. Tiur Gultom, M.Sc.', '2 mgg lalu', '3 mgg lalu', 'tidak', 'Tidak aktif · 3 mgg'],
    ];
@endphp
<x-layouts::app title="Pemantauan Kelompok">
    <x-ui.prototype-note />
    <x-ui.page-header title="Pemantauan Kelompok" description="Aturan aktif: tidak aktif bila 2 minggu tanpa MoM disetujui atau LA." />

    <div class="space-y-4">
        <details class="rounded-xl border border-fite-border bg-white shadow-fite-card">
            <summary class="cursor-pointer px-6 py-4 text-sm font-semibold text-fite-text">Cara sistem menangani kelompok tidak aktif</summary>
            <p class="border-t border-fite-divider px-6 py-4 text-sm text-fite-text-secondary">Kelompok ditandai Peringatan setelah 1 minggu tanpa MoM disetujui atau LA, dan Tidak aktif setelah 2 minggu. Koordinator dapat mengirim pengingat ke anggota dan pembimbing, lalu mencatat tindak lanjut.</p>
        </details>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-ui.card class="p-4"><p class="text-xs text-fite-text-secondary">Tidak aktif</p><p class="mt-1 text-xl font-semibold text-fite-danger">3</p></x-ui.card>
            <x-ui.card class="p-4"><p class="text-xs text-fite-text-secondary">Peringatan</p><p class="mt-1 text-xl font-semibold text-[#C2410C]">1</p></x-ui.card>
            <x-ui.card class="p-4"><p class="text-xs text-fite-text-secondary">Aktif</p><p class="mt-1 text-xl font-semibold text-fite-success">2</p></x-ui.card>
        </div>

        <div class="grid gap-3 sm:grid-cols-[130px_130px_200px]">
            <x-ui.field label="Minggu berjalan" :options="['8']" />
            <x-ui.field label="Fase" :options="['Semua', 'TA-I', 'TA-II']" />
            <x-ui.field label="Pembimbing" :options="['Semua']" />
        </div>

        <x-ui.table :headers="['Kelompok', 'Tahap', 'Pembimbing Utama', 'MoM disetujui', 'LA', 'Status', '']">
            @foreach ($rows as [$kode, $tahap, $fase, $pb, $mom, $la, $st, $label])
                <tr @class(['align-top', 'bg-[#FEF2F2]/60' => $st === 'tidak'])>
                    <td class="font-semibold">{{ $kode }}</td>
                    <td>{{ $tahap }} <span class="text-xs text-fite-text-secondary">{{ $fase }}</span></td>
                    <td>{{ $pb }}</td>
                    <td class="text-xs text-fite-text-secondary">{{ $mom }}</td>
                    <td class="text-xs text-fite-text-secondary">{{ $la }}</td>
                    <td>
                        @if ($st === 'aktif') <x-ui.badge-status status="aktif" />
                        @else <x-ui.badge-status status="x" :tone="$st === 'tidak' ? 'danger' : 'warning'">{{ $label }}</x-ui.badge-status>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">
                        @unless ($st === 'aktif')
                            <x-ui.button size="sm" variant="secondary">Kirim pengingat</x-ui.button>
                            <span class="ms-3 text-sm font-medium text-fite-primary">Catat tindak lanjut</span>
                        @endunless
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.card class="flex flex-wrap items-end justify-between gap-4 p-4">
            <div>
                <h2 class="text-[17px] font-semibold text-fite-text">Tenggat &amp; pengingat LA</h2>
                <p class="mt-1 text-xs text-fite-text-secondary">Berlaku untuk seluruh kelompok prodi.</p>
            </div>
            <div class="flex flex-wrap items-end gap-3">
                <x-ui.field label="Hari" :options="['Jumat']" class="w-[130px]" />
                <x-ui.field label="Jam" value="23:59" class="w-[100px]" />
                <label class="flex h-10 items-center gap-2 text-sm"><input type="checkbox" checked class="size-4 accent-fite-primary"> Pengingat H-1</label>
                <x-ui.button>Simpan tenggat</x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layouts::app>
