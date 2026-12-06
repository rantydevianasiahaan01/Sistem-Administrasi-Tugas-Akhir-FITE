{{-- Pengaturan › Komponen & Skala Nilai (FR-M01-06, FR-M01-07). Dibaca Modul 2 lewat snapshot konfigurasi kelompok. --}}
@php
    $fmt = fn ($v) => str_replace('.', ',', rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'));
    $tabs = ['komponen' => 'Komponen nilai', 'skala' => 'Skala nilai', 'klasifikasi' => 'Klasifikasi hasil'];
@endphp
<div class="space-y-5">
    <x-ui.page-header title="Komponen & Skala Nilai" :description="$program->code.' · '.($period?->name ?? '').' · perubahan menaikkan versi konfigurasi; kelompok yang sudah terbentuk tetap memakai snapshot-nya.'" />

    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif
    @error('aksi')<x-ui.alert variant="danger">{{ $message }}</x-ui.alert>@enderror
    @unless ($canEdit)<x-ui.alert variant="info">Anda melihat konfigurasi ini (hanya baca).</x-ui.alert>@endunless

    <nav class="flex gap-1 overflow-x-auto border-b border-fite-border" role="tablist">
        @foreach ($tabs as $k => $l)
            <button type="button" role="tab" wire:click="$set('tab', '{{ $k }}')" @if ($tab === $k) aria-selected="true" @endif
                @class(['-mb-px h-12 shrink-0 whitespace-nowrap border-b-2 px-4 text-sm', 'border-fite-primary font-semibold text-fite-primary' => $tab === $k, 'border-transparent text-fite-text-secondary hover:text-fite-text' => $tab !== $k])>{{ $l }}</button>
        @endforeach
    </nav>

    @if ($tab === 'komponen')
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex gap-2">
                @foreach ($phases as $k => $l)
                    <x-ui.button size="sm" :variant="$fase === $k ? 'primary' : 'secondary'" wire:click="$set('fase', '{{ $k }}')">Fase {{ $l }}</x-ui.button>
                @endforeach
            </div>
            @if ($canEdit)<x-ui.button wire:click="bukaKomponen" icon="plus">Tambah komponen</x-ui.button>@endif
        </div>

        <div class="rounded-xl border border-fite-border bg-white p-4 shadow-fite-card">
            <p class="text-sm font-semibold text-fite-text">Pemeriksaan bobot</p>
            <ul class="mt-2 space-y-1 text-[13px]">
                @foreach ($checks as $c)
                    <li @class(['text-[#166534]' => $c['ok'], 'text-fite-danger' => ! $c['ok']])>{{ $c['ok'] ? '✓' : '✕' }} {{ $c['message'] }}{{ $c['ok'] ? '' : ' (harus 100%)' }}</li>
                @endforeach
            </ul>
        </div>

        <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card">
            <table class="w-full min-w-[860px] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary">
                    <tr>@foreach (['Komponen', 'Bobot', 'Penanggung jawab', 'Porsi penilai', 'Rubrik', ''] as $h)<th class="p-4 font-medium">{{ $h }}</th>@endforeach</tr>
                </thead>
                <tbody>
                    @forelse ($top as $p)
                        @foreach ([$p, ...($children[$p->id] ?? collect())->all()] as $c)
                            <tr class="border-t border-fite-border align-top" wire:key="komp-{{ $c->id }}">
                                <td @class(['p-4', 'ps-10' => $c->parent_id])>
                                    <span @class(['text-fite-text', 'font-semibold' => ! $c->parent_id])>{{ $c->parent_id ? '↳ ' : '' }}{{ $c->name }}</span>
                                </td>
                                <td class="p-4">{{ $fmt($c->weight) }}%</td>
                                <td class="p-4">{{ $roles[$c->responsible_role] ?? $c->responsible_role }}</td>
                                <td class="p-4 text-[13px]">{{ $c->shares->map(fn ($s) => ($roles[$s->assessor_role] ?? $s->assessor_role).' '.$fmt($s->share).'%')->join(' · ') ?: '—' }}</td>
                                <td class="p-4 text-[13px]">
                                    @if ($c->rubric)
                                        {{ count($c->rubric) }} kriteria
                                        <div class="text-xs text-fite-text-secondary">{{ collect($c->rubric)->map(fn ($r) => $r['label'].' ('.$fmt($r['max_score']).')')->join(' · ') }}</div>
                                    @else — @endif
                                </td>
                                <td class="whitespace-nowrap p-4 text-right">
                                    @if ($canEdit)
                                        @unless ($c->parent_id)<x-ui.button size="sm" variant="ghost" wire:click="bukaKomponen(null, {{ $c->id }})">+ Sub</x-ui.button>@endunless
                                        <x-ui.button size="sm" variant="ghost" wire:click="bukaKomponen({{ $c->id }})">Ubah</x-ui.button>
                                        <x-ui.button size="sm" variant="ghost-danger" wire:click="hapusKomponen({{ $c->id }})" wire:confirm="Hapus komponen {{ $c->name }}{{ $c->parent_id ? '' : ' beserta sub-komponennya' }}?">Hapus</x-ui.button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-fite-text-secondary">Belum ada komponen nilai fase {{ $phases[$fase] }}. Contoh: Nilai Pembimbing 40%, Nilai Penguji 60%.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'skala')
        <p class="text-[13px] text-fite-text-secondary">Rentang 0–100 tanpa celah atau tumpang tindih (mis. A 80–100, AB 75–79,99). Tandai satu huruf sebagai batas lulus minimum.</p>
        @error('scales')<x-ui.alert variant="danger">{{ $message }}</x-ui.alert>@enderror
        <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary">
                    <tr>@foreach (['Huruf', 'Bobot (0–4)', 'Nilai min', 'Nilai maks', 'Batas lulus minimum', 'Maks. jendela tambahan', ''] as $h)<th class="p-3 font-medium">{{ $h }}</th>@endforeach</tr>
                </thead>
                <tbody>
                    @foreach ($scales as $i => $s)
                        <tr class="border-t border-fite-border" wire:key="skala-{{ $i }}">
                            <td class="p-3"><input wire:model="scales.{{ $i }}.letter" class="h-9 w-20 rounded-lg border border-fite-input px-2" aria-label="Huruf" @disabled(! $canEdit)></td>
                            <td class="p-3"><input wire:model="scales.{{ $i }}.grade_point" class="h-9 w-24 rounded-lg border border-fite-input px-2" inputmode="decimal" aria-label="Bobot" @disabled(! $canEdit)></td>
                            <td class="p-3"><input wire:model="scales.{{ $i }}.min_score" class="h-9 w-24 rounded-lg border border-fite-input px-2" inputmode="decimal" aria-label="Nilai minimum" @disabled(! $canEdit)></td>
                            <td class="p-3"><input wire:model="scales.{{ $i }}.max_score" class="h-9 w-24 rounded-lg border border-fite-input px-2" inputmode="decimal" aria-label="Nilai maksimum" @disabled(! $canEdit)></td>
                            <td class="p-3"><input type="radio" name="lulus" class="size-5 accent-fite-primary" @checked($s['is_min_pass']) wire:click="tandaiLulus({{ $i }})" aria-label="Batas lulus minimum" @disabled(! $canEdit)></td>
                            <td class="p-3"><input type="checkbox" class="size-5 accent-fite-primary" wire:model="scales.{{ $i }}.is_max_extra_window" aria-label="Maksimum jendela tambahan" @disabled(! $canEdit)></td>
                            <td class="p-3 text-right">@if ($canEdit)<x-ui.button size="sm" variant="ghost-danger" wire:click="hapusSkala({{ $i }})">Hapus</x-ui.button>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($canEdit)
            <div class="flex gap-3">
                <x-ui.button variant="secondary" wire:click="tambahSkala" icon="plus">Tambah baris</x-ui.button>
                <x-ui.button wire:click="simpanSkala">Simpan skala nilai</x-ui.button>
            </div>
        @endif
    @endif

    @if ($tab === 'klasifikasi')
        <p class="text-[13px] text-fite-text-secondary">Pilihan keputusan sidang di berita acara (mis. Lulus tanpa revisi, Lulus dengan revisi, Tidak lulus). Urutan baris = urutan tampil.</p>
        @error('classes')<x-ui.alert variant="danger">{{ $message }}</x-ui.alert>@enderror
        <div class="space-y-3">
            @foreach ($classes as $i => $c)
                <div class="grid gap-3 rounded-xl border border-fite-border bg-white p-4 shadow-fite-card md:grid-cols-[1fr_2fr_auto]" wire:key="kls-{{ $i }}">
                    <flux:input wire:model="classes.{{ $i }}.name" label="Nama" :disabled="! $canEdit" />
                    <flux:input wire:model="classes.{{ $i }}.description" label="Keterangan (opsional)" :disabled="! $canEdit" />
                    @if ($canEdit)<div class="flex items-end"><x-ui.button size="sm" variant="ghost-danger" wire:click="hapusKlasifikasi({{ $i }})">Hapus</x-ui.button></div>@endif
                </div>
            @endforeach
        </div>
        @if ($canEdit)
            <div class="flex gap-3">
                <x-ui.button variant="secondary" wire:click="tambahKlasifikasi" icon="plus">Tambah klasifikasi</x-ui.button>
                <x-ui.button wire:click="simpanKlasifikasi">Simpan klasifikasi</x-ui.button>
            </div>
        @endif
    @endif

    <x-ui.modal name="komponen" :title="$compId ? 'Ubah komponen nilai' : ($compParent ? 'Tambah sub-komponen' : 'Tambah komponen nilai')" width="max-w-[680px]">
        <div class="max-h-[65vh] space-y-4 overflow-y-auto pe-1">
            <p class="text-xs text-fite-text-secondary">Fase {{ $phases[$fase] }}{{ $compParent ? ' · sub-komponen' : '' }}</p>
            <div class="grid gap-3 md:grid-cols-[2fr_1fr]">
                <flux:input wire:model="compName" label="Nama komponen" placeholder="mis. Nilai Pembimbing" />
                <flux:input wire:model="compWeight" label="Bobot (%)" inputmode="decimal" />
            </div>
            @error('comp_name')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
            @error('comp_weight')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
            <flux:select wire:model="compRole" label="Penanggung jawab">
                @foreach ($roles as $k => $l)<flux:select.option value="{{ $k }}">{{ $l }}</flux:select.option>@endforeach
            </flux:select>
            <div>
                <p class="mb-1 text-sm font-medium text-fite-text">Porsi penilai (total 100%)</p>
                @foreach ($compShares as $i => $s)
                    <div class="mb-2 flex items-center gap-2" wire:key="porsi-{{ $i }}">
                        <select wire:model="compShares.{{ $i }}.assessor_role" class="h-9 flex-1 rounded-lg border border-fite-input px-2 text-sm" aria-label="Peran penilai">
                            @foreach ($roles as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                        </select>
                        <input wire:model="compShares.{{ $i }}.share" class="h-9 w-24 rounded-lg border border-fite-input px-2 text-sm" inputmode="decimal" aria-label="Porsi %">
                        <span class="text-sm">%</span>
                        <x-ui.button size="sm" variant="ghost-danger" wire:click="hapusPorsi({{ $i }})">Hapus</x-ui.button>
                    </div>
                @endforeach
                <x-ui.button size="sm" variant="link" wire:click="tambahPorsi">+ Tambah penilai</x-ui.button>
                @error('comp_shares')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <p class="mb-1 text-sm font-medium text-fite-text">Rubrik (opsional, total skor maksimum 100)</p>
                @foreach ($compRubric as $i => $r)
                    <div class="mb-2 grid grid-cols-[1fr_1.4fr_90px_auto] items-center gap-2" wire:key="rubrik-{{ $i }}">
                        <input wire:model="compRubric.{{ $i }}.label" class="h-9 rounded-lg border border-fite-input px-2 text-sm" placeholder="Kriteria" aria-label="Kriteria">
                        <input wire:model="compRubric.{{ $i }}.description" class="h-9 rounded-lg border border-fite-input px-2 text-sm" placeholder="Keterangan" aria-label="Keterangan">
                        <input wire:model="compRubric.{{ $i }}.max_score" class="h-9 rounded-lg border border-fite-input px-2 text-sm" inputmode="decimal" placeholder="Maks" aria-label="Skor maksimum">
                        <x-ui.button size="sm" variant="ghost-danger" wire:click="hapusKriteria({{ $i }})">Hapus</x-ui.button>
                    </div>
                @endforeach
                <x-ui.button size="sm" variant="link" wire:click="tambahKriteria">+ Tambah kriteria</x-ui.button>
                @error('comp_rubric')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
            </div>
            @error('comp_parent_id')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'komponen')">Batal</x-ui.button>
            <x-ui.button wire:click="simpanKomponen">Simpan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
