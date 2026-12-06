<div class="space-y-6">
    <x-ui.page-header title="Usulan judul" description="Usulan judul kelompok di prodi Anda yang belum diambil dosen. Ambil usulan untuk menjadi calon Pembimbing 1; Koordinator akan memvalidasi." />

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problems)
        <x-ui.alert variant="danger">{{ implode(' ', $problems) }}</x-ui.alert>
    @endif

    @if ($pending->isEmpty())
        <x-ui.empty-state title="Tidak ada usulan yang menunggu" description="Usulan baru dari kelompok di prodi Anda akan muncul di sini." />
    @else
        <div class="space-y-4">
            @foreach ($pending as $p)
                <section wire:key="pending-{{ $p->id }}" class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">{{ $p->title }}</h2>
                            <p class="text-sm text-fite-text-secondary">Bidang: {{ $p->field }}</p>
                        </div>
                        <div class="flex gap-2">
                            <x-ui.button size="sm" wire:click="claim({{ $p->id }})" wire:confirm="Ambil usulan ini sebagai calon Pembimbing 1?">Ambil</x-ui.button>
                            <x-ui.button size="sm" variant="secondary" wire:click="startDecline({{ $p->id }})">Tolak</x-ui.button>
                        </div>
                    </div>
                    <p class="mt-3 whitespace-pre-line text-sm text-fite-text">{{ $p->description }}</p>

                    @if ($decliningId === $p->id)
                        <form wire:submit="decline" class="mt-4 space-y-3">
                            <flux:textarea wire:model="reason" label="Alasan penolakan" rows="3" />
                            <div class="flex gap-2">
                                <x-ui.button type="submit" variant="danger" size="sm">Tolak usulan</x-ui.button>
                                <x-ui.button variant="ghost" size="sm" wire:click="cancelDecline">Batal</x-ui.button>
                            </div>
                        </form>
                    @endif
                </section>
            @endforeach
        </div>
    @endif

    @if ($claimed->isNotEmpty())
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Usulan yang Anda ambil</h2>
        <x-ui.table :headers="['Judul', 'Status']">
            @foreach ($claimed as $p)
                <tr wire:key="claimed-{{ $p->id }}">
                    <td class="font-medium">{{ $p->title }}</td>
                    <td><x-ui.badge-status :status="$p->status->badge()">{{ $p->status->label() }}</x-ui.badge-status></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</div>
