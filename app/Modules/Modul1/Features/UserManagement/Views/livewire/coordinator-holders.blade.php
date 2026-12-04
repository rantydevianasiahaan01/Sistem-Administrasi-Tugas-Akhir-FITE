{{-- Tab Pemegang akun Koordinator (Route API v3 §4.2, coordinator_account_holders). --}}
<div class="space-y-6">
    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    <flux:text>
        Satu akun Koordinator TA per prodi, terpisah dari akun Dosen. Saat Koordinator berganti, catat dosen pemegang baru di sini;
        pemegang lama ditutup otomatis. Akun Koordinator baru dibuat lewat tab Daftar akun.
    </flux:text>

    <x-ui.table
        :headers="['Akun Koordinator', 'Prodi', 'Pemegang saat ini', 'Mulai', 'Status', '']"
        :empty="$accounts->isEmpty()"
        empty-title="Belum ada akun Koordinator TA"
        empty-description="Buat akun Koordinator TA per prodi lewat tab Daftar akun."
    >
        @foreach ($accounts as $a)
            @php
                $list = $holders->get($a->id, collect());
                $now = $list->first(fn ($h) => $h->ended_at === null);
            @endphp
            <tr wire:key="coor-{{ $a->id }}">
                <td>
                    <div class="font-medium text-fite-text">{{ $a->name }}</div>
                    <div class="text-xs text-fite-text-secondary">{{ $a->username }}</div>
                </td>
                <td>{{ $programs->get($a->study_program_id)?->code ?? '—' }}</td>
                <td>{{ $now ? ($lecturerNames[$now->lecturer_id] ?? '—') : 'Belum dicatat' }}</td>
                <td class="whitespace-nowrap">{{ $now ? \App\Shared\Support\TanggalWib::tanggal($now->started_at) : '—' }}</td>
                <td><x-ui.badge-status :status="$a->is_active ? 'aktif' : 'nonaktif'" /></td>
                <td class="text-end">
                    @if ($a->is_active)
                        <x-ui.button size="sm" variant="ghost" wire:click="openAssign({{ $a->id }})">Ganti pemegang</x-ui.button>
                    @endif
                </td>
            </tr>
            @foreach ($list->filter(fn ($h) => $h->ended_at !== null) as $h)
                <tr wire:key="coor-{{ $a->id }}-h{{ $h->id }}" class="bg-fite-bg/60 text-fite-text-secondary">
                    <td class="ps-8 text-xs" colspan="2">Pemegang sebelumnya</td>
                    <td class="text-xs">{{ $lecturerNames[$h->lecturer_id] ?? '—' }}</td>
                    <td class="whitespace-nowrap text-xs" colspan="3">
                        {{ \App\Shared\Support\TanggalWib::tanggal($h->started_at) }} – {{ \App\Shared\Support\TanggalWib::tanggal($h->ended_at) }}
                    </td>
                </tr>
            @endforeach
        @endforeach
    </x-ui.table>

    @if ($current)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:keydown.escape.window="closeModal">
            <div role="dialog" aria-modal="true" aria-labelledby="pemegang-modal-title" class="w-full max-w-lg rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-fite-border px-6 py-4">
                    <h2 id="pemegang-modal-title" class="text-lg font-semibold text-fite-text">Ganti pemegang {{ $current->username }}</h2>
                    <button type="button" wire:click="closeModal" class="rounded p-1 text-fite-text-secondary hover:bg-fite-bg" aria-label="Tutup">
                        <flux:icon name="x-mark" class="size-5" />
                    </button>
                </div>
                <form wire:submit="assign">
                    <div class="space-y-4 px-6 py-5">
                        <flux:select wire:model="lecturerId" label="Dosen pemegang" placeholder="Pilih dosen prodi {{ $programs->get($current->study_program_id)?->code }}">
                            @foreach ($candidates as $d)
                                <flux:select.option value="{{ $d->id }}">{{ $d->name }} ({{ $d->username }})</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input type="date" wire:model="startedAt" label="Mulai" />
                        <flux:text class="text-xs">Pemegang saat ini ditutup sehari sebelum tanggal mulai. Kata sandi akun Koordinator tidak berubah; reset bila perlu.</flux:text>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-fite-border px-6 py-4">
                        <x-ui.button variant="secondary" wire:click="closeModal">Batal</x-ui.button>
                        <x-ui.button type="submit">Simpan</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
