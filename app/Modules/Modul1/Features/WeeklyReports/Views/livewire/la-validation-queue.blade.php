{{-- Koordinator TA · Validasi MoM & LA › LA mingguan (prototipe v6 K-20): menunggu validasi, lalu riwayat. --}}
@php
    use App\Shared\Support\TanggalWib;
    $lbl = ['pending_coordinator' => ['info', 'Menunggu Validasi Koordinator'], 'approved' => ['success', 'Tervalidasi'], 'returned' => ['danger', 'Dikembalikan'], 'cancelled' => ['neutral', 'Dibatalkan Koordinator']];
@endphp
<div class="space-y-6">
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif
    @error('aksi')<x-ui.alert variant="danger">{{ $message }}</x-ui.alert>@enderror

    <section>
        <h3 class="text-sm font-semibold text-fite-text">Menunggu validasi ({{ $menunggu->count() }})</h3>
        <x-ui.table class="mt-3" :headers="['Kelompok', 'Item', 'Disetujui pembimbing', 'Status', 'Aksi']" :empty="$menunggu->isEmpty()"
            empty-title="Tidak ada LA yang menunggu validasi" empty-description="LA muncul di sini setelah disetujui Pembimbing 1.">
            @foreach ($menunggu as $l)
                @php($g = $groups[$l->ta_group_id])
                <tr wire:key="ql-{{ $l->id }}" class="align-top">
                    <td class="whitespace-nowrap"><a class="font-semibold text-fite-text hover:underline" href="{{ route('m1.groups.weekly-reports', ['group' => $g->id, 'w' => $l->week_number]) }}" wire:navigate>{{ $g->name }}</a></td>
                    <td>LA minggu ke-{{ $l->week_number }}
                        @if ($l->is_late)<x-ui.badge-status status="x" tone="danger" class="ms-1">Terlambat</x-ui.badge-status>@endif
                        <div class="mt-1"><livewire:modul1-files::file-link :file-id="$l->file_id" variant="tautan" :preview="true" :key="'ql-file-'.$l->id.'-'.$l->file_id" /></div>
                    </td>
                    <td class="text-[13px]">{{ $nama[$l->approved_by] ?? '—' }}<div class="text-xs text-fite-text-secondary">{{ $l->approved_at ? TanggalWib::singkat($l->approved_at) : '' }}</div></td>
                    <td><x-ui.badge-status status="x" tone="info">Menunggu Validasi Koordinator</x-ui.badge-status></td>
                    <td class="whitespace-nowrap">
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'q-validasi-la')">Validasi</x-ui.button>
                            <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'q-kembalikan-la')">Kembalikan</x-ui.button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>

    <section>
        <h3 class="text-sm font-semibold text-fite-text">Riwayat validasi</h3>
        <x-ui.table class="mt-3" :headers="['Kelompok', 'Item', 'Disetujui pembimbing', 'Hasil validasi', 'Waktu', 'Feedback']" :empty="$riwayat->isEmpty()"
            empty-title="Belum ada riwayat" empty-description="LA yang Anda validasi, kembalikan, atau batalkan tercatat di sini.">
            @foreach ($riwayat as $l)
                @php($g = $groups[$l->ta_group_id])
                <tr wire:key="qlh-{{ $l->id }}" class="align-top">
                    <td class="whitespace-nowrap"><a class="font-semibold text-fite-text hover:underline" href="{{ route('m1.groups.weekly-reports', ['group' => $g->id, 'w' => $l->week_number]) }}" wire:navigate>{{ $g->name }}</a></td>
                    <td>LA minggu ke-{{ $l->week_number }}@if ($l->is_late)<x-ui.badge-status status="x" tone="danger" class="ms-1">Terlambat</x-ui.badge-status>@endif</td>
                    <td class="text-[13px]">{{ $nama[$l->approved_by] ?? '—' }}<div class="text-xs text-fite-text-secondary">{{ $l->approved_at ? TanggalWib::singkat($l->approved_at) : '' }}</div></td>
                    <td><x-ui.badge-status status="x" :tone="$lbl[$l->status][0]">{{ $lbl[$l->status][1] }}</x-ui.badge-status>
                        @if ($l->status === 'returned' && $l->return_note)<div class="mt-1 max-w-[240px] text-xs text-fite-text-secondary">{{ $l->return_note }}</div>@endif
                    </td>
                    <td class="whitespace-nowrap text-[13px] text-fite-text-secondary">{{ TanggalWib::singkat($l->validated_at ?? $l->updated_at) }}</td>
                    <td class="whitespace-nowrap">
                        @if ($l->feedbacks_count > 0)
                            <x-ui.badge-status status="x" tone="success">Sudah</x-ui.badge-status>
                        @elseif ($l->status !== 'cancelled')
                            <x-ui.button size="sm" variant="ghost" :href="route('m1.groups.weekly-reports', ['group' => $g->id, 'w' => $l->week_number])" wire:navigate>Beri feedback</x-ui.button>
                        @else
                            <span class="text-xs text-fite-text-secondary">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>

    <x-ui.modal name="q-validasi-la" title="Validasi LA?">
        <p>LA dinyatakan valid dan terkunci. Validasi LA tidak disertai feedback; feedback dapat diberikan dari halaman LA kelompok.</p>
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
