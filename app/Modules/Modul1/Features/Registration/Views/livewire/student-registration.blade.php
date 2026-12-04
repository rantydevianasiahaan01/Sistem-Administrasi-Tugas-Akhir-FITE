{{-- Pendaftaran TA mahasiswa (Figma M02). --}}
@php
    $statusLabel = ['draft' => 'Draf', 'pending' => 'Menunggu verifikasi', 'eligible' => 'Layak', 'needs_fix' => 'Perlu perbaikan', 'ineligible' => 'Tidak layak'];
    $badge = ['draft' => 'draf', 'pending' => 'menunggu_verifikasi', 'eligible' => 'layak', 'needs_fix' => 'perlu_perbaikan', 'ineligible' => 'tidak_layak'];
    $resultBadge = ['met' => 'memenuhi', 'not_met' => 'tidak_memenuhi'];
@endphp
<div class="space-y-4">
    <x-ui.page-header
        :title="$r && $r->status !== 'draft' ? 'Status & Riwayat Kelayakan' : 'Pendaftaran TA'"
        :description="$period ? 'Periode '.$period->name.' '.($period->semester === 'odd' ? 'Ganjil' : 'Genap').($r ? ' · No. REG-'.$r->id : '') : 'Belum ada periode aktif'">
        @if ($groupCode) <x-ui.badge-status status="berkelompok" /> @elseif ($r) <x-ui.badge-status :status="$badge[$r->status]" /> @endif
    </x-ui.page-header>

    @if ($notice) <x-ui.alert variant="success">{{ $notice }}</x-ui.alert> @endif
    @if ($problem) <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert> @endif
    @error('items') <x-ui.alert variant="warning">{{ $message }}</x-ui.alert> @enderror

    @if (! $period)
        <x-ui.empty-state icon="calendar" title="Belum ada periode aktif" description="Pendaftaran dibuka setelah Koordinator TA mengaktifkan periode akademik prodi Anda." />
    @elseif (! $r)
        <x-ui.card class="p-6">
            <h2 class="text-[17px] font-semibold text-fite-text">Daftar Tugas Akhir periode {{ $period->name }}</h2>
            <p class="mt-1 text-sm text-fite-text-secondary">Isi syarat kelayakan dan unggah buktinya. Anda bisa menyimpan draf dulu sebelum mengajukan.</p>
            <x-ui.button class="mt-4" wire:click="saveDraft">Mulai pendaftaran</x-ui.button>
        </x-ui.card>
    @else
        <x-ui.stepper :steps="[
            ['label' => 'Daftar', 'state' => $r->status === 'draft' ? 'current' : 'done'],
            ['label' => 'Verifikasi', 'state' => in_array($r->status, ['draft']) ? 'todo' : ($r->status === 'pending' || $r->status === 'needs_fix' ? 'current' : 'done')],
            ['label' => 'Layak', 'state' => $r->status === 'eligible' ? 'done' : 'todo'],
            ['label' => 'Dipetakan', 'state' => $groupCode ? 'done' : 'todo'],
        ]" />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.info-box label="Status" :value="$statusLabel[$r->status]" />
            <x-ui.info-box label="Diajukan" :value="$r->submitted_at ? \App\Shared\Support\TanggalWib::tanggalWaktu($r->submitted_at) : '—'" />
            <x-ui.info-box label="Diputuskan oleh" :value="$decider ?? '—'" />
            <x-ui.info-box label="Tanggal keputusan" :value="$r->decided_at ? \App\Shared\Support\TanggalWib::tanggalWaktu($r->decided_at) : '—'" />
        </div>

        @if ($r->status === 'needs_fix' || $r->status === 'ineligible')
            <x-ui.alert :variant="$r->status === 'needs_fix' ? 'warning' : 'danger'" :heading="$r->status === 'needs_fix' ? 'Perlu perbaikan' : 'Tidak layak'">{{ $r->decision_reason }}</x-ui.alert>
        @endif
        @if ($groupCode)
            <x-ui.card class="flex flex-wrap items-center gap-3 px-4 py-4">
                <flux:icon.users variant="outline" class="size-5 text-fite-primary" />
                <p class="flex-1 text-sm">Dipetakan ke kelompok <strong>{{ $groupCode }}</strong>.</p>
                <x-ui.button variant="secondary" :href="route('m1.kelompok.index')">Masuk Kelompok TA</x-ui.button>
            </x-ui.card>
        @endif

        <h2 class="pt-4 text-[17px] font-semibold text-fite-text">{{ $editable ? 'Isi syarat kelayakan' : 'Hasil cek per syarat' }}</h2>

        @if ($r->items->isEmpty())
            <x-ui.empty-state icon="clipboard-document-list" title="Syarat kelayakan belum ditetapkan" description="Koordinator TA prodi Anda belum menetapkan syarat untuk periode ini." />
        @elseif ($editable)
            <form wire:submit="submit" class="space-y-3">
                @foreach ($r->items as $item)
                    @php($req = $item->requirement)
                    <x-ui.card wire:key="req-{{ $req->id }}" @class(['p-5', 'border-[#F0B100]' => $item->needs_fix])>
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-fite-text">{{ $req->name }}</p>
                                <p class="text-xs text-fite-text-secondary">Minimum: {{ $req->min_value ?? ($req->alternatives ? implode(' / ', $req->alternatives) : '—') }}</p>
                            </div>
                            @if ($item->needs_fix) <x-ui.badge-status status="perlu_perbaikan" /> @endif
                        </div>
                        <div class="mt-3 grid gap-3 md:grid-cols-3">
                            @if ($req->alternatives)
                                <flux:select wire:model="values.{{ $req->id }}.selected_alternative" label="Jenis">
                                    <flux:select.option value="">Pilih</flux:select.option>
                                    @foreach ($req->alternatives as $alt) <flux:select.option value="{{ $alt }}">{{ $alt }}</flux:select.option> @endforeach
                                </flux:select>
                            @endif
                            @if ($req->value_type !== 'file_only')
                                <flux:input wire:model="values.{{ $req->id }}.value" :label="$req->value_type === 'letter' ? 'Nilai (huruf)' : 'Nilai / jumlah'" :placeholder="$req->value_type === 'letter' ? 'mis. AB' : 'mis. 118'" />
                            @endif
                            @if ($req->requires_proof)
                                <div class="space-y-1">
                                    <p class="text-sm font-medium text-fite-text">Bukti (PDF/JPG/PNG ≤ 5 MB)</p>
                                    <input type="file" wire:model="proofs.{{ $req->id }}" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-xs file:me-2 file:rounded-lg file:border file:border-fite-input file:bg-white file:px-2 file:py-1.5 file:text-xs file:font-semibold">
                                    @if ($item->proof_file_id) <p class="text-xs text-fite-text-secondary">Tersimpan: {{ $fileNames[$item->proof_file_id] ?? 'berkas' }}</p> @endif
                                </div>
                            @endif
                        </div>
                        @foreach (['selected_alternative', 'value', 'proof'] as $f)
                            @error("items.{$req->id}.$f") <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p> @enderror
                        @endforeach
                    </x-ui.card>
                @endforeach
                <div class="flex gap-2">
                    <x-ui.button type="submit" wire:loading.attr="disabled">{{ $r->status === 'needs_fix' ? 'Ajukan ulang' : 'Ajukan pendaftaran' }}</x-ui.button>
                    <x-ui.button variant="secondary" wire:click="saveDraft" wire:loading.attr="disabled">Simpan draf</x-ui.button>
                </div>
            </form>
        @else
            <x-ui.table :headers="['Syarat', 'Minimum', 'Isian', 'Bukti', 'Hasil cek']">
                @foreach ($r->items as $item)
                    <tr>
                        <td class="font-medium">{{ $item->requirement->name }}</td>
                        <td class="text-fite-text-secondary">{{ $item->requirement->min_value ?? '—' }}</td>
                        <td>{{ trim(($item->selected_alternative ? $item->selected_alternative.' ' : '').($item->value ?? '')) ?: '—' }}</td>
                        <td>@if ($item->proof_file_id)<livewire:modul1-files::file-link :file-id="$item->proof_file_id" :label="$fileNames[$item->proof_file_id] ?? 'Unduh'" :key="'p'.$item->id" />@else — @endif</td>
                        <td>@if ($item->check_result)<x-ui.badge-status :status="$resultBadge[$item->check_result]" />@else <span class="text-xs text-fite-text-secondary">Menunggu</span> @endif</td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif

        @if ($r->decision_history)
            <h2 class="pt-4 text-[17px] font-semibold text-fite-text">Riwayat keputusan</h2>
            <x-ui.card class="p-6">
                <ol class="space-y-4">
                    @foreach (array_reverse($r->decision_history) as $h)
                        @php($decided = ($h['event'] ?? '') === 'decided')
                        <li class="flex gap-3">
                            <span @class(['mt-1 size-3.5 shrink-0 rounded-full', 'bg-fite-primary' => $loop->first, 'border-2 border-fite-input bg-white' => ! $loop->first])></span>
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2 text-sm font-medium">
                                    {{ $decided ? 'Keputusan Koordinator TA' : (($h['event'] ?? '') === 'resubmitted' ? 'Diajukan ulang setelah perbaikan' : 'Pendaftaran diajukan') }}
                                    <x-ui.badge-status :status="$decided ? $badge[$h['decision']] : 'menunggu_verifikasi'" />
                                </p>
                                <p class="mt-1 text-xs text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::tanggalWaktu($h['at']) }} · oleh {{ $h['decided_by_name'] ?? $h['by_name'] ?? '—' }}</p>
                                @if (! empty($h['reason'])) <div class="mt-2 rounded-lg bg-fite-subtle p-3 text-sm">{{ $h['reason'] }}</div> @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>
            <p class="text-xs text-fite-text-secondary">Riwayat bersifat tetap (hanya bertambah) dan tidak dapat diubah.</p>
        @endif
    @endif
</div>
