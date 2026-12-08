{{-- Timeline Periode (FR-M01-03; Figma M15/D16/K24/B15). --}}
@php
    use App\Shared\Support\TanggalWib;
    $jendela = fn ($a, $b) => $a ? TanggalWib::pendek($a).' – '.TanggalWib::pendek($b) : '—';
@endphp
<div>
    <x-ui.page-header title="Timeline Periode" :description="$period ? ($programName.' · '.$period->name.' · minggu berjalan: ke-'.$current) : 'Belum ada periode aktif.'">
        @if ($canEdit && $period)
                <x-ui.button variant="secondary" x-on:click="$dispatch('buka-modal', 'impor-timeline')">Impor .xlsx</x-ui.button>
                <x-ui.button wire:loading.attr="disabled" wire:target="tambah" wire:click="tambah">Tambah kegiatan</x-ui.button>
        @endif
    </x-ui.page-header>
    @if ($notice !== '')<x-ui.alert variant="success" class="mb-4">{{ $notice }}</x-ui.alert>@endif

    <div class="mb-4 flex flex-wrap gap-3">
        @if ($programs !== [])
            <flux:select wire:model.live="prodi" label="Program studi" class="max-w-[260px]">
                <flux:select.option value="">Pilih prodi</flux:select.option>
                @foreach ($programs as $p)<flux:select.option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</flux:select.option>@endforeach
            </flux:select>
        @endif
        <flux:select wire:model.live="tipe" label="Tipe" class="max-w-[220px]">
            <flux:select.option value="">Semua kegiatan</flux:select.option>
            <flux:select.option value="ta_activity">Kegiatan TA</flux:select.option>
            <flux:select.option value="info">Info</flux:select.option>
        </flux:select>
    </div>

    @if ($period)
        <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
            <table class="w-full min-w-[860px] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary">
                    <tr>@foreach (['Minggu', 'Tanggal minggu', 'Kegiatan', 'Jendela normal', 'Jendela tambahan'] as $h)<th class="p-4 font-medium">{{ $h }}</th>@endforeach @if ($canEdit)<th class="p-4"></th>@endif</tr>
                </thead>
                <tbody>
                    @forelse ($activities as $a)
                        @php($w = $weeks[$a['week_number']] ?? null)
                        <tr wire:key="tl-{{ $a['id'] }}" @class(['border-t border-fite-border align-top', 'bg-fite-nav-active' => $a['week_number'] === $current])>
                            <td class="p-4 text-end font-semibold">{{ $a['week_number'] }}@if ($a['week_number'] === $current)<span class="block text-xs font-medium text-fite-primary">Berlangsung</span>@endif</td>
                            <td class="p-4 text-xs text-fite-text-secondary">{{ $w ? TanggalWib::pendek($w['start']).' – '.TanggalWib::pendek($w['end']) : '—' }}</td>
                            <td class="p-4">
                                <p class="font-medium text-fite-text">{{ $a['name'] }}</p>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <x-ui.badge-status status="tipe" :tone="$a['activity_type'] === 'info' ? 'muted' : 'info'">{{ $a['activity_type'] === 'info' ? 'Info' : 'Kegiatan TA' }}</x-ui.badge-status>
                                    @if ($a['stage_name'])<x-ui.badge-status status="tipe" tone="neutral">{{ $a['stage_name'] }}</x-ui.badge-status>@endif
                                </div>
                            </td>
                            <td class="p-4">{{ $jendela($a['normal_open_at'], $a['normal_close_at']) }}</td>
                            <td class="p-4">{{ $jendela($a['extra_open_at'], $a['extra_close_at']) }}</td>
                            @if ($canEdit)
                                <td class="whitespace-nowrap p-4 text-end">
                                    <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="ubah" wire:click="ubah({{ $a['id'] }})">Ubah</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="hapus" wire:click="hapus({{ $a['id'] }})" wire:confirm="Hapus kegiatan ini dari timeline?">Hapus</x-ui.button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-fite-text-secondary">Belum ada kegiatan di timeline periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-fite-text-secondary">@unless ($canEdit)Hanya-baca. @endunless Minggu ke-N dihitung dari tanggal mulai periode ({{ TanggalWib::pendek($period->startDate) }}). Jendela tanpa tanggal mengikuti rentang minggunya.</p>
    @endif

    @if ($canEdit)
        <x-ui.modal name="kegiatan" :title="$editId ? 'Ubah kegiatan' : 'Tambah kegiatan'" width="max-w-[640px]">
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2"><flux:input wire:model="form.name" label="Nama kegiatan" /></div>
                <flux:select wire:model="form.activity_type" label="Tipe">
                    <flux:select.option value="ta_activity">Kegiatan TA</flux:select.option>
                    <flux:select.option value="info">Info</flux:select.option>
                </flux:select>
                <flux:input type="number" min="0" max="52" wire:model="form.week_number" label="Minggu ke" />
                <div class="sm:col-span-2">
                    <flux:select wire:model="form.stage_id" label="Tahap (opsional)">
                        <flux:select.option value="">Tidak terkait tahap</flux:select.option>
                        @foreach ($stages as $id => $n)<flux:select.option value="{{ $id }}">{{ $n }}</flux:select.option>@endforeach
                    </flux:select>
                </div>
                <flux:input type="datetime-local" wire:model="form.normal_open_at" label="Buka normal (WIB)" />
                <flux:input type="datetime-local" wire:model="form.normal_close_at" label="Tutup normal (WIB)" />
                <flux:input type="datetime-local" wire:model="form.extra_open_at" label="Buka tambahan" />
                <flux:input type="datetime-local" wire:model="form.extra_close_at" label="Tutup tambahan" />
            </div>
            @foreach (['form.name', 'form.week_number', 'form.activity_type', 'form.stage_id', 'form.normal_close_at', 'form.extra_open_at', 'form.extra_close_at'] as $k)
                @error($k)<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
            @endforeach
            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'kegiatan')">Batal</x-ui.button>
                <x-ui.button wire:loading.attr="disabled" wire:target="simpan" wire:click="simpan">Simpan</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
        <x-ui.modal name="impor-timeline" title="Impor timeline (.xlsx)">
            <p class="mb-3 text-[13px] text-fite-text-secondary">Kolom: nama_kegiatan, tipe, minggu, tahap, buka_normal, tutup_normal, buka_tambahan, tutup_tambahan. <a class="font-medium text-fite-primary" href="{{ route('m1.timeline.template') }}">Unduh template</a></p>
            <input type="file" wire:model="berkas" accept=".xlsx" class="block w-full text-sm">
            @error('berkas')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
            <div class="mt-3 flex gap-4 text-sm">
                <label class="flex items-center gap-2"><input type="radio" wire:model="mode" value="append" class="accent-fite-primary"> Tambahkan</label>
                <label class="flex items-center gap-2"><input type="radio" wire:model="mode" value="replace" class="accent-fite-primary"> Ganti seluruh timeline</label>
            </div>
            @if ($ditolak !== [])
                <div class="mt-3 max-h-40 overflow-y-auto rounded-lg bg-[#FFF1F2] px-3 py-2 text-xs text-[#9F1239]">
                    @foreach ($ditolak as $r)<p>Baris {{ $r['row'] }}: {{ implode('; ', $r['reasons']) }}</p>@endforeach
                </div>
            @endif
            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'impor-timeline')">Tutup</x-ui.button>
                <x-ui.button wire:click="impor" wire:loading.attr="disabled" wire:target="impor,berkas">Impor</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
