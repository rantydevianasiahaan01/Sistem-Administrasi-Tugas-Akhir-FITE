<div class="space-y-6">
    {{-- Kepala kelompok dan tab ada di x-modul1.ruang-kelompok (pages/index). Kegiatan dipilih lewat tab seperti HTML v6.
         12 Des 2026: satu kartu (judul, tab kegiatan bergembok, alur singkat, tabel); kalimat diringkas. --}}
    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif
    @if (! $group->supervisorsPublished)
        <x-ui.alert variant="warning">Pengumpulan dokumen dibuka setelah pembimbing dipublikasikan.</x-ui.alert>
    @endif

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-dokumen" x-data="{ kelola: false }">
        <div class="px-5 pt-4">
            <h2 id="judul-dokumen" class="text-base font-semibold text-fite-heading">Dokumen per kegiatan asesmen</h2>
            <p class="mt-0.5 text-[13px] text-fite-text-secondary">Dokumen kelompok cukup diunggah satu anggota; dokumen per mahasiswa diunggah setiap anggota. Tanda <span class="text-fite-danger">*</span> wajib.</p>
        </div>

        @if ($stages === [])
            <p class="mt-4 border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Kegiatan asesmen belum dikonfigurasi Koordinator TA.</p>
        @else
            @php
                $tahapAktif = collect($stages)->firstWhere('id', $stageId);
                $wajib = collect($items)->where('is_required', true);
                $wajibOk = $wajib->where('status', 'approved')->count();
                $nadaStatus = ['not_uploaded' => 'neutral', 'draft' => 'neutral', 'pending_review' => 'warning', 'pending_coordinator' => 'warning', 'approved' => 'success', 'revision_needed' => 'danger'];
                $drafSaya = collect($items)->filter(fn ($d) => $d['status'] === 'draft' && ($d['scope'] === 'per_group' || ($d['student']['id'] ?? null) === $userId))->count();
            @endphp

            {{-- Tab kegiatan asesmen (empat tahap utama): kegiatan berikutnya tergembok sampai kegiatan sebelumnya dinyatakan lulus. --}}
            <div class="px-5 pt-3 pb-4">
                <nav class="inline-flex max-w-full gap-1 overflow-x-auto rounded-xl border border-fite-border bg-white p-1" role="tablist" aria-label="Kegiatan asesmen">
                    @foreach ($stages as $i => $s)
                        @if (! in_array($s->id, $terbuka, true))
                            <span role="tab" aria-selected="false" aria-disabled="true" wire:key="tahap-{{ $s->id }}"
                                  title="{{ $s->name }} terbuka setelah {{ $stages[$i - 1]->name ?? 'kegiatan sebelumnya' }} dinyatakan lulus"
                                  class="inline-flex shrink-0 cursor-not-allowed items-center gap-1.5 whitespace-nowrap rounded-lg px-4 py-2 text-sm text-fite-muted">
                                <flux:icon.lock-closed variant="micro" class="size-4" aria-hidden="true" />{{ $s->name }}
                            </span>
                        @else
                            <button type="button" role="tab" wire:key="tahap-{{ $s->id }}" wire:click="$set('stageId', {{ $s->id }})"
                                    aria-selected="{{ $stageId === $s->id ? 'true' : 'false' }}"
                                    @class(['inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-4 py-2 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                                        'bg-[#E6F0FB] font-semibold text-fite-primary-dark' => $stageId === $s->id,
                                        'text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text' => $stageId !== $s->id])>
                                {{ $s->name }}{{ $s->id === $aktifId ? ' · aktif' : '' }}
                                @if ($stageId === $s->id && $wajib->count() > 0)
                                    <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-[#DCFCE7] text-[#166534]' => $wajibOk === $wajib->count(), 'bg-white text-fite-text-secondary' => $wajibOk < $wajib->count()])
                                          aria-label="{{ $wajibOk }} dari {{ $wajib->count() }} dokumen wajib disetujui">{{ $wajibOk }}/{{ $wajib->count() }}</span>
                                @endif
                            </button>
                        @endif
                    @endforeach
                </nav>
            </div>

            {{-- Alur dokumen (HTML v6), satu baris. --}}
            <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-fite-divider bg-[#F8FAFC] px-5 py-3 text-[13px] text-fite-text-secondary" aria-label="Alur dokumen">
                @foreach (['Unggah sebagai draf', 'Kirim ke pembimbing', 'Disetujui pembimbing', 'Divalidasi Koordinator TA (dokumen tertentu)'] as $i => $langkah)
                    @if ($i > 0)<li aria-hidden="true">→</li>@endif
                    <li class="inline-flex items-center gap-1.5">
                        <span class="flex size-5 items-center justify-center rounded-full bg-fite-primary text-[11px] font-semibold text-white" aria-hidden="true">{{ $i + 1 }}</span>{{ $langkah }}
                    </li>
                @endforeach
            </ol>

            <div class="border-t border-fite-divider px-5 py-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-[15px] font-semibold text-fite-heading">{{ $tahapAktif?->name ?? 'Dokumen' }}</h3>
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($canKelola)
                            <x-ui.button size="sm" variant="secondary" icon="pencil-square" x-on:click="kelola = ! kelola" x-bind:aria-expanded="kelola">
                                <span x-text="kelola ? 'Tutup kelola' : 'Kelola dokumen'">Kelola dokumen</span>
                            </x-ui.button>
                        @endif
                        @if ($canUpload && $drafSaya > 0)
                            <x-ui.button size="sm" icon="paper-airplane" wire:click="kirimSemua" wire:loading.attr="disabled" wire:target="kirimSemua"
                                wire:confirm="Kirim {{ $drafSaya }} draf ke pembimbing?">Kirim {{ $drafSaya }} draf</x-ui.button>
                        @endif
                    </div>
                </div>

                <dl class="mt-3 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg border border-fite-border px-4 py-3">
                        <dt class="text-xs text-fite-text-secondary">Dokumen wajib</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-fite-text">{{ $wajibOk }} dari {{ $wajib->count() }} disetujui</dd>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-fite-subtle" aria-hidden="true">
                            <div class="h-full rounded-full bg-[#16A34A]" style="width: {{ $wajib->count() > 0 ? round($wajibOk / $wajib->count() * 100) : 0 }}%"></div>
                        </div>
                    </div>
                    <div class="rounded-lg border border-fite-border px-4 py-3">
                        <dt class="text-xs text-fite-text-secondary">Jadwal pengumpulan</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-fite-text">
                            @if ($window)
                                {{ \App\Shared\Support\TanggalWib::singkat($window['normal_open_at']) }} – {{ \App\Shared\Support\TanggalWib::singkat($window['normal_close_at']) }}
                                @if ($window['extra_open_at'])<span class="mt-0.5 block text-xs font-normal text-fite-text-secondary">Tambahan {{ \App\Shared\Support\TanggalWib::singkat($window['extra_open_at']) }} – {{ \App\Shared\Support\TanggalWib::singkat($window['extra_close_at']) }}</span>@endif
                            @else
                                <span class="font-normal text-fite-text-secondary">Belum dijadwalkan</span>
                            @endif
                        </dd>
                    </div>
                    <div class="rounded-lg border border-fite-border px-4 py-3">
                        <dt class="text-xs text-fite-text-secondary">Status pengumpulan</dt>
                        <dd class="mt-1">
                            @if ($window)
                                <x-ui.badge-status status="x" dot :tone="$window['open'] ? 'success' : 'neutral'">{{ $window['open'] ? 'Dibuka' : 'Ditutup' }}</x-ui.badge-status>
                            @else
                                <span class="text-sm text-fite-text-secondary">—</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            @if ($items === [])
                <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Belum ada dokumen wajib untuk kegiatan ini.</p>
            @else
                <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel dokumen">
                    <table class="w-full min-w-[860px] text-sm">
                        <thead>
                            <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                                <th class="px-5 py-3">Dokumen</th>
                                <th class="px-5 py-3">Lingkup</th>
                                <th class="px-5 py-3">Berkas</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-fite-divider">
                            @foreach ($items as $d)
                                @php
                                    $mine = $d['scope'] === 'per_group' || ($d['student']['id'] ?? null) === $userId;
                                    $rid = $d['required_document_id'];
                                @endphp
                                <tr wire:key="doc-{{ $d['id'] }}" class="align-top">
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-fite-text">
                                            {{ $d['name'] }}@if ($d['is_required'])<span class="text-fite-danger" aria-label="wajib"> *</span>@else <span class="text-xs font-normal text-fite-text-secondary">(opsional)</span>@endif
                                        </p>
                                        <p class="mt-0.5 text-[13px] text-fite-text-secondary">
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
                                        @if ($d['needs_coordinator'])<p class="mt-1 text-[13px] text-fite-text-secondary">Divalidasi Koordinator TA</p>@endif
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

            {{-- Koordinator TA: tambah/ubah/nonaktifkan dokumen wajib tahap ini langsung di sini (12 Des 2026). --}}
            @if ($canKelola && $stageId)
                <div x-show="kelola" x-cloak class="border-t border-fite-divider bg-[#F8FAFC] p-4">
                    <livewire:modul1-configuration::required-documents :study-program="$group->studyProgramId" :period="$group->periodId" :stage-id="$stageId" :tertanam="true" :key="'kelola-dok-'.$stageId" />
                </div>
            @endif
        @endif
    </section>

    <x-ui.modal name="kembalikan-dok-koor" title="Kembalikan dokumen">
        <flux:textarea wire:model="catatan" label="Catatan" description="Kelompok mengirim ulang, lalu dokumen kembali ke pembimbing." rows="3" />
        @error('catatan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'kembalikan-dok-koor')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikanKoor" wire:click="kembalikanKoor">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
