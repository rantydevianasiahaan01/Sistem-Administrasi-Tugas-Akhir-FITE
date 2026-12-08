{{-- Dosen · Topik TA (FR-M03-01). --}}
<div>
    <x-ui.page-header title="Topik TA" description="Topik yang Anda tawarkan tampil ke mahasiswa prodi setelah diverifikasi Koordinator TA.">
        <x-ui.button icon="plus" wire:loading.attr="disabled" wire:target="baru" wire:click="baru">Tawarkan topik</x-ui.button>
    </x-ui.page-header>
    @if ($notice !== '')<x-ui.alert variant="success" class="mb-4">{{ $notice }}</x-ui.alert>@endif
    <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
        <table class="w-full min-w-[760px] text-sm">
            <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary"><tr>@foreach (['Topik', 'Bidang', 'Status', ''] as $h)<th class="p-4 font-medium">{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse ($topics as $t)
                    <tr class="border-t border-fite-border align-top" wire:key="tp-{{ $t->id }}">
                        <td class="max-w-[380px] p-4"><p class="font-medium">{{ $t->title }}</p><p class="mt-1 text-xs text-fite-text-secondary">{{ $t->description }}</p>@if ($t->note)<p class="mt-1 text-xs text-fite-danger">Catatan: {{ $t->note }}</p>@endif</td>
                        <td class="p-4">{{ $t->field }}</td>
                        <td class="p-4"><x-ui.badge-status status="x" :tone="\App\Modules\Modul1\Features\Titles\Models\Topic::STATUS[$t->status][0]">{{ \App\Modules\Modul1\Features\Titles\Models\Topic::STATUS[$t->status][1] }}</x-ui.badge-status></td>
                        <td class="whitespace-nowrap p-4 text-end">
                            @if ($t->status !== 'closed')
                                <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="ubah" wire:click="ubah({{ $t->id }})">Ubah</x-ui.button>
                                @if ($t->status !== 'rejected')<x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="tutup" wire:click="tutup({{ $t->id }})" wire:confirm="Tutup topik ini?">Tutup</x-ui.button>@endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-8 text-center text-fite-text-secondary">Belum ada topik yang ditawarkan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-ui.modal name="topik" :title="$editId ? 'Ubah topik' : 'Tawarkan topik'">
        <div class="grid gap-3">
            <flux:input wire:model="title" label="Judul topik" />
            @error('title')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
            <flux:input wire:model="field" label="Bidang" placeholder="mis. Kecerdasan Buatan" />
            @error('field')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
            <flux:textarea wire:model="description" label="Deskripsi" rows="4" />
            @error('description')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
            @if ($editId)<p class="text-xs text-fite-text-secondary">Perubahan akan diverifikasi ulang oleh Koordinator TA.</p>@endif
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'topik')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="simpan" wire:click="simpan">Simpan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
