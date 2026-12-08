{{-- Koordinator TA · Validasi Dokumen (Figma K10): formulir bimbingan dan Turnitin & GenAI menunggu keputusan. --}}
<div>
    <x-ui.page-header title="Validasi Dokumen" description="Formulir bimbingan dan hasil Turnitin & GenAI menunggu keputusan Anda." />
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-4 text-sm">
            <span>Formulir menunggu: <b>{{ $total['forms'] }}</b></span>
            <span>Turnitin & GenAI menunggu: <b>{{ $total['sim'] }}</b></span>
        </div>
        <flux:select wire:model.live="filter" class="w-56" aria-label="Saring kelompok">
            <flux:select.option value="menunggu">Hanya yang menunggu</flux:select.option>
            <flux:select.option value="semua">Semua kelompok tahap c</flux:select.option>
        </flux:select>
    </div>
    <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
        <table class="w-full min-w-[760px] text-sm">
            <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary">
                <tr>@foreach (['Kelompok', 'Formulir bimbingan', 'Turnitin & GenAI', 'Aksi'] as $h)<th class="p-4 font-medium">{{ $h }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr class="border-t border-fite-border align-top" wire:key="vq-{{ $r['group']->id }}">
                        <td class="p-4"><span class="font-semibold text-fite-text">{{ $r['group']->name }}</span><div class="text-xs text-fite-text-secondary">{{ $r['group']->currentTitle ?? '—' }}</div></td>
                        <td class="p-4">
                            @if ($r['forms'] > 0)<x-ui.badge-status status="x" tone="warning">{{ $r['forms'] }} menunggu validasi</x-ui.badge-status>@else<span class="text-xs text-fite-text-secondary">—</span>@endif
                        </td>
                        <td class="p-4">
                            @if ($r['sim_pending'] > 0)<x-ui.badge-status status="x" tone="warning">{{ $r['sim_pending'] }} menunggu validasi</x-ui.badge-status>@endif
                            @if ($r['sim_passed'] > 0)<x-ui.badge-status status="x" tone="success">{{ $r['sim_passed'] }} Lolos</x-ui.badge-status>@endif
                            @if ($r['sim_failed'] > 0)<x-ui.badge-status status="x" tone="danger">{{ $r['sim_failed'] }} Tidak lolos</x-ui.badge-status>@endif
                            @if ($r['sim_pending'] + $r['sim_passed'] + $r['sim_failed'] === 0)<span class="text-xs text-fite-text-secondary">Belum diunggah</span>@endif
                        </td>
                        <td class="p-4">
                            {{-- Satu tombol per jenis yang menunggu, supaya formulir tidak terlewat saat similarity juga menunggu. --}}
                            <div class="flex flex-col items-start gap-2">
                                @if ($r['forms'] > 0)
                                    <x-ui.button size="sm" :href="route('m1.groups.guidance-forms', ['group' => $r['group']->id])">Putuskan formulir</x-ui.button>
                                @endif
                                @if ($r['sim_pending'] > 0 || $r['forms'] === 0)
                                    <x-ui.button size="sm" :variant="$r['forms'] > 0 ? 'secondary' : 'primary'" :href="route('m1.groups.similarity', ['group' => $r['group']->id])">{{ $r['sim_pending'] > 0 ? 'Putuskan similarity' : 'Buka similarity' }}</x-ui.button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-8 text-center text-fite-text-secondary">Tidak ada formulir atau hasil Turnitin & GenAI yang menunggu keputusan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-2 text-xs text-fite-text-secondary">Formulir dan bukti diunggah mahasiswa dari Kelompok TA › Dokumen. Pembimbing hanya melihat hasil Turnitin & GenAI.</p>
</div>
