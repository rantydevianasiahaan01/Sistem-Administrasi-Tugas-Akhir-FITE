{{-- Antrean verifikasi pendaftaran (Figma K02 Koordinator TA; B03 BAAF hanya melihat). --}}
@php
    $badge = ['draft' => 'draf', 'pending' => 'menunggu_verifikasi', 'eligible' => 'layak', 'needs_fix' => 'perlu_perbaikan', 'ineligible' => 'tidak_layak'];
    $tabs = ['pending' => 'Menunggu', 'needs_fix' => 'Perlu perbaikan', 'eligible' => 'Layak', 'ineligible' => 'Tidak layak', 'all' => 'Semua'];
@endphp
<div class="space-y-4">
    <x-ui.page-header
        :title="$isBaaf ? 'Pendaftaran & Bukti Syarat' : 'Antrean Verifikasi Pendaftaran'"
        :description="$isBaaf ? 'Seluruh prodi FITE · hanya melihat.' : 'Pendaftaran TA prodi Anda pada periode aktif. Periksa setiap syarat, lalu putuskan.'" />

    @if ($notice) <x-ui.alert variant="success">{{ $notice }}</x-ui.alert> @endif
    @if ($problem) <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert> @endif

    @if ($open)
        <x-ui.card class="p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-[17px] font-semibold text-fite-text">{{ $open->student->name }} · {{ $open->student->username }}</h2>
                    <p class="text-xs text-fite-text-secondary">REG-{{ $open->id }} · diajukan {{ $open->submitted_at ? \App\Shared\Support\TanggalWib::tanggalWaktu($open->submitted_at) : '—' }}</p>
                </div>
                <div class="flex items-center gap-2"><x-ui.badge-status :status="$badge[$open->status]" /><x-ui.button size="sm" variant="secondary" wire:click="close">Tutup</x-ui.button></div>
            </div>

            <form wire:submit="decide" class="mt-4 space-y-4">
                <x-ui.table :headers="['Syarat', 'Minimum', 'Isian', 'Bukti', 'Hasil cek', 'Perlu perbaikan']">
                    @foreach ($open->items as $item)
                        @php($rid = $item->eligibility_requirement_id)
                        <tr wire:key="chk-{{ $rid }}">
                            <td class="font-medium">{{ $item->requirement->name }}</td>
                            <td class="text-fite-text-secondary">{{ $item->requirement->min_value ?? '—' }}</td>
                            <td>{{ trim(($item->selected_alternative ? $item->selected_alternative.' ' : '').($item->value ?? '')) ?: '—' }}</td>
                            <td>@if ($item->proof_file_id)<livewire:modul1-files::file-link :file-id="$item->proof_file_id" :label="$fileNames[$item->proof_file_id] ?? 'Unduh'" :preview="true" :key="'v'.$item->id" />@else — @endif</td>
                            <td>
                                @if ($canVerify && $open->status === 'pending')
                                    <select wire:model.live="checks.{{ $rid }}.check_result" class="h-9 rounded-lg border border-fite-input bg-white px-2 text-sm">
                                        <option value="met">Memenuhi</option>
                                        <option value="not_met">Tidak memenuhi</option>
                                    </select>
                                @else
                                    @if ($item->check_result) <x-ui.badge-status :status="$item->check_result === 'met' ? 'memenuhi' : 'tidak_memenuhi'" /> @else <span class="text-xs text-fite-text-secondary">Belum dicek</span> @endif
                                @endif
                            </td>
                            <td>
                                @if ($canVerify && $open->status === 'pending')
                                    <input type="checkbox" wire:model.live="checks.{{ $rid }}.needs_fix" class="size-4 accent-fite-primary" aria-label="Tandai perlu perbaikan">
                                @else
                                    {{ $item->needs_fix ? 'Ya' : '—' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                @if ($canVerify && $open->status === 'pending')
                    <div class="grid gap-4 md:grid-cols-[240px_1fr]">
                        <flux:select wire:model.live="decision" label="Keputusan">
                            <flux:select.option value="eligible">Layak</flux:select.option>
                            <flux:select.option value="needs_fix">Perlu perbaikan</flux:select.option>
                            <flux:select.option value="ineligible">Tidak layak</flux:select.option>
                        </flux:select>
                        @if ($decision !== 'eligible')
                            <flux:textarea wire:model="reason" label="Alasan (dikirim ke mahasiswa)" rows="2" placeholder="Jelaskan apa yang harus diperbaiki atau mengapa tidak layak." />
                        @endif
                    </div>
                    <p class="text-xs text-fite-text-secondary">Layak: semua syarat Memenuhi. Perlu perbaikan: centang item yang harus diunggah ulang. Tidak layak: minimal satu syarat Tidak memenuhi.</p>
                    <x-ui.button type="submit">Simpan keputusan</x-ui.button>
                @endif
            </form>
        </x-ui.card>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @foreach ($tabs as $key => $label)
                <button type="button" wire:click="$set('status', '{{ $key }}')"
                    @class(['inline-flex h-8 items-center gap-1.5 rounded-full border px-3 text-xs', 'border-fite-primary bg-fite-tint font-medium text-fite-primary-dark' => $status === $key, 'border-fite-border bg-white text-fite-text-secondary' => $status !== $key])>
                    {{ $label }} @if ($key !== 'all')<span class="text-[11px]">{{ $counts[$key] ?? 0 }}</span>@endif
                </button>
            @endforeach
        </div>
        <div class="flex gap-2">
            @if ($isBaaf)
                <div class="w-36"><flux:select wire:model.live="program" aria-label="Prodi"><flux:select.option value="">Semua prodi</flux:select.option>@foreach ($programs as $id => $code)<flux:select.option value="{{ $id }}">{{ $code }}</flux:select.option>@endforeach</flux:select></div>
            @endif
            <div class="w-64"><flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama atau NIM" aria-label="Cari" /></div>
        </div>
    </div>

    <x-ui.table :headers="array_values(array_filter(['Mahasiswa', 'NIM', $isBaaf ? 'Prodi' : null, 'Diajukan', 'Status', 'Aksi'], fn ($h) => $h !== null))" :empty="$rows->isEmpty()" empty-title="Tidak ada pendaftaran di tab ini">
        @foreach ($rows as $row)
            <tr wire:key="r-{{ $row->id }}" @class(['bg-fite-nav-active/60' => $openId === $row->id])>
                <td class="font-medium">{{ $row->student->name }}</td>
                <td>{{ $row->student->username }}</td>
                @if ($isBaaf) <td>{{ $programs[$programOf($row)] ?? '—' }}</td> @endif
                <td class="text-xs text-fite-text-secondary">{{ $row->submitted_at ? \App\Shared\Support\TanggalWib::tanggalWaktu($row->submitted_at) : '—' }}</td>
                <td><x-ui.badge-status :status="$badge[$row->status]" /></td>
                <td>
                    <x-ui.button size="sm" :variant="$row->status === 'pending' && ! $isBaaf ? 'primary' : 'ghost'" wire:click="open({{ $row->id }})">
                        {{ $row->status === 'pending' && ! $isBaaf ? 'Verifikasi' : 'Lihat' }}
                    </x-ui.button>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
    <div>{{ $rows->links() }}</div>
</div>
