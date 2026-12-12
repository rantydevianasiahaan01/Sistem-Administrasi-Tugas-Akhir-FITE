{{--
    Turnitin & GenAI (FR-M05-04): kirim hasil + bukti (anggota), validasi (Koordinator TA).
    12 Des 2026: satu kartu (judul, formulir, daftar hasil); kalimat diringkas; persentase dibandingkan batas dengan jelas.
--}}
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

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-similarity">
        <div class="px-5 py-4">
            <h2 id="judul-similarity" class="text-base font-semibold text-fite-heading">Turnitin &amp; GenAI <span class="sr-only">(Similarity)</span></h2>
            <p class="mt-0.5 text-[13px] text-fite-text-secondary">Hasil cek beserta buktinya divalidasi Koordinator TA.</p>
        </div>

        @if ($canSubmit)
            <div class="border-t border-fite-divider px-5 py-4">
                @if ($options === [])
                    <p class="text-sm text-fite-text-secondary">Belum ada dokumen yang perlu dicek. Unggah dokumennya lebih dulu.</p>
                @else
                    <form wire:submit="submit" class="space-y-4">
                        <flux:select wire:model="submissionId" label="Dokumen">
                            <flux:select.option value="">Pilih dokumen</flux:select.option>
                            @foreach ($options as $o)
                                <flux:select.option value="{{ $o['id'] }}">{{ $o['label'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        @error('submissionId') <p class="text-xs text-fite-danger">{{ $message }}</p> @enderror
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-2 rounded-lg border border-fite-border p-4">
                                <flux:input wire:model="turnitin" type="number" step="0.01" min="0" max="100" label="Turnitin (%)" />
                                <x-ui.unggah-berkas model="turnitinProof" id="bukti-turnitin" accept=".pdf,.png,.jpg,.jpeg" :maks-mb="\App\Modules\Modul1\Features\Documents\Services\SimilarityService::PROOF_MAX_MB" label="Bukti Turnitin" ringkas />
                            </div>
                            <div class="space-y-2 rounded-lg border border-fite-border p-4">
                                <flux:input wire:model="genai" type="number" step="0.01" min="0" max="100" label="GenAI (%)" />
                                <x-ui.unggah-berkas model="genaiProof" id="bukti-genai" accept=".pdf,.png,.jpg,.jpeg" :maks-mb="\App\Modules\Modul1\Features\Documents\Services\SimilarityService::PROOF_MAX_MB" label="Bukti GenAI" ringkas />
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <x-ui.button type="submit" icon="paper-airplane" wire:loading.attr="disabled" wire:target="turnitinProof,genaiProof,submit">Kirim hasil</x-ui.button>
                        </div>
                    </form>
                @endif
            </div>
        @endif

        @forelse ($checks as $c)
            <article wire:key="sim-{{ $c['id'] }}" @class(['border-t border-fite-divider px-5 py-4', 'border-l-4 border-l-[#F43F5E]' => $c['exceeds_limit']])>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-sm font-semibold text-fite-text">{{ $c['document_name'] ?? 'Dokumen' }}</h3>
                    <x-ui.badge-status :status="['pending' => 'menunggu', 'passed' => 'disetujui', 'failed' => 'ditolak'][$c['status']] ?? 'menunggu'">{{ $c['status_label'] }}</x-ui.badge-status>
                    @if ($c['exceeds_limit'])
                        <x-ui.badge-status status="ditolak">Melewati batas</x-ui.badge-status>
                    @endif
                </div>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach ([['Turnitin', 'turnitin'], ['GenAI', 'genai']] as [$nama, $k])
                        <div class="flex items-center justify-between gap-3 rounded-lg bg-[#F8FAFC] px-4 py-3">
                            <div>
                                <p class="text-[13px] text-fite-text-secondary">{{ $nama }} · batas {{ $c[$k.'_limit'] ?? '–' }}%</p>
                                <p @class(['text-xl font-semibold tabular-nums', 'text-fite-danger' => $c[$k.'_passed'] === false, 'text-fite-text' => $c[$k.'_passed'] !== false])>{{ $c[$k.'_percent'] }}%</p>
                            </div>
                            @if ($c[$k.'_proof'])
                                <livewire:modul1-files::file-link :file-id="$c[$k.'_proof']['id']" label="Bukti" :preview="true" wire:key="{{ $k }}p-{{ $c[$k.'_proof']['id'] }}" />
                            @endif
                        </div>
                    @endforeach
                </div>
                @if ($c['note'])
                    <p class="mt-3 text-sm"><span class="font-medium">Catatan Koordinator TA:</span> {{ $c['note'] }}</p>
                @endif
                @if ($canValidate && $c['status'] === 'pending')
                    <div class="mt-4 flex flex-wrap items-start gap-2">
                        <div class="min-w-60 flex-1">
                            <flux:input wire:model="notes.{{ $c['id'] }}" placeholder="Catatan (wajib bila ditolak)" aria-label="Catatan validasi" />
                            @error('notes.'.$c['id']) <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p> @enderror
                        </div>
                        <x-ui.button variant="ghost-danger" wire:loading.attr="disabled" wire:target="validateCheck" wire:click="validateCheck({{ $c['id'] }}, 'fail')">Tolak</x-ui.button>
                        <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="validateCheck" wire:click="validateCheck({{ $c['id'] }}, 'pass')">Terima</x-ui.button>
                    </div>
                @endif
            </article>
        @empty
            @unless ($canSubmit)
                <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Belum ada hasil.</p>
            @endunless
        @endforelse
    </section>
</div>
