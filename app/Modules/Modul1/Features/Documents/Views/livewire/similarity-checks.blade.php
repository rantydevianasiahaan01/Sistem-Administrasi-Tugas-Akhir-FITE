<div class="space-y-6">
    @unless ($tertanam)
        <a href="{{ route('m1.groups.documents', $groupId) }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-fite-primary hover:underline">
            <flux:icon.arrow-left variant="micro" class="size-4" /> Kembali ke dokumen
        </a>

        <div>
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Similarity (Turnitin & GenAI)</h2>
            <p class="mt-1 text-[13px] text-fite-text-secondary">Hasil cek similarity per dokumen beserta buktinya. Hasil di atas batas tetap tersimpan dengan peringatan; Koordinator TA memvalidasi.</p>
        </div>
    @endunless

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($canSubmit)
        <section class="rounded-xl border border-fite-border bg-white p-5">
            <h2 class="text-base font-semibold text-fite-text">Kirim hasil</h2>
            @if ($options === [])
                <p class="mt-2 text-sm text-fite-text-secondary">Belum ada dokumen terunggah yang memerlukan cek similarity.</p>
            @else
                <form wire:submit="submit" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <flux:select wire:model="submissionId" label="Dokumen">
                            <flux:select.option value="">Pilih dokumen</flux:select.option>
                            @foreach ($options as $o)
                                <flux:select.option value="{{ $o['id'] }}">{{ $o['label'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        @error('submissionId') <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <flux:input wire:model="turnitin" type="number" step="0.01" min="0" max="100" label="Turnitin (%)" />
                        <x-ui.unggah-berkas model="turnitinProof" id="bukti-turnitin" accept=".pdf,.png,.jpg,.jpeg" :maks-mb="\App\Modules\Modul1\Features\Documents\Services\SimilarityService::PROOF_MAX_MB" label="Bukti Turnitin" ringkas class="mt-2" />
                    </div>
                    <div>
                        <flux:input wire:model="genai" type="number" step="0.01" min="0" max="100" label="GenAI (%)" />
                        <x-ui.unggah-berkas model="genaiProof" id="bukti-genai" accept=".pdf,.png,.jpg,.jpeg" :maks-mb="\App\Modules\Modul1\Features\Documents\Services\SimilarityService::PROOF_MAX_MB" label="Bukti GenAI" ringkas class="mt-2" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="turnitinProof,genaiProof,submit">Kirim</x-ui.button>
                    </div>
                </form>
            @endif
        </section>
    @endif

    @if ($checks === [])
        <x-ui.empty-state title="Belum ada hasil similarity" />
    @else
        <div class="space-y-3">
            @foreach ($checks as $c)
                <section wire:key="sim-{{ $c['id'] }}" @class(['rounded-xl border bg-white p-5', 'border-fite-danger' => $c['exceeds_limit'], 'border-fite-border' => ! $c['exceeds_limit']])>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold text-fite-text">{{ $c['document_name'] ?? 'Dokumen' }}</h2>
                        <x-ui.badge-status :status="['pending' => 'menunggu', 'passed' => 'disetujui', 'failed' => 'ditolak'][$c['status']] ?? 'menunggu'">{{ $c['status_label'] }}</x-ui.badge-status>
                        @if ($c['exceeds_limit'])
                            <x-ui.badge-status status="ditolak">Melewati batas</x-ui.badge-status>
                        @endif
                    </div>
                    <div class="mt-2 grid gap-2 text-sm sm:grid-cols-2">
                        <p>Turnitin <span class="font-semibold {{ $c['turnitin_passed'] === false ? 'text-fite-danger' : '' }}">{{ $c['turnitin_percent'] }}%</span> (batas {{ $c['turnitin_limit'] ?? '-' }}%)
                            @if ($c['turnitin_proof']) <livewire:modul1-files::file-link :file-id="$c['turnitin_proof']['id']" label="Bukti" :preview="true" wire:key="tp-{{ $c['turnitin_proof']['id'] }}" /> @endif
                        </p>
                        <p>GenAI <span class="font-semibold {{ $c['genai_passed'] === false ? 'text-fite-danger' : '' }}">{{ $c['genai_percent'] }}%</span> (batas {{ $c['genai_limit'] ?? '-' }}%)
                            @if ($c['genai_proof']) <livewire:modul1-files::file-link :file-id="$c['genai_proof']['id']" label="Bukti" :preview="true" wire:key="gp-{{ $c['genai_proof']['id'] }}" /> @endif
                        </p>
                    </div>
                    @if ($c['note'])
                        <p class="mt-2 text-sm"><span class="font-medium">Catatan Koordinator:</span> {{ $c['note'] }}</p>
                    @endif
                    @if ($canValidate && $c['status'] === 'pending')
                        <div class="mt-3 space-y-2 border-t border-fite-border pt-3">
                            <flux:input wire:model="notes.{{ $c['id'] }}" placeholder="Catatan (wajib bila ditolak)" aria-label="Catatan validasi" />
                            @error('notes.'.$c['id']) <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
                            <div class="flex gap-2">
                                <x-ui.button size="sm" wire:loading.attr="disabled" wire:target="validateCheck" wire:click="validateCheck({{ $c['id'] }}, 'pass')">Terima</x-ui.button>
                                <x-ui.button size="sm" variant="danger" wire:loading.attr="disabled" wire:target="validateCheck" wire:click="validateCheck({{ $c['id'] }}, 'fail')">Tolak</x-ui.button>
                            </div>
                        </div>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
</div>
