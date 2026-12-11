{{--
    Prototipe HTML v6 #/koor/pembimbing "Penetapan & Publikasi Pembimbing" (FR-M03-04, FR-M03-06):
    Revisi 9 Des 2026: kotak alur 5 langkah dihapus; bagian ditampilkan sebagai tab berangka (Perlu validasi ·
    Siap dipublikasikan · Sudah dipublikasikan · Menunggu dosen) dengan ringkasan di atasnya.
--}}
@php
    $peran = fn (array $l) => $l['role'] === 'supervisor_1' ? 'Pembimbing Utama' : 'Pembimbing Pendamping';
@endphp
<div class="space-y-6">
    <x-ui.page-header title="Penetapan & Publikasi Pembimbing" description="Validasi dan publikasikan pembimbing kelompok TA." />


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

    {{-- Tab bagian (12 Des 2026: minimalis, garis bawah seperti tab ruang kelompok; angka merah = perlu tindakan). --}}
    @php
        $tabs = [
            'validasi' => ['Perlu validasi', $queue->count()],
            'publikasi' => ['Siap dipublikasikan', $ready->count()],
            'terbit' => ['Sudah dipublikasikan', $published->count()],
            'menunggu' => ['Menunggu tanggapan dosen', $waiting->count()],
        ];
    @endphp
    <nav class="flex gap-1 overflow-x-auto overflow-y-hidden border-b border-fite-border" role="tablist" aria-label="Bagian penetapan pembimbing">
        @foreach ($tabs as $kunci => [$label, $jumlah])
            @php
                $tindakan = $jumlah > 0 && in_array($kunci, ['validasi', 'publikasi'], true);
            @endphp
            <button type="button" role="tab" aria-selected="{{ $tab === $kunci ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $kunci }}')"
                @class([
                    '-mb-px flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm transition focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'border-fite-primary font-semibold text-fite-primary' => $tab === $kunci,
                    'border-transparent text-fite-text-secondary hover:text-fite-text' => $tab !== $kunci,
                ])>
                {{ $label }}
                <span @class([
                    'inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-none tabular-nums',
                    'bg-[#DC2626] text-white' => $tindakan,
                    'bg-fite-subtle text-fite-text-secondary' => ! $tindakan,
                ])>{{ $jumlah }}</span>
            </button>
        @endforeach
    </nav>

    {{-- Perlu validasi --}}
    @if ($tab === 'validasi')
    <section id="perlu-validasi" aria-labelledby="judul-a" class="scroll-mt-24">
        <div>
            <div>
                <h2 id="judul-a" class="sr-only">Perlu validasi</h2>
                <p class="text-[13px] text-fite-text-secondary">Tetapkan atau tolak calon Pembimbing Utama.</p>
            </div>
        </div>

        @if ($queue->isEmpty())
            <div class="mt-4 flex items-center gap-3 rounded-xl border border-dashed border-fite-input bg-white/60 px-4 py-4 text-sm text-fite-text-secondary">
                <flux:icon.check-circle class="size-5 shrink-0 text-fite-success" />
                <span>Tidak ada yang perlu divalidasi.</span>
            </div>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel perlu validasi">
                <table class="w-full min-w-[760px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th>
                            <th class="px-5 py-3">Usulan judul</th>
                            <th class="px-5 py-3">Calon pembimbing</th>
                            <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($queue as $p)
                            @php
                                $beban = $loads[$p->id];
                            @endphp
                            {{-- 12 Des 2026: ukuran huruf seragam (judul 14px, keterangan 13px), tautan proposal sejajar teks, tombol sejajar. --}}
                            <tr wire:key="validasi-{{ $p->id }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="rounded-md bg-fite-tint px-2 py-0.5 text-[13px] font-semibold text-fite-primary">{{ $names[$p->ta_group_id] ?? '—' }}</span>
                                </td>
                                <td class="min-w-72 px-5 py-4">
                                    <p class="text-sm font-medium leading-5 text-fite-text">{{ $p->title }}</p>
                                    <p class="mt-1 text-[13px] text-fite-text-secondary">{{ $p->field }}@if ($p->topic) · Topik dosen @endif</p>
                                    @if ($p->short_proposal_file_id)
                                        <div class="-ms-1.5 mt-1.5"><livewire:modul1-files::file-link :file-id="$p->short_proposal_file_id" variant="tautan" :preview="true" :key="'sv-file-'.$p->id" /></div>
                                    @endif
                                </td>
                                <td class="min-w-56 px-5 py-4">
                                    <p class="text-sm font-medium leading-5 text-fite-text">{{ $p->selector?->name }}</p>
                                    @php
                                        $satuan = $beban['per'] === 'student' ? 'mahasiswa' : 'kelompok';
                                    @endphp
                                    <span @class([
                                        'mt-1.5 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium',
                                        'bg-[#FFF7ED] text-[#C2410C]' => $beban['full'],
                                        'bg-fite-subtle text-fite-text-secondary' => ! $beban['full'],
                                    ])>
                                        <flux:icon.users variant="micro" class="size-3.5" />
                                        @if ($beban['quota'])
                                            Beban {{ $beban['load'] }}/{{ $beban['quota'] }} {{ $satuan }}{{ $beban['full'] ? ' · Kuota penuh' : '' }}
                                        @else
                                            Beban {{ $beban['load'] }} {{ $satuan }}
                                        @endif
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-ui.button size="sm" variant="secondary" x-on:click="$dispatch('buka-modal', 'tolak-{{ $p->id }}')">Tolak</x-ui.button>
                                        <x-ui.button size="sm" x-on:click="$dispatch('buka-modal', 'setujui-{{ $p->id }}')">Setujui</x-ui.button>
                                    </div>

                                    {{-- 12 Des 2026: ringkasan judul & Pembimbing Utama dalam kotak; bahasa formal; tombol "Tetapkan". --}}
                                    <x-ui.modal :name="'setujui-'.$p->id" :title="'Tetapkan pembimbing '.($names[$p->ta_group_id] ?? '')">
                                        <div class="space-y-5 whitespace-normal text-left">
                                            <dl class="space-y-3 rounded-lg border border-fite-border bg-fite-bg/60 p-4 text-sm">
                                                <div>
                                                    <dt class="text-xs text-fite-text-secondary">Judul</dt>
                                                    <dd class="mt-0.5 font-medium leading-5 text-fite-text">{{ $p->title }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs text-fite-text-secondary">Pembimbing Utama</dt>
                                                    <dd class="mt-0.5 font-medium text-fite-text">{{ $p->selector?->name }}</dd>
                                                </div>
                                            </dl>
                                            <flux:select wire:model="secondary.{{ $p->id }}" label="Pembimbing Pendamping" description="Opsional.">
                                                <flux:select.option value="">Tidak ada</flux:select.option>
                                                @foreach ($lecturers as $l)
                                                    @if ($l->id !== $p->selected_by)
                                                        <flux:select.option value="{{ $l->id }}">{{ $l->name }}</flux:select.option>
                                                    @endif
                                                @endforeach
                                            </flux:select>
                                            @if ($beban['full'])
                                                <x-ui.alert variant="warning">Kuota {{ $p->selector?->name }} penuh ({{ $beban['load'] }}/{{ $beban['quota'] }}). Isi alasan untuk tetap menetapkan.</x-ui.alert>
                                            @endif
                                            <flux:input wire:model="quotaReason.{{ $p->id }}" label="Alasan melebihi kuota" :description="$beban['full'] ? 'Wajib diisi.' : 'Diisi bila pembimbing melebihi kuota.'" />
                                        </div>
                                        <x-slot:footer>
                                            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'setujui-{{ $p->id }}')">Batal</x-ui.button>
                                            <x-ui.button wire:click="approve({{ $p->id }})" wire:loading.attr="disabled" wire:target="approve">Tetapkan</x-ui.button>
                                        </x-slot:footer>
                                    </x-ui.modal>

                                    <x-ui.modal :name="'tolak-'.$p->id" :title="'Tolak calon pembimbing '.($names[$p->ta_group_id] ?? '')">
                                        <div class="space-y-3 text-left whitespace-normal">
                                            <p class="text-sm text-fite-text-secondary">Usulan dibuka kembali untuk dosen lain. Catatan dikirim ke kelompok.</p>
                                            <flux:textarea wire:model="note" label="Catatan penolakan" placeholder="mis. Beban bimbingan dosen sudah penuh semester ini." rows="3" required />
                                        </div>
                                        <x-slot:footer>
                                            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'tolak-{{ $p->id }}')">Batal</x-ui.button>
                                            <x-ui.button variant="danger" wire:click="reject({{ $p->id }})" wire:loading.attr="disabled" wire:target="reject">Tolak</x-ui.button>
                                        </x-slot:footer>
                                    </x-ui.modal>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @endif

    {{-- Siap dipublikasikan --}}
    @if ($tab === 'publikasi')
    <section id="siap-publikasi" aria-labelledby="judul-b" class="scroll-mt-24">
        <div>
            <div>
                <h2 id="judul-b" class="sr-only">Siap dipublikasikan</h2>
                <p class="text-[13px] text-fite-text-secondary">Publikasikan pembimbing untuk memulai bimbingan.</p>
            </div>
        </div>

        @if ($ready->isEmpty())
            <div class="mt-4 flex items-center gap-3 rounded-xl border border-dashed border-fite-input bg-white/60 px-4 py-4 text-sm text-fite-text-secondary">
                <flux:icon.check-circle class="size-5 shrink-0 text-fite-success" />
                <span>Tidak ada yang menunggu publikasi.</span>
            </div>
        @else
            {{-- 12 Des 2026: gaya sama dengan tabel Perlu validasi; pembimbing ditulis dengan perannya. --}}
            <div class="mt-4 overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card"
                 x-data="{ semua: @js($ready->pluck('id')->map(fn ($id) => (string) $id)->all()) }">
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel siap dipublikasikan">
                    <table class="w-full min-w-[700px] text-sm">
                        <thead>
                            <tr class="border-b border-fite-divider text-left text-[13px] font-semibold text-fite-text">
                                <th class="w-12 py-3 ps-5 pe-2">
                                    <input type="checkbox" class="size-4 rounded border-fite-border text-fite-primary" aria-label="Pilih semua kelompok"
                                        x-bind:checked="$wire.selected.length === semua.length"
                                        x-on:change="$wire.selected = $event.target.checked ? [...semua] : []">
                                </th>
                                <th class="px-5 py-3">Kelompok</th>
                                <th class="px-5 py-3">Judul</th>
                                <th class="px-5 py-3">Pembimbing</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-fite-divider">
                            @foreach ($ready as $g)
                                <tr wire:key="siap-{{ $g->id }}" class="align-top">
                                    <td class="py-4 ps-5 pe-2">
                                        <input type="checkbox" wire:model="selected" value="{{ $g->id }}" id="pilih-{{ $g->id }}"
                                            class="mt-0.5 size-4 rounded border-fite-border text-fite-primary" aria-label="Pilih {{ $g->name }}">
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <label for="pilih-{{ $g->id }}" class="rounded-md bg-fite-tint px-2 py-0.5 text-[13px] font-semibold text-fite-primary">{{ $g->name }}</label>
                                    </td>
                                    <td class="min-w-72 px-5 py-4 text-sm font-medium leading-5 text-fite-text">{{ $g->currentTitle }}</td>
                                    <td class="min-w-56 px-5 py-4">
                                        @forelse ($supervisorsOf($g) as $l)
                                            <div @class(['mt-2' => ! $loop->first])>
                                                <p class="text-xs text-fite-text-secondary">{{ $peran($l) }}</p>
                                                <p class="text-sm font-medium leading-5 text-fite-text">{{ $l['name'] }}</p>
                                            </div>
                                        @empty
                                            <p class="text-[13px] text-fite-danger">Belum ada Pembimbing Utama</p>
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-col gap-3 border-t border-fite-divider bg-fite-bg/60 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-[13px] text-fite-text-secondary"><span class="font-semibold text-fite-text" x-text="$wire.selected.length"></span> dari {{ $ready->count() }} kelompok dipilih</p>
                    <x-ui.button wire:click="publishSelected" wire:loading.attr="disabled" wire:target="publishSelected"
                        wire:confirm="Publikasikan pembimbing kelompok terpilih? Pembimbing dan anggota akan diberi tahu."
                        x-bind:disabled="$wire.selected.length === 0">
                        <flux:icon.paper-airplane variant="micro" class="size-4" /> Publikasikan
                    </x-ui.button>
                </div>
            </div>
        @endif
    </section>

    @endif

    {{-- Sudah dipublikasikan --}}
    @if ($tab === 'terbit')
    <section aria-labelledby="judul-c">
        <div>
            <div>
                <h2 id="judul-c" class="sr-only">Sudah dipublikasikan</h2>
                <p class="text-[13px] text-fite-text-secondary">Kelompok dengan bimbingan aktif.</p>
            </div>
        </div>

        @if ($published->isEmpty())
            <div class="mt-4 flex items-center gap-3 rounded-xl border border-dashed border-fite-input bg-white/60 px-4 py-4 text-sm text-fite-text-secondary">
                <flux:icon.information-circle class="size-5 shrink-0 text-fite-text-secondary" />
                <span>Belum ada kelompok dengan pembimbing yang dipublikasikan.</span>
            </div>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel sudah dipublikasikan">
                <table class="w-full min-w-[700px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-4 py-3">Kelompok</th>
                            <th class="px-4 py-3">Judul</th>
                            <th class="px-4 py-3">Pembimbing</th>
                            <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($published as $g)
                            <tr wire:key="aktif-{{ $g->id }}">
                                <td class="px-4 py-4 font-semibold whitespace-nowrap">{{ $g->name }}</td>
                                <td class="min-w-64 px-4 py-4">{{ $g->currentTitle }}</td>
                                <td class="px-4 py-4">
                                    @foreach ($supervisorsOf($g) as $l)
                                        <p @class(['text-fite-text' => $loop->first, 'text-[13px] text-fite-text-secondary' => ! $loop->first])>{{ $l['name'] }} <span class="sr-only">({{ $peran($l) }})</span></p>
                                    @endforeach
                                </td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <x-ui.button size="sm" variant="link" :href="route('m1.groups.sessions', ['group' => $g->id])">Buka ruang</x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @endif

    {{-- Menunggu dosen memilih (prototipe v6) --}}
    @if ($tab === 'menunggu')
    <section aria-labelledby="judul-d">
        <h2 id="judul-d" class="sr-only">Menunggu tanggapan dosen</h2>
        <p class="text-[13px] text-fite-text-secondary">Usulan yang belum ditinjau dosen.</p>
        @if ($waiting->isEmpty())
            <div class="mt-4 flex items-center gap-3 rounded-xl border border-dashed border-fite-input bg-white/60 px-4 py-4 text-sm text-fite-text-secondary">
                <flux:icon.check-circle class="size-5 shrink-0 text-fite-success" />
                <span>Tidak ada usulan.</span>
            </div>
        @else
            <ul class="mt-4 divide-y divide-fite-divider rounded-xl border border-fite-border bg-white shadow-fite-card">
                @foreach ($waiting as $p)
                    <li wire:key="tunggu-{{ $p->id }}" class="flex flex-wrap items-baseline gap-x-4 gap-y-1 px-5 py-3.5 text-sm">
                        <span class="w-24 shrink-0 font-semibold text-fite-text">{{ $names[$p->ta_group_id] ?? '—' }}</span>
                        <span class="min-w-0 flex-1 text-fite-text">{{ $p->title }}
                            @if ($p->topic)<span class="ms-1 rounded-full bg-fite-tint px-2 py-0.5 text-[11px] font-semibold text-fite-primary">topik {{ $p->topic->lecturer?->name ?? 'dosen' }}</span>@endif
                        </span>
                        <span class="text-xs text-fite-text-secondary">diajukan <x-ui.waktu :at="$p->submitted_at" :absolut="false" class="inline" /></span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
    @endif
</div>
