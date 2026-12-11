<div class="space-y-6">
    {{-- Kepala kelompok dan tab ada di x-modul1.ruang-kelompok (pages/index). Kegiatan dipilih lewat tab seperti HTML v6. --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Dokumen per kegiatan asesmen</h2>
            <p class="mt-1 max-w-3xl text-[13px] text-fite-text-secondary">Dokumen wajib disusun per kegiatan. Dokumen per kelompok cukup diunggah satu anggota; dokumen per mahasiswa diunggah tiap anggota.</p>
        </div>
        @if (Route::has('m1.groups.similarity'))
            <x-ui.button size="sm" variant="secondary" icon="shield-check" href="{{ route('m1.groups.similarity', $group->id) }}" wire:navigate>Similarity (Turnitin & GenAI)</x-ui.button>
        @endif
    </div>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($stages === [])
        <x-ui.empty-state title="Belum ada tahap" description="Konfigurasi tahap kelompok ini belum tersedia." />
    @else
        <div class="inline-flex max-w-full flex-wrap gap-1 rounded-lg border border-fite-border bg-white p-1" role="tablist" aria-label="Kegiatan asesmen">
            @foreach ($stages as $s)
                <button type="button" role="tab" wire:key="tahap-{{ $s->id }}" wire:click="$set('stageId', {{ $s->id }})"
                        aria-selected="{{ $stageId === $s->id ? 'true' : 'false' }}"
                        @class(['rounded-md px-3.5 py-2 text-sm transition-colors',
                            'bg-fite-nav-active font-semibold text-fite-primary' => $stageId === $s->id,
                            'text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text' => $stageId !== $s->id])>
                    {{ $s->name }}
                </button>
            @endforeach
        </div>

        @if ($window)
            <p class="text-sm {{ $window['open'] ? 'text-[#1E7B34]' : 'text-fite-danger' }}">
                {{ $window['name'] }}: {{ \App\Shared\Support\TanggalWib::tanggalWaktu($window['normal_open_at']) }} – {{ \App\Shared\Support\TanggalWib::tanggalWaktu($window['normal_close_at']) }}
                @if ($window['extra_open_at']) · Tambahan {{ \App\Shared\Support\TanggalWib::tanggalWaktu($window['extra_open_at']) }} – {{ \App\Shared\Support\TanggalWib::tanggalWaktu($window['extra_close_at']) }} @endif
                · {{ $window['open'] ? 'jendela dibuka' : 'jendela ditutup' }}
            </p>
        @endif

        @if (! $group->supervisorsPublished)
            <x-ui.alert variant="warning">Pengumpulan dokumen dibuka setelah pembimbing dipublikasikan.</x-ui.alert>
        @endif

        @if ($items === [])
            <x-ui.empty-state title="Belum ada dokumen wajib" description="Koordinator TA belum menetapkan dokumen wajib untuk tahap ini." />
        @else
            <div class="space-y-3">
                @foreach ($items as $d)
                    @php($mine = $d['scope'] === 'per_group' || ($d['student']['id'] ?? null) === $userId)
                    <section wire:key="doc-{{ $d['id'] }}" class="rounded-xl border border-fite-border bg-white p-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold text-fite-text">{{ $d['name'] }}</h2>
                            @if ($d['student'])
                                <span class="text-xs text-fite-text-secondary">· {{ $d['student']['name'] }}</span>
                            @endif
                            <x-ui.badge-status :status="['not_uploaded' => 'draf', 'pending_review' => 'menunggu', 'approved' => 'disetujui', 'revision_needed' => 'perlu_perbaikan'][$d['status']] ?? 'draf'">{{ $d['status_label'] }}</x-ui.badge-status>
                            @unless ($d['is_required']) <span class="text-xs text-fite-text-secondary">(opsional)</span> @endunless
                        </div>
                        <p class="mt-1 text-xs text-fite-text-secondary">
                            {{ strtoupper(implode(', ', $d['allowed_formats'])) }} · maks. {{ $d['max_size_mb'] }} MB
                            @if ($d['turnitin_limit'] !== null || $d['genai_limit'] !== null)
                                · batas Turnitin {{ $d['turnitin_limit'] ?? '-' }}%, GenAI {{ $d['genai_limit'] ?? '-' }}%
                            @endif
                        </p>
                        @if ($d['last_review'] && $d['last_review']['comment'])
                            <p class="mt-2 text-sm"><span class="font-medium">Catatan pembimbing:</span> {{ $d['last_review']['comment'] }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @if ($d['file'])
                                <span class="text-xs text-fite-primary">{{ $d['file']['original_name'] }}</span>
                                <livewire:modul1-files::file-link :file-id="$d['file']['id']" label="Lihat" :preview="true" wire:key="pv-{{ $d['file']['id'] }}" />
                            @endif
                            @if ($d['status'] !== 'not_uploaded')
                                <x-ui.button size="sm" variant="ghost" href="{{ route('m1.groups.documents.show', [$group->id, $d['id']]) }}">Detail & review</x-ui.button>
                            @endif
                        </div>
                        @if ($canUpload && $mine && $d['status'] !== 'approved')
                            @php($rid = $d['required_document_id'])
                            <div class="mt-3 space-y-2 border-t border-fite-border pt-3">
                                {{-- Dokumen yang diisi dari formulir resmi (mis. "Lembar Bimbingan"): tautan unduh templatenya. --}}
                                @if (str_contains(mb_strtolower($d['name']), 'bimbingan'))
                                    <x-modul1.unduh-template jenis="lembar_bimbingan" :group-id="$group->id" />
                                @endif
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <x-ui.unggah-berkas model="uploads.{{ $rid }}" :id="'unggah-dok-'.$rid" ringkas
                                        :accept="collect($d['allowed_formats'])->map(fn ($f) => '.'.$f)->implode(',')" :maks-mb="$d['max_size_mb']" />
                                    <x-ui.button wire:click="unggah({{ $rid }})" wire:loading.attr="disabled" wire:target="unggah({{ $rid }}),uploads.{{ $rid }}"
                                        x-bind:disabled="! $wire.$get('uploads.{{ $rid }}')" class="sm:self-center">{{ $d['file'] ? 'Unggah ulang' : 'Unggah' }}</x-ui.button>
                                </div>
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif
    @endif
</div>
