<div class="space-y-6">
    <x-ui.page-header title="Dokumen Wajib" description="Dokumen yang wajib dikumpulkan per tahap: format, ukuran maksimal, cakupan, dan batas Turnitin/GenAI. Perubahan berlaku untuk kelompok yang dibentuk setelahnya.">
        @if ($canEdit && $stageId && ! $showForm)
            <x-ui.button icon="plus" wire:loading.attr="disabled" wire:target="create" wire:click="create">Tambah dokumen</x-ui.button>
        @endif
    </x-ui.page-header>

    <p class="text-sm text-fite-text-secondary">{{ $programName }} · Periode {{ $periodName }}</p>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($stages->isEmpty())
        <x-ui.empty-state title="Belum ada tahap" description="Buat tahapan periode ini lebih dulu (Konfigurasi → Tahapan)." />
    @else
        <div class="w-64">
            <flux:select wire:model.live="stageId" label="Tahap">
                @foreach ($stages as $s)
                    <flux:select.option value="{{ $s->id }}">{{ $s->order }}. {{ $s->name }}{{ $s->is_active ? '' : ' (nonaktif)' }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        @if ($showForm)
            <section class="rounded-xl border border-fite-border bg-white p-6">
                <h2 class="text-lg font-semibold text-fite-text">{{ $editingId ? 'Ubah dokumen wajib' : 'Dokumen wajib baru' }}</h2>

                <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <flux:input wire:model="name" label="Nama dokumen" placeholder="Proposal TA" maxlength="150" />
                    </div>

                    <div class="sm:col-span-2">
                        <flux:checkbox.group wire:model="formats" label="Format file yang diterima">
                            <div class="flex flex-wrap gap-x-4 gap-y-2">
                                @foreach ($formatsAvailable as $f)
                                    <flux:checkbox value="{{ $f }}" label="{{ strtoupper($f) }}" />
                                @endforeach
                            </div>
                        </flux:checkbox.group>
                    </div>

                    <flux:input wire:model="maxSizeMb" type="number" min="1" max="100" label="Ukuran maksimal (MB)" />
                    <flux:select wire:model="scope" label="Cakupan">
                        <flux:select.option value="per_group">Per kelompok</flux:select.option>
                        <flux:select.option value="per_student">Per mahasiswa</flux:select.option>
                    </flux:select>

                    <flux:input wire:model="turnitinLimit" type="number" step="0.01" min="0" max="100" label="Batas Turnitin (%)" placeholder="Kosongkan bila tidak dicek" />
                    <flux:input wire:model="genaiLimit" type="number" step="0.01" min="0" max="100" label="Batas GenAI (%)" placeholder="Kosongkan bila tidak dicek" />

                    <div class="space-y-2 sm:col-span-2">
                        <flux:checkbox wire:model="isRequired" label="Wajib dikumpulkan" />
                        <flux:checkbox wire:model="needsCoordinator" label="Divalidasi Koordinator TA setelah disetujui pembimbing (mis. LA MoM per kegiatan)" />
                    </div>

                    <div class="flex gap-2 sm:col-span-2">
                        <x-ui.button type="submit">Simpan</x-ui.button>
                        <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="cancel" wire:click="cancel">Batal</x-ui.button>
                    </div>
                </form>
            </section>
        @endif

        <x-ui.table
            :headers="['Dokumen', 'Format', 'Maks.', 'Cakupan', 'Batas Turnitin / GenAI', 'Status', '']"
            :empty="$documents->isEmpty()"
            empty-title="Belum ada dokumen wajib"
            empty-description="Tambahkan dokumen yang harus dikumpulkan pada tahap ini."
        >
            @foreach ($documents as $d)
                <tr wire:key="doc-{{ $d->id }}">
                    <td class="font-medium">
                        {{ $d->name }}
                        @unless ($d->is_required) <span class="text-xs text-fite-text-secondary">(opsional)</span> @endunless
                        @if ($d->requires_coordinator_validation)<div class="text-xs font-normal text-fite-text-secondary">Pembimbing → Koordinator TA</div>@endif
                    </td>
                    <td>{{ strtoupper(str_replace(',', ', ', $d->allowed_formats)) }}</td>
                    <td>{{ $d->max_size_mb }} MB</td>
                    <td>{{ $d->scope === 'per_group' ? 'Per kelompok' : 'Per mahasiswa' }}</td>
                    <td>{{ $d->turnitin_limit !== null ? rtrim(rtrim(number_format($d->turnitin_limit, 2, ',', ''), '0'), ',').'%' : '—' }} / {{ $d->genai_limit !== null ? rtrim(rtrim(number_format($d->genai_limit, 2, ',', ''), '0'), ',').'%' : '—' }}</td>
                    <td><x-ui.badge-status :status="$d->is_active ? 'aktif' : 'nonaktif'" /></td>
                    <td class="text-end">
                        @if ($canEdit)
                            <div class="flex flex-wrap justify-end gap-1">
                                <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="edit" wire:click="edit({{ $d->id }})">Ubah</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="toggleActive" wire:click="toggleActive({{ $d->id }})">{{ $d->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-ui.button>
                                <x-ui.button size="sm" variant="danger" wire:loading.attr="disabled" wire:target="delete" wire:click="delete({{ $d->id }})" wire:confirm="Hapus dokumen {{ $d->name }}?">Hapus</x-ui.button>
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</div>
