{{-- Ruang kelompok · tab Dokumen (HTML v6: Stack Dokumen per kegiatan asesmen + Turnitin & GenAI + Formulir bimbingan). --}}
@php
    use App\Shared\Support\TanggalWib;
    $isMhs = $actor->isStudent();
    $status = [
        'not_uploaded' => ['neutral', 'Belum Diunggah'], 'pending_review' => ['warning', 'Menunggu Review'],
        'approved' => ['success', 'Disetujui'], 'revision_needed' => ['danger', 'Perlu Revisi'],
    ];
    $simStatus = ['pending' => ['warning', 'Menunggu Validasi Koordinator'], 'passed' => ['success', 'Lolos'], 'failed' => ['danger', 'Tidak Lolos']];
    $persen = fn ($v) => str_replace('.', ',', rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.')).'%';
@endphp
<div>
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="dokumen" :counts="$counts">
        @if ($notice !== '')
            <x-ui.alert variant="success" class="mb-4">{{ $notice }}</x-ui.alert>
        @endif
        @error('aksi')
            <x-ui.alert variant="danger" class="mb-4">{{ $message }}</x-ui.alert>
        @enderror

        @if (! $group->supervisorsPublished)
            <x-ui.empty-state icon="lock-closed" title="Dokumen belum aktif" description="Unggah dokumen per tahap tersedia setelah pembimbing dipublikasikan (tahap c)." />
        @else
            {{-- ===== Dokumen per kegiatan asesmen (FR-M05-01, -03) ===== --}}
            <section>
                <h2 class="mb-1 text-lg font-semibold text-fite-text">Dokumen per kegiatan asesmen</h2>
                <p class="text-[13px] text-fite-text-secondary">Item per kelompok cukup diunggah satu anggota; item per mahasiswa diunggah tiap anggota. Pembimbing mereview setiap unggahan.</p>
                @forelse ($checklist as $st)
                    <div class="mt-4 rounded-xl border border-fite-border bg-white p-5 shadow-fite-card" wire:key="stage-{{ $st['stage_id'] }}">
                        <div class="flex flex-wrap justify-between gap-2">
                            <h3 class="text-base font-semibold text-fite-text">{{ $st['stage'] }}</h3>
                            <x-ui.badge-status status="x" :tone="$st['window']['open'] ? 'success' : 'muted'">{{ $st['window']['label'] }}</x-ui.badge-status>
                        </div>
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full min-w-[760px] text-sm">
                                <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary">
                                    <tr>@foreach (['Dokumen', 'Lingkup', 'Berkas', 'Status', 'Aksi'] as $h)<th class="p-3 font-medium">{{ $h }}</th>@endforeach</tr>
                                </thead>
                                <tbody>
                                    @foreach ($st['items'] as $it)
                                        @php($d = $it['doc'])
                                        @php($s = $it['submission'])
                                        @php($last = $s?->reviews->last())
                                        @php($bisaUnggah = $isMhs && $st['window']['open'] && ($it['student_id'] === null || $it['student_id'] === $actor->userId) && in_array($it['status'], ['not_uploaded', 'revision_needed', 'pending_review'], true))
                                        <tr class="border-t border-fite-border align-top" wire:key="doc-{{ $d->id }}-{{ $it['student_id'] ?? 0 }}">
                                            <td class="p-3 font-medium text-fite-text">{{ $d->name }}@if ($d->isRequired)<span class="text-fite-danger"> *</span>@endif
                                                <div class="text-xs font-normal text-fite-text-secondary">{{ strtoupper(implode(', ', $d->allowedFormats)) }} · maks {{ $d->maxSizeMb }} MB{{ $d->turnitinLimit !== null ? ' · Turnitin ≤ '.$persen($d->turnitinLimit) : '' }}{{ $d->genaiLimit !== null ? ' · GenAI ≤ '.$persen($d->genaiLimit) : '' }}</div>
                                            </td>
                                            <td class="p-3">{{ $d->scope === 'per_group' ? 'Per kelompok' : 'Per mahasiswa' }}<div class="text-xs text-fite-text-secondary">{{ $it['who'] }}</div></td>
                                            <td class="p-3">
                                                @if ($s?->file_id)
                                                    <livewire:modul1-files::file-link :file-id="$s->file_id" variant="tautan" :preview="true" :key="'doc-file-'.$s->id.'-'.$s->file_id" />
                                                    <div class="text-xs text-fite-text-secondary">{{ TanggalWib::singkat($s->updated_at) }}</div>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td class="p-3">
                                                <x-ui.badge-status status="x" :tone="$status[$it['status']][0]">{{ $status[$it['status']][1] }}</x-ui.badge-status>
                                                @if ($last)
                                                    <div class="mt-1 text-xs text-fite-text-secondary">{{ $last->decision === 'approved' ? 'Disetujui' : 'Revisi' }} oleh {{ $nama[$last->reviewer_id] ?? '—' }}{{ $last->comment ? ': '.$last->comment : '' }}</div>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap p-3">
                                                @if ($bisaUnggah)
                                                    <x-ui.button size="sm" wire:click="bukaUnggah({{ $st['stage_id'] }}, {{ $d->id }})">{{ $s?->file_id ? 'Unggah ulang' : 'Unggah' }}</x-ui.button>
                                                @elseif ($isMhs && ! $st['window']['open'] && $it['status'] !== 'approved')
                                                    <x-ui.button size="sm" disabled>Unggah</x-ui.button>
                                                @endif
                                                @if ($actor->isSupervisor() && $it['status'] === 'pending_review')
                                                    <x-ui.button size="sm" variant="success" wire:click="bukaReview({{ $s->id }}, 'approved')">Setujui</x-ui.button>
                                                    <x-ui.button size="sm" variant="secondary" wire:click="bukaReview({{ $s->id }}, 'revision_needed')">Minta revisi</x-ui.button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="mt-4"><x-ui.empty-state title="Belum ada dokumen wajib" description="Koordinator TA belum mengatur dokumen wajib untuk tahap kelompok ini." /></div>
                @endforelse
            </section>

            {{-- ===== Turnitin & GenAI (FR-M05-04) ===== --}}
            @if ($actor->ctx !== 'examiner')
                <section class="mt-10 border-t border-fite-border pt-8">
                    <h2 class="mb-1 text-lg font-semibold text-fite-text">Turnitin & GenAI</h2>
                    <p class="text-[13px] text-fite-text-secondary">Dokumen berbatas: unggah persentase dan bukti; Koordinator TA memvalidasi Lolos/Tidak lolos. Pembimbing hanya melihat.</p>
                    @forelse ($limited as $it)
                        @php($d = $it['doc'])
                        @php($c = $it['submission']->similarity)
                        @php($lewat = $c && (($d->turnitinLimit !== null && (float) $c->turnitin_percent > $d->turnitinLimit) || ($d->genaiLimit !== null && (float) $c->genai_percent > $d->genaiLimit)))
                        <article class="mt-4 rounded-xl border border-fite-border bg-white p-6 shadow-fite-card" wire:key="sim-{{ $it['submission']->id }}">
                            <div class="flex flex-wrap justify-between gap-2">
                                <div>
                                    <h3 class="text-base font-semibold text-fite-text">{{ $d->name }} · {{ $it['stage'] }}</h3>
                                    <p class="text-xs text-fite-text-secondary">{{ $it['who'] }} · batas Turnitin ≤ {{ $d->turnitinLimit !== null ? $persen($d->turnitinLimit) : '—' }} · GenAI ≤ {{ $d->genaiLimit !== null ? $persen($d->genaiLimit) : '—' }}</p>
                                </div>
                                <x-ui.badge-status status="x" :tone="$c ? $simStatus[$c->status][0] : 'neutral'">{{ $c ? $simStatus[$c->status][1] : 'Belum Diunggah' }}</x-ui.badge-status>
                            </div>
                            @if ($c)
                                <div class="mt-4 grid gap-4 md:grid-cols-2">
                                    @foreach ([['Turnitin (similarity)', $c->turnitin_percent, $d->turnitinLimit, $c->turnitin_proof_file_id], ['Deteksi GenAI', $c->genai_percent, $d->genaiLimit, $c->genai_proof_file_id]] as [$lbl, $v, $lim, $fid])
                                        @php($over = $lim !== null && (float) $v > $lim)
                                        <div class="rounded-lg bg-[#F8FAFC] p-4">
                                            <p class="text-xs text-fite-text-secondary">{{ $lbl }}</p>
                                            <p @class(['text-2xl font-semibold', 'text-fite-danger' => $over, 'text-fite-text' => ! $over])>{{ $persen($v) }}</p>
                                            <x-ui.badge-status status="x" :tone="$over ? 'danger' : 'success'">{{ $over ? 'Melebihi batas' : 'Dalam batas' }}</x-ui.badge-status>
                                            <div class="mt-2"><livewire:modul1-files::file-link :file-id="$fid" variant="tautan" :preview="true" :key="'sim-file-'.$fid" /></div>
                                        </div>
                                    @endforeach
                                </div>
                                @if ($lewat && $c->status === 'pending')
                                    <p class="mt-3 rounded-lg bg-[#FFFBEB] px-3 py-2 text-[13px] text-[#973C00]">Peringatan: persentase melebihi batas konfigurasi. Keputusan tetap oleh Koordinator TA.</p>
                                @endif
                                @if ($c->note)
                                    <div class="mt-3 rounded-lg bg-[#FFF1F2] px-3 py-2 text-[13px] text-[#9F1239]"><b>Catatan Koordinator:</b> {{ $c->note }}</div>
                                @endif
                                @if ($c->status === 'passed')
                                    <p class="mt-3 text-xs text-[#166534]">Lolos · divalidasi Koordinator TA · {{ TanggalWib::singkat($c->validated_at) }}</p>
                                @endif
                                @if (count($c->validation_history ?? []) > 0)
                                    <details class="mt-4">
                                        <summary class="cursor-pointer text-xs text-fite-text-secondary">Riwayat validasi ({{ count($c->validation_history) }})</summary>
                                        <ul class="mt-2 space-y-1">
                                            @foreach ($c->validation_history as $h)
                                                <li class="text-xs text-fite-text-secondary">{{ TanggalWib::singkat($h['at']) }} · {{ ['submitted' => 'Diunggah', 'resubmitted' => 'Diunggah ulang', 'passed' => 'Lolos', 'failed' => 'Tidak lolos'][$h['event']] ?? $h['event'] }} · {{ $nama[$h['by']] ?? 'Koordinator TA' }}{{ ! empty($h['note']) ? ' · '.$h['note'] : '' }}</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            @else
                                <p class="mt-3 text-sm text-fite-text-secondary">Bukti belum diunggah.</p>
                            @endif
                            @if ($isMhs && (! $c || $c->status === 'failed'))
                                <x-ui.button class="mt-4" wire:click="bukaSimilarity({{ $it['submission']->id }})">{{ $c ? 'Unggah ulang bukti' : 'Unggah bukti Turnitin & GenAI' }}</x-ui.button>
                            @endif
                            @if ($actor->isCoordinator() && $c?->status === 'pending')
                                <div class="mt-4 flex gap-3">
                                    <x-ui.button variant="success" wire:click="bukaValidasi({{ $c->id }}, 'pass')">Lolos</x-ui.button>
                                    <x-ui.button variant="danger" wire:click="bukaValidasi({{ $c->id }}, 'fail')">Tidak lolos</x-ui.button>
                                </div>
                            @endif
                            @if ($actor->isSupervisor())
                                <p class="mt-3 text-xs text-fite-text-secondary">Hanya melihat. Validasi Turnitin & GenAI dilakukan Koordinator TA.</p>
                            @endif
                        </article>
                    @empty
                        <p class="mt-4 rounded-lg border border-dashed border-fite-input bg-white px-4 py-6 text-center text-sm text-fite-text-secondary">Unggah dokumen berbatas Turnitin/GenAI (mis. Proposal TA) terlebih dulu.</p>
                    @endforelse
                </section>

                {{-- ===== Formulir bimbingan (FR-M04-07) ===== --}}
                <section class="mt-10 border-t border-fite-border pt-8">
                    <h2 class="mb-4 text-lg font-semibold text-fite-text">Formulir bimbingan</h2>
                    <livewire:modul1-guidance::guidance-forms :group-id="$group->id" :key="'forms-'.$group->id" />
                </section>
            @endif
        @endif
    </x-modul1.ruang-kelompok>

    <x-ui.modal name="unggah-dokumen" :title="'Unggah '.$docName">
        <label class="mb-1 block text-sm font-medium text-fite-text" for="dok-file">Berkas</label>
        <input id="dok-file" type="file" wire:model="berkas" class="block w-full text-sm">
        <p class="mt-1 text-xs text-fite-text-secondary">{{ $docFormats }} · maks {{ $docMax }} MB · nama internal NIM_Tahap_Jenis_vN</p>
        @error('berkas')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'unggah-dokumen')">Batal</x-ui.button>
            <x-ui.button wire:click="unggah" wire:loading.attr="disabled" wire:target="unggah,berkas">Unggah</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="review-dokumen" :title="$keputusan === 'approved' ? 'Setujui dokumen' : 'Minta revisi dokumen'">
        <flux:textarea wire:model="catatan" :label="$keputusan === 'approved' ? 'Komentar (opsional)' : 'Komentar'" rows="3" />
        @error('catatan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'review-dokumen')">Batal</x-ui.button>
            <x-ui.button :variant="$keputusan === 'approved' ? 'success' : 'primary'" wire:click="review">{{ $keputusan === 'approved' ? 'Setujui' : 'Minta revisi' }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="unggah-similarity" title="Unggah hasil Turnitin & GenAI">
        <div class="grid grid-cols-2 gap-3">
            <flux:input wire:model="turnitin" label="Turnitin %" inputmode="decimal" placeholder="mis. 14,5" />
            <flux:input wire:model="genai" label="GenAI %" inputmode="decimal" placeholder="mis. 6" />
        </div>
        <label class="mt-3 mb-1 block text-sm font-medium text-fite-text" for="sim-t">Bukti Turnitin</label>
        <input id="sim-t" type="file" wire:model="buktiTurnitin" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-sm">
        @error('buktiTurnitin')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <label class="mt-3 mb-1 block text-sm font-medium text-fite-text" for="sim-g">Bukti GenAI</label>
        <input id="sim-g" type="file" wire:model="buktiGenai" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-sm">
        @error('buktiGenai')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <p class="mt-1 text-xs text-fite-text-secondary">PDF/JPG/PNG · maks 10 MB</p>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'unggah-similarity')">Batal</x-ui.button>
            <x-ui.button wire:click="kirimSimilarity" wire:loading.attr="disabled" wire:target="kirimSimilarity,buktiTurnitin,buktiGenai">Kirim ke Koordinator</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="validasi-similarity" :title="$keputusan === 'pass' ? 'Tetapkan Lolos?' : 'Tetapkan Tidak lolos'">
        @if ($keputusan === 'pass')
            <p>Hasil Turnitin & GenAI dinyatakan Lolos dan menjadi syarat kesiapan maju.</p>
        @else
            <p class="mb-3 text-fite-text-secondary">Kelompok dapat mengunggah ulang.</p>
            <flux:textarea wire:model="catatan" label="Catatan" rows="3" />
            @error('catatan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'validasi-similarity')">Batal</x-ui.button>
            <x-ui.button :variant="$keputusan === 'pass' ? 'success' : 'danger'" wire:click="validasi">{{ $keputusan === 'pass' ? 'Lolos' : 'Tidak lolos' }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
