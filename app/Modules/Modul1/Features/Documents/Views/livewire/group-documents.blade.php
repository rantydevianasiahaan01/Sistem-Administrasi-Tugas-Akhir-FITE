<div class="space-y-6">
    @if (Route::has('m1.groups.workspace'))
        <a href="{{ route('m1.groups.workspace', $group->id) }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-fite-primary hover:underline">
            <flux:icon.arrow-left variant="micro" class="size-4" /> Ruang kelompok {{ $group->name }}
        </a>
    @endif

    <x-ui.page-header title="Dokumen" description="Dokumen wajib per tahap. Dokumen per kelompok cukup diunggah satu anggota; dokumen per mahasiswa diunggah tiap anggota.">
        @if (Route::has('m1.groups.similarity'))
            <x-ui.button variant="secondary" href="{{ route('m1.groups.similarity', $group->id) }}">Similarity (Turnitin & GenAI)</x-ui.button>
        @endif
    </x-ui.page-header>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($stages === [])
        <x-ui.empty-state title="Belum ada tahap" description="Konfigurasi tahap kelompok ini belum tersedia." />
    @else
        <div class="w-64">
            <flux:select wire:model.live="stageId" label="Tahap">
                @foreach ($stages as $s)
                    <flux:select.option value="{{ $s->id }}">{{ $s->order }}. {{ $s->name }}</flux:select.option>
                @endforeach
            </flux:select>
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
