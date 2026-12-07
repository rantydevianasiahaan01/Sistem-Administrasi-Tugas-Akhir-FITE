<div class="space-y-6">
    <x-ui.page-header :title="'Judul '.$group->name" :description="$group->currentTitle ? 'Judul aktif: '.$group->currentTitle : 'Kelompok belum punya judul yang disetujui.'" />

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

    @if ($topics->isNotEmpty())
        <section class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
            <h2 class="text-[17px] font-semibold text-fite-text">Topik dari dosen</h2>
            <p class="mt-1 text-sm text-fite-text-secondary">Topik terverifikasi Koordinator TA. Pakai sebagai dasar usulan judul atau ajukan judul sendiri.</p>
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @foreach ($topics as $t)
                    <div class="rounded-lg border border-fite-border p-4" wire:key="open-topic-{{ $t->id }}">
                        <p class="font-medium text-fite-text">{{ $t->title }}</p>
                        <p class="mt-1 text-xs text-fite-text-secondary">{{ $t->lecturer?->name }} · {{ $t->field }}</p>
                        <p class="mt-2 text-[13px] text-fite-text-secondary">{{ $t->description }}</p>
                        <x-ui.button size="sm" variant="secondary" class="mt-3" wire:click="useTopic({{ $t->id }})">Pakai topik ini</x-ui.button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($canSubmit && ! $hasActive)
        <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Ajukan usulan judul</h2>
            <p class="mt-1 text-sm text-fite-text-secondary">Satu kelompok hanya boleh punya satu usulan aktif. Dosen prodi akan melihat judul, deskripsi, dan bidang tanpa nama anggota.</p>

            <form wire:submit="submit" class="mt-4 grid gap-4">
                <flux:input wire:model="title" label="Judul" />
                <flux:input wire:model="field" label="Bidang" placeholder="mis. Kecerdasan Buatan" />
                <flux:textarea wire:model="description" label="Deskripsi" rows="5" />
                <div>
                    <x-ui.button type="submit">Kirim usulan</x-ui.button>
                </div>
            </form>
        </section>
    @endif

    <x-ui.table
        :headers="['Judul', 'Bidang', 'Status', 'Dosen pengambil', 'Catatan']"
        :empty="$history->isEmpty()"
        empty-title="Belum ada usulan judul"
        empty-description="Anggota kelompok dapat mengajukan usulan judul."
    >
        @foreach ($history as $p)
            <tr wire:key="proposal-{{ $p->id }}">
                <td>
                    <div class="font-medium">{{ $p->title }}</div>
                    <div class="text-fite-text-secondary">Diajukan {{ $p->submitter?->name }} · {{ \App\Shared\Support\TanggalWib::singkat($p->submitted_at) }}</div>
                </td>
                <td>{{ $p->field }}</td>
                <td><x-ui.badge-status :status="$p->status->badge()">{{ $p->status->label() }}</x-ui.badge-status></td>
                <td>{{ $p->selector?->name ?? '—' }}</td>
                <td class="text-fite-text-secondary">{{ $p->rejection_reason ?? $p->validation_note ?? '—' }}</td>
            </tr>
        @endforeach
    </x-ui.table>

    @if ($canRequestChange || $changes->isNotEmpty())
        <section class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
            <h2 class="text-[17px] font-semibold text-fite-text">Ganti judul</h2>
            <p class="mt-1 text-sm text-fite-text-secondary">Diajukan anggota, diputuskan Pembimbing kelompok. Judul lama tetap tercatat di riwayat.</p>
            @if ($canRequestChange && $changes->where('status', 'pending')->isEmpty())
                <form wire:submit="requestChange" class="mt-4 grid gap-3">
                    <flux:input wire:model="newTitle" label="Judul baru" />
                    @error('newTitle')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
                    <flux:textarea wire:model="newScope" label="Ruang lingkup baru (opsional)" rows="2" />
                    <flux:textarea wire:model="changeReason" label="Alasan" rows="3" />
                    @error('changeReason')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
                    <div><x-ui.button type="submit">Ajukan ganti judul</x-ui.button></div>
                </form>
            @endif
            @if ($changes->isNotEmpty())
                <div class="mt-4 space-y-3">
                    @foreach ($changes as $c)
                        <div class="rounded-lg border border-fite-border p-4" wire:key="tcr-{{ $c->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs text-fite-text-secondary">Dari: {{ $c->old_title }}</p>
                                    <p class="font-medium text-fite-text">Menjadi: {{ $c->new_title }}</p>
                                </div>
                                <x-ui.badge-status status="x" :tone="\App\Modules\Modul1\Features\Titles\Models\TitleChangeRequest::STATUS[$c->status][0]">{{ \App\Modules\Modul1\Features\Titles\Models\TitleChangeRequest::STATUS[$c->status][1] }}</x-ui.badge-status>
                            </div>
                            <p class="mt-2 text-[13px]"><span class="text-fite-text-secondary">Alasan:</span> {{ $c->reason }}</p>
                            @if ($c->new_scope)<p class="text-[13px]"><span class="text-fite-text-secondary">Ruang lingkup:</span> {{ $c->new_scope }}</p>@endif
                            <p class="mt-1 text-xs text-fite-text-secondary">Diajukan {{ $c->requester?->name }} · {{ \App\Shared\Support\TanggalWib::singkat($c->created_at) }}@if ($c->decider) · diputuskan {{ $c->decider->name }}@endif</p>
                            @if ($c->note)<p class="mt-1 text-xs text-fite-danger">Catatan: {{ $c->note }}</p>@endif
                            @if ($canDecide && $c->status === 'pending')
                                <div class="mt-3 flex gap-2">
                                    <x-ui.button size="sm" variant="success" wire:click="approveChange({{ $c->id }})" wire:confirm="Setujui judul baru?">Setujui</x-ui.button>
                                    <x-ui.button size="sm" variant="secondary" wire:click="startRejectChange({{ $c->id }})">Tolak</x-ui.button>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <x-ui.modal name="tolak-ganti-judul" title="Tolak ganti judul">
        <flux:textarea wire:model="rejectNote" label="Alasan" rows="3" />
        @error('rejectNote')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'tolak-ganti-judul')">Batal</x-ui.button>
            <x-ui.button variant="danger" wire:click="rejectChange">Tolak</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
