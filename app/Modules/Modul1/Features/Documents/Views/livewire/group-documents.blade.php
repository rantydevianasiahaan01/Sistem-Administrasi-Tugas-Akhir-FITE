<div class="space-y-6">
    {{-- Kepala kelompok dan tab ada di x-modul1.ruang-kelompok (pages/index). Kegiatan dipilih lewat tab seperti HTML v6. --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Dokumen per kegiatan asesmen</h2>
            <p class="mt-1 max-w-3xl text-[13px] text-fite-text-secondary">Dokumen disusun per kegiatan asesmen, sama dengan tab di Pengajuan Seminar/Sidang. Dokumen per kelompok cukup diunggah satu anggota; dokumen per mahasiswa diunggah tiap anggota. Tanda * = wajib.</p>
        </div>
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

        @php
            $tahapAktif = collect($stages)->firstWhere('id', $stageId);
            $wajib = collect($items)->where('is_required', true);
            $wajibOk = $wajib->where('status', 'approved')->count();
            $nadaStatus = ['not_uploaded' => 'neutral', 'draft' => 'neutral', 'pending_review' => 'warning', 'pending_coordinator' => 'warning', 'approved' => 'success', 'revision_needed' => 'danger'];
            $drafSaya = collect($items)->filter(fn ($d) => $d['status'] === 'draft' && ($d['scope'] === 'per_group' || ($d['student']['id'] ?? null) === $userId))->count();
        @endphp

        {{-- Alur dokumen (HTML v6): unggah sebagai draf → periksa → kirim → review pembimbing → validasi Koordinator (dokumen bertanda). --}}
        <ol class="grid gap-3 sm:grid-cols-3">
            @foreach ([
                ['Unggah & periksa draf', 'Berkas tersimpan sebagai draf. Pratinjau dulu; ganti atau hapus bila keliru.'],
                ['Kirim ke pembimbing', 'Kiriman yang belum direview dapat ditarik kembali menjadi draf.'],
                ['Review & validasi', 'Pembimbing menyetujui atau meminta revisi. LA MoM per kegiatan lalu divalidasi Koordinator TA.'],
            ] as $i => [$judul, $ket])
                <li class="flex gap-3 rounded-xl border border-fite-border bg-white p-4">
                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-fite-primary text-xs font-semibold text-white" aria-hidden="true">{{ $i + 1 }}</span>
                    <span class="min-w-0">
                        <span class="block text-[13px] font-semibold text-fite-text">{{ $judul }}</span>
                        <span class="mt-0.5 block text-xs text-fite-text-secondary">{{ $ket }}</span>
                    </span>
                </li>
            @endforeach
        </ol>

        @if (! $group->supervisorsPublished)
            <x-ui.alert variant="warning">Pengumpulan dokumen dibuka setelah pembimbing dipublikasikan.</x-ui.alert>
        @endif

        <section class="rounded-xl border border-fite-border bg-white shadow-fite-card">
            <div class="flex flex-wrap items-start justify-between gap-3 p-5 pb-4">
                <div class="min-w-0">
                    <h3 class="text-[17px] font-semibold leading-[21px] text-fite-heading">{{ $tahapAktif?->name ?? 'Dokumen' }}</h3>
                    <p class="mt-1 text-xs text-fite-text-secondary">{{ count($items) }} dokumen · {{ $wajib->count() }} wajib · {{ $wajibOk }} wajib sudah disetujui</p>
                    @if ($window)
                        <p class="mt-1 text-xs text-fite-text-secondary">
                            {{ $window['name'] }}: {{ \App\Shared\Support\TanggalWib::tanggalWaktu($window['normal_open_at']) }} – {{ \App\Shared\Support\TanggalWib::tanggalWaktu($window['normal_close_at']) }}
                            @if ($window['extra_open_at']) · tambahan {{ \App\Shared\Support\TanggalWib::tanggalWaktu($window['extra_open_at']) }} – {{ \App\Shared\Support\TanggalWib::tanggalWaktu($window['extra_close_at']) }} @endif
                        </p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($window)
                        <x-ui.badge-status status="x" :tone="$window['open'] ? 'success' : 'neutral'">{{ $window['open'] ? 'Jendela unggah terbuka' : 'Jendela unggah ditutup' }}</x-ui.badge-status>
                    @endif
                    @if ($canUpload && $drafSaya > 0)
                        <x-ui.button size="sm" icon="paper-airplane" wire:click="kirimSemua" wire:loading.attr="disabled" wire:target="kirimSemua"
                            wire:confirm="Kirim {{ $drafSaya }} draf ke pembimbing?">Kirim {{ $drafSaya }} draf</x-ui.button>
                    @endif
                </div>
            </div>

            @if ($items === [])
                <div class="border-t border-fite-border p-6">
                    <x-ui.empty-state title="Belum ada dokumen wajib" description="Koordinator TA belum menetapkan dokumen wajib untuk kegiatan ini." />
                </div>
            @else
                <div class="overflow-x-auto border-t border-fite-border" tabindex="0" role="region" aria-label="Tabel dokumen, dapat digeser ke samping">
                    <table class="w-full min-w-[860px] text-sm">
                        <thead class="bg-fite-subtle text-left text-xs text-fite-text-secondary">
                            <tr>
                                <th class="px-5 py-3 font-medium">Dokumen</th>
                                <th class="px-5 py-3 font-medium">Lingkup</th>
                                <th class="px-5 py-3 font-medium">Berkas</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $d)
                                @php
                                    $mine = $d['scope'] === 'per_group' || ($d['student']['id'] ?? null) === $userId;
                                    $rid = $d['required_document_id'];
                                @endphp
                                <tr wire:key="doc-{{ $d['id'] }}" class="border-t border-fite-border align-top">
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-fite-text">
                                            {{ $d['name'] }}@if ($d['is_required'])<span class="text-fite-danger" aria-label="wajib"> *</span>@else <span class="text-xs font-normal text-fite-text-secondary">(opsional)</span>@endif
                                        </p>
                                        <p class="mt-0.5 text-xs text-fite-text-secondary">
                                            {{ strtoupper(implode(', ', $d['allowed_formats'])) }} · maks {{ $d['max_size_mb'] }} MB
                                            @if ($d['turnitin_limit'] !== null) · Turnitin ≤ {{ $d['turnitin_limit'] }}% @endif
                                            @if ($d['genai_limit'] !== null) · GenAI ≤ {{ $d['genai_limit'] }}% @endif
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 text-[13px]">
                                        {{ $d['scope'] === 'per_group' ? 'Per kelompok' : 'Per mahasiswa' }}
                                        @if ($d['student'])<div class="text-xs text-fite-text-secondary">{{ $d['student']['name'] }}</div>@endif
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($d['file'] && ($d['status'] !== 'draft' || $canUpload))
                                            <p class="break-all text-[13px] text-fite-text">{{ $d['file']['original_name'] }}</p>
                                            @if ($d['updated_at'])<p class="text-xs text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::singkat($d['updated_at']) }}</p>@endif
                                            <div class="mt-1"><livewire:modul1-files::file-link :file-id="$d['file']['id']" label="Pratinjau" :preview="true" wire:key="pv-{{ $d['file']['id'] }}" /></div>
                                        @else
                                            <span class="text-[13px] text-fite-text-secondary">Belum ada berkas</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-ui.badge-status status="x" dot :tone="$nadaStatus[$d['status']] ?? 'neutral'">{{ $d['status_label'] }}</x-ui.badge-status>
                                        @if ($d['needs_coordinator'])<p class="mt-1 text-xs text-fite-text-secondary">Pembimbing → Koordinator TA</p>@endif
                                        @if ($d['last_review'] && $d['last_review']['comment'])
                                            <p class="mt-1.5 max-w-[240px] text-xs text-fite-text-secondary">{{ ($d['last_review']['level'] ?? '') === 'coordinator' ? 'Koordinator TA' : ($d['last_review']['reviewer']['name'] ?? 'Pembimbing') }}: {{ $d['last_review']['comment'] }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-end">
                                        <div class="flex flex-col items-end gap-2">
                                            @if ($canReview && $d['status'] === 'pending_review')
                                                <x-ui.button size="sm" href="{{ route('m1.groups.documents.show', [$group->id, $d['id']]) }}" wire:navigate>Tinjau</x-ui.button>
                                            @elseif ($canValidate && $d['status'] === 'pending_coordinator')
                                                <div class="flex gap-2">
                                                    <x-ui.button size="sm" variant="success" wire:click="validasiKoor({{ $d['id'] }})" wire:loading.attr="disabled" wire:target="validasiKoor"
                                                        wire:confirm="Validasi {{ $d['name'] }}? Dokumen dinyatakan valid dan terkunci.">Validasi</x-ui.button>
                                                    <x-ui.button size="sm" variant="secondary" wire:click="bukaKembalikan({{ $d['id'] }})" wire:loading.attr="disabled" wire:target="bukaKembalikan">Kembalikan</x-ui.button>
                                                </div>
                                            @elseif (! in_array($d['status'], ['not_uploaded', 'draft'], true))
                                                <x-ui.button size="sm" variant="ghost" href="{{ route('m1.groups.documents.show', [$group->id, $d['id']]) }}" wire:navigate>Detail</x-ui.button>
                                            @endif
                                            @if ($canUpload && $mine && $d['status'] === 'draft')
                                                <div class="flex gap-2">
                                                    <x-ui.button size="sm" icon="paper-airplane" wire:click="kirim({{ $d['id'] }})" wire:loading.attr="disabled" wire:target="kirim">Kirim</x-ui.button>
                                                    <x-ui.button size="sm" variant="ghost-danger" wire:click="hapusDraf({{ $d['id'] }})" wire:loading.attr="disabled" wire:target="hapusDraf"
                                                        wire:confirm="Hapus draf {{ $d['name'] }}?">Hapus draf</x-ui.button>
                                                </div>
                                            @endif
                                            @if ($canUpload && $mine && $d['can_withdraw'])
                                                <x-ui.button size="sm" variant="ghost" wire:click="tarik({{ $d['id'] }})" wire:loading.attr="disabled" wire:target="tarik"
                                                    wire:confirm="Tarik kiriman {{ $d['name'] }} menjadi draf? Pembimbing diberi tahu.">Tarik ke draf</x-ui.button>
                                            @endif
                                            @if ($canUpload && $mine && in_array($d['status'], ['not_uploaded', 'draft', 'revision_needed'], true))
                                                <div class="w-64 space-y-2 text-start">
                                                    {{-- Dokumen yang diisi dari formulir resmi (mis. "Lembar Bimbingan"): tautan unduh templatenya. --}}
                                                    @if (str_contains(mb_strtolower($d['name']), 'bimbingan'))
                                                        <x-modul1.unduh-template jenis="lembar_bimbingan" :group-id="$group->id" />
                                                    @endif
                                                    <x-ui.unggah-berkas model="uploads.{{ $rid }}" :id="'unggah-dok-'.$rid" ringkas
                                                        :accept="collect($d['allowed_formats'])->map(fn ($f) => '.'.$f)->implode(',')" :maks-mb="$d['max_size_mb']" />
                                                    <x-ui.button size="sm" class="w-full justify-center" wire:click="unggah({{ $rid }})" wire:loading.attr="disabled" wire:target="unggah({{ $rid }}),uploads.{{ $rid }}"
                                                        x-bind:disabled="! $wire.$get('uploads.{{ $rid }}')">{{ $d['status'] === 'draft' ? 'Ganti berkas draf' : ($d['file'] ? 'Unggah ulang sebagai draf' : 'Simpan sebagai draf') }}</x-ui.button>
                                                </div>
                                            @endif
                                            @if (! ($canReview && $d['status'] === 'pending_review') && $d['status'] === 'not_uploaded' && ! ($canUpload && $mine))
                                                <span class="text-fite-text-secondary">—</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    <x-ui.modal name="kembalikan-dok-koor" title="Kembalikan dokumen">
        <p class="mb-3 text-fite-text-secondary">Kelompok memperbaiki lalu mengirim ulang; dokumen kembali direview pembimbing sebelum divalidasi.</p>
        <flux:textarea wire:model="catatan" label="Catatan" rows="3" />
        @error('catatan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'kembalikan-dok-koor')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikanKoor" wire:click="kembalikanKoor">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
