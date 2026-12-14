{{-- Figma K02 / HTML v6 #/koor/pendaftaran: "Antrean Verifikasi Pendaftaran" → "Antrean kelayakan".
     Terbaru di atas dan diperbarui otomatis tiap 15 detik (masukan 12–13). --}}
<div wire:poll.15s.visible>
    <x-ui.page-header title="Antrean Verifikasi Pendaftaran" :description="'Pendaftaran TA prodi '.($prodi ?? 'Anda').' periode aktif.'" />

    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-fite-text">Antrean kelayakan</h2>
        <div class="flex flex-wrap items-center gap-2">
            <div class="w-48">
                <flux:select wire:model.live="status" aria-label="Saring status">
                    <flux:select.option value="all">Semua status</flux:select.option>
                    @foreach ($labels as $key => $label)
                        <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-[320px] max-w-full">
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama atau NIM" aria-label="Cari nama atau NIM" />
            </div>
        </div>
    </div>

    <div class="mt-3 overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
        <table class="w-full min-w-[700px] text-sm">
            <thead class="bg-fite-subtle text-left text-xs text-fite-text-secondary">
                <tr>
                    <th class="p-4 font-medium">Mahasiswa</th>
                    <th class="p-4 font-medium">NIM</th>
                    <th class="p-4 font-medium">Diajukan</th>
                    <th class="p-4 font-medium">Status</th>
                    <th class="p-4 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody style="--fite-no-awal: {{ max(0, ($page->firstItem() ?? 1) - 1) }}">
                @forelse ($page as $r)
                    <tr wire:key="reg-{{ $r->id }}" @class(['border-t border-fite-divider', 'bg-fite-tint/40' => $r->status === 'pending'])>
                        <td class="p-4 font-medium text-fite-text">{{ $r->student?->name }}</td>
                        <td class="p-4">{{ $r->student?->username }}</td>
                        <td class="p-4 text-xs text-fite-text-secondary"><x-ui.waktu :at="$r->submitted_at" /></td>
                        <td class="p-4"><x-ui.badge-status :status="$r->status" dot /></td>
                        <td class="p-4 text-right">
                            @if ($r->status === 'pending' && auth()->user()->can('verify', $r))
                                <x-ui.button size="sm" href="{{ route('m1.registrations.show', $r->id) }}" wire:navigate>Verifikasi</x-ui.button>
                            @else
                                <x-ui.button size="sm" variant="ghost" icon="eye" href="{{ route('m1.registrations.show', $r->id) }}" wire:navigate>Pratinjau</x-ui.button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-sm text-fite-text-secondary">Tidak ada pendaftaran yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $page->links() }}</div>
</div>
