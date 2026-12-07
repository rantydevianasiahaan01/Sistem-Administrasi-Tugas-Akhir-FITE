{{-- Koordinator TA · Validasi MoM & LA (Figma K09). Koordinator memberi feedback LA dan dapat membatalkan MoM/LA yang disetujui. --}}
<div x-data="{ tab: $wire.entangle('tab').live }">
    <x-ui.page-header title="Bimbingan" description="Validasi MoM dan LA mingguan per kelompok." />
    <x-ui.tabs :tabs="['la' => 'LA mingguan ('.$total['without_feedback'].')', 'mom' => 'MoM disetujui ('.$total['moms'].')']" model="tab" />
    <div class="mb-6 mt-4 rounded-lg bg-white px-4 py-3 text-xs leading-5 text-fite-text shadow-fite-card">
        Alur: Mahasiswa unggah → Pembimbing Utama menyetujui → <strong>Koordinator TA memantau, memberi feedback LA, dan dapat membatalkan MoM/LA</strong> (MoM batal tidak dihitung bimbingan valid).
    </div>
    <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
        <table class="w-full min-w-[760px] text-sm">
            <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary">
                <tr>
                    <th class="p-4 font-medium">Kelompok</th>
                    @if ($tab === 'la')
                        <th class="p-4 font-medium">Menunggu Pembimbing Utama</th><th class="p-4 font-medium">Belum diberi feedback</th><th class="p-4 font-medium">Terlambat</th>
                    @else
                        <th class="p-4 font-medium">MoM disetujui</th><th class="p-4 font-medium">Formulir menunggu</th>
                    @endif
                    <th class="p-4 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr class="border-t border-fite-border" wire:key="gq-{{ $tab }}-{{ $r['group']->id }}">
                        <td class="p-4"><span class="font-semibold text-fite-text">{{ $r['group']->name }}</span><div class="text-xs text-fite-text-secondary">{{ $r['group']->currentTitle ?? '—' }}</div></td>
                        @if ($tab === 'la')
                            <td class="p-4">{{ $r['pending'] }}</td>
                            <td class="p-4">@if ($r['without_feedback'] > 0)<x-ui.badge-status status="x" tone="warning">{{ $r['without_feedback'] }}</x-ui.badge-status>@else 0 @endif</td>
                            <td class="p-4">@if ($r['late'] > 0)<x-ui.badge-status status="x" tone="danger">{{ $r['late'] }}</x-ui.badge-status>@else 0 @endif</td>
                            <td class="p-4"><x-ui.button size="sm" :href="route('m1.groups.weekly-reports', ['group' => $r['group']->id])">Buka LA</x-ui.button></td>
                        @else
                            <td class="p-4">{{ $r['moms_approved'] }}</td>
                            <td class="p-4">{{ $r['forms_pending'] }}</td>
                            <td class="p-4"><x-ui.button size="sm" :href="route('m1.groups.moms', ['group' => $r['group']->id])">Buka MoM</x-ui.button></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-fite-text-secondary">Belum ada kelompok tahap bimbingan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
