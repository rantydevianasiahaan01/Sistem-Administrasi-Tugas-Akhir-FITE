{{--
    Dokumen wajib per kegiatan asesmen (FR-M01-04). 12 Des 2026: satu kartu dengan tab tahap, tabel bernomor, formulir
    dalam modal, kalimat diringkas. Mode `tertanam` (tab Dokumen ruang kelompok): tanpa judul halaman dan tab tahap.
    Dokumen dibaca langsung oleh kelompok, sehingga perubahan berlaku segera; Hapus hanya selama periode belum punya
    kelompok, setelah itu cukup Nonaktifkan.
--}}
@php
    $persen = fn ($v) => $v !== null ? rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',').'%' : '—';
@endphp
<div @class(['space-y-6' => ! $tertanam && ! $tanpaJudul, 'space-y-4' => $tanpaJudul])>
    @unless ($tertanam || $tanpaJudul)
        <x-ui.page-header title="Dokumen Wajib" description="Dokumen yang dikumpulkan kelompok pada setiap kegiatan asesmen." />
    @endunless

    @if ($notice)
        <x-ui.alert variant="success" class="{{ $tertanam ? 'mb-3' : '' }}">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger" class="{{ $tertanam ? 'mb-3' : '' }}">{{ $problem }}</x-ui.alert>
    @endif

    @if ($stages->isEmpty())
        <x-ui.empty-state title="Belum ada tahap" description="Buat tahapan periode ini lebih dulu di Konfigurasi Prodi." />
    @else
        <section @class(['overflow-hidden rounded-xl border border-fite-border bg-white', 'shadow-fite-card' => ! $tertanam]) aria-labelledby="judul-dokumen-wajib">
            <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
                <div class="min-w-0">
                    <h2 id="judul-dokumen-wajib" class="text-base font-semibold text-fite-heading">
                        {{ $tertanam ? 'Kelola dokumen wajib · '.($stage?->name ?? '') : ($tanpaJudul ? 'Dokumen wajib · '.$periodName : $programName.' · '.$periodName) }}
                    </h2>
                    <p class="mt-0.5 text-[13px] text-fite-text-secondary">Perubahan langsung berlaku untuk semua kelompok periode ini.</p>
                </div>
                @if ($canEdit && $stageId)
                    <x-ui.button size="sm" icon="plus" wire:loading.attr="disabled" wire:target="create" wire:click="create">Tambah dokumen</x-ui.button>
                @endif
            </div>

            @unless ($tertanam)
                <nav class="flex flex-wrap gap-1 border-t border-fite-divider px-5 py-3" aria-label="Kegiatan asesmen">
                    @foreach ($stages as $s)
                        <button type="button" wire:click="$set('stageId', {{ $s->id }})" aria-pressed="{{ $stageId === $s->id ? 'true' : 'false' }}"
                            @class([
                                'rounded-lg px-3 py-1.5 text-sm transition focus-visible:outline-2 focus-visible:outline-fite-primary',
                                'bg-[#E6F0FB] font-semibold text-fite-primary-dark' => $stageId === $s->id,
                                'text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text' => $stageId !== $s->id,
                            ])>{{ $s->name }}@unless ($s->is_active) <span class="text-xs font-normal">(nonaktif)</span>@endunless</button>
                    @endforeach
                </nav>
            @endunless

            @if ($documents->isEmpty())
                <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Belum ada dokumen wajib untuk kegiatan ini.</p>
            @else
                <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel dokumen wajib">
                    <table class="w-full min-w-[760px] text-sm">
                        <thead>
                            <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                                <th class="px-5 py-3">Dokumen</th>
                                <th class="px-5 py-3">Berkas</th>
                                <th class="px-5 py-3">Cakupan</th>
                                <th class="px-5 py-3">Turnitin / GenAI</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-fite-divider">
                            @foreach ($documents as $d)
                                <tr wire:key="doc-{{ $d->id }}" @class(['align-top', 'text-fite-text-secondary' => ! $d->is_active])>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-fite-text">{{ $d->name }}@if ($d->is_required)<span class="text-fite-danger"> *</span>@endif</p>
                                        @php
                                            $ket = array_filter([$d->is_required ? null : 'Opsional', $d->requires_coordinator_validation ? 'Divalidasi Koordinator TA' : null]);
                                        @endphp
                                        @if ($ket !== [])<p class="mt-0.5 text-[13px] text-fite-text-secondary">{{ implode(' · ', $ket) }}</p>@endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">{{ strtoupper(str_replace(',', ', ', $d->allowed_formats)) }} · {{ $d->max_size_mb }} MB</td>
                                    <td class="whitespace-nowrap px-5 py-4">{{ $d->scope === 'per_group' ? 'Per kelompok' : 'Per mahasiswa' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 tabular-nums">{{ $d->turnitin_limit === null && $d->genai_limit === null ? 'Tidak dicek' : $persen($d->turnitin_limit).' / '.$persen($d->genai_limit) }}</td>
                                    <td class="px-5 py-4"><x-ui.badge-status :status="$d->is_active ? 'aktif' : 'nonaktif'" /></td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end">
                                        @if ($canEdit)
                                            <div class="flex justify-end gap-1">
                                                <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="edit" wire:click="edit({{ $d->id }})">Ubah</x-ui.button>
                                                @if ($d->is_active)
                                                    <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="toggleActive" wire:click="toggleActive({{ $d->id }})"
                                                        wire:confirm="Nonaktifkan {{ $d->name }}? Dokumen tidak lagi diminta dari kelompok.">Nonaktifkan</x-ui.button>
                                                @else
                                                    <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="toggleActive" wire:click="toggleActive({{ $d->id }})">Aktifkan</x-ui.button>
                                                @endif
                                                @if ($canDelete)
                                                    <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="delete" wire:click="delete({{ $d->id }})" wire:confirm="Hapus {{ $d->name }}?">Hapus</x-ui.button>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-fite-divider px-5 py-3 text-xs text-fite-text-secondary">
                    <span class="text-fite-danger">*</span> wajib.{{ $canEdit && ! $canDelete ? ' Periode ini sudah punya kelompok, jadi dokumen dinonaktifkan, bukan dihapus.' : '' }}
                </p>
            @endif
        </section>
    @endif

    <x-ui.modal name="form-dokumen-wajib" :title="$editingId ? 'Ubah dokumen wajib' : 'Tambah dokumen wajib'">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <flux:input wire:model="name" label="Nama dokumen" placeholder="Contoh: Proposal TA" maxlength="150" />
            </div>
            <div class="sm:col-span-2">
                <flux:checkbox.group wire:model="formats" label="Format">
                    <div class="flex flex-wrap gap-x-4 gap-y-2">
                        @foreach ($formatsAvailable as $f)
                            <flux:checkbox value="{{ $f }}" label="{{ strtoupper($f) }}" />
                        @endforeach
                    </div>
                </flux:checkbox.group>
            </div>
            <flux:input wire:model="maxSizeMb" type="number" min="1" max="100" label="Ukuran maks. (MB)" />
            <flux:select wire:model="scope" label="Cakupan">
                <flux:select.option value="per_group">Per kelompok</flux:select.option>
                <flux:select.option value="per_student">Per mahasiswa</flux:select.option>
            </flux:select>
            <flux:input wire:model="turnitinLimit" type="number" step="0.01" min="0" max="100" label="Batas Turnitin (%)" placeholder="Kosongkan bila tidak dicek" />
            <flux:input wire:model="genaiLimit" type="number" step="0.01" min="0" max="100" label="Batas GenAI (%)" placeholder="Kosongkan bila tidak dicek" />
            <div class="space-y-2 sm:col-span-2">
                <flux:checkbox wire:model="isRequired" label="Wajib dikumpulkan" />
                <flux:checkbox wire:model="needsCoordinator" label="Divalidasi Koordinator TA setelah disetujui pembimbing" />
            </div>
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="cancel" wire:click="cancel" x-on:click="$dispatch('tutup-modal', 'form-dokumen-wajib')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="save" wire:click="save">Simpan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
