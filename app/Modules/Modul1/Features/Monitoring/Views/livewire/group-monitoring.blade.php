{{-- Koordinator TA · Pemantauan Kelompok (Figma K08; FR-M04-08, FR-M04-15 AC2). --}}
@php use App\Shared\Support\TanggalWib; @endphp
<div class="space-y-4">
    <x-ui.page-header title="Pemantauan Kelompok" :description="'Aturan aktif: tidak aktif bila '.$threshold.' minggu tanpa MoM disetujui atau LA.'" />
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif

    <details class="rounded-xl border border-fite-border bg-white shadow-fite-card">
        <summary class="cursor-pointer px-6 py-4 text-sm font-semibold text-fite-text">Cara sistem menangani kelompok tidak aktif</summary>
        <p class="border-t border-fite-divider px-6 py-4 text-sm text-fite-text-secondary">Kelompok ditandai Peringatan setelah 1 minggu tanpa MoM disetujui atau LA, dan Tidak aktif setelah {{ $threshold }} minggu (atur di Konfigurasi Prodi). Koordinator dapat mengirim pengingat ke anggota dan Pembimbing Utama.</p>
    </details>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-fite-border bg-white p-4 shadow-fite-card"><p class="text-xs text-fite-text-secondary">Tidak aktif</p><p class="mt-1 text-xl font-semibold text-fite-danger">{{ $counts['tidak_aktif'] ?? 0 }}</p></div>
        <div class="rounded-xl border border-fite-border bg-white p-4 shadow-fite-card"><p class="text-xs text-fite-text-secondary">Peringatan</p><p class="mt-1 text-xl font-semibold text-[#C2410C]">{{ $counts['peringatan'] ?? 0 }}</p></div>
        <div class="rounded-xl border border-fite-border bg-white p-4 shadow-fite-card"><p class="text-xs text-fite-text-secondary">Aktif</p><p class="mt-1 text-xl font-semibold text-[#166534]">{{ $counts['aktif'] ?? 0 }}</p></div>
    </div>

    <div class="grid gap-3 sm:grid-cols-[200px_260px]">
        <flux:select wire:model.live="status" label="Status">
            <flux:select.option value="">Semua</flux:select.option>
            <flux:select.option value="tidak_aktif">Tidak aktif</flux:select.option>
            <flux:select.option value="peringatan">Peringatan</flux:select.option>
            <flux:select.option value="aktif">Aktif</flux:select.option>
        </flux:select>
        <flux:select wire:model.live="pembimbing" label="Pembimbing Utama">
            <flux:select.option value="">Semua</flux:select.option>
            @foreach ($supervisors as $l)<flux:select.option value="{{ $l->lecturerId }}">{{ $l->name }}</flux:select.option>@endforeach
        </flux:select>
    </div>

    <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
        <table class="w-full min-w-[980px] text-sm">
            <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary">
                <tr>@foreach (['Kelompok', 'Pembimbing Utama', 'Bimbingan valid', 'MoM disetujui terakhir', 'LA terakhir', 'LA belum masuk', 'Status', ''] as $h)<th class="p-4 font-medium">{{ $h }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr wire:key="mon-{{ $r['group']->id }}" @class(['border-t border-fite-border align-top', 'bg-[#FEF2F2]/60' => $r['status'] === 'tidak_aktif'])>
                        <td class="p-4"><span class="font-semibold text-fite-text">{{ $r['group']->name }}</span><div class="text-xs text-fite-text-secondary">{{ $r['group']->currentTitle ?? '—' }}</div></td>
                        <td class="p-4">{{ $r['p1']?->name ?? '—' }}</td>
                        <td class="p-4">{{ $r['valid_min'] }} <span class="text-xs text-fite-text-secondary">(anggota terendah)</span></td>
                        <td class="p-4 text-xs text-fite-text-secondary">{{ $r['last_mom'] ? TanggalWib::pendek($r['last_mom']) : 'Belum ada' }}</td>
                        <td class="p-4 text-xs text-fite-text-secondary">{{ $r['last_la'] ? TanggalWib::pendek($r['last_la']) : 'Belum ada' }}</td>
                        <td class="p-4 text-xs">{{ $r['missing'] === [] ? '—' : 'Minggu '.implode(', ', array_slice($r['missing'], -5)).(count($r['missing']) > 5 ? ' (+'.(count($r['missing']) - 5).')' : '') }}</td>
                        <td class="p-4">
                            @if ($r['status'] === 'aktif')<x-ui.badge-status status="aktif" />
                            @else<x-ui.badge-status status="x" :tone="$r['status'] === 'tidak_aktif' ? 'danger' : 'warning'">{{ $r['status'] === 'tidak_aktif' ? 'Tidak aktif' : 'Peringatan' }} · {{ $r['weeks'] }} mgg</x-ui.badge-status>@endif
                        </td>
                        <td class="whitespace-nowrap p-4">
                            @unless ($r['status'] === 'aktif')<x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="ingatkan" wire:click="ingatkan({{ $r['group']->id }})">Kirim pengingat</x-ui.button>@endunless
                            <x-ui.button size="sm" variant="link" :href="route('m1.groups.sessions', ['group' => $r['group']->id])">Buka ruang</x-ui.button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-8 text-center text-fite-text-secondary">Belum ada kelompok tahap bimbingan (pembimbing dipublikasikan).</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="text-xs text-fite-text-secondary">Tenggat LA mingguan dan ambang tidak aktif diatur di Pengaturan › Konfigurasi Prodi.</p>
</div>
