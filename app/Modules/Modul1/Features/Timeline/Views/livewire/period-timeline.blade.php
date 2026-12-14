{{-- Timeline Kegiatan (FR-M01-03; Figma M15/D16/K24/B15). 12 Des 2026: Koordinator TA menyunting langsung di tabel; kolom minggu tidak ditampilkan (dihitung dari tanggal Normal buka). --}}
@php
    use App\Shared\Support\TanggalWib;
    $jendela = fn ($a, $b) => $a ? TanggalWib::pendek($a).' – '.TanggalWib::pendek($b) : '—';
    $sekarang = now(\App\Modules\Modul1\Features\Timeline\Services\WeekCalendar::TZ)->toIso8601String();
@endphp
<div class="space-y-4">
    <x-ui.page-header title="Timeline Kegiatan" :description="$period ? $programName.' · '.$period->name : 'Belum ada periode aktif.'">
        @if ($canEdit && $period)
            <x-ui.button variant="secondary" icon="arrow-up-tray" x-on:click="$dispatch('buka-modal', 'impor-timeline')">Impor .xlsx</x-ui.button>
        @endif
    </x-ui.page-header>
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif

    @if ($programs !== [] || ! $canEdit)
        <div class="flex flex-wrap gap-3">
            @if ($programs !== [])
                <flux:select wire:model.live="prodi" label="Program studi" class="max-w-[260px]">
                    <flux:select.option value="">Pilih prodi</flux:select.option>
                    @foreach ($programs as $p)<flux:select.option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</flux:select.option>@endforeach
                </flux:select>
            @endif
            @unless ($canEdit)
                <flux:select wire:model.live="tipe" label="Tipe" class="max-w-[220px]">
                    <flux:select.option value="">Semua kegiatan</flux:select.option>
                    <flux:select.option value="ta_activity">Kegiatan TA</flux:select.option>
                    <flux:select.option value="info">Info</flux:select.option>
                </flux:select>
            @endunless
        </div>
    @endif

    @if ($period && $canEdit)
        <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-timeline">
            <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
                <div>
                    <h2 id="judul-timeline" class="text-base font-semibold text-fite-heading">Daftar kegiatan</h2>
                    <p class="mt-0.5 text-[13px] text-fite-text-secondary">Urut tanggal buka dan tampil di Timeline Beranda.</p>
                </div>
                @if ($berubah)
                    <x-ui.badge-status status="belum" tone="warning">Belum disimpan</x-ui.badge-status>
                @endif
            </div>

            @if ($baris === [])
                <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Belum ada kegiatan.</p>
            @else
                <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel timeline">
                    <table data-no-number class="w-full min-w-[860px] table-fixed text-sm">
                        <thead class="bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <tr>
                                <th class="w-12 px-5 py-3">No</th>
                                <th class="px-3 py-3">Kegiatan</th>
                                <th class="w-[236px] px-3 py-3">Jendela normal</th>
                                <th class="w-[236px] px-3 py-3">Jendela tambahan <span class="font-normal text-fite-text-secondary">(opsional)</span></th>
                                <th class="w-[88px] px-4 py-3"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-fite-divider">
                            @foreach ($baris as $i => $row)
                                <tr wire:key="tl-{{ $row['id'] ?? 'baru-'.$i }}" class="align-top {{ $row['id'] === null ? 'bg-[#F0F7FF]' : '' }}">
                                    <td class="px-5 py-3"><span class="flex h-10 items-center font-semibold text-fite-text">{{ $i + 1 }}</span></td>
                                    <td class="space-y-2 px-3 py-3">
                                        <flux:input wire:model.live.blur="baris.{{ $i }}.name" value="{{ $row['name'] }}" placeholder="Nama kegiatan" aria-label="Nama kegiatan {{ $i + 1 }}" />
                                        @error("baris.$i.name")<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
                                        <div class="grid gap-2 sm:grid-cols-2">
                                            <flux:select wire:model.live="baris.{{ $i }}.activity_type" aria-label="Tipe kegiatan {{ $i + 1 }}">
                                                <flux:select.option value="ta_activity">Kegiatan TA</flux:select.option>
                                                <flux:select.option value="info">Info</flux:select.option>
                                            </flux:select>
                                            <flux:select wire:model.live="baris.{{ $i }}.stage_id" aria-label="Tahap kegiatan {{ $i + 1 }}">
                                                <flux:select.option value="">Tanpa tahap</flux:select.option>
                                                @foreach ($stages as $sid => $sn)<flux:select.option value="{{ $sid }}">{{ $sn }}</flux:select.option>@endforeach
                                            </flux:select>
                                        </div>
                                        @error("baris.$i.stage_id")<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
                                        @if ($row['id'] === null)<p class="text-xs font-medium text-fite-primary">Baru · belum disimpan</p>@endif
                                    </td>
                                    @foreach (['normal' => 'normal', 'extra' => 'tambahan'] as $jenis => $nama)
                                        <td class="px-3 py-3">
                                            <div class="grid grid-cols-[42px_1fr] items-center gap-x-2 gap-y-2">
                                                @foreach (['open' => 'Buka', 'close' => 'Tutup'] as $ujung => $label)
                                                    <span class="text-xs text-fite-text-secondary">{{ $label }}</span>
                                                    <flux:input type="date" wire:model.live="baris.{{ $i }}.{{ $jenis }}_{{ $ujung }}" value="{{ $row[$jenis.'_'.$ujung] }}" aria-label="{{ $label }} {{ $nama }} {{ $i + 1 }}" />
                                                @endforeach
                                            </div>
                                            @foreach (['open', 'close'] as $ujung)
                                                @error("baris.$i.{$jenis}_{$ujung}")<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
                                            @endforeach
                                        </td>
                                    @endforeach
                                    <td class="px-4 py-3 text-end">
                                        <div class="flex h-10 items-center justify-end">
                                            @if ($row['id'] === null)
                                                <x-ui.button size="sm" variant="ghost" wire:click="hapusBaris({{ $i }})">Batal</x-ui.button>
                                            @else
                                                <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="hapusBaris" wire:click="hapusBaris({{ $i }})" wire:confirm="Hapus kegiatan {{ $row['name'] }}?">Hapus</x-ui.button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-3 border-t border-fite-divider px-5 py-4">
                <x-ui.button variant="secondary" icon="plus" wire:click="tambahBaris">Tambah kegiatan</x-ui.button>
                <x-ui.button wire:loading.attr="disabled" wire:target="simpanTimeline" wire:click="simpanTimeline">Simpan timeline</x-ui.button>
                @if ($berubah)<span class="text-xs text-fite-text-secondary">Ada perubahan yang belum disimpan.</span>@endif
            </div>
        </section>
    @elseif ($period)
        <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
            <table data-no-number class="w-full min-w-[720px] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                    <tr>@foreach (['Kegiatan', 'Jendela normal', 'Jendela tambahan'] as $h)<th class="px-5 py-3">{{ $h }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-fite-divider">
                    @forelse ($activities as $a)
                        @php $berlangsung = $a['normal_open_at'] && $a['normal_open_at'] <= $sekarang && $sekarang <= ($a['normal_close_at'] ?? $sekarang); @endphp
                        <tr wire:key="tl-{{ $a['id'] }}" class="align-top {{ $berlangsung ? 'bg-fite-nav-active' : '' }}">
                            <td class="px-5 py-4">
                                <p class="font-medium text-fite-text">{{ $a['name'] }}@if ($berlangsung)<span class="ms-2 text-xs font-medium text-fite-primary">Berlangsung</span>@endif</p>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <x-ui.badge-status status="tipe" :tone="$a['activity_type'] === 'info' ? 'muted' : 'info'">{{ $a['activity_type'] === 'info' ? 'Info' : 'Kegiatan TA' }}</x-ui.badge-status>
                                    @if ($a['stage_name'])<x-ui.badge-status status="tipe" tone="neutral">{{ $a['stage_name'] }}</x-ui.badge-status>@endif
                                </div>
                            </td>
                            <td class="px-5 py-4">{{ $jendela($a['normal_open_at'], $a['normal_close_at']) }}</td>
                            <td class="px-5 py-4">{{ $jendela($a['extra_open_at'], $a['extra_close_at']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-8 text-center text-fite-text-secondary">Belum ada kegiatan di timeline periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-xs text-fite-text-secondary">Hanya-baca.</p>
    @endif

    @if ($canEdit)
        <x-ui.modal name="impor-timeline" title="Impor timeline (.xlsx)">
            <p class="mb-3 text-[13px] text-fite-text-secondary">Isi sesuai template agar kolomnya cocok. <a class="font-medium text-fite-primary" href="{{ route('m1.timeline.template') }}">Unduh template</a></p>
            <x-ui.unggah-berkas model="berkas" id="impor-timeline" accept=".xlsx" :maks-mb="5" />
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
                <x-ui.button wire:click="impor" wire:loading.attr="disabled" wire:target="impor,berkas" x-bind:disabled="! $wire.$get('berkas')">Impor</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
