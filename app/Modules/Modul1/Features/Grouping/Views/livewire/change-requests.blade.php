{{-- Koordinator TA · Pengajuan Perubahan (FR-M03-09). --}}
@php use App\Modules\Modul1\Features\Grouping\Models\GroupChangeRequest; use App\Shared\Support\TanggalWib; @endphp
<div>
    <x-ui.page-header title="Pengajuan Perubahan" description="Ganti pembimbing dan perubahan anggota yang diajukan kelompok setelah pembimbing dipublikasikan." />
    @if ($notice !== '')<x-ui.alert variant="success" class="mb-4">{{ $notice }}</x-ui.alert>@endif
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', '' => 'Semua'] as $k => $l)
            <button type="button" wire:click="$set('status', '{{ $k }}')" @class(['rounded-full border px-3 py-1.5 text-sm', 'border-fite-primary bg-fite-nav-active font-medium text-fite-primary' => $status === $k, 'border-fite-border text-fite-text-secondary' => $status !== $k])>{{ $l }}</button>
        @endforeach
    </div>
    <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
        <table class="w-full min-w-[900px] text-sm">
            <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary"><tr>@foreach (['Kelompok', 'Jenis', 'Usulan', 'Alasan', 'Status', ''] as $h)<th class="p-4 font-medium">{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr class="border-t border-fite-border align-top" wire:key="cr-{{ $r->id }}">
                        <td class="p-4"><a class="font-semibold text-fite-primary" href="{{ route('m1.groups.workspace', ['group' => $r->ta_group_id]) }}">{{ $r->group?->name }}</a><div class="text-xs text-fite-text-secondary">{{ $r->requester?->name }} · {{ TanggalWib::singkat($r->created_at) }}</div></td>
                        <td class="p-4">{{ $types[$r->type] }}</td>
                        <td class="p-4">{{ $svc->describe($r->type, $r->proposal) }}</td>
                        <td class="max-w-[260px] p-4 text-fite-text-secondary">{{ $r->reason }}@if ($r->note)<p class="mt-1 text-xs text-fite-text">Catatan: {{ $r->note }}</p>@endif</td>
                        <td class="p-4"><x-ui.badge-status status="x" :tone="GroupChangeRequest::STATUS[$r->status][0]">{{ GroupChangeRequest::STATUS[$r->status][1] }}</x-ui.badge-status></td>
                        <td class="whitespace-nowrap p-4">
                            @if ($r->status === 'pending')
                                <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $r->id }}, true)">Setujui</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $r->id }}, false)">Tolak</x-ui.button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-8 text-center text-fite-text-secondary">Tidak ada pengajuan pada status ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-ui.modal name="putuskan-perubahan" :title="$approve ? 'Setujui pengajuan' : 'Tolak pengajuan'">
        <p class="mb-3 text-fite-text-secondary">{{ $approve ? 'Perubahan langsung diterapkan. Catatan juga dipakai sebagai alasan bila dosen melebihi kuota.' : 'Kelompok menerima catatan penolakan.' }}</p>
        <flux:textarea wire:model="note" :label="$approve ? 'Catatan (opsional)' : 'Catatan'" rows="3" />
        @error('note')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'putuskan-perubahan')">Batal</x-ui.button>
            <x-ui.button :variant="$approve ? 'success' : 'danger'" wire:loading.attr="disabled" wire:target="putuskan" wire:click="putuskan">{{ $approve ? 'Setujui' : 'Tolak' }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
