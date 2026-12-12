{{-- Ruang kelompok · tab Pengajuan Perubahan (HTML v6 TabPengajuan R-09; FR-M03-09): pergantian pembimbing dan perubahan
     anggota diputuskan Koordinator TA. Perubahan judul diajukan di tab Usulan Judul dan diputuskan pembimbing. --}}
@php use App\Modules\Modul1\Features\Grouping\Models\GroupChangeRequest; use App\Shared\Support\TanggalWib; @endphp
<div x-data="{ formulir: @js($errors->any()) }">@if ($visible)
    <div class="flex flex-col justify-between gap-3 md:flex-row md:items-center">
        <p class="text-[13px] text-fite-text-secondary">Perubahan judul diajukan di tab Usulan Judul dan diputuskan pembimbing; pergantian pembimbing dan perubahan anggota diputuskan Koordinator TA.</p>
        @if ($canRequest)
            <x-ui.button icon="plus" class="shrink-0" x-on:click="formulir = ! formulir" x-bind:aria-expanded="formulir">Ajukan perubahan</x-ui.button>
        @endif
    </div>
    @if ($notice !== '')<x-ui.alert variant="success" class="mt-4">{{ $notice }}</x-ui.alert>@endif
    @if ($canRequest)
        <section x-show="formulir" x-cloak class="mt-4 rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Ajukan perubahan</h2>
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
        </section>
    @elseif (! $group->supervisorsPublished)
        <x-ui.alert variant="info" class="mt-4">Pengajuan dapat dibuat setelah pembimbing dipublikasikan.</x-ui.alert>
    @endif

    <div class="mt-4">
        <x-ui.table :headers="['Jenis', 'Usulan', 'Alasan', 'Pengaju', 'Status']" :empty="$history->isEmpty()"
            empty-title="Belum ada pengajuan perubahan" empty-description="Pengajuan pergantian pembimbing atau perubahan anggota tampil di sini beserta keputusan Koordinator TA.">
            @foreach ($history as $h)
                <tr wire:key="gcr-{{ $h->id }}" class="align-top">
                    <td class="font-medium text-fite-text">{{ $types[$h->type] ?? $h->type }}</td>
                    <td class="max-w-[240px]">{{ $svc->describe($h->type, $h->proposal) }}</td>
                    <td class="max-w-[220px] text-[13px]">
                        {{ $h->reason }}
                        @if ($h->note)<p class="mt-1 text-xs text-fite-text-secondary">Catatan Koordinator: {{ $h->note }}</p>@endif
                    </td>
                    <td class="text-[13px]">{{ $h->requester?->name }}<div class="text-xs text-fite-text-secondary">{{ TanggalWib::singkat($h->created_at) }}</div></td>
                    <td><x-ui.badge-status status="x" dot :tone="GroupChangeRequest::STATUS[$h->status][0]">{{ GroupChangeRequest::STATUS[$h->status][1] }}</x-ui.badge-status></td>
                </tr>
            @endforeach
        </x-ui.table>
    </div>
@endif</div>
