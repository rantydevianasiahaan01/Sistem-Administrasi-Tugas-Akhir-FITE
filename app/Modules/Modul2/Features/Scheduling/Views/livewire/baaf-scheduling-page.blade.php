{{-- Ruang & Tautan Zoom BAAF (M07 F07.2, Figma B05, B16–B18). Komponen: BaafSchedulingPage. --}}
@php
    $cardClass = 'rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6';
    $thClass = 'px-4 py-3 text-xs font-medium text-fite-text-secondary';
    $isUpdate = $detail !== null && $detail->isPublished();
    $eyeIcon = '<svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" /><circle cx="12" cy="12" r="3" /></svg>';
    $fieldClass = 'mt-1.5 block h-12 w-full rounded-lg border bg-white px-3.5 text-sm text-fite-text focus:outline-hidden';
@endphp

<div class="space-y-5 sm:space-y-6">
    <x-ui.page-header
        class="mb-0! border-b-0! pb-0!"
        title="Ruang & Tautan Zoom"
        description="BAAF wajib menetapkan ruang dan tautan Zoom untuk jadwal dari Koordinator, lalu mempublikasikan undangan."
    />

    {{-- Tab 4 kegiatan asesmen; badge = antrean "Perlu ruang & tautan Zoom" --}}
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
                    wire:key="ruang-tab-{{ $key }}"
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
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white" aria-label="{{ $count }} perlu ruang dan tautan Zoom">{{ $count }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    @if ($pesanSukses)
        <x-ui.alert variant="success" heading="Jadwal tersimpan">{{ $pesanSukses }}</x-ui.alert>
    @endif

    @if ($pesanGalat)
        <x-ui.alert variant="danger" heading="Ruang & tautan Zoom tidak dapat disimpan">{{ $pesanGalat }}</x-ui.alert>
    @endif

    @if ($detailId === null)
        {{-- ============================ MODE DAFTAR ============================ --}}
        <section class="{{ $cardClass }}" aria-labelledby="judul-perlu-ruang">
            <h2 id="judul-perlu-ruang" class="text-base font-semibold leading-6 text-fite-text">Perlu ruang &amp; tautan Zoom · {{ $tabName }}</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Kelompok yang hari dan jamnya sudah ditetapkan Koordinator TA.</p>

            <div class="mt-4 overflow-x-auto">
                <table data-no-number class="w-full min-w-[760px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th scope="col" class="{{ $thClass }} w-[10%]">Kelompok</th>
                            <th scope="col" class="{{ $thClass }}">Judul &amp; anggota</th>
                            <th scope="col" class="{{ $thClass }} w-[14%]">Kegiatan</th>
                            <th scope="col" class="{{ $thClass }} w-[17%]">Dijadwalkan Koordinator</th>
                            <th scope="col" class="{{ $thClass }} w-[1%]"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($queue as $row)
                            <tr wire:key="antrean-ruang-{{ $row->submissionId }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $row->groupCode }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    <p class="leading-5">{{ $row->title }}</p>
                                    @if ($row->members !== [])
                                        <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ $row->memberNames() }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-sm text-fite-text">{{ $row->stageName }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">{{ $row->timeSetLabel() }}</td>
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

        <section class="{{ $cardClass }}" aria-labelledby="judul-sudah-dipublikasikan">
            <h2 id="judul-sudah-dipublikasikan" class="text-base font-semibold leading-6 text-fite-text">Sudah dipublikasikan</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Klik untuk meninjau kembali.</p>

            <div class="mt-4 overflow-x-auto">
                <table data-no-number class="w-full min-w-[760px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th scope="col" class="{{ $thClass }} w-[10%]">Kelompok</th>
                            <th scope="col" class="{{ $thClass }}">Judul</th>
                            <th scope="col" class="{{ $thClass }} w-[30%]">Jadwal</th>
                            <th scope="col" class="{{ $thClass }} w-[14%]">Status</th>
                            <th scope="col" class="{{ $thClass }} w-[1%]"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($published as $row)
                            <tr wire:key="terbit-{{ $row->submissionId }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $row->groupCode }}</td>
                                <td class="px-4 py-4 text-sm leading-5 text-fite-text">{{ $row->title }}</td>
                                <td class="px-4 py-4 text-sm leading-5 text-fite-text">{{ $row->publishedLabel() }}</td>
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
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-fite-text-secondary">Belum ada jadwal yang dipublikasikan.</td>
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
            <x-ui.empty-state icon="calendar-days" title="Jadwal tidak ditemukan" description="Jadwal ini tidak lagi tersedia untuk ditetapkan ruang dan tautan Zoom.">
                <x-ui.button variant="secondary" wire:click="kembaliKeDaftar">Kembali ke daftar</x-ui.button>
            </x-ui.empty-state>
        @else
            {{-- Card informasi kelompok --}}
            <section class="{{ $cardClass }}" aria-labelledby="judul-kelompok-ruang">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-center rounded-full bg-[#EFF6FF] px-2.5 py-1 text-xs font-medium leading-4 text-[#004C99]">{{ $detail->groupCode }}</span>
                    <span class="inline-flex items-center rounded-full bg-[#F1F5F9] px-2.5 py-1 text-xs font-medium leading-4 text-[#334155]">{{ $detail->programCode }}</span>
                </div>
                <h2 id="judul-kelompok-ruang" class="mt-2 text-lg font-semibold leading-7 text-fite-text sm:text-[19px]">{{ $detail->title }}</h2>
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
                </dl>
            </section>


            {{-- Card jadwal dari Koordinator TA (hanya baca) --}}
            <section class="{{ $cardClass }}" aria-labelledby="judul-jadwal-koordinator">
                <h3 id="judul-jadwal-koordinator" class="text-base font-semibold leading-6 text-fite-text">Jadwal dari Koordinator TA</h3>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Tanggal dan jam ditetapkan Koordinator; BAAF melengkapi ruang dan tautan Zoom.</p>

                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Tanggal</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->examDateLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Jam</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->timeLabel() }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Card formulir ruang & tautan Zoom --}}
            <section class="{{ $cardClass }}" aria-labelledby="judul-form-ruang">
                <h3 id="judul-form-ruang" class="text-base font-semibold leading-6 text-fite-text">Ruang &amp; tautan Zoom</h3>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Keduanya wajib diisi: ruang untuk pelaksanaan di kampus dan tautan Zoom untuk peserta yang mengikuti secara daring.</p>

                <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
                    {{-- Ruang (master Ruangan Modul 1) --}}
                    <div>
                        <label for="pilih-ruang" class="block text-sm font-medium leading-5 text-fite-text">Ruang <span class="text-fite-danger">*</span></label>
                        <div class="relative">
                            <select
                                id="pilih-ruang"
                                wire:model.live="ruangId"
                                aria-describedby="bantuan-ruang"
                                @error('ruangId') aria-invalid="true" @enderror
                                @class([
                                    $fieldClass, 'appearance-none pr-10',
                                    'border-fite-danger ring-2 ring-fite-danger/15' => $errors->has('ruangId'),
                                    'border-[#9AA3AF] focus:border-2 focus:border-fite-primary' => ! $errors->has('ruangId'),
                                ])
                            >
                                <option value="">Pilih ruang</option>
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}" wire:key="ruang-{{ $room->id }}" @selected((string) $room->id === $ruangId)>{{ $room->name }} · {{ $room->location }}</option>
                                @endforeach
                            </select>
                            <svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-fite-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6" /></svg>
                        </div>
                        @error('ruangId')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $message }}</p>
                        @else
                            <p id="bantuan-ruang" class="mt-1.5 text-xs text-fite-text-secondary">Wajib dipilih dari master Ruangan (Modul 1).</p>
                        @enderror
                    </div>

                    {{-- Tautan Zoom --}}
                    <div>
                        <label for="tautan-zoom" class="block text-sm font-medium leading-5 text-fite-text">Tautan Zoom <span class="text-fite-danger">*</span></label>
                        <input
                            id="tautan-zoom"
                            type="url"
                            inputmode="url"
                            wire:model.blur="tautanZoom"
                            value="{{ $tautanZoom }}"
                            placeholder="https://zoom.us/j/..."
                            aria-describedby="bantuan-tautan"
                            @error('tautanZoom') aria-invalid="true" @enderror
                            @class([
                                $fieldClass, 'placeholder:text-[#9CA3AF]',
                                'border-fite-danger ring-2 ring-fite-danger/15' => $errors->has('tautanZoom'),
                                'border-[#9AA3AF] focus:border-2 focus:border-fite-primary' => ! $errors->has('tautanZoom'),
                            ])
                        />
                        @error('tautanZoom')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $message }}</p>
                        @else
                            <p id="bantuan-tautan" class="mt-1.5 text-xs text-fite-text-secondary">Wajib diawali https:// · untuk peserta yang mengikuti secara daring.</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-6">
                    @if ($isUpdate)
                        <x-ui.button icon="arrow-path" wire:click="bukaModalPerbarui" wire:loading.attr="disabled" wire:target="bukaModalPerbarui">Perbarui ruang &amp; tautan</x-ui.button>
                        <p class="mt-2 text-xs text-fite-text-secondary">Peserta menerima notifikasi perubahan.</p>
                    @else
                        <x-ui.button icon="paper-airplane" wire:click="bukaModalPublikasi" wire:loading.attr="disabled" wire:target="bukaModalPublikasi">Simpan &amp; publikasikan jadwal</x-ui.button>
                        <p class="mt-2 text-xs text-fite-text-secondary">Undangan dikirim ke mahasiswa, pembimbing, dan penguji saat jadwal dipublikasikan.</p>
                    @endif
                </div>
            </section>

            {{-- Modal konfirmasi "Publikasikan jadwal?" --}}
            @if (! $isUpdate && $modalPublikasi)
                <div
                    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
                    x-data
                    x-on:keydown.escape.window="$wire.tutupModalPublikasi()"
                    wire:click.self="tutupModalPublikasi"
                >
                    <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-publikasi" class="max-h-[90vh] w-full max-w-[560px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                        <h3 id="judul-modal-publikasi" class="text-lg font-semibold leading-7 text-fite-text">Publikasikan jadwal?</h3>
                        <p class="mt-1 text-sm text-fite-text-secondary">Periksa kembali jadwal sebelum undangan dikirim.</p>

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
                                <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $detail->examDateLabel() }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-fite-text-secondary">Jam</dt>
                                <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $detail->timeLabel() }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-fite-text-secondary">Ruang</dt>
                                <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $selectedRoomName ?? '—' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-fite-text-secondary">Tautan Zoom</dt>
                                <dd class="mt-0.5 break-all text-sm font-medium text-fite-text">{{ trim($tautanZoom) }}</dd>
                            </div>
                        </dl>

                        <p class="mt-4 text-xs text-fite-text-secondary">Undangan dikirim ke mahasiswa, pembimbing, dan penguji.</p>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                            <x-ui.button variant="outline" class="w-full sm:w-auto" wire:click="tutupModalPublikasi">Batal</x-ui.button>
                            <x-ui.button class="w-full sm:w-auto" wire:click="publikasikan" wire:loading.attr="disabled" wire:target="publikasikan">
                                <span wire:loading.remove wire:target="publikasikan">Ya, publikasikan</span>
                                <span wire:loading wire:target="publikasikan">Menyimpan...</span>
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Modal konfirmasi "Perbarui ruang & tautan?" --}}
            @if ($isUpdate && $modalPerbarui)
                @php
                    $oldRoom = $detail->room ?? '—';
                    $newRoom = $selectedRoomName ?? '—';
                @endphp
                <div
                    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
                    x-data
                    x-on:keydown.escape.window="$wire.tutupModalPerbarui()"
                    wire:click.self="tutupModalPerbarui"
                >
                    <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-perbarui" class="max-h-[90vh] w-full max-w-[520px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                        <h3 id="judul-modal-perbarui" class="text-lg font-semibold leading-7 text-fite-text">Perbarui ruang &amp; tautan?</h3>

                        <div class="mt-2 space-y-0.5 text-sm leading-5 text-fite-text-secondary">
                            <p>
                                @if ($oldRoom !== $newRoom)
                                    {{ $oldRoom }} → <strong class="font-semibold text-fite-text-secondary">{{ $newRoom }}</strong>
                                @else
                                    <strong class="font-semibold text-fite-text-secondary">{{ $newRoom }}</strong>
                                @endif
                            </p>
                            <p class="break-all">{{ trim($tautanZoom) }}</p>
                        </div>

                        <div class="mt-4">
                            <label for="alasan-perbarui" class="block text-sm font-medium leading-5 text-fite-text">Alasan perubahan <span class="text-fite-danger">*</span></label>
                            <textarea
                                id="alasan-perbarui"
                                rows="3"
                                wire:model="alasan"
                                placeholder="Tuliskan alasan perubahan ruang atau tautan Zoom..."
                                @error('alasan') aria-invalid="true" @enderror
                                @class([
                                    'mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm leading-5 text-fite-text placeholder:text-[#9CA3AF] focus:outline-hidden',
                                    'border-fite-danger ring-2 ring-fite-danger/15' => $errors->has('alasan'),
                                    'border-[#9AA3AF] focus:border-2 focus:border-fite-primary' => ! $errors->has('alasan'),
                                ])
                            >{{ $alasan }}</textarea>
                            @error('alasan')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                            <x-ui.button variant="outline" class="w-full sm:w-auto" wire:click="tutupModalPerbarui">Batal</x-ui.button>
                            <x-ui.button class="w-full sm:w-auto" wire:click="simpanPerubahan" wire:loading.attr="disabled" wire:target="simpanPerubahan">
                                <span wire:loading.remove wire:target="simpanPerubahan">Simpan</span>
                                <span wire:loading wire:target="simpanPerubahan">Menyimpan...</span>
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    @endif
</div>
