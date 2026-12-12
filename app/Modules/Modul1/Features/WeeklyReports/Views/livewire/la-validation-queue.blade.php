{{-- Koordinator TA · Bimbingan › Validasi LA Mingguan (12 Des 2026): menunggu validasi, lalu riwayat. --}}
@php
    use App\Shared\Support\TanggalWib;
    $lbl = ['pending_coordinator' => ['info', 'Menunggu Validasi Koordinator'], 'approved' => ['success', 'Tervalidasi'], 'returned' => ['danger', 'Dikembalikan'], 'cancelled' => ['neutral', 'Dibatalkan Koordinator']];
    $tautanLa = fn ($l) => route('m1.groups.weekly-reports', ['group' => $l->ta_group_id, 'w' => $l->week_number]);
    $disetujui = fn ($l) => ($nama[$l->approved_by] ?? '—').($l->approved_at ? ' · '.TanggalWib::singkat($l->approved_at) : '');
@endphp
<div class="space-y-6">
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif
    @error('aksi')<x-ui.alert variant="danger">{{ $message }}</x-ui.alert>@enderror

    <p class="rounded-xl bg-[#F8FAFC] px-5 py-4 text-sm leading-6 text-fite-text">
        Alur LA mingguan: mahasiswa mengisi template dan mengunggah LA → Pembimbing 1 mengunduh, menandatangani, dan mengunggah LA bertanda tangan → <strong>Koordinator TA memvalidasi dengan feedback wajib</strong>. LA tervalidasi terkunci dan dihitung untuk syarat kesiapan maju.
    </p>

    <section aria-labelledby="judul-menunggu-la">
        <h2 id="judul-menunggu-la" class="flex items-center gap-2 text-lg font-semibold text-fite-heading">
            Menunggu validasi
            <span class="inline-flex min-w-6 items-center justify-center rounded-full border border-[#FDE68A] bg-[#FFFBEB] px-2 text-xs font-semibold text-[#92400E]">{{ $menunggu->count() }}</span>
        </h2>
        <div class="mt-3 overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
            <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel LA menunggu validasi">
                <table data-no-number class="w-full min-w-[820px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">Dokumen</th><th class="px-5 py-3">Disetujui pembimbing</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @forelse ($menunggu as $l)
                            <tr wire:key="ql-{{ $l->id }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-4"><a class="font-semibold text-fite-text hover:underline" href="{{ $tautanLa($l) }}" wire:navigate>{{ $groups[$l->ta_group_id]->name }}</a></td>
                                <td class="px-5 py-4">LA minggu ke-{{ $l->week_number }}
                                    @if ($l->is_late)<x-ui.badge-status status="x" tone="danger" class="ms-1">Terlambat</x-ui.badge-status>@endif
                                    @if ($l->signed_file_id)<div class="mt-1 text-xs text-[#166534]">Bertanda tangan Pembimbing 1</div>@endif
                                </td>
                                <td class="px-5 py-4 text-[13px] text-fite-text-secondary">{{ $disetujui($l) }}</td>
                                <td class="px-5 py-4"><x-ui.badge-status status="x" tone="warning">Menunggu Validasi Koordinator</x-ui.badge-status></td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <livewire:modul1-files::file-link :file-id="$l->signed_file_id ?? $l->file_id" variant="tautan-pratinjau" :preview="true" :key="'ql-file-'.$l->id.'-'.($l->signed_file_id ?? $l->file_id)" />
                                        <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'q-validasi-la')">Validasi</x-ui.button>
                                        <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'q-kembalikan-la')">Kembalikan</x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-fite-text-secondary">Tidak ada LA yang menunggu validasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section aria-labelledby="judul-riwayat-la">
        <h2 id="judul-riwayat-la" class="text-lg font-semibold text-fite-heading">Riwayat validasi</h2>
        <div class="mt-3 overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
            <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel riwayat validasi LA">
                <table data-no-number class="w-full min-w-[820px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">Dokumen</th><th class="px-5 py-3">Disetujui pembimbing</th><th class="px-5 py-3">Hasil validasi</th><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @forelse ($riwayat as $l)
                            <tr wire:key="qlh-{{ $l->id }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-4"><a class="font-semibold text-fite-text hover:underline" href="{{ $tautanLa($l) }}" wire:navigate>{{ $groups[$l->ta_group_id]->name }}</a></td>
                                <td class="px-5 py-4">LA minggu ke-{{ $l->week_number }}@if ($l->is_late)<x-ui.badge-status status="x" tone="danger" class="ms-1">Terlambat</x-ui.badge-status>@endif</td>
                                <td class="px-5 py-4 text-[13px] text-fite-text-secondary">{{ $disetujui($l) }}</td>
                                <td class="px-5 py-4"><x-ui.badge-status status="x" :tone="$lbl[$l->status][0]">{{ $lbl[$l->status][1] }}</x-ui.badge-status>
                                    @if ($l->status === 'returned' && $l->return_note)<div class="mt-1 max-w-[240px] text-xs text-fite-text-secondary">{{ $l->return_note }}</div>@endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-[13px] text-fite-text-secondary">{{ TanggalWib::singkat($l->validated_at ?? $l->updated_at) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($l->feedbacks_count > 0)
                                        <x-ui.badge-status status="x" tone="success">Feedback terkirim</x-ui.badge-status>
                                    @elseif ($l->status !== 'cancelled')
                                        <x-ui.button size="sm" variant="ghost" :href="$tautanLa($l)" wire:navigate>Beri feedback</x-ui.button>
                                    @else
                                        <span class="text-xs text-fite-text-secondary">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-fite-text-secondary">Belum ada riwayat validasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <x-ui.modal name="q-validasi-la" title="Validasi LA">
        <p class="mb-3 text-fite-text-secondary">LA dinyatakan valid, terkunci, dan dihitung untuk syarat kesiapan maju.</p>
        <flux:select wire:model="fbTipe" label="Tipe feedback">
            <flux:select.option value="">Pilih tipe</flux:select.option>
            @foreach ($types as $k => $t)<flux:select.option value="{{ $k }}">{{ $t }}</flux:select.option>@endforeach
        </flux:select>
        @error('fbTipe')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <div class="mt-3"><flux:textarea wire:model="fbIsi" label="Isi feedback" rows="3" placeholder="Contoh: Rincikan capaian minggu ini dan kaitkan dengan rencana minggu berikutnya." /></div>
        @error('fbIsi')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-fite-text-secondary">Feedback wajib diisi dan dapat dilihat anggota kelompok serta pembimbing.</p>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-validasi-la')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="validasi" wire:click="validasi">Validasi</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="q-kembalikan-la" title="Kembalikan LA">
        <p class="mb-3 text-fite-text-secondary">Kelompok mengunggah ulang; LA kembali disetujui Pembimbing 1 sebelum divalidasi.</p>
        <flux:textarea wire:model="alasan" label="Catatan" rows="3" />
        @error('alasan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-kembalikan-la')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikan" wire:click="kembalikan">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
