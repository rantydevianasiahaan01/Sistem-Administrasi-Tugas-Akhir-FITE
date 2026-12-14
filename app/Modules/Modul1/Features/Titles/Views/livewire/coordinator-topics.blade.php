{{-- Koordinator TA · Verifikasi Topik Dosen (Figma K04; FR-M03-01). --}}
@php use App\Modules\Modul1\Features\Titles\Models\Topic; @endphp
<div>
    <x-ui.page-header title="Verifikasi Topik Dosen" description="Topik yang diusulkan dosen tampil ke mahasiswa setelah diverifikasi." />
    @if ($notice !== '')<x-ui.alert variant="success" class="mb-4">{{ $notice }}</x-ui.alert>@endif
    @error('aksi')<x-ui.alert variant="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak', 'closed' => 'Ditutup', '' => 'Semua'] as $k => $l)
            <button type="button" wire:click="$set('status', '{{ $k }}')" @class(['rounded-full border px-3 py-1.5 text-sm', 'border-fite-primary bg-fite-nav-active font-medium text-fite-primary' => $status === $k, 'border-fite-border text-fite-text-secondary' => $status !== $k])>{{ $l }}@if ($k !== '') ({{ $counts[$k] ?? 0 }})@endif</button>
        @endforeach
    </div>
    <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
        <table class="w-full min-w-[860px] text-sm">
            <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary"><tr>@foreach (['Topik', 'Dosen', 'Bidang', 'Status', ''] as $h)<th class="p-4 font-medium">{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse ($topics as $t)
                    <tr class="border-t border-fite-border align-top" wire:key="kt-{{ $t->id }}">
                        <td class="max-w-[320px] p-4"><p class="font-medium">{{ $t->title }}</p><p class="mt-1 text-justify text-xs leading-5 text-fite-text-secondary">{{ $t->description }}</p>@if ($t->note)<p class="mt-1 text-xs text-fite-danger">Catatan: {{ $t->note }}</p>@endif</td>
                        <td class="p-4">{{ $t->lecturer?->name }}</td>
                        <td class="p-4">{{ $t->field }}</td>
                        <td class="p-4"><x-ui.badge-status status="x" :tone="Topic::STATUS[$t->status][0]">{{ Topic::STATUS[$t->status][1] }}</x-ui.badge-status></td>
                        <td class="whitespace-nowrap p-4">
                            @if ($t->status === 'pending')
                                <x-ui.button size="sm" wire:loading.attr="disabled" wire:target="verifikasi" wire:click="verifikasi({{ $t->id }})" wire:confirm="Verifikasi topik ini? Topik akan terbuka untuk mahasiswa.">Verifikasi</x-ui.button>
                                <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="bukaTolak" wire:click="bukaTolak({{ $t->id }})">Tolak</x-ui.button>
                            @elseif ($t->status === 'verified')
                                <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="tutup" wire:click="tutup({{ $t->id }})" wire:confirm="Tutup topik ini?">Tutup</x-ui.button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-fite-text-secondary">Tidak ada topik pada status ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-ui.modal name="tolak-topik" title="Tolak topik">
        <flux:textarea wire:model="alasan" label="Alasan" rows="3" />
        @error('alasan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'tolak-topik')">Batal</x-ui.button>
            <x-ui.button variant="danger" wire:loading.attr="disabled" wire:target="tolak" wire:click="tolak">Tolak</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
