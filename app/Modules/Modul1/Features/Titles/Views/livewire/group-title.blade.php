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
                    {{-- 12 Des 2026: nama dosen pengusul ditampilkan jelas agar mahasiswa tahu topik ini milik siapa. --}}
                    <div class="flex flex-col rounded-lg border border-fite-border p-4" wire:key="open-topic-{{ $t->id }}">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="font-medium text-fite-text">{{ $t->title }}</p>
                            <x-ui.badge-status tone="info">{{ $t->field }}</x-ui.badge-status>
                        </div>
                        <p class="mt-2 flex items-center gap-1.5 text-[13px] text-fite-text">
                            <flux:icon.user-circle variant="outline" class="size-4 shrink-0 text-fite-primary" />
                            <span class="text-fite-text-secondary">Diusulkan oleh</span>
                            <span class="font-semibold">{{ $t->lecturer?->name ?? 'Dosen prodi' }}</span>
                        </p>
                        <p class="mt-2 flex-1 text-[13px] leading-5 text-fite-text-secondary">{{ $t->description }}</p>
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
                        <p class="text-xs text-fite-text-secondary">Diusulkan oleh <span class="font-semibold text-fite-text">{{ $chosenTopic->lecturer?->name }}</span> · usulan hanya dikirim ke dosen ini</p>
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

    {{-- Usulan aktif + riwayatnya (HTML v6 TabUsulan · PropLog), lalu usulan sebelumnya yang ditolak. --}}
    <section class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
        @if ($history->isEmpty())
            <x-ui.empty-state title="Belum ada usulan judul" description="Anggota kelompok dapat mengajukan usulan judul." />
        @else
            @php
                $p = $history->first();
                $sebelumnya = $history->slice(1);
                $W = fn ($d) => \App\Shared\Support\TanggalWib::singkat($d);
                $riwayat = array_values(array_filter([
                    $group->supervisorsPublished && $p->status->value === 'approved'
                        ? ['Koordinator TA', 'Memublikasikan pemetaan kelompok–judul–pembimbing. Ruang kelompok tahap c aktif.', null] : null,
                    $p->validated_at
                        ? [$p->validator?->name ?? 'Koordinator TA', 'Memvalidasi pilihan dosen.'.($p->validation_note ? ' Catatan: '.$p->validation_note : ''), $p->validated_at] : null,
                    $p->selected_at && $p->status->value !== 'rejected'
                        ? [$p->selector?->name ?? 'Dosen', 'Mengambil usulan sebagai bimbingan berdasarkan judul dan bidang.', $p->selected_at] : null,
                    $p->status->value === 'rejected'
                        ? [$p->selector?->name ?? 'Dosen', 'Menolak usulan.'.($p->rejection_reason ? ' Alasan: '.$p->rejection_reason : ''), $p->selected_at] : null,
                    [$p->submitter?->name ?? 'Anggota', 'Mengajukan usulan judul atas nama '.$group->name.'.', $p->submitted_at],
                ]));
            @endphp
            <article wire:key="proposal-{{ $p->id }}" class="rounded-lg border border-fite-border p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <p class="font-medium text-fite-text">{{ $p->title }}</p>
                    <x-ui.badge-status :status="$p->status->badge()" dot>{{ $p->status->label() }}</x-ui.badge-status>
                </div>
                <p class="mt-1 text-xs text-fite-text-secondary">{{ $p->field }} · Diajukan oleh {{ $p->submitter?->name }} · {{ $W($p->submitted_at) }}</p>
                @if ($p->topic)
                    <p class="mt-2"><span class="rounded-full bg-fite-nav-active px-2.5 py-0.5 text-xs font-medium text-fite-primary">Topik dosen: {{ $p->topic->title }} · {{ $p->topic->lecturer?->name }}</span></p>
                @endif
                @if ($p->description)
                    <p class="mt-2 text-sm text-fite-text">{{ $p->description }}</p>
                @endif
                <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-2 text-[13px]">
                    @if ($p->short_proposal_file_id)
                        <span class="flex items-center gap-2"><span class="text-fite-text-secondary">Proposal:</span>
                            <livewire:modul1-files::file-link :file-id="$p->short_proposal_file_id" variant="tautan" :preview="true" :key="'prop-file-'.$p->id" /></span>
                    @endif
                    <span><span class="text-fite-text-secondary">Dosen:</span>
                        @if ($p->selector)
                            <span class="font-medium text-fite-text">{{ $p->selector->name }}</span> <span class="text-fite-text-secondary">({{ $p->status->value === 'approved' ? 'Pembimbing Utama' : 'Dosen yang mengambil usulan' }})</span>
                        @elseif ($p->topic?->lecturer)
                            <span class="font-medium text-fite-text">{{ $p->topic->lecturer->name }}</span> <span class="text-fite-text-secondary">(Pemilik topik · belum mengambil)</span>
                        @else
                            <span class="text-fite-text-secondary">belum ada dosen yang mengambil</span>
                        @endif
                    </span>
                </div>
                @if ($p->status->value === 'selected')
                    <p class="mt-2 text-xs text-fite-text-secondary">Belum menjadi pembimbing resmi sampai divalidasi Koordinator TA.</p>
                @elseif ($p->status->value === 'approved' && ! $group->supervisorsPublished)
                    <p class="mt-2 text-xs text-fite-text-secondary">Disetujui Koordinator TA · menunggu publikasi pemetaan.</p>
                @endif
            </article>

            <h3 class="mt-6 text-sm font-semibold text-fite-text">Riwayat usulan {{ $group->name }}</h3>
            <ol class="mt-3">
                @foreach ($riwayat as $i => [$siapa, $apa, $kapan])
                    <li class="relative grid grid-cols-[16px_minmax(0,1fr)] gap-3 pb-4 last:pb-0">
                        @unless ($loop->last)<span class="absolute left-[7px] top-5 bottom-0 w-0.5 bg-fite-border" aria-hidden="true"></span>@endunless
                        <span @class(['mt-1 size-4 rounded-full border-2', 'border-fite-primary bg-fite-primary' => $i === 0, 'border-fite-muted bg-white' => $i > 0]) aria-hidden="true"></span>
                        <div class="text-[13px]">
                            <p><span class="font-semibold text-fite-text">{{ $siapa }}</span> · {{ $apa }}</p>
                            @if ($kapan)<p class="text-xs text-fite-text-secondary">{{ $W($kapan) }}</p>@endif
                        </div>
                    </li>
                @endforeach
            </ol>

            @if ($sebelumnya->isNotEmpty())
                <h3 class="mt-6 text-sm font-semibold text-fite-text">Usulan sebelumnya</h3>
                <ul class="mt-2 divide-y divide-fite-border">
                    @foreach ($sebelumnya as $q)
                        <li wire:key="proposal-{{ $q->id }}" class="flex flex-wrap items-start justify-between gap-2 py-2.5 text-[13px]">
                            <div>
                                <p class="font-medium text-fite-text">{{ $q->title }}</p>
                                <p class="text-xs text-fite-text-secondary">Diajukan {{ $q->submitter?->name }} · {{ $W($q->submitted_at) }}{{ $q->rejection_reason ? ' · Alasan: '.$q->rejection_reason : '' }}</p>
                            </div>
                            <x-ui.badge-status :status="$q->status->badge()">{{ $q->status->label() }}</x-ui.badge-status>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </section>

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
