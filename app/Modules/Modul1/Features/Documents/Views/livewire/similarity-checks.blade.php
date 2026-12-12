{{--
    Turnitin & GenAI (FR-M05-04): kirim hasil + bukti (anggota), validasi (Koordinator TA).
    12 Des 2026: hasil berupa tabel ringkas (persentase besar, batas dan bukti di bawahnya); formulir kirim dibuka dari
    tombol di kepala kartu; pesan "belum ada dokumen" hanya bila memang belum ada hasil.
--}}
@php($proofMb = \App\Modules\Modul1\Features\Documents\Services\SimilarityService::PROOF_MAX_MB)
<div class="space-y-6">
    @unless ($tertanam)
        <a href="{{ route('m1.groups.documents', $groupId) }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-fite-primary hover:underline">
            <flux:icon.arrow-left variant="micro" class="size-4" /> Kembali ke dokumen
        </a>
    @endunless

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-similarity"
             x-data="{ kirim: {{ $errors->hasAny(['submissionId', 'turnitin', 'genai', 'turnitinProof', 'genaiProof']) ? 'true' : 'false' }} }">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
            <div>
                <h2 id="judul-similarity" class="text-[17px] font-semibold text-fite-heading">Turnitin &amp; GenAI <span class="sr-only">(Similarity)</span></h2>
                <p class="mt-0.5 text-sm text-fite-text-secondary">Hasil cek dan bukti divalidasi Koordinator TA.</p>
            </div>
            @if ($canSubmit && $options !== [])
                <x-ui.button size="sm" icon="plus" x-on:click="kirim = ! kirim" x-bind:aria-expanded="kirim">Kirim hasil cek</x-ui.button>
            @endif
        </div>

        @if ($canSubmit && $options !== [])
            <form wire:submit="submit" x-show="kirim" x-cloak class="space-y-4 border-t border-fite-divider bg-[#F8FAFC] px-5 py-4">
                <flux:select wire:model="submissionId" label="Dokumen">
                    <flux:select.option value="">Pilih dokumen</flux:select.option>
                    @foreach ($options as $o)
                        <flux:select.option value="{{ $o['id'] }}">{{ $o['label'] }}</flux:select.option>
                    @endforeach
                </flux:select>
                @error('submissionId') <p class="text-xs text-fite-danger">{{ $message }}</p> @enderror
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-2 rounded-lg border border-fite-border bg-white p-4">
                        <flux:input wire:model="turnitin" type="number" step="0.01" min="0" max="100" label="Turnitin (%)" />
                        <x-ui.unggah-berkas model="turnitinProof" id="bukti-turnitin" accept=".pdf,.png,.jpg,.jpeg" :maks-mb="$proofMb" label="Bukti Turnitin" ringkas />
                    </div>
                    <div class="space-y-2 rounded-lg border border-fite-border bg-white p-4">
                        <flux:input wire:model="genai" type="number" step="0.01" min="0" max="100" label="GenAI (%)" />
                        <x-ui.unggah-berkas model="genaiProof" id="bukti-genai" accept=".pdf,.png,.jpg,.jpeg" :maks-mb="$proofMb" label="Bukti GenAI" ringkas />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <x-ui.button type="button" variant="secondary" x-on:click="kirim = false">Batal</x-ui.button>
                    <x-ui.button type="submit" icon="paper-airplane" wire:loading.attr="disabled" wire:target="turnitinProof,genaiProof,submit">Kirim hasil</x-ui.button>
                </div>
            </form>
        @endif

        @if ($checks === [])
            <p class="border-t border-fite-divider px-5 py-6 text-center text-sm text-fite-text-secondary">
                {{ $canSubmit && $options === [] ? 'Unggah dokumen yang wajib dicek Turnitin/GenAI lebih dulu.' : 'Belum ada hasil.' }}
            </p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Hasil Turnitin dan GenAI">
                <table data-no-number class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Dokumen</th><th class="px-5 py-3">Turnitin</th><th class="px-5 py-3">GenAI</th><th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($checks as $c)
                            <tr wire:key="sim-{{ $c['id'] }}" @class(['align-top', 'bg-[#FFF7F8]' => $c['exceeds_limit']])>
                                <td class="px-5 py-3.5 font-semibold text-fite-text">{{ $c['document_name'] ?? 'Dokumen' }}</td>
                                @foreach (['turnitin', 'genai'] as $k)
                                    <td class="px-5 py-3.5">
                                        <span @class(['text-lg font-semibold leading-none tabular-nums', 'text-fite-danger' => $c[$k.'_passed'] === false, 'text-fite-text' => $c[$k.'_passed'] !== false])>{{ $c[$k.'_percent'] }}%</span>
                                        <span class="mt-1 flex flex-wrap items-center gap-x-2 text-[13px] text-fite-text-secondary">
                                            batas {{ $c[$k.'_limit'] ?? '–' }}%
                                            @if ($c[$k.'_proof'])
                                                <livewire:modul1-files::file-link :file-id="$c[$k.'_proof']['id']" variant="tautan-pratinjau" label-pratinjau="Bukti" :preview="true" wire:key="{{ $k }}p-{{ $c[$k.'_proof']['id'] }}" />
                                            @endif
                                        </span>
                                    </td>
                                @endforeach
                                <td class="px-5 py-3.5">
                                    <span class="flex flex-wrap gap-1.5">
                                        <x-ui.badge-status :status="['pending' => 'menunggu', 'passed' => 'disetujui', 'failed' => 'ditolak'][$c['status']] ?? 'menunggu'">{{ $c['status_label'] }}</x-ui.badge-status>
                                        @if ($c['exceeds_limit'])<x-ui.badge-status status="ditolak">Melewati batas</x-ui.badge-status>@endif
                                    </span>
                                </td>
                            </tr>
                            @if ($c['note'])
                                <tr wire:key="sim-catatan-{{ $c['id'] }}" data-no-number>
                                    <td colspan="4" class="px-5 pb-3.5 pt-0 text-[13px] text-fite-text-secondary"><span class="font-medium text-fite-text">Catatan Koordinator TA:</span> {{ $c['note'] }}</td>
                                </tr>
                            @endif
                            @if ($canValidate && $c['status'] === 'pending')
                                <tr wire:key="sim-validasi-{{ $c['id'] }}" data-no-number>
                                    <td colspan="4" class="px-5 pb-3.5 pt-0">
                                        <div class="flex flex-wrap items-start gap-2">
                                            <div class="min-w-60 flex-1">
                                                <flux:input wire:model="notes.{{ $c['id'] }}" size="sm" placeholder="Catatan (wajib bila ditolak)" aria-label="Catatan validasi" />
                                                @error('notes.'.$c['id']) <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p> @enderror
                                            </div>
                                            <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="validateCheck" wire:click="validateCheck({{ $c['id'] }}, 'fail')">Tolak</x-ui.button>
                                            <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="validateCheck" wire:click="validateCheck({{ $c['id'] }}, 'pass')">Terima</x-ui.button>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
