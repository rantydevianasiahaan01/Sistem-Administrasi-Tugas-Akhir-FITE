<div class="space-y-6">
    <x-ui.page-header title="Usulan judul" description="Usulan judul kelompok di prodi Anda yang menunggu dosen. Pratinjau proposalnya, lalu ambil untuk menjadi calon Pembimbing 1 (divalidasi Koordinator) atau tolak dengan alasan." />

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problems)
        <x-ui.alert variant="danger">{{ implode(' ', $problems) }}</x-ui.alert>
    @endif

    <x-ui.alert variant="info">
        Usulan <strong>judul sendiri</strong> tampil ke semua dosen prodi. Usulan yang <strong>mengambil topik Anda</strong> hanya tampil kepada Anda.
        Identitas anggota disembunyikan; kelompok ditampilkan dengan kodenya saja.
    </x-ui.alert>

    @if ($pending->isEmpty())
        <x-ui.empty-state title="Tidak ada usulan yang menunggu" description="Usulan baru dari kelompok di prodi Anda akan muncul di sini." />
    @else
        <div class="space-y-4">
            @foreach ($pending as $p)
                <section wire:key="pending-{{ $p->id }}" class="rounded-xl border border-fite-border bg-white p-4 shadow-fite-card sm:p-6" aria-labelledby="usulan-{{ $p->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-fite-tint px-2 py-0.5 font-mono text-xs font-semibold text-fite-primary">{{ $codes[$p->ta_group_id] ?? '—' }}</span>
                                @if ($p->topic)
                                    <x-ui.badge-status status="x" tone="info">Mengambil topik Anda</x-ui.badge-status>
                                @else
                                    <x-ui.badge-status status="x" tone="neutral">Judul usulan kelompok</x-ui.badge-status>
                                @endif
                            </div>
                            <h2 id="usulan-{{ $p->id }}" class="mt-2 break-words text-[17px] font-semibold leading-[21px] text-fite-text">{{ $p->title }}</h2>
                            <p class="text-sm text-fite-text-secondary">Bidang: {{ $p->field }} · diajukan <x-ui.waktu :at="$p->submitted_at" /></p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button size="sm" wire:loading.attr="disabled" wire:target="claim" wire:click="claim({{ $p->id }})" wire:confirm="Ambil usulan kelompok {{ $codes[$p->ta_group_id] ?? '' }} sebagai calon Pembimbing 1?" wire:loading.attr="disabled">Ambil</x-ui.button>
                            <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="startDecline" wire:click="startDecline({{ $p->id }})">Tolak</x-ui.button>
                        </div>
                    </div>
                    <p class="mt-3 whitespace-pre-line break-words text-sm text-fite-text">{{ $p->description }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                        <span class="text-fite-text-secondary">Proposal:</span>
                        @if ($p->short_proposal_file_id)
                            <livewire:modul1-files::file-link :file-id="$p->short_proposal_file_id" variant="tautan" :preview="true" :key="'lp-file-'.$p->id" />
                        @else
                            <span class="text-fite-text-secondary">tidak dilampirkan (usulan lama)</span>
                        @endif
                    </div>

                    @if ($decliningId === $p->id)
                        <form wire:submit="decline" class="mt-4 space-y-3">
                            <flux:textarea wire:model="reason" label="Alasan penolakan" rows="3" required />
                            @error('reason')<p class="text-sm text-fite-danger" role="alert">{{ $message }}</p>@enderror
                            <div class="flex gap-2">
                                <x-ui.button type="submit" variant="danger" size="sm" wire:confirm="Tolak usulan ini? Kelompok akan diberi tahu alasannya.">Tolak usulan</x-ui.button>
                                <x-ui.button variant="ghost" size="sm" wire:loading.attr="disabled" wire:target="cancelDecline" wire:click="cancelDecline">Batal</x-ui.button>
                            </div>
                        </form>
                    @endif
                </section>
            @endforeach
        </div>
    @endif

    @if ($claimed->isNotEmpty())
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Usulan yang Anda ambil</h2>
        <x-ui.table :headers="['Kelompok', 'Judul', 'Proposal', 'Status']">
            @foreach ($claimed as $p)
                <tr wire:key="claimed-{{ $p->id }}">
                    <td class="font-mono text-xs font-semibold">{{ $codes[$p->ta_group_id] ?? '—' }}</td>
                    <td>
                        <div class="font-medium">{{ $p->title }}</div>
                        @if ($p->topic)<div class="text-xs text-fite-text-secondary">Topik: {{ $p->topic->title }}</div>@endif
                    </td>
                    <td>
                        @if ($p->short_proposal_file_id)
                            <livewire:modul1-files::file-link :file-id="$p->short_proposal_file_id" variant="tautan" :preview="true" :key="'lc-file-'.$p->id" />
                        @else
                            —
                        @endif
                    </td>
                    <td><x-ui.badge-status :status="$p->status->badge()">{{ $p->status->label() }}</x-ui.badge-status></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</div>
