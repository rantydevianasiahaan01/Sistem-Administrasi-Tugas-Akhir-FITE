<div class="space-y-6">
    <x-ui.page-header title="Penetapan pembimbing" description="Usulan judul yang sudah diambil dosen. Setujui agar dosen pengambil menjadi Pembimbing 1 (pilih Pembimbing 2 bila perlu), lalu publikasikan di halaman Kelompok.">
        <x-ui.button variant="secondary" href="{{ route('m1.groups.index') }}">Ke daftar kelompok</x-ui.button>
    </x-ui.page-header>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problems)
        <x-ui.alert variant="danger">
            <ul class="list-disc ps-4">
                @foreach ($problems as $p)
                    <li>{{ $p }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($queue->isEmpty())
        <x-ui.empty-state title="Tidak ada usulan yang menunggu validasi" description="Usulan yang diambil dosen akan muncul di sini." />
    @else
        <div class="space-y-4">
            @foreach ($queue as $p)
                <section wire:key="queue-{{ $p->id }}" class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm text-fite-text-secondary">{{ $groupNames[$p->id] ?? '' }} · {{ $p->field }}</p>
                            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">{{ $p->title }}</h2>
                            <p class="text-sm">Dosen pengambil (calon Pembimbing 1): <span class="font-medium">{{ $p->selector?->name }}</span></p>
                            @if ($p->topic)<p class="text-xs text-fite-text-secondary">Dari topik dosen: {{ $p->topic->title }}</p>@endif
                            @if ($p->short_proposal_file_id)
                                <div class="mt-1 flex items-center gap-2 text-sm"><span class="text-fite-text-secondary">Proposal:</span>
                                    <livewire:modul1-files::file-link :file-id="$p->short_proposal_file_id" variant="tautan" :preview="true" :key="'sv-file-'.$p->id" />
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-end gap-3">
                        <div class="w-full sm:w-72">
                            <flux:select wire:model="secondary.{{ $p->id }}" label="Pembimbing 2 (opsional)">
                                <flux:select.option value="">Tanpa Pembimbing 2</flux:select.option>
                                @foreach ($lecturers as $l)
                                    @if ($l->id !== $p->selected_by)
                                        <flux:select.option value="{{ $l->id }}">{{ $l->name }}</flux:select.option>
                                    @endif
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="w-full sm:w-72">
                            <flux:input wire:model="quotaReason.{{ $p->id }}" label="Alasan melebihi kuota (bila perlu)" />
                        </div>
                        <x-ui.button size="sm" wire:click="approve({{ $p->id }})" wire:confirm="Tetapkan dosen pengambil sebagai Pembimbing 1 kelompok ini?">Setujui</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" wire:click="startReject({{ $p->id }})">Tolak pilihan dosen</x-ui.button>
                    </div>

                    @if ($rejectingId === $p->id)
                        <form wire:submit="reject" class="mt-4 space-y-3">
                            <flux:textarea wire:model="note" label="Catatan untuk kelompok" rows="3" />
                            <div class="flex gap-2">
                                <x-ui.button type="submit" variant="danger" size="sm">Tolak</x-ui.button>
                                <x-ui.button variant="ghost" size="sm" wire:click="cancelReject">Batal</x-ui.button>
                            </div>
                        </form>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
</div>
