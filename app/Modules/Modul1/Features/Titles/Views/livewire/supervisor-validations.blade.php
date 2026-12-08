{{--
    Prototipe HTML v6 #/koor/pembimbing "Penetapan & Publikasi Pembimbing" (FR-M03-04, FR-M03-06):
    alur 5 langkah · A. Perlu validasi · B. Siap dipublikasikan (centang + publikasi massal) · C. Sudah dipublikasikan.
--}}
@php
    $langkah = [
        [1, 'Buat kelompok', null, false, route('m1.groups.index')],
        [2, 'Publikasikan kelompok', null, false, route('m1.groups.index')],
        [3, 'Dosen memilih usulan', $flow['menunggu'] ? $flow['menunggu'].' menunggu' : null, false, null],
        [4, 'Validasi pembimbing', $flow['validasi'] ? $flow['validasi'].' perlu validasi' : null, true, '#perlu-validasi'],
        [5, 'Publikasikan pembimbing', $flow['siap'] ? $flow['siap'].' siap' : null, true, '#siap-publikasi'],
    ];
    $peran = fn (array $l) => $l['role'] === 'supervisor_1' ? 'Pembimbing 1' : 'Pembimbing 2';
@endphp
<div class="space-y-8">
    <x-ui.page-header title="Penetapan & Publikasi Pembimbing" description="Validasi dosen yang memilih usulan judul, lalu publikasikan agar bimbingan aktif." />

    {{-- Alur 5 langkah --}}
    <ol class="grid grid-cols-2 gap-2 md:grid-cols-5" aria-label="Alur kelompok dan pembimbing">
        @foreach ($langkah as [$n, $label, $chip, $aktif, $href])
            <li>
                <a @if ($href) href="{{ $href }}" @if (! str_starts_with($href, '#')) wire:navigate @endif @endif @class([
                    'block h-full min-h-11 rounded-lg border px-3 py-2.5',
                    'border-fite-primary bg-[#EEF5FD]' => $aktif,
                    'border-fite-border bg-white hover:bg-fite-subtle' => ! $aktif,
                ]) @if ($n === 4) aria-current="step" @endif>
                    <span class="flex items-center gap-2">
                        <span @class(['flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold', 'bg-fite-primary text-white' => $aktif, 'bg-fite-subtle text-fite-text-secondary' => ! $aktif])>{{ $n }}</span>
                        <span @class(['text-[13px]', 'font-semibold text-fite-primary-dark' => $aktif, 'text-fite-text' => ! $aktif])>{{ $label }}</span>
                    </span>
                    @if ($chip)
                        <span class="ms-8 mt-1 inline-flex rounded-full bg-[#FFF1F2] px-2 py-0.5 text-[11px] font-semibold text-[#BE123C]">{{ $chip }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ol>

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

    {{-- A. Perlu validasi --}}
    <section id="perlu-validasi" aria-labelledby="judul-a" class="scroll-mt-24">
        <div class="flex items-start gap-3">
            <span @class(['flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold', 'bg-fite-primary text-white' => $queue->isNotEmpty(), 'bg-fite-subtle text-fite-text-secondary' => $queue->isEmpty()])>A</span>
            <div>
                <h2 id="judul-a" class="flex items-center gap-2 text-[19px] font-semibold text-fite-text">
                    Perlu validasi
                    @if ($queue->isNotEmpty())<span class="rounded-full bg-[#FFF1F2] px-2 py-0.5 text-xs font-semibold text-[#BE123C]">{{ $queue->count() }}</span>@endif
                </h2>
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

    {{-- B. Siap dipublikasikan --}}
    <section id="siap-publikasi" aria-labelledby="judul-b" class="scroll-mt-24">
        <div class="flex items-start gap-3">
            <span @class(['flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold', 'bg-fite-primary text-white' => $ready->isNotEmpty(), 'bg-fite-subtle text-fite-text-secondary' => $ready->isEmpty()])>B</span>
            <div>
                <h2 id="judul-b" class="flex items-center gap-2 text-[19px] font-semibold text-fite-text">
                    Siap dipublikasikan
                    @if ($ready->isNotEmpty())<span class="rounded-full bg-[#FFF1F2] px-2 py-0.5 text-xs font-semibold text-[#BE123C]">{{ $ready->count() }}</span>@endif
                </h2>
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

    {{-- C. Sudah dipublikasikan --}}
    <section aria-labelledby="judul-c">
        <div class="flex items-start gap-3">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#DCFCE7] text-sm font-semibold text-[#15803D]">C</span>
            <div>
                <h2 id="judul-c" class="flex items-center gap-2 text-[19px] font-semibold text-fite-text">
                    Sudah dipublikasikan
                    @if ($published->isNotEmpty())<span class="rounded-full bg-[#DCFCE7] px-2 py-0.5 text-xs font-semibold text-[#15803D]">{{ $published->count() }}</span>@endif
                </h2>
                <p class="text-[13px] text-fite-text-secondary">Bimbingan aktif.</p>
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

    {{-- Prototipe v6: "Menunggu dosen memilih (n)" --}}
    <details class="group rounded-xl border border-fite-border bg-white shadow-fite-card" @if ($waiting->isEmpty()) aria-disabled="true" @endif>
        <summary class="flex cursor-pointer list-none items-center gap-2 px-5 py-4 text-sm font-semibold text-fite-text">
            <flux:icon.chevron-right class="size-4 text-fite-text-secondary transition group-open:rotate-90" />
            Menunggu dosen memilih ({{ $waiting->count() }})
            <span class="ms-auto text-xs font-normal text-fite-text-secondary">Usulan terkirim yang belum diambil dosen</span>
        </summary>
        @if ($waiting->isEmpty())
            <p class="border-t border-fite-divider px-5 py-4 text-sm text-fite-text-secondary">Tidak ada usulan yang menunggu dosen.</p>
        @else
            <ul class="divide-y divide-fite-divider border-t border-fite-divider">
                @foreach ($waiting as $p)
                    <li wire:key="tunggu-{{ $p->id }}" class="flex flex-wrap items-baseline gap-x-4 gap-y-1 px-5 py-3 text-sm">
                        <span class="w-24 shrink-0 font-semibold text-fite-text">{{ $names[$p->ta_group_id] ?? '—' }}</span>
                        <span class="min-w-0 flex-1 text-fite-text">{{ $p->title }}
                            @if ($p->topic)<span class="ms-1 rounded-full bg-fite-tint px-2 py-0.5 text-[11px] font-semibold text-fite-primary">topik dosen</span>@endif
                        </span>
                        <span class="text-xs text-fite-text-secondary">diajukan <x-ui.waktu :at="$p->submitted_at" :absolut="false" class="inline" /></span>
                    </li>
                @endforeach
            </ul>
        @endif
    </details>
</div>
