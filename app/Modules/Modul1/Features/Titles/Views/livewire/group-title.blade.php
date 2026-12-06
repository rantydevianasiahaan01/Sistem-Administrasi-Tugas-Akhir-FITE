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
</div>
