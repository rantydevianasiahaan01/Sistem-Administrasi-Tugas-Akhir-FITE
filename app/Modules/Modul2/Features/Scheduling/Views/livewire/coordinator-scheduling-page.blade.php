{{-- Penjadwalan Seminar/Sidang Koordinator TA (M07, Figma K13, K29–K31). Komponen: CoordinatorSchedulingPage. --}}
@php
    $cardClass = 'rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6';
    $thClass = 'px-4 py-3 text-xs font-medium text-fite-text-secondary';
    $isReschedule = $detail !== null && $detail->isScheduled();
    $eyeIcon = '<svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" /><circle cx="12" cy="12" r="3" /></svg>';
    $clockIcon = '<svg class="size-5 shrink-0 text-fite-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>';
@endphp

<div class="space-y-5 sm:space-y-6">
    <x-ui.page-header
        class="mb-0! border-b-0! pb-0!"
        title="Penjadwalan Seminar/Sidang"
        description="Koordinator TA menetapkan tanggal dan jam setiap kegiatan asesmen."
    />

    {{-- Tab 4 kegiatan asesmen; badge = antrean "Perlu dijadwalkan" --}}
    <div class="border-b border-fite-border">
        <div class="-mb-px flex gap-1 overflow-x-auto" role="tablist" aria-label="Kegiatan asesmen">
            @foreach ($tabs as $key => $name)
                @php
                    $isSelected = $tab === $key;
                    $count = $counts[$key] ?? 0;
                @endphp
                <button
                    type="button"
                    role="tab"
                    wire:key="jadwal-tab-{{ $key }}"
                    wire:click="pilihTab('{{ $key }}')"
                    aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                    @class([
                        'inline-flex min-h-11 shrink-0 items-center gap-1.5 border-b-2 px-3.5 text-sm whitespace-nowrap transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                        'border-fite-primary font-semibold text-fite-primary' => $isSelected,
                        'border-transparent font-medium text-fite-text-secondary hover:text-fite-text' => ! $isSelected,
                    ])
                >
                    <span>{{ $name }}</span>
                    @if ($count > 0)
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white" aria-label="{{ $count }} perlu dijadwalkan">{{ $count }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    @if ($pesanSukses)
        <x-ui.alert variant="success" heading="Jadwal tersimpan">{{ $pesanSukses }}</x-ui.alert>
    @endif

    @if ($pesanGalat)
        <x-ui.alert variant="danger" heading="Jadwal tidak dapat disimpan">{{ $pesanGalat }}</x-ui.alert>
    @endif

    @if ($detailId === null)
        {{-- ============================ MODE DAFTAR ============================ --}}
        <section class="{{ $cardClass }}" aria-labelledby="judul-perlu-dijadwalkan">
            <h2 id="judul-perlu-dijadwalkan" class="text-base font-semibold leading-6 text-fite-text">Perlu dijadwalkan · {{ $tabName }}</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Kelompok yang pengajuannya sudah disetujui. Klik Pratinjau untuk menetapkan tanggal dan jam.</p>

            <div class="mt-4 overflow-x-auto">
                <table data-no-number class="w-full min-w-[760px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th scope="col" class="{{ $thClass }} w-[10%]">Kelompok</th>
                            <th scope="col" class="{{ $thClass }}">Judul &amp; anggota</th>
                            <th scope="col" class="{{ $thClass }} w-[14%]">Kegiatan</th>
                            <th scope="col" class="{{ $thClass }} w-[17%]">Disetujui</th>
                            <th scope="col" class="{{ $thClass }} w-[1%]"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($queue as $row)
                            <tr wire:key="antrean-{{ $row->submissionId }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $row->groupCode }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    <p class="leading-5">{{ $row->title }}</p>
                                    @if ($row->members !== [])
                                        <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ $row->memberNames() }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-sm text-fite-text">{{ $row->stageName }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">{{ $row->approvedLabel() }}</td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        wire:click="bukaDetail({{ $row->submissionId }})"
                                        aria-label="Pratinjau {{ $row->groupCode }}"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-fite-primary bg-white px-3.5 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                    >{!! $eyeIcon !!}<span>Pratinjau</span></button>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-fite-border">
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-fite-text-secondary">Tidak ada antrean saat ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="{{ $cardClass }}" aria-labelledby="judul-sudah-dijadwalkan">
            <h2 id="judul-sudah-dijadwalkan" class="text-base font-semibold leading-6 text-fite-text">Sudah dijadwalkan</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Klik untuk meninjau kembali.</p>

            <div class="mt-4 overflow-x-auto">
                <table data-no-number class="w-full min-w-[760px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th scope="col" class="{{ $thClass }} w-[10%]">Kelompok</th>
                            <th scope="col" class="{{ $thClass }}">Judul</th>
                            <th scope="col" class="{{ $thClass }} w-[30%]">Jadwal</th>
                            <th scope="col" class="{{ $thClass }} w-[20%]">Status</th>
                            <th scope="col" class="{{ $thClass }} w-[1%]"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($scheduled as $row)
                            <tr wire:key="terjadwal-{{ $row->submissionId }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $row->groupCode }}</td>
                                <td class="px-4 py-4 text-sm leading-5 text-fite-text">{{ $row->title }}</td>
                                <td class="px-4 py-4 text-sm leading-5 text-fite-text">{{ $row->scheduleLabel() }}</td>
                                <td class="px-4 py-4"><x-ui.badge-status :tone="$row->statusTone()">{{ $row->statusLabel() }}</x-ui.badge-status></td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        wire:click="bukaDetail({{ $row->submissionId }})"
                                        aria-label="Tinjau {{ $row->groupCode }}"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                    >{!! $eyeIcon !!}<span>Tinjau</span></button>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-fite-border">
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-fite-text-secondary">Belum ada kelompok yang dijadwalkan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @else
        {{-- ============================ MODE DETAIL ============================ --}}
        <div>
            <button
                type="button"
                wire:click="kembaliKeDaftar"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-sm font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
            >
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6" /></svg>
                <span>Kembali ke daftar</span>
            </button>
        </div>

        @if ($detail === null)
            <x-ui.empty-state icon="calendar-days" title="Pengajuan tidak ditemukan" description="Pengajuan ini tidak lagi tersedia untuk dijadwalkan.">
                <x-ui.button variant="secondary" wire:click="kembaliKeDaftar">Kembali ke daftar</x-ui.button>
            </x-ui.empty-state>
        @else
            {{-- Card informasi kelompok --}}
            <section class="{{ $cardClass }}" aria-labelledby="judul-kelompok-jadwal">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-center rounded-full bg-[#EFF6FF] px-2.5 py-1 text-xs font-medium leading-4 text-[#004C99]">{{ $detail->groupCode }}</span>
                    <span class="inline-flex items-center rounded-full bg-[#F1F5F9] px-2.5 py-1 text-xs font-medium leading-4 text-[#334155]">{{ $detail->programCode }}</span>
                </div>
                <h2 id="judul-kelompok-jadwal" class="mt-2 text-lg font-semibold leading-7 text-fite-text sm:text-[19px]">{{ $detail->title }}</h2>
                @if ($detail->field)
                    <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Bidang {{ $detail->field }}</p>
                @endif

                <div class="mt-5">
                    <p class="text-xs font-semibold leading-4 text-fite-text">Anggota kelompok</p>
                    <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @forelse ($detail->members as $member)
                            <div wire:key="anggota-{{ $loop->index }}" class="flex items-center gap-3 rounded-[10px] border border-fite-border bg-white p-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#E6F0FB] text-[13px] font-semibold text-fite-primary" aria-hidden="true">{{ $member['initials'] }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium leading-5 text-fite-text">{{ $member['name'] }}</p>
                                    <p class="truncate text-xs leading-4 text-fite-text-secondary">{{ $member['nim'] }}@if ($member['class']) · {{ $member['class'] }}@endif</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-fite-text-secondary">—</p>
                        @endforelse
                    </div>
                </div>

                <dl class="mt-5 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Pembimbing 1</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->supervisor1 ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Pembimbing 2</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->supervisor2 ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Kegiatan</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->stageName }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Penguji 1 (Ketua Penguji)</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->examiner1 ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Penguji 2</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->examiner2 ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Status</dt>
                        <dd class="mt-1"><x-ui.badge-status :tone="$detail->statusTone()">{{ $detail->statusLabel() }}</x-ui.badge-status></dd>
                    </div>
                    @if ($detail->isScheduled())
                        <div>
                            <dt class="text-xs leading-4 text-fite-text-secondary">Jadwal saat ini</dt>
                            <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->scheduleLabel() }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- Card formulir tanggal & jam --}}
            <section class="{{ $cardClass }}" aria-labelledby="judul-tetapkan-jadwal">
                <h3 id="judul-tetapkan-jadwal" class="text-base font-semibold leading-6 text-fite-text">Tetapkan tanggal dan jam</h3>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Pilih tanggal pelaksanaan dari kalender, lalu atur jam mulai dan jam selesai. Ruang dan tautan Zoom ditetapkan BAAF.</p>

                <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
                    {{-- Tanggal --}}
                    <div>
                        <label for="tanggal-pelaksanaan" class="block text-sm font-medium leading-5 text-fite-text">Tanggal pelaksanaan <span class="text-fite-danger">*</span></label>
                        <input
                            id="tanggal-pelaksanaan"
                            type="date"
                            wire:model.live="tanggal"
                            x-on:click="try { $el.showPicker() } catch (e) {}"
                            aria-describedby="bantuan-tanggal"
                            @error('tanggal') aria-invalid="true" @enderror
                            @class([
                                'mt-1.5 block h-12 w-full rounded-lg border bg-white px-3.5 text-sm text-fite-text focus:outline-hidden',
                                'border-fite-danger ring-2 ring-fite-danger/15' => $errors->has('tanggal'),
                                'border-[#9AA3AF] focus:border-2 focus:border-fite-primary' => ! $errors->has('tanggal'),
                            ])
                        />
                        @error('tanggal')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $message }}</p>
                        @else
                            <p id="bantuan-tanggal" class="mt-1.5 text-xs text-fite-text-secondary">Klik untuk membuka kalender; tanggal dapat dipilih di bulan mana pun.</p>
                        @enderror
                    </div>

                    {{-- Jam mulai – selesai (24 jam, kelipatan 15 menit) --}}
                    <div>
                        <p id="label-jam" class="text-sm font-medium leading-5 text-fite-text">Jam pelaksanaan <span class="text-fite-danger">*</span></p>
                        <div class="mt-1.5 flex items-center gap-3">
                            @foreach (['jamMulai' => 'Mulai', 'jamSelesai' => 'Selesai'] as $field => $caption)
                                @php $value = $this->{$field}; [$curH, $curM] = array_pad(explode(':', (string) $value), 2, '00'); @endphp
                                @if (! $loop->first)
                                    <span class="text-fite-text-secondary" aria-hidden="true">–</span>
                                @endif
                                <div
                                    wire:key="pemilih-{{ $field }}"
                                    class="relative min-w-0 flex-1"
                                    x-data="{ open: false }"
                                    x-on:click.outside="open = false"
                                    x-on:keydown.escape="open = false"
                                >
                                    <button
                                        type="button"
                                        x-on:click="open = ! open"
                                        x-bind:aria-expanded="open"
                                        aria-haspopup="true"
                                        aria-labelledby="label-jam pemilih-{{ $field }}-teks"
                                        @class([
                                            'flex h-12 w-full items-center gap-2.5 rounded-lg border bg-white px-3.5 text-left text-sm text-fite-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                                            'border-fite-danger ring-2 ring-fite-danger/15' => $errors->has($field),
                                            'border-[#9AA3AF]' => ! $errors->has($field),
                                        ])
                                        x-bind:class="open && 'border-2 border-fite-primary!'"
                                    >
                                        {!! $clockIcon !!}
                                        <span id="pemilih-{{ $field }}-teks" class="tabular-nums">{{ str_replace(':', '.', (string) $value) }}</span>
                                        <span class="ms-auto text-xs text-fite-text-secondary">{{ $caption }}</span>
                                    </button>
                                    <div
                                        x-show="open"
                                        x-cloak
                                        x-transition.opacity
                                        class="absolute left-0 z-30 mt-1.5 grid w-full min-w-[220px] grid-cols-2 rounded-xl border border-fite-border bg-white p-2 shadow-[0_10px_30px_rgba(0,0,0,0.12)]"
                                    >
                                        <div class="border-r border-fite-border pr-2">
                                            <p class="px-2 pb-1.5 pt-1 text-xs text-fite-text-secondary">Jam</p>
                                            <div class="max-h-56 space-y-0.5 overflow-y-auto" x-init="$watch('open', v => v && $nextTick(() => $el.querySelector('[data-selected]')?.scrollIntoView({ block: 'center' })))">
                                                @foreach ($hours as $h)
                                                    <button type="button" wire:click="aturJam('{{ $field }}', 'jam', '{{ $h }}')" @if ($h === $curH) data-selected aria-pressed="true" @endif
                                                        @class(['block w-full rounded-md px-3 py-1.5 text-left text-sm tabular-nums hover:bg-fite-subtle',
                                                            'bg-[#E6F0FB] font-semibold text-fite-primary' => $h === $curH,
                                                            'text-fite-text' => $h !== $curH])>{{ $h }}</button>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="pl-2">
                                            <p class="px-2 pb-1.5 pt-1 text-xs text-fite-text-secondary">Menit</p>
                                            <div class="space-y-0.5">
                                                @foreach ($minutes as $m)
                                                    <button type="button" wire:click="aturJam('{{ $field }}', 'menit', '{{ $m }}')" x-on:click="open = false" @if ($m === $curM) aria-pressed="true" @endif
                                                        @class(['block w-full rounded-md px-3 py-1.5 text-left text-sm tabular-nums hover:bg-fite-subtle',
                                                            'bg-[#E6F0FB] font-semibold text-fite-primary' => $m === $curM,
                                                            'text-fite-text' => $m !== $curM])>{{ $m }}</button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @if ($errors->has('jamMulai') || $errors->has('jamSelesai'))
                            <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $errors->first('jamMulai') ?: $errors->first('jamSelesai') }}</p>
                        @else
                            <p @class(['mt-1.5 text-xs', 'text-fite-text-secondary' => $duration !== null, 'font-medium text-fite-danger' => $duration === null])>{{ 'Format 24 jam (00.00–23.59)'.($duration ? ' · durasi '.$duration : '').'. Jam selesai harus setelah jam mulai.' }}</p>
                        @endif
                    </div>
                </div>

                {{-- Pratinjau real-time --}}
                <div class="mt-6 flex items-start gap-4 rounded-xl bg-[#EAF2FB] px-5 py-4" aria-live="polite">
                    <svg class="mt-1 size-5 shrink-0 text-fite-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2" /><path d="M3.5 10h17M8 3v4M16 3v4" /></svg>
                    <div>
                        <p class="text-xs text-fite-text-secondary">Jadwal yang dipilih</p>
                        <p class="mt-0.5 text-lg font-semibold leading-7 text-fite-text">{{ $previewDate ?? 'Tanggal belum dipilih' }}</p>
                        <p class="text-xs text-fite-text-secondary">
                            @if ($previewTime)
                                {{ $previewTime }} · durasi {{ $duration }}
                            @else
                                Jam selesai harus setelah jam mulai.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="mt-5">
                    @if ($isReschedule)
                        <x-ui.button icon="arrow-path" wire:click="bukaModalUbah" wire:loading.attr="disabled" wire:target="bukaModalUbah">Simpan perubahan jadwal</x-ui.button>
                        <p class="mt-2 text-xs text-fite-text-secondary">{{ $detail->isPublished() ? 'Perubahan jadwal wajib beralasan; mahasiswa, dosen, dan BAAF menerima notifikasi.' : 'Perubahan jadwal wajib beralasan; jadwal belum dipublikasikan, jadi hanya BAAF yang menerima notifikasi.' }}</p>
                    @else
                        <x-ui.button icon="paper-airplane" wire:click="bukaModalTetapkan" wire:loading.attr="disabled" wire:target="bukaModalTetapkan">Tetapkan jadwal &amp; teruskan ke BAAF</x-ui.button>
                        <p class="mt-2 text-xs text-fite-text-secondary">BAAF menerima notifikasi untuk menetapkan ruang dan tautan Zoom.</p>
                    @endif
                </div>
            </section>

            {{-- Modal konfirmasi "Tetapkan jadwal?" --}}
            @if (! $isReschedule && $modalTetapkan)
                <div
                    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
                    x-data
                    x-on:keydown.escape.window="$wire.tutupModalTetapkan()"
                    wire:click.self="tutupModalTetapkan"
                >
                    <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-tetapkan-jadwal" class="max-h-[90vh] w-full max-w-[560px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                        <h3 id="judul-modal-tetapkan-jadwal" class="text-lg font-semibold leading-7 text-fite-text">Tetapkan jadwal?</h3>
                        <p class="mt-1 text-sm text-fite-text-secondary">Periksa kembali jadwal sebelum diteruskan ke BAAF.</p>

                        <dl class="mt-3 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-fite-text-secondary">Kelompok TA</dt>
                                <dd class="mt-0.5 text-sm leading-5 text-fite-text"><strong class="font-semibold">{{ $detail->groupCode }}</strong> · {{ $detail->title }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-fite-text-secondary">Kegiatan</dt>
                                <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $detail->stageName }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-fite-text-secondary">Tanggal</dt>
                                <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $previewDate ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-fite-text-secondary">Jam</dt>
                                <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $previewTime ?? '—' }}</dd>
                            </div>
                        </dl>

                        <p class="mt-4 text-xs text-fite-text-secondary">BAAF menerima notifikasi untuk menetapkan ruang dan tautan Zoom.</p>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                            <x-ui.button variant="outline" class="w-full sm:w-auto" wire:click="tutupModalTetapkan">Batal</x-ui.button>
                            <x-ui.button class="w-full sm:w-auto" wire:click="tetapkanJadwal" wire:loading.attr="disabled" wire:target="tetapkanJadwal">
                                <span wire:loading.remove wire:target="tetapkanJadwal">Ya, tetapkan &amp; teruskan</span>
                                <span wire:loading wire:target="tetapkanJadwal">Menyimpan...</span>
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Modal konfirmasi "Ubah jadwal?" --}}
            @if ($isReschedule && $modalUbah)
                <div
                    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
                    x-data
                    x-on:keydown.escape.window="$wire.tutupModalUbah()"
                    wire:click.self="tutupModalUbah"
                >
                    <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-ubah-jadwal" class="max-h-[90vh] w-full max-w-[560px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                        <h3 id="judul-modal-ubah-jadwal" class="text-lg font-semibold leading-7 text-fite-text">Ubah jadwal?</h3>

                        <dl class="mt-3 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-fite-text-secondary">Kelompok TA</dt>
                                <dd class="mt-0.5 text-sm leading-5 text-fite-text"><strong class="font-semibold">{{ $detail->groupCode }}</strong>· {{ $detail->title }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-fite-text-secondary">Kegiatan</dt>
                                <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $detail->stageName }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-fite-text-secondary">Tanggal</dt>
                                <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $previewDate ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-fite-text-secondary">Jam</dt>
                                <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $previewTime ?? '—' }}</dd>
                            </div>
                        </dl>

                        <p class="mt-4 text-xs text-fite-text-secondary">{{ $detail->isPublished() ? 'Mahasiswa, dosen, dan BAAF menerima notifikasi perubahan.' : 'Jadwal belum dipublikasikan: hanya BAAF yang menerima notifikasi perubahan.' }}</p>

                        <div class="mt-4">
                            <label for="alasan-ubah-jadwal" class="block text-sm font-medium leading-5 text-fite-text">Alasan perubahan jadwal <span class="text-fite-danger">*</span></label>
                            <textarea
                                id="alasan-ubah-jadwal"
                                rows="3"
                                wire:model="alasan"
                                placeholder="Tuliskan alasan perubahan jadwal..."
                                @error('alasan') aria-invalid="true" @enderror
                                @class([
                                    'mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm leading-5 text-fite-text placeholder:text-[#9CA3AF] focus:outline-hidden',
                                    'border-fite-danger ring-2 ring-fite-danger/15' => $errors->has('alasan'),
                                    'border-[#9AA3AF] focus:border-2 focus:border-fite-primary' => ! $errors->has('alasan'),
                                ])
                            ></textarea>
                            @error('alasan')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                            <x-ui.button variant="outline" class="w-full sm:w-auto" wire:click="tutupModalUbah">Batal</x-ui.button>
                            <x-ui.button class="w-full sm:w-auto" wire:click="simpanPerubahan" wire:loading.attr="disabled" wire:target="simpanPerubahan">
                                <span wire:loading.remove wire:target="simpanPerubahan">Simpan perubahan</span>
                                <span wire:loading wire:target="simpanPerubahan">Menyimpan...</span>
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    @endif
</div>
