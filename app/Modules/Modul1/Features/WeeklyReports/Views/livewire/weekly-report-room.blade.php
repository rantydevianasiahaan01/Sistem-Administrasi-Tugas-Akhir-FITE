{{-- Ruang kelompok · tab LA Mingguan (HTML v6 TabLA; FR-M04-06/-12/-13/-14). --}}
@php
    use App\Shared\Support\TanggalWib;
    use App\Modules\Modul1\Features\WeeklyReports\Services\WeeklyReportService;
    $st = ['pending' => ['warning', 'Menunggu Persetujuan Pembimbing'], 'approved' => ['success', 'Disetujui'], 'returned' => ['danger', 'Dikembalikan'], 'cancelled' => ['neutral', 'Dibatalkan Koordinator']];
@endphp
<div>
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="la" :counts="$counts">
        @if ($notice !== '')<x-ui.alert variant="success" class="mb-4">{{ $notice }}</x-ui.alert>@endif
        @error('aksi')<x-ui.alert variant="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror

        @if (! $group->supervisorsPublished)
            <x-ui.empty-state icon="lock-closed" title="LA mingguan belum aktif" description="Aktif setelah pembimbing dipublikasikan (tahap c)." />
        @else
            <div class="flex flex-col justify-between gap-3 md:flex-row md:items-end">
                <p class="text-[13px] text-fite-text-secondary">Tenggat setiap {{ WeeklyReportService::DAY_LABEL[$setting['day']] }}, {{ str_replace(':', '.', $setting['time']) }} WIB. LA setelah tenggat tetap diterima dengan label Terlambat.</p>
                <flux:select wire:model.live="minggu" label="Filter minggu" class="md:w-48">
                    <flux:select.option value="">Semua minggu</flux:select.option>
                    @foreach ($allWeeks as $w)<flux:select.option value="{{ $w }}">Minggu ke-{{ $w }}</flux:select.option>@endforeach
                </flux:select>
            </div>
            <div class="mt-4 space-y-4">
                @foreach ($weeks as $w)
                    @php($l = $la[$w] ?? null)
                    @php($ctx = $svc->context($group, $w))
                    @php($bisaUnggah = $actor->isStudent() && (! $l || in_array($l->status, ['returned', 'cancelled'], true)))
                    <article wire:key="la-{{ $w }}" @class(['rounded-xl border bg-white p-5 shadow-fite-card', 'border-[#FDA4AF]' => $actor->isStudent() && $l && in_array($l->status, ['returned', 'cancelled'], true), 'border-fite-border' => ! ($actor->isStudent() && $l && in_array($l->status, ['returned', 'cancelled'], true))])>
                        <div class="flex flex-wrap justify-between gap-3">
                            <div>
                                <p class="font-semibold text-fite-text">LA minggu ke-{{ $w }}</p>
                                <p class="text-xs text-fite-text-secondary">Perioda {{ TanggalWib::pendek($ctx['from']) }} – {{ TanggalWib::pendek($ctx['to']) }} · tenggat {{ TanggalWib::singkat($ctx['deadline']) }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-ui.badge-status status="x" :tone="$l ? $st[$l->status][0] : 'neutral'">{{ $l ? $st[$l->status][1] : 'Belum Diunggah' }}</x-ui.badge-status>
                                @if ($l?->is_late)<x-ui.badge-status status="x" tone="danger">Terlambat</x-ui.badge-status>@endif
                            </div>
                        </div>
                        @if ($l)
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-fite-border px-3 py-2">
                                <p class="text-xs text-fite-text-secondary">diunggah {{ $nama[$l->submitted_by] ?? '—' }} · {{ TanggalWib::singkat($l->submitted_at) }}</p>
                                <livewire:modul1-files::file-link :file-id="$l->file_id" variant="tautan" :preview="true" :key="'la-file-'.$l->id.'-'.$l->file_id" />
                            </div>
                        @endif
                        @if ($l?->status === 'approved')<p class="mt-2 text-xs text-[#166534]">Disetujui {{ $nama[$l->approved_by] ?? '—' }} · {{ TanggalWib::singkat($l->approved_at) }} · terkunci</p>@endif
                        @if ($l?->return_note)<div class="mt-3 rounded-lg bg-[#FFF1F2] px-3 py-2 text-[13px] text-[#9F1239]"><b>Catatan Pembimbing Utama:</b> {{ $l->return_note }}</div>@endif
                        @if ($l?->cancel_reason)<div class="mt-3 rounded-lg bg-[#F1F5F9] px-3 py-2 text-[13px]"><b>Dibatalkan Koordinator:</b> {{ $l->cancel_reason }} – unggah ulang LA.</div>@endif
                        @if ($l && $l->feedbacks->isNotEmpty())
                            <div class="mt-3 space-y-2">
                                @foreach ($l->feedbacks as $f)
                                    <div class="rounded-lg bg-[#ECFEFF] px-3 py-2 text-[13px]">
                                        <x-ui.badge-status status="x" tone="cyan" class="me-2">{{ $types[$f->type] }}</x-ui.badge-status>{{ $f->content }}
                                        <p class="mt-1 text-xs text-fite-text-secondary">Koordinator TA · {{ TanggalWib::singkat($f->created_at) }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        @if ($bisaUnggah)
                            <p class="mt-3 text-[13px]"><span class="text-xs text-fite-text-secondary">Rujukan pengisian – MoM disetujui minggu ini:</span> {{ $ctx['moms'] !== [] ? implode(', ', $ctx['moms']) : 'belum ada' }}</p>
                        @endif
                        @if ($bisaUnggah || ($actor->isPrimary() && $l?->status === 'pending') || ($actor->isCoordinator() && $l && $l->status !== 'cancelled'))
                            <div class="mt-4 flex flex-wrap gap-3">
                                @if ($bisaUnggah)<x-ui.button wire:loading.attr="disabled" wire:target="bukaUnggah" wire:click="bukaUnggah({{ $w }})">{{ $l ? 'Unggah ulang LA' : 'Unggah LA' }}</x-ui.button>@endif
                                @if ($actor->isPrimary() && $l?->status === 'pending')
                                    <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'setujui-la')">Setujui</x-ui.button>
                                    <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'kembalikan-la')">Kembalikan</x-ui.button>
                                @endif
                                @if ($actor->isCoordinator() && $l && $l->status !== 'cancelled')
                                    <x-ui.button wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'feedback-la')">Beri feedback</x-ui.button>
                                    @if (in_array($l->status, ['pending', 'approved'], true))<x-ui.button variant="ghost-danger" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'batal-la')">Batalkan LA</x-ui.button>@endif
                                @endif
                            </div>
                        @endif
                        @if ($actor->ctx === 'p2' && $l?->status === 'pending')<p class="mt-3 text-xs text-fite-text-secondary">Menunggu persetujuan Pembimbing 1. Anda hanya melihat.</p>@endif
                    </article>
                @endforeach
            </div>
        @endif
    </x-modul1.ruang-kelompok>

    <x-ui.modal name="unggah-la" :title="'Unggah LA minggu ke-'.$laWeek">
        <label class="mb-1 block text-sm font-medium text-fite-text" for="la-file">File Form LA terisi</label>
        <input id="la-file" type="file" wire:model="berkas" accept=".pdf,.docx" class="block w-full text-sm">
        <p class="mt-1 text-xs text-fite-text-secondary">PDF/DOCX · maks 10 MB</p>
        @error('berkas')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'unggah-la')">Batal</x-ui.button>
            <x-ui.button wire:click="unggah" wire:loading.attr="disabled" wire:target="unggah,berkas">Kirim LA</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="setujui-la" title="Setujui LA?">
        <p>LA terkunci; nama dan waktu persetujuan tercatat.</p>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'setujui-la')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="setujui" wire:click="setujui">Setujui</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="kembalikan-la" title="Kembalikan LA">
        <p class="mb-3 text-fite-text-secondary">Kelompok dapat mengunggah ulang.</p>
        <flux:textarea wire:model="alasan" label="Catatan" rows="3" />
        @error('alasan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'kembalikan-la')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikan" wire:click="kembalikan">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="batal-la" title="Batalkan LA?">
        <p class="mb-3 text-fite-text-secondary">Kelompok diminta mengunggah ulang LA minggu ini.</p>
        <flux:textarea wire:model="alasan" label="Alasan" rows="3" />
        @error('alasan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'batal-la')">Batal</x-ui.button>
            <x-ui.button variant="danger" wire:loading.attr="disabled" wire:target="batalkan" wire:click="batalkan">Batalkan LA</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="feedback-la" title="Beri feedback LA">
        <flux:select wire:model="fbTipe" label="Tipe">
            <flux:select.option value="">Pilih tipe</flux:select.option>
            @foreach ($types as $k => $t)<flux:select.option value="{{ $k }}">{{ $t }}</flux:select.option>@endforeach
        </flux:select>
        @error('fbTipe')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <div class="mt-3"><flux:textarea wire:model="fbIsi" label="Isi feedback" rows="3" /></div>
        @error('fbIsi')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-fite-text-secondary">Tidak ada fitur balasan. Isi disanitasi dan disimpan terenkripsi.</p>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'feedback-la')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="beriFeedback" wire:click="beriFeedback">Simpan feedback</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
