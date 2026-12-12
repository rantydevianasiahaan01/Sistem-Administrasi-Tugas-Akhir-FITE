{{-- Ruang kelompok · tab LA Mingguan (HTML v6 TabLA; FR-M04-06/-12/-13/-14). --}}
@php
    use App\Shared\Support\TanggalWib;
    use App\Modules\Modul1\Features\WeeklyReports\Services\WeeklyReportService;
    $st = ['pending' => ['warning', 'Menunggu Persetujuan Pembimbing'], 'pending_coordinator' => ['info', 'Menunggu Validasi Koordinator'], 'approved' => ['success', 'Tervalidasi'], 'returned' => ['danger', 'Dikembalikan'], 'cancelled' => ['neutral', 'Dibatalkan Koordinator']];
@endphp
<div>
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="la" :counts="$counts">
        @if ($notice !== '')<x-ui.alert variant="success" class="mb-4">{{ $notice }}</x-ui.alert>@endif
        @error('aksi')<x-ui.alert variant="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror

        @if (! $group->supervisorsPublished)
            <x-ui.empty-state icon="lock-closed" title="LA mingguan belum aktif" description="Aktif setelah pembimbing dipublikasikan (tahap c)." />
        @else
            @php
                $ditagih = array_values(array_filter($allWeeks, fn ($w) => $svc->laKe($group, $w) >= 1));
                $hitung = ['valid' => 0, 'proses' => 0, 'belum' => 0];
                foreach ($ditagih as $w) {
                    $s0 = $la[$w]->status ?? null;
                    $hitung[$s0 === 'approved' ? 'valid' : (in_array($s0, ['pending', 'pending_coordinator'], true) ? 'proses' : 'belum')]++;
                }
                $mingguIni = $allWeeks[0] ?? null;
                $hari = WeeklyReportService::DAY_LABEL[$setting['day']].', '.str_replace(':', '.', $setting['time']).' WIB';
                $rentang = fn ($a, $b) => $a->format('n Y') === $b->format('n Y') ? $a->format('j').'–'.TanggalWib::pendek($b) : TanggalWib::pendek($a).' – '.TanggalWib::pendek($b);
            @endphp
            <section class="rounded-xl border border-fite-border bg-white shadow-fite-card" aria-label="Ringkasan LA mingguan">
                <div class="flex flex-wrap items-center gap-x-8 gap-y-3 px-5 py-4">
                    <dl class="flex flex-wrap gap-x-8 gap-y-2">
                        @foreach ([['Ditagih', count($ditagih), 'text-fite-text'], ['Tervalidasi', $hitung['valid'], 'text-[#166534]'], ['Diproses', $hitung['proses'], 'text-[#92400E]'], ['Belum diunggah', $hitung['belum'], $hitung['belum'] > 0 ? 'text-fite-danger' : 'text-fite-text']] as [$lbl, $n, $warna])
                            <div>
                                <dt class="text-xs text-fite-text-secondary">{{ $lbl }}</dt>
                                <dd class="text-xl font-semibold leading-tight {{ $warna }}">{{ $n }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if (count($allWeeks) > 1)
                        <div class="w-full sm:ms-auto sm:w-60">
                            <flux:select wire:model.live="minggu" aria-label="Tampilkan LA">
                                <flux:select.option value="">Semua LA</flux:select.option>
                                @foreach ($allWeeks as $w)<flux:select.option value="{{ $w }}">{{ $svc->label($group, $w) }}</flux:select.option>@endforeach
                            </flux:select>
                        </div>
                    @endif
                </div>
                <p class="border-t border-fite-divider px-5 py-3 text-[13px] text-fite-text-secondary">
                    @if ($mulai > 1)Mulai minggu ke-{{ $mulai }} periode ({{ TanggalWib::pendek($svc->weekRange($group, $mulai)[0]) }}) · @endif
                    Tenggat setiap {{ $hari }} · Disetujui Pembimbing 1, lalu divalidasi Koordinator TA
                </p>
            </section>

            <div class="mt-4 space-y-3">
                @foreach ($weeks as $w)
                    @php($l = $la[$w] ?? null)
                    @php($ctx = $svc->context($group, $w))
                    @php($bisaUnggah = $actor->isStudent() && (! $l || in_array($l->status, ['returned', 'cancelled'], true)))
                    @php($perluUlang = $actor->isStudent() && $l && in_array($l->status, ['returned', 'cancelled'], true))
                    <article wire:key="la-{{ $w }}" @class(['rounded-xl border bg-white px-5 py-4 shadow-fite-card', 'border-[#FDA4AF]' => $perluUlang, 'border-fite-primary' => ! $perluUlang && $w === $mingguIni && $bisaUnggah, 'border-fite-border' => ! $perluUlang && ! ($w === $mingguIni && $bisaUnggah)])>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2 font-semibold text-fite-text">
                                    {{ $svc->laKe($group, $w) >= 1 ? 'LA ke-'.$svc->laKe($group, $w) : 'LA minggu ke-'.$w.' periode' }}
                                    @if ($w === $mingguIni)<span class="rounded-full bg-[#E6F0FB] px-2 py-0.5 text-[11px] font-semibold text-fite-primary">Minggu ini</span>@endif
                                </p>
                                <p class="text-xs text-fite-text-secondary">{{ $rentang($ctx['from'], $ctx['to']) }} · Minggu ke-{{ $w }} periode · Tenggat {{ TanggalWib::singkat($ctx['deadline']) }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge-status status="x" :tone="$l ? $st[$l->status][0] : 'neutral'">{{ $l ? $st[$l->status][1] : 'Belum Diunggah' }}</x-ui.badge-status>
                                @if ($l?->is_late)<x-ui.badge-status status="x" tone="danger">Terlambat</x-ui.badge-status>@endif
                                @if ($bisaUnggah)
                                    <x-ui.button size="sm" :variant="$w === $mingguIni || $perluUlang ? 'primary' : 'secondary'" wire:loading.attr="disabled" wire:target="bukaUnggah" wire:click="bukaUnggah({{ $w }})">{{ $l ? 'Unggah ulang LA' : 'Unggah LA' }}</x-ui.button>
                                @endif
                            </div>
                        </div>
                        @if ($bisaUnggah && $ctx['moms'] !== [])
                            <p class="mt-2 text-xs text-fite-text-secondary">Rujukan MoM disetujui: <span class="font-medium text-fite-text">{{ implode(', ', $ctx['moms']) }}</span></p>
                        @endif
                        @if ($l)
                            <div class="mt-3 divide-y divide-fite-divider rounded-lg border border-fite-border">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-2">
                                    <span class="w-32 shrink-0 text-xs font-semibold text-fite-text">LA kelompok</span>
                                    <span class="min-w-0 flex-1 text-xs text-fite-text-secondary">{{ $nama[$l->submitted_by] ?? '—' }} · {{ TanggalWib::singkat($l->submitted_at) }}</span>
                                    <livewire:modul1-files::file-link :file-id="$l->file_id" variant="tautan" :preview="true" :key="'la-file-'.$l->id.'-'.$l->file_id" />
                                </div>
                                @if ($l->signed_file_id)
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 bg-[#F0FDF4] px-3 py-2">
                                        <span class="w-32 shrink-0 text-xs font-semibold text-[#166534]">LA bertanda tangan</span>
                                        <span class="min-w-0 flex-1 text-xs text-[#166534]">{{ $nama[$l->approved_by] ?? '—' }}{{ $l->approved_at ? ' · '.TanggalWib::singkat($l->approved_at) : '' }}</span>
                                        <livewire:modul1-files::file-link :file-id="$l->signed_file_id" variant="tautan" :preview="true" :key="'la-ttd-'.$l->id.'-'.$l->signed_file_id" />
                                    </div>
                                @endif
                            </div>
                        @endif
                        @if ($l && $l->status !== 'cancelled')
                            <x-modul1.alur-validasi :status="$l->status" pembimbing="Persetujuan Pembimbing 1"
                                :disetujui="$l->approved_at ? TanggalWib::singkat($l->approved_at) : null"
                                :divalidasi="$l->validated_at ? TanggalWib::singkat($l->validated_at) : null" />
                        @endif
                        @if ($l?->return_note)<div class="mt-3 rounded-lg bg-[#FFF1F2] px-3 py-2 text-[13px] text-[#9F1239]"><b>Catatan {{ $l->returned_by_coordinator ? 'Koordinator TA' : 'Pembimbing 1' }}:</b> {{ $l->return_note }}</div>@endif
                        @if ($l?->cancel_reason)<div class="mt-3 rounded-lg bg-[#F1F5F9] px-3 py-2 text-[13px]"><b>Dibatalkan Koordinator TA:</b> {{ $l->cancel_reason }}</div>@endif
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
                        @if (($actor->isPrimary() && $l?->status === 'pending') || ($actor->isCoordinator() && $l && $l->status !== 'cancelled'))
                            <div class="mt-4 flex flex-wrap gap-3">
                                @if ($actor->isPrimary() && $l?->status === 'pending')
                                    <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'setujui-la')">Setujui</x-ui.button>
                                    <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'kembalikan-la')">Kembalikan</x-ui.button>
                                @endif
                                @if ($actor->isCoordinator() && $l && $l->status !== 'cancelled')
                                    @if ($l->status === 'pending_coordinator')
                                        <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'validasi-la')">Validasi</x-ui.button>
                                        <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'kembalikan-la-koor')">Kembalikan</x-ui.button>
                                    @endif
                                    <x-ui.button :variant="$l->status === 'pending_coordinator' ? 'ghost' : 'primary'" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'feedback-la')">Beri feedback</x-ui.button>
                                    @if (in_array($l->status, ['pending', 'pending_coordinator', 'approved'], true))<x-ui.button variant="ghost-danger" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $l->id }}, 'batal-la')">Batalkan LA</x-ui.button>@endif
                                @endif
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </x-modul1.ruang-kelompok>

    <x-ui.modal name="unggah-la" :title="$laWeek > 0 ? 'Unggah '.$svc->label($group, $laWeek) : 'Unggah LA'">
        <x-modul1.unduh-template jenis="la" :group-id="$group->id" class="mb-3" />
        <x-ui.unggah-berkas model="berkas" id="la-file" accept=".pdf,.docx" :maks-mb="10" label="LA yang sudah diisi" wajib />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'unggah-la')">Batal</x-ui.button>
            <x-ui.button wire:click="unggah" wire:loading.attr="disabled" wire:target="unggah,berkas" x-bind:disabled="! $wire.$get('berkas')">Kirim LA</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="setujui-la" title="Setujui LA">
        @php($tgt = $targetId ? collect($la)->firstWhere('id', $targetId) : null)
        <ol class="mb-4 list-decimal space-y-1 ps-5 text-sm text-fite-text-secondary">
            <li>Unduh LA kelompok.</li>
            <li>Tanda tangani.</li>
            <li>Unggah LA bertanda tangan.</li>
        </ol>
        @if ($tgt)
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-fite-border px-3 py-2">
                <p class="text-xs text-fite-text-secondary">{{ $svc->label($group, $tgt->week_number) }}</p>
                <livewire:modul1-files::file-link :file-id="$tgt->file_id" variant="tautan" :preview="true" :key="'la-setujui-'.$tgt->id.'-'.$tgt->file_id" />
            </div>
        @endif
        <x-ui.unggah-berkas model="berkasTtd" id="la-ttd" accept=".pdf,.docx" :maks-mb="10" label="LA bertanda tangan" wajib />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'setujui-la')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="setujui,berkasTtd" wire:click="setujui" x-bind:disabled="! $wire.$get('berkasTtd')">Kirim ke Koordinator TA</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="validasi-la" title="Validasi LA">
        <p class="mb-3 text-fite-text-secondary">LA terkunci dan dihitung untuk syarat kesiapan maju.</p>
        <flux:select wire:model="fbTipe" label="Tipe feedback">
            <flux:select.option value="">Pilih tipe</flux:select.option>
            @foreach ($types as $k => $t)<flux:select.option value="{{ $k }}">{{ $t }}</flux:select.option>@endforeach
        </flux:select>
        @error('fbTipe')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <div class="mt-3"><flux:textarea wire:model="fbIsi" label="Isi feedback" rows="3" placeholder="Contoh: Kaitkan capaian dengan rencana minggu berikutnya." /></div>
        @error('fbIsi')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-fite-text-secondary">Wajib diisi. Terlihat oleh kelompok dan pembimbing.</p>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'validasi-la')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="validasi" wire:click="validasi">Validasi</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="kembalikan-la-koor" title="Kembalikan LA">
        <p class="mb-3 text-fite-text-secondary">Kelompok mengunggah ulang, lalu LA kembali ke Pembimbing 1.</p>
        <flux:textarea wire:model="alasan" label="Catatan" rows="3" />
        @error('alasan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'kembalikan-la-koor')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikanKoor" wire:click="kembalikanKoor">Kembalikan</x-ui.button>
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
        <p class="mb-3 text-fite-text-secondary">Kelompok perlu mengunggah ulang LA ini.</p>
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
        <p class="mt-1 text-xs text-fite-text-secondary">Terlihat oleh kelompok dan pembimbing.</p>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'feedback-la')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="beriFeedback" wire:click="beriFeedback">Simpan feedback</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
