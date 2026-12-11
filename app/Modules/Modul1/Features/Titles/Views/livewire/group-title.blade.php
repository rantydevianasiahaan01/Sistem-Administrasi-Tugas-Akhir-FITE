<div class="space-y-6">
    {{-- Kepala kelompok dan tab ada di x-modul1.ruang-kelompok (halaman pages/group-title). --}}
    <div>
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Usulan judul</h2>
        <p class="mt-1 text-[13px] text-fite-text-secondary">{{ $group->currentTitle ? 'Judul aktif: '.$group->currentTitle : 'Kelompok belum punya judul yang disetujui.' }}</p>
    </div>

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

    @if ($topics->isNotEmpty() && $topicId === null)
        <section class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
            <h2 class="text-[17px] font-semibold text-fite-text">Topik dari dosen</h2>
            <p class="mt-1 text-sm text-fite-text-secondary">Topik terverifikasi Koordinator TA. Bila mengambil topik, usulan dan proposal kelompok hanya dikirim ke dosen pemilik topik.</p>
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @foreach ($topics as $t)
                    <div class="flex flex-col rounded-lg border border-fite-border p-4" wire:key="open-topic-{{ $t->id }}">
                        <p class="font-medium text-fite-text">{{ $t->title }}</p>
                        <p class="mt-1 text-xs text-fite-text-secondary">{{ $t->lecturer?->name }} · {{ $t->field }}</p>
                        <p class="mt-2 flex-1 text-[13px] text-fite-text-secondary">{{ $t->description }}</p>
                        <div class="mt-3">
                            <x-ui.button size="sm" variant="secondary" wire:click="useTopic({{ $t->id }})" wire:loading.attr="disabled">Ambil topik ini</x-ui.button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($canSubmit && ! $hasActive)
        <section class="rounded-xl border border-fite-border bg-white shadow-fite-card p-6" id="form-usulan">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">{{ $topicId ? 'Ajukan usulan dari topik dosen' : 'Ajukan usulan judul sendiri' }}</h2>
            <p class="mt-1 text-sm text-fite-text-secondary">
                Satu kelompok hanya boleh punya satu usulan aktif. Dosen hanya melihat <strong>kode kelompok</strong>, judul, bidang, deskripsi, dan proposal &mdash; tanpa nama anggota.
                {{ $topicId ? 'Usulan ini hanya tampil ke dosen pemilik topik.' : 'Usulan judul sendiri tampil ke semua dosen prodi.' }}
            </p>

            @if ($chosenTopic)
                <div class="mt-4 flex flex-wrap items-start justify-between gap-3 rounded-lg border border-fite-primary/30 bg-fite-tint p-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-fite-primary">Topik diambil</p>
                        <p class="font-medium text-fite-text">{{ $chosenTopic->title }}</p>
                        <p class="text-xs text-fite-text-secondary">Dosen pemilik topik: {{ $chosenTopic->lecturer?->name }}</p>
                    </div>
                    <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="clearTopic" wire:click="clearTopic">Batal ambil topik</x-ui.button>
                </div>
            @endif
            @error('topicId')<p class="mt-2 text-sm text-fite-danger" role="alert">{{ $message }}</p>@enderror

            <form wire:submit="submit" class="mt-4 grid gap-4" x-data="{ kirim: false }" x-on:submit="kirim = true">
                <flux:input wire:model="title" label="Judul" required :readonly="$topicId !== null" />
                <flux:input wire:model="field" label="Bidang" placeholder="mis. Kecerdasan Buatan" required :readonly="$topicId !== null" />
                <flux:textarea wire:model="description" label="Deskripsi / rencana pengerjaan" rows="5" required />

                <div>
                    <x-ui.unggah-berkas model="proposal" id="proposal-judul" accept=".pdf" :maks-mb="10" label="Proposal" wajib />
                    <p class="mt-1 text-xs text-fite-text-secondary">Berisi latar belakang, rumusan masalah, tujuan, dan rencana metode. Dosen dapat mempratinjau berkas ini.</p>
                </div>
                <div>
                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="submit,proposal" x-bind:disabled="! $wire.$get('proposal')">
                        <span wire:loading.remove wire:target="submit">Kirim usulan</span>
                        <span wire:loading wire:target="submit">Mengirim…</span>
                    </x-ui.button>
                </div>
            </form>
        </section>
    @endif

    <x-ui.table
        :headers="['Judul', 'Bidang', 'Proposal', 'Status', 'Dosen', 'Catatan']"
        :empty="$history->isEmpty()"
        empty-title="Belum ada usulan judul"
        empty-description="Anggota kelompok dapat mengajukan usulan judul."
    >
        @foreach ($history as $p)
            <tr wire:key="proposal-{{ $p->id }}">
                <td class="min-w-56">
                    <div class="font-medium">{{ $p->title }}</div>
                    <div class="text-fite-text-secondary">Diajukan {{ $p->submitter?->name }} · {{ \App\Shared\Support\TanggalWib::singkat($p->submitted_at) }}</div>
                    @if ($p->topic)<div class="text-xs text-fite-primary">Topik dosen: {{ $p->topic->title }} · {{ $p->topic->lecturer?->name }}</div>@endif
                </td>
                <td>{{ $p->field }}</td>
                <td class="whitespace-nowrap">
                    @if ($p->short_proposal_file_id)
                        <livewire:modul1-files::file-link :file-id="$p->short_proposal_file_id" variant="tautan" :preview="true" :key="'prop-file-'.$p->id" />
                    @else
                        <span class="text-fite-text-secondary">—</span>
                    @endif
                </td>
                <td><x-ui.badge-status :status="$p->status->badge()">{{ $p->status->label() }}</x-ui.badge-status></td>
                {{-- Revisi 9 Des 2026: nama dosen selalu tampil bagi mahasiswa --}}
                <td class="min-w-44">
                    @if ($p->selector)
                        <p class="font-medium text-fite-text">{{ $p->selector->name }}</p>
                        <p class="text-xs text-fite-text-secondary">{{ $p->status->value === 'approved' ? 'Pembimbing Utama' : 'Dosen yang mengambil usulan' }}</p>
                    @elseif ($p->topic?->lecturer)
                        <p class="font-medium text-fite-text">{{ $p->topic->lecturer->name }}</p>
                        <p class="text-xs text-fite-text-secondary">Pemilik topik · belum mengambil</p>
                    @else
                        <p class="text-fite-text-secondary">Belum ada dosen yang mengambil</p>
                    @endif
                </td>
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
                                    <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="approveChange" wire:click="approveChange({{ $c->id }})" wire:confirm="Setujui judul baru?">Setujui</x-ui.button>
                                    <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="startRejectChange" wire:click="startRejectChange({{ $c->id }})">Tolak</x-ui.button>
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
            <x-ui.button variant="danger" wire:loading.attr="disabled" wire:target="rejectChange" wire:click="rejectChange">Tolak</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
