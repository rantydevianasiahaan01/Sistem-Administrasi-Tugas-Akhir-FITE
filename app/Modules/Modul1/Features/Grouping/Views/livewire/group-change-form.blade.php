{{-- Ruang kelompok · Pengajuan perubahan pembimbing/anggota (FR-M03-09). --}}
@php use App\Modules\Modul1\Features\Grouping\Models\GroupChangeRequest; use App\Shared\Support\TanggalWib; @endphp
{{-- Panel lipat (revisi 9 Des 2026): tekan judul untuk menurunkan formulir dan riwayat pengajuan. --}}
<div>@if ($visible)
@php
    $menunggu = $history->where('status', 'pending')->count();
@endphp
<section x-data="{ buka: $persist(false).as('ruang-perubahan-{{ $group->id }}') }"
         class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
    <button type="button" x-on:click="buka = ! buka" x-bind:aria-expanded="buka" aria-controls="panel-perubahan-kelompok"
            class="flex w-full items-center gap-4 p-5 text-left transition-colors hover:bg-fite-bg focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-fite-primary">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
            <flux:icon.arrows-right-left class="size-5" />
        </span>
        <span class="min-w-0 flex-1">
            <span class="block text-[17px] font-semibold leading-[21px] text-fite-text">Pengajuan perubahan kelompok</span>
            <span class="mt-0.5 block text-sm text-fite-text-secondary">
                Ganti pembimbing atau anggota{{ $history->isNotEmpty() ? ' · '.$history->count().' pengajuan' : '' }}{{ $menunggu > 0 ? ' · '.$menunggu.' menunggu Koordinator' : '' }}
            </span>
        </span>
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full border border-fite-border text-fite-text-secondary">
            <flux:icon.chevron-down class="size-4" x-show="! buka" />
            <flux:icon.chevron-up class="size-4" x-show="buka" x-cloak />
        </span>
    </button>
<div id="panel-perubahan-kelompok" x-show="buka" x-collapse x-cloak>
<div class="border-t border-fite-border p-6 pt-5">
    <p class="text-sm text-fite-text-secondary">Ganti pembimbing atau perubahan anggota setelah pembimbing dipublikasikan. Diputuskan Koordinator TA; riwayat tetap tersimpan.</p>
    @if ($notice !== '')<x-ui.alert variant="success" class="mt-3">{{ $notice }}</x-ui.alert>@endif
    @if ($canRequest)
        <form wire:submit="ajukan" class="mt-4 grid gap-3 md:grid-cols-2">
            <flux:select wire:model.live="type" label="Jenis">
                @foreach ($types as $k => $l)<flux:select.option value="{{ $k }}">{{ $l }}</flux:select.option>@endforeach
            </flux:select>
            @if ($type === 'supervisor_change')
                <flux:select wire:model.live="role" label="Posisi">
                    <flux:select.option value="supervisor_1">Pembimbing Utama</flux:select.option>
                    <flux:select.option value="supervisor_2">Pembimbing Pendamping</flux:select.option>
                </flux:select>
                <div class="md:col-span-2">
                    <flux:select wire:model="lecturerId" label="Dosen pengganti">
                        <flux:select.option value="">Pilih dosen</flux:select.option>
                        @foreach ($lecturers as $l)<flux:select.option value="{{ $l->id }}">{{ $l->name }}</flux:select.option>@endforeach
                    </flux:select>
                </div>
            @else
                <flux:select wire:model.live="action" label="Perubahan">
                    <flux:select.option value="remove">Keluarkan anggota</flux:select.option>
                    <flux:select.option value="add">Tambah anggota</flux:select.option>
                </flux:select>
                <div class="md:col-span-2">
                    <flux:select wire:model="studentId" label="Mahasiswa">
                        <flux:select.option value="">Pilih mahasiswa</flux:select.option>
                        @if ($action === 'remove')
                            @foreach ($group->members as $m)<flux:select.option value="{{ $m->studentId }}">{{ $m->name }} ({{ $m->username }})</flux:select.option>@endforeach
                        @else
                            @foreach ($candidates as $c)<flux:select.option value="{{ $c->id }}">{{ $c->name }} ({{ $c->username }})</flux:select.option>@endforeach
                        @endif
                    </flux:select>
                </div>
            @endif
            <div class="md:col-span-2"><flux:textarea wire:model="reason" label="Alasan" rows="3" /></div>
            <div class="md:col-span-2">
                @foreach (['proposal', 'reason', 'type'] as $k)@error($k)<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror @endforeach
                <x-ui.button type="submit" class="mt-1">Ajukan</x-ui.button>
            </div>
        </form>
    @endif
    @if ($history->isNotEmpty())
        <div class="mt-4 space-y-2">
            @foreach ($history as $h)
                <div class="flex flex-wrap items-start justify-between gap-2 rounded-lg border border-fite-border px-4 py-3 text-[13px]" wire:key="gcr-{{ $h->id }}">
                    <div>
                        <p class="font-medium text-fite-text">{{ $svc->describe($h->type, $h->proposal) }}</p>
                        <p class="text-xs text-fite-text-secondary">{{ $h->requester?->name }} · {{ TanggalWib::singkat($h->created_at) }} · {{ $h->reason }}</p>
                        @if ($h->note)<p class="text-xs">Catatan Koordinator: {{ $h->note }}</p>@endif
                    </div>
                    <x-ui.badge-status status="x" :tone="GroupChangeRequest::STATUS[$h->status][0]">{{ GroupChangeRequest::STATUS[$h->status][1] }}</x-ui.badge-status>
                </div>
            @endforeach
        </div>
    @endif
</div>
</div>
</section>
@endif</div>
