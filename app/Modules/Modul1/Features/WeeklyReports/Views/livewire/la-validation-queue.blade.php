{{-- Koordinator TA · Bimbingan › Validasi LA Mingguan (12 Des 2026): menunggu validasi, lalu riwayat. Ringkas: tanpa kotak
     alur dan tanpa kolom yang isinya selalu sama. --}}
@php
    use App\Shared\Support\TanggalWib;
    $lbl = ['approved' => ['success', 'Tervalidasi'], 'returned' => ['danger', 'Dikembalikan'], 'cancelled' => ['neutral', 'Dibatalkan']];
    $tautanLa = fn ($l) => route('m1.groups.weekly-reports', ['group' => $l->ta_group_id, 'w' => $l->week_number]);
    $th = 'px-5 py-3 text-[13px] font-semibold';
@endphp
<div class="space-y-6">
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif
    @error('aksi')<x-ui.alert variant="danger">{{ $message }}</x-ui.alert>@enderror

    <section aria-labelledby="judul-menunggu-la" class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
        <h2 id="judul-menunggu-la" class="flex items-center gap-2 px-5 py-4 text-base font-semibold text-fite-heading">
            Menunggu validasi
            <span @class(['inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold tabular-nums', 'bg-[#DC2626] text-white' => $menunggu->isNotEmpty(), 'bg-fite-subtle text-fite-text-secondary' => $menunggu->isEmpty()])>{{ $menunggu->count() }}</span>
        </h2>
        @if ($menunggu->isEmpty())
            <p class="border-t border-fite-divider px-5 py-6 text-center text-sm text-fite-text-secondary">Tidak ada LA yang menunggu validasi.</p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel LA menunggu validasi">
                <table data-no-number class="w-full min-w-[720px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-fite-text">
                            <th class="{{ $th }}">Kelompok</th><th class="{{ $th }}">LA</th><th class="{{ $th }}">Pembimbing 1</th><th class="{{ $th }} text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($menunggu as $l)
                            <tr wire:key="ql-{{ $l->id }}" class="align-middle">
                                <td class="whitespace-nowrap px-5 py-3.5"><a class="font-semibold text-fite-text hover:underline" href="{{ $tautanLa($l) }}" wire:navigate>{{ $groups[$l->ta_group_id]->name }}</a></td>
                                <td class="px-5 py-3.5">
                                    <span class="font-medium text-fite-text">{{ $laKe($l) }}</span>
                                    @if ($l->is_late)<x-ui.badge-status status="x" tone="danger" class="ms-1">Terlambat</x-ui.badge-status>@endif
                                    <span class="block text-xs text-fite-text-secondary">Minggu ke-{{ $l->week_number }} periode</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="block text-fite-text">{{ $nama[$l->approved_by] ?? '—' }}</span>
                                    @if ($l->approved_at)<span class="block text-xs text-fite-text-secondary">{{ TanggalWib::singkat($l->approved_at) }}</span>@endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <livewire:modul1-files::file-link :file-id="$l->signed_file_id ?? $l->file_id" variant="tautan-pratinjau" :preview="true" :key="'ql-file-'.$l->id.'-'.($l->signed_file_id ?? $l->file_id)" />
                                        <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'q-validasi-la')">Validasi</x-ui.button>
                                        <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'q-kembalikan-la')">Kembalikan</x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section aria-labelledby="judul-riwayat-la" class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
        <h2 id="judul-riwayat-la" class="px-5 py-4 text-base font-semibold text-fite-heading">Riwayat validasi</h2>
        @if ($riwayat->isEmpty())
            <p class="border-t border-fite-divider px-5 py-6 text-center text-sm text-fite-text-secondary">Belum ada riwayat validasi.</p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel riwayat validasi LA">
                <table data-no-number class="w-full min-w-[720px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-fite-text">
                            <th class="{{ $th }}">Kelompok</th><th class="{{ $th }}">LA</th><th class="{{ $th }}">Hasil</th><th class="{{ $th }}">Waktu</th><th class="{{ $th }}">Feedback</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($riwayat as $l)
                            <tr wire:key="qlh-{{ $l->id }}" class="align-middle">
                                <td class="whitespace-nowrap px-5 py-3.5"><a class="font-semibold text-fite-text hover:underline" href="{{ $tautanLa($l) }}" wire:navigate>{{ $groups[$l->ta_group_id]->name }}</a></td>
                                <td class="px-5 py-3.5">
                                    <span class="font-medium text-fite-text">{{ $laKe($l) }}</span>
                                    @if ($l->is_late)<x-ui.badge-status status="x" tone="danger" class="ms-1">Terlambat</x-ui.badge-status>@endif
                                    <span class="block text-xs text-fite-text-secondary">Minggu ke-{{ $l->week_number }} periode</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-ui.badge-status status="x" :tone="$lbl[$l->status][0] ?? 'neutral'">{{ $lbl[$l->status][1] ?? $l->status }}</x-ui.badge-status>
                                    @if ($l->status === 'returned' && $l->return_note)<span class="mt-1 block max-w-[240px] text-xs text-fite-text-secondary">{{ $l->return_note }}</span>@endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-[13px] text-fite-text-secondary">{{ TanggalWib::singkat($l->validated_at ?? $l->updated_at) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5">
                                    @if ($l->feedbacks_count > 0)
                                        <span class="inline-flex items-center gap-1 text-[13px] text-[#166534]"><flux:icon.check-circle variant="mini" class="size-4" aria-hidden="true" />Terkirim</span>
                                    @elseif ($l->status !== 'cancelled')
                                        <x-ui.button size="sm" variant="ghost" :href="$tautanLa($l)" wire:navigate>Beri feedback</x-ui.button>
                                    @else
                                        <span class="text-xs text-fite-text-secondary">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-ui.modal name="q-validasi-la" title="Validasi LA">
        <p class="mb-3 text-fite-text-secondary">LA terkunci dan dihitung untuk syarat kesiapan maju.</p>
        <flux:select wire:model="fbTipe" label="Tipe feedback">
            <flux:select.option value="">Pilih tipe</flux:select.option>
            @foreach ($types as $k => $t)<flux:select.option value="{{ $k }}">{{ $t }}</flux:select.option>@endforeach
        </flux:select>
        @error('fbTipe')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <div class="mt-3"><flux:textarea wire:model="fbIsi" label="Isi feedback" rows="3" placeholder="Contoh: Rincikan capaian minggu ini dan kaitkan dengan rencana minggu berikutnya." /></div>
        @error('fbIsi')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-fite-text-secondary">Wajib diisi. Terlihat oleh kelompok dan pembimbing.</p>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-validasi-la')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="validasi" wire:click="validasi">Validasi</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="q-kembalikan-la" title="Kembalikan LA">
        <p class="mb-3 text-fite-text-secondary">Kelompok mengunggah ulang, lalu LA kembali ke Pembimbing 1.</p>
        <flux:textarea wire:model="alasan" label="Catatan" rows="3" />
        @error('alasan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-kembalikan-la')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikan" wire:click="kembalikan">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
