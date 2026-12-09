{{--
    Prototipe HTML v6 #/koor/pembimbing "Penetapan & Publikasi Pembimbing" (FR-M03-04, FR-M03-06):
    Revisi 9 Des 2026: kotak alur 5 langkah dihapus; bagian ditampilkan sebagai tab berangka (Perlu validasi ·
    Siap dipublikasikan · Sudah dipublikasikan · Menunggu dosen) dengan ringkasan di atasnya.
--}}
@php
    $peran = fn (array $l) => $l['role'] === 'supervisor_1' ? 'Pembimbing 1' : 'Pembimbing 2';
@endphp
<div class="space-y-8">
    <x-ui.page-header title="Penetapan & Publikasi Pembimbing" description="Validasi dosen yang memilih usulan judul, lalu publikasikan agar bimbingan aktif." />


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

    {{-- Tab bagian --}}
    @php
        $tabs = [
            'validasi' => ['Perlu validasi', $queue->count(), 'clipboard-document-check', 'Dosen sudah memilih usulan'],
            'publikasi' => ['Siap dipublikasikan', $ready->count(), 'megaphone', 'Pembimbing sudah disetujui'],
            'terbit' => ['Sudah dipublikasikan', $published->count(), 'check-badge', 'Bimbingan aktif'],
            'menunggu' => ['Menunggu dosen', $waiting->count(), 'clock', 'Usulan belum diambil dosen'],
        ];
    @endphp
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4" role="tablist" aria-label="Bagian penetapan pembimbing">
        @foreach ($tabs as $kunci => [$label, $jumlah, $ikon, $ket])
            <button type="button" role="tab" aria-selected="{{ $tab === $kunci ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $kunci }}')"
                @class([
                    'flex items-center gap-3 rounded-xl border p-3.5 text-start transition focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'border-fite-primary bg-fite-tint shadow-fite-card' => $tab === $kunci,
                    'border-fite-border bg-white hover:border-fite-primary/40 hover:bg-fite-subtle' => $tab !== $kunci,
                ])>
                <span @class(['flex size-10 shrink-0 items-center justify-center rounded-xl', 'bg-fite-primary text-white' => $tab === $kunci, 'bg-fite-subtle text-fite-text-secondary' => $tab !== $kunci])>
                    <flux:icon :name="$ikon" class="size-5" />
                </span>
                <span class="min-w-0">
                    <span class="flex items-baseline gap-1.5">
                        <span class="text-xl font-semibold tabular-nums text-fite-heading">{{ $jumlah }}</span>
                        @if ($jumlah > 0 && in_array($kunci, ['validasi', 'publikasi'], true))<span class="size-2 rounded-full bg-[#F97316]" aria-hidden="true"></span>@endif
                    </span>
                    <span @class(['block truncate text-[13px] font-semibold', 'text-fite-primary-dark' => $tab === $kunci, 'text-fite-text' => $tab !== $kunci])>{{ $label }}</span>
                    <span class="block truncate text-[11.5px] text-fite-text-secondary">{{ $ket }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Perlu validasi --}}
    @if ($tab === 'validasi')
    <section id="perlu-validasi" aria-labelledby="judul-a" class="scroll-mt-24">
        <div>
            <div>
                <h2 id="judul-a" class="text-[17px] font-semibold text-fite-text">Perlu validasi</h2>
                <p class="text-[13px] text-fite-text-secondary">Dosen sudah memilih usulan. Setujui untuk menjadikannya Pembimbing Utama, atau tolak agar usulan terbuka lagi untuk dosen lain.</p>
            </div>
        </div>

        @if ($queue->isEmpty())
            <div class="mt-4 flex items-center gap-3 rounded-xl border border-dashed border-fite-input bg-white/60 px-4 py-4 text-sm text-fite-text-secondary">
                <flux:icon.check-circle class="size-5 shrink-0 text-fite-success" />
                <span>Tidak ada yang perlu divalidasi. Usulan muncul di sini setelah dosen menekan <strong class="text-fite-text">Ambil</strong> pada usulan judul kelompok.</span>
            </div>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel perlu validasi">
                <table class="w-full min-w-[760px] text-sm" data-no-number>
                    <thead>
                        <tr class="border-b border-fite-divider text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-4 py-3">Kelompok</th>
                            <th class="px-4 py-3">Usulan judul</th>
                            <th class="px-4 py-3">Dipilih oleh</th>
                            <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($queue as $p)
                            @php($beban = $loads[$p->id])
                            <tr wire:key="validasi-{{ $p->id }}" class="align-top">
                                <td class="px-4 py-4 font-semibold whitespace-nowrap">{{ $names[$p->ta_group_id] ?? '—' }}</td>
                                <td class="min-w-64 px-4 py-4">
                                    <p class="font-medium text-fite-text">{{ $p->title }}</p>
                                    <p class="text-[13px] text-fite-text-secondary">{{ $p->field }}@if ($p->topic) · topik dosen @endif</p>
                                    @if ($p->short_proposal_file_id)
                                        <div class="mt-1 text-[13px]"><livewire:modul1-files::file-link :file-id="$p->short_proposal_file_id" variant="tautan" :preview="true" :key="'sv-file-'.$p->id" /></div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <p class="text-fite-text">{{ $p->selector?->name }}</p>
                                    @if ($beban['quota'])
                                        <p @class(['text-xs', 'font-medium text-[#C2410C]' => $beban['full'], 'text-fite-text-secondary' => ! $beban['full']])>
                                            beban {{ $beban['load'] }}/{{ $beban['quota'] }}{{ $beban['per'] === 'student' ? ' mahasiswa' : '' }}@if ($beban['full']) · kuota penuh @endif
                                        </p>
                                    @else
                                        <p class="text-xs text-fite-text-secondary">beban {{ $beban['load'] }} kelompok</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right">
                                    <x-ui.button size="sm" x-on:click="$dispatch('buka-modal', 'setujui-{{ $p->id }}')">Setujui</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" class="!text-fite-danger" x-on:click="$dispatch('buka-modal', 'tolak-{{ $p->id }}')">Tolak</x-ui.button>

                                    <x-ui.modal :name="'setujui-'.$p->id" :title="'Setujui pembimbing '.($names[$p->ta_group_id] ?? '')">
                                        <div class="space-y-4 text-left whitespace-normal">
                                            <p><strong>{{ $p->selector?->name }}</strong> akan ditetapkan sebagai <strong>Pembimbing 1</strong> untuk “{{ $p->title }}”.</p>
                                            <flux:select wire:model="secondary.{{ $p->id }}" label="Pembimbing 2 (opsional)">
                                                <flux:select.option value="">Tanpa Pembimbing 2</flux:select.option>
                                                @foreach ($lecturers as $l)
                                                    @if ($l->id !== $p->selected_by)
                                                        <flux:select.option value="{{ $l->id }}">{{ $l->name }}</flux:select.option>
                                                    @endif
                                                @endforeach
                                            </flux:select>
                                            @if ($beban['full'])
                                                <x-ui.alert variant="warning">Kuota bimbingan {{ $p->selector?->name }} sudah penuh ({{ $beban['load'] }}/{{ $beban['quota'] }}). Isi alasan untuk tetap menetapkan.</x-ui.alert>
                                            @endif
                                            <flux:input wire:model="quotaReason.{{ $p->id }}" label="Alasan melebihi kuota{{ $beban['full'] ? '' : ' (bila perlu)' }}" />
                                        </div>
                                        <x-slot:footer>
                                            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'setujui-{{ $p->id }}')">Batal</x-ui.button>
                                            <x-ui.button wire:click="approve({{ $p->id }})" wire:loading.attr="disabled" wire:target="approve">Setujui</x-ui.button>
                                        </x-slot:footer>
                                    </x-ui.modal>

                                    <x-ui.modal :name="'tolak-'.$p->id" :title="'Tolak pilihan dosen '.($names[$p->ta_group_id] ?? '')">
                                        <div class="space-y-3 text-left whitespace-normal">
                                            <p>Usulan “{{ $p->title }}” akan kembali terbuka untuk dosen lain. Kelompok menerima catatan Anda.</p>
                                            <flux:textarea wire:model="note" label="Catatan penolakan" rows="3" required />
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
                <h2 id="judul-b" class="text-[17px] font-semibold text-fite-text">Siap dipublikasikan</h2>
                <p class="text-[13px] text-fite-text-secondary">Pembimbing sudah disetujui. Publikasikan agar peran pembimbing aktif, kelompok masuk tahap (c), dan bimbingan dimulai.</p>
            </div>
        </div>

        @if ($ready->isEmpty())
            <div class="mt-4 flex items-center gap-3 rounded-xl border border-dashed border-fite-input bg-white/60 px-4 py-4 text-sm text-fite-text-secondary">
                <flux:icon.check-circle class="size-5 shrink-0 text-fite-success" />
                <span>Tidak ada yang menunggu publikasi. Kelompok muncul di sini setelah pembimbingnya disetujui pada langkah A.</span>
            </div>
        @else
            <div class="mt-4 rounded-xl border border-fite-primary bg-white shadow-fite-card"
                 x-data="{ semua: @js($ready->pluck('id')->map(fn ($id) => (string) $id)->all()) }">
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel siap dipublikasikan">
                    <table class="w-full min-w-[700px] text-sm" data-no-number>
                        <thead>
                            <tr class="border-b border-fite-divider text-left text-[13px] font-semibold text-fite-text">
                                <th class="w-12 px-4 py-3">
                                    <input type="checkbox" class="size-5 rounded border-fite-border text-fite-primary" aria-label="Pilih semua kelompok"
                                        x-bind:checked="$wire.selected.length === semua.length"
                                        x-on:change="$wire.selected = $event.target.checked ? [...semua] : []">
                                </th>
                                <th class="px-4 py-3">Kelompok</th>
                                <th class="px-4 py-3">Judul</th>
                                <th class="px-4 py-3">Pembimbing</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-fite-divider">
                            @foreach ($ready as $g)
                                <tr wire:key="siap-{{ $g->id }}">
                                    <td class="px-4 py-4">
                                        <input type="checkbox" wire:model="selected" value="{{ $g->id }}" id="pilih-{{ $g->id }}"
                                            class="size-5 rounded border-fite-border text-fite-primary" aria-label="Pilih {{ $g->name }}">
                                    </td>
                                    <td class="px-4 py-4 font-semibold whitespace-nowrap"><label for="pilih-{{ $g->id }}">{{ $g->name }}</label></td>
                                    <td class="min-w-64 px-4 py-4">{{ $g->currentTitle }}</td>
                                    <td class="px-4 py-4">
                                        @forelse ($supervisorsOf($g) as $l)
                                            <p @class(['text-fite-text' => $loop->first, 'text-[13px] text-fite-text-secondary' => ! $loop->first])>{{ $l['name'] }} <span class="sr-only">({{ $peran($l) }})</span></p>
                                        @empty
                                            <p class="text-[13px] text-fite-danger">Belum ada Pembimbing 1</p>
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-fite-divider px-4 py-3">
                    <p class="text-[13px] text-fite-text-secondary"><span x-text="$wire.selected.length"></span> dari {{ $ready->count() }} kelompok dipilih</p>
                    <x-ui.button wire:click="publishSelected" wire:loading.attr="disabled" wire:target="publishSelected"
                        wire:confirm="Publikasikan pembimbing kelompok terpilih? Pembimbing dan anggota akan diberi tahu dan bimbingan langsung aktif."
                        x-bind:disabled="$wire.selected.length === 0">
                        <flux:icon.check class="size-4" /> Publikasikan pembimbing terpilih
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
                <h2 id="judul-c" class="text-[17px] font-semibold text-fite-text">Sudah dipublikasikan</h2>
                <p class="text-[13px] text-fite-text-secondary">Kelompok dengan bimbingan aktif. Buka ruang kelompok untuk melihat jadwal, MoM, dan LA.</p>
            </div>
        </div>

        @if ($published->isEmpty())
            <div class="mt-4 flex items-center gap-3 rounded-xl border border-dashed border-fite-input bg-white/60 px-4 py-4 text-sm text-fite-text-secondary">
                <flux:icon.information-circle class="size-5 shrink-0 text-fite-text-secondary" />
                <span>Belum ada kelompok dengan pembimbing yang dipublikasikan.</span>
            </div>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel sudah dipublikasikan">
                <table class="w-full min-w-[700px] text-sm" data-no-number>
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
        <h2 id="judul-d" class="text-[17px] font-semibold text-fite-text">Menunggu dosen memilih</h2>
        <p class="text-[13px] text-fite-text-secondary">Usulan judul yang sudah dikirim kelompok, tetapi belum diambil dosen mana pun.</p>
        @if ($waiting->isEmpty())
            <div class="mt-4 flex items-center gap-3 rounded-xl border border-dashed border-fite-input bg-white/60 px-4 py-4 text-sm text-fite-text-secondary">
                <flux:icon.check-circle class="size-5 shrink-0 text-fite-success" />
                <span>Tidak ada usulan yang menunggu dosen.</span>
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
