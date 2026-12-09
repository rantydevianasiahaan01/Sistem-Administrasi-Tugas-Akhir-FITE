{{-- F08.2: Ruang Ujian dosen, tab Daftar hadir. Figma: M08 › 106:450 (unduh templat & unggah), 106:595 (terkirim), 118:2596 (menunggu daftar hadir). --}}
@php
    $ikon = fn (string $nama) => asset("images/modul2/ruang-ujian/{$nama}.svg");
    $waktu = fn ($nilai) => str_replace(', ', ' · ', \App\Shared\Support\TanggalWib::tanggalWaktu($nilai));
    $kartu = 'rounded-xl border border-fite-border bg-white shadow-[0_2px_4px_rgba(16,24,40,0.06)]';
    $chip = 'inline-flex h-6 shrink-0 items-center whitespace-nowrap rounded-xl px-2.5 text-xs font-medium';
    $tautan = 'inline-flex items-center gap-2 rounded text-[13px] font-semibold text-[#0066CC] hover:underline';
    $tombolGaris = 'inline-flex h-[34px] cursor-pointer items-center gap-2 rounded-lg border border-[#0066CC] bg-white px-3 text-[13px] font-semibold text-[#0066CC] hover:bg-fite-tint focus-within:outline-2 focus-within:outline-fite-primary';

    $peranWarna = str_starts_with($role, 'supervisor') ? 'bg-[#EFF6FF] text-[#004C99]' : 'bg-[#FFFBEB] text-[#92400E]';
    $kodeKelompok = $group->officialCode;
    $namaTemplat = \App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::namaBerkas(\App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::DAFTAR_HADIR, $room['stageName']);
    $berkasTemplat = \App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::url(\App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::DAFTAR_HADIR, $room['stageName']);
    $namaContoh = "Daftar_Hadir_{$room['stageShort']}_{$kodeKelompok}_terisi.pdf";

    $tabs = [
        'ringkasan' => 'Ringkasan', 'berkas' => 'Berkas sidang', 'daftar-hadir' => 'Daftar hadir',
        'pelaksanaan' => 'Pelaksanaan & masukan', 'keputusan' => 'Keputusan & berita acara', 'revisi' => 'Revisi',
    ];
    $titik = ['selesai' => 'bg-[#28A745]', 'berjalan' => 'bg-[#0066CC]', 'belum' => 'bg-[#DC3545]'];
    $terkirim = $attendance !== null;
    $bisaUnggah = $isKetua && ! $room['closed'];
@endphp

<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold text-fite-text">Ruang Ujian {{ $group->officialCode }}</h1>
        <p class="mt-1 text-sm text-fite-text-secondary">{{ $group->currentTitle }}</p>
    </div>

    {{-- Peran dan tahap --}}
    <section class="{{ $kartu }} p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs text-fite-text-secondary">Peran Anda ({{ $room['stageName'] }})</p>
                <span class="{{ $chip }} {{ $peranWarna }} mt-2">{{ $roleLabel }}</span>
            </div>
            <span class="{{ $chip }} mt-1 {{ $statusHeader['class'] }}">{{ $statusHeader['label'] }}</span>
        </div>
        <div class="mt-4 border-t border-fite-border pt-2.5 text-xs">
            <p><span class="font-bold text-fite-text">Tahap Anda saat ini:</span> <span class="font-semibold text-[#0066CC]">{{ $tahapAnda }}</span></p>
            <p class="mt-1 flex flex-wrap items-center gap-x-1 text-fite-text-secondary">
                <span class="inline-block size-2 rounded bg-[#28A745]"></span>selesai ·
                <span class="inline-block size-2 rounded bg-[#0066CC]"></span>sedang dikerjakan ·
                <span class="inline-block size-2 rounded bg-[#DC3545]"></span>belum selesai
            </p>
        </div>
    </section>

    {{-- F08.10: tautan Zoom dan rekaman bila jadwal memiliki tautan Zoom --}}
    @if (($daring['isOnline'] ?? false))
        <section class="{{ $kartu }} p-5" aria-labelledby="judul-sidang-daring">
            <h2 id="judul-sidang-daring" class="text-sm font-semibold text-fite-text">Sidang daring</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">{{ $daring['when'] }}{{ $daring['room'] ? ' · '.$daring['room'] : '' }} · tautan dikelola BAAF</p>
            <div class="mt-3">
                @include('modul2-assessment::livewire.partials.tautan-daring', ['daring' => $daring])
            </div>
        </section>
    @endif

    {{-- Segmen tahap --}}
    <nav aria-label="Tahap asesmen" class="flex w-fit max-w-full items-center gap-1 overflow-x-auto rounded-lg border border-fite-border bg-white p-[3px]">
        @foreach ($stages as $tahap)
            @if ($tahap['id'] === $room['stageId'])
                <span aria-current="true" class="inline-flex h-9 items-center whitespace-nowrap rounded-md bg-[#E6F0FB] px-3 text-sm font-semibold text-[#0066CC]">{{ $tahap['name'] }} · aktif</span>
            @else
                <span class="inline-flex h-9 items-center gap-1.5 whitespace-nowrap px-3 text-sm font-medium text-[#94A3B8]">
                    <img src="{{ $ikon('kunci') }}" alt="" class="size-3.5">{{ $tahap['name'] }}
                </span>
            @endif
        @endforeach
    </nav>

    {{-- Tab --}}
    <div role="tablist" aria-label="Ruang ujian" class="-mt-2 flex flex-wrap border-b border-fite-border">
        @foreach ($tabs as $kunci => $label)
            <button
                type="button"
                role="tab"
                wire:key="tab-{{ $kunci }}"
                wire:click="pilihTab('{{ $kunci }}')"
                aria-selected="{{ $tab === $kunci ? 'true' : 'false' }}"
                @class([
                    'inline-flex h-[45px] items-center gap-2.5 whitespace-nowrap px-3.5 text-sm focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'border-b-2 border-[#0066CC] font-semibold text-[#0066CC]' => $tab === $kunci,
                    'font-medium text-fite-text-secondary hover:text-fite-text' => $tab !== $kunci,
                ])
            >
                <span class="inline-flex size-4 items-center justify-center rounded-full text-[10px] font-bold text-white {{ $titik[$status[$kunci]] }}">{{ $status[$kunci] === 'selesai' ? '✓' : '' }}</span>
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($berhasil)
        <x-ui.alert variant="success">{{ $berhasil }}</x-ui.alert>
    @endif
    @if ($galat)
        <x-ui.alert variant="danger" heading="Tidak dapat dikirim">{{ $galat }}</x-ui.alert>
    @endif

    @if ($tab === 'berkas')
        @include('modul2-assessment::livewire.partials.tab-berkas')
    @elseif ($tab === 'daftar-hadir')
        <section class="{{ $kartu }} p-6" aria-labelledby="judul-daftar-hadir">
            <h2 id="judul-daftar-hadir" class="text-lg font-semibold leading-7 text-fite-text">Daftar hadir</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">
                @if ($isKetua)
                    Anda Ketua Sidang (Pembimbing 1): unduh template daftar hadir, isi di ruang seminar/sidang, lalu unggah. Pembimbing 2, Penguji 1, dan Penguji 2 melihat kiriman terakhir.
                @else
                    Daftar hadir diunggah Ketua Sidang{{ $ketuaName ? " ({$ketuaName})" : '' }}. Anda melihat kiriman terakhir.
                @endif
            </p>
            <span @class([$chip, 'mt-3', 'bg-[#F0FDF4] text-[#166534]' => $terkirim, 'bg-[#FFFBEB] text-[#92400E]' => ! $terkirim])>{{ $terkirim ? 'Terkirim' : 'Belum dikirim' }}</span>

            @if ($isKetua)
                <div class="mt-4 border-t border-fite-border pt-3.5">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex size-[22px] items-center justify-center rounded-full bg-[#0066CC] text-[11px] font-bold text-white">1</span>
                        <h3 class="text-sm font-medium text-fite-text">Unduh template</h3>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3">
                        <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-fite-text">{{ $namaTemplat }}</p>
                            <p class="text-xs text-fite-text-secondary">Template Daftar Hadir · diisi di luar sistem</p>
                        </div>
                        <a href="{{ $berkasTemplat }}" download="{{ $namaTemplat }}" class="{{ $tombolGaris }}">
                            <img src="{{ $ikon('unduh') }}" alt="" class="size-5">Unduh template
                        </a>
                    </div>
                </div>

                <div class="mt-4 border-t border-fite-border pt-3.5">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex size-[22px] items-center justify-center rounded-full bg-[#0066CC] text-[11px] font-bold text-white">2</span>
                        <h3 class="text-sm font-medium text-fite-text">{{ $terkirim ? 'Berkas terkirim' : 'Unggah berkas yang sudah diisi' }}</h3>
                    </div>

                    @if ($terkirim)
                        @include('modul2-assessment::livewire.partials.berkas-terkirim')
                    @endif

                    @if ($bisaUnggah)
                        @if ($terkirim)
                            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                                <label class="{{ $tombolGaris }}">
                                    <img src="{{ $ikon('ulang') }}" alt="" class="size-5">Unggah ulang
                                    <input type="file" wire:model="berkas" accept=".pdf,.jpg,.jpeg,.png" class="sr-only">
                                </label>
                                @if ($demo)
                                    <button type="button" wire:click="gunakanBerkasContoh" class="{{ $tautan }}">Gunakan berkas contoh (demo)</button>
                                @endif
                                <span class="text-xs text-fite-text-secondary">Salah kirim? Unggah ulang; pihak lain melihat kiriman terbaru.</span>
                            </div>
                        @else
                            <div class="mt-3 flex min-h-[116px] flex-col items-center justify-center rounded-lg border border-dashed border-[#9AA3AF] bg-[#FAFBFD] px-3 py-4 text-center">
                                <p class="text-sm font-medium text-fite-text">Unggah daftar hadir yang sudah diisi</p>
                                <p class="text-xs text-fite-text-secondary">
                                    <span wire:loading.remove wire:target="berkas">PDF/JPG/PNG (pindaian) · maks 10 MB</span>
                                    <span wire:loading wire:target="berkas">Mengunggah…</span>
                                </p>
                                <div class="mt-3 flex flex-wrap items-center justify-center gap-4">
                                    <label class="inline-flex h-[34px] cursor-pointer items-center gap-2 rounded-lg bg-[#0066CC] px-3 text-[13px] font-semibold text-white hover:bg-fite-primary-dark focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-fite-primary">
                                        <img src="{{ $ikon('unggah') }}" alt="" class="size-5 brightness-0 invert">Pilih berkas
                                        <input type="file" wire:model="berkas" accept=".pdf,.jpg,.jpeg,.png" class="sr-only">
                                    </label>
                                    @if ($demo)
                                        <button type="button" wire:click="gunakanBerkasContoh" class="{{ $tautan }}">Gunakan berkas contoh (demo)</button>
                                    @endif
                                </div>
                            </div>
                        @endif
                        @error('berkas')
                            <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $message }}</p>
                        @enderror
                    @elseif ($room['closed'])
                        <p class="mt-3 text-xs text-fite-text-secondary">Sidang sudah ditutup; daftar hadir tidak dapat diubah.</p>
                    @endif
                </div>
            @elseif ($terkirim)
                <div class="mt-4 border-t border-fite-border pt-3.5">
                    @include('modul2-assessment::livewire.partials.berkas-terkirim')
                </div>
            @else
                <div class="mt-4 rounded-xl bg-[#E8F1FC] px-6 py-5 text-[#004C99]">
                    <p class="text-base font-semibold">Menunggu daftar hadir dari Ketua Sidang</p>
                    <p class="mt-1 text-sm">Lembar feedback dan penilaian dibuka setelah Ketua Sidang{{ $ketuaName ? " ({$ketuaName})" : '' }} mengunggah daftar hadir.</p>
                </div>
            @endif
        </section>
    @elseif ($tab === 'pelaksanaan' && ! $terkirim)
        <div class="rounded-xl bg-[#E8F1FC] px-6 py-5 text-[#004C99]">
            <p class="text-base font-semibold">Menunggu daftar hadir dari Ketua Sidang</p>
            <p class="mt-1 text-sm">Lembar feedback dan penilaian dibuka setelah Ketua Sidang{{ $ketuaName ? " ({$ketuaName})" : '' }} mengunggah daftar hadir.</p>
        </div>
    @elseif ($tab === 'pelaksanaan')
        @include('modul2-assessment::livewire.partials.tab-feedback')
    @elseif ($tab === 'keputusan' && ! $terkirim)
        <div class="rounded-xl bg-[#E8F1FC] px-6 py-5 text-[#004C99]">
            <p class="text-base font-semibold">Menunggu daftar hadir dari Ketua Sidang</p>
            <p class="mt-1 text-sm">Berita acara dibuka setelah Ketua Sidang{{ $ketuaName ? " ({$ketuaName})" : '' }} mengunggah daftar hadir.</p>
        </div>
    @elseif ($tab === 'keputusan')
        @include('modul2-assessment::livewire.partials.tab-keputusan')
    @elseif ($tab === 'revisi')
        @include('modul2-assessment::livewire.partials.tab-revisi')
    @else
        <section class="{{ $kartu }} p-6">
            <h2 class="text-lg font-semibold leading-7 text-fite-text">{{ $tabs[$tab] }}</h2>
            <p class="mt-1 text-sm text-fite-text-secondary">Bagian ini belum tersedia pada versi ini.</p>
        </section>
    @endif

    {{-- Konfirmasi kirim berita acara --}}
    @if ($konfirmasiBa && $namaBa)
        <div class="fixed inset-x-0 bottom-0 top-16 z-30 flex items-start justify-center bg-black/40 p-4 pt-24 md:top-[72px] lg:left-[260px]" wire:keydown.escape.window="batalKonfirmasiBa">
            <div role="dialog" aria-modal="true" aria-labelledby="judul-kirim-ba" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-xl">
                <h2 id="judul-kirim-ba" class="text-lg font-semibold leading-7 text-fite-text">Kirim berita acara</h2>
                <div class="mt-3 flex items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3">
                    <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-fite-text">{{ $baContoh ? $namaBaContoh : $namaBa }}</p>
                        <p class="text-xs text-fite-text-secondary">{{ $baContoh ? 'Berkas contoh (demo) · hasil pengisian template di luar sistem' : 'Berkas pilihan Anda · hasil pengisian template di luar sistem' }}</p>
                    </div>
                </div>
                <label for="hasil-ba" class="mt-4 block text-sm font-medium text-fite-text">Hasil sesuai berita acara <span class="text-[#DC3545]">*</span></label>
                <select id="hasil-ba" wire:model="hasil" class="mt-1.5 h-11 w-full rounded-lg border border-[#9AA3AF] bg-white px-3 text-sm text-fite-text focus-visible:outline-2 focus-visible:outline-fite-primary">
                    @foreach ($hasilOpsi as $opsi)
                        <option value="{{ $opsi->value }}">{{ $opsi->label() }}</option>
                    @endforeach
                </select>
                @error('hasil')
                    <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $message }}</p>
                @enderror
                <p class="mt-2 text-xs text-fite-text-secondary">Dipakai sistem untuk melanjutkan alur (revisi, selesai, atau tindak lanjut). Rincian keputusan ada di berkas berita acara.</p>
                <p class="mt-3 text-xs text-fite-text-secondary">Setelah dikirim, mahasiswa dan seluruh dosen panitia dapat melihat berkas ini.</p>
                <div class="mt-4 flex justify-end gap-3 border-t border-fite-border pt-3.5">
                    <x-ui.button variant="secondary" wire:click="batalKonfirmasiBa">Batal</x-ui.button>
                    <x-ui.button wire:click="kirimBa" wire:loading.attr="disabled" wire:target="kirimBa">Kirim</x-ui.button>
                </div>
            </div>
        </div>
    @endif

    {{-- Konfirmasi kirim lembar feedback --}}
    @if ($konfirmasiFeedback && $namaFeedback)
        <div class="fixed inset-x-0 bottom-0 top-16 z-30 flex items-start justify-center bg-black/40 p-4 pt-24 md:top-[72px] lg:left-[260px]" wire:keydown.escape.window="batalKonfirmasiFeedback">
            <div role="dialog" aria-modal="true" aria-labelledby="judul-kirim-feedback" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-xl">
                <h2 id="judul-kirim-feedback" class="text-lg font-semibold leading-7 text-fite-text">Kirim lembar feedback</h2>
                <div class="mt-3 flex items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3">
                    <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-fite-text">{{ $feedbackContoh ? $namaFeedbackContoh : $namaFeedback }}</p>
                        <p class="text-xs text-fite-text-secondary">{{ $feedbackContoh ? 'Berkas contoh (demo) · hasil pengisian template di luar sistem' : 'Berkas pilihan Anda · hasil pengisian template di luar sistem' }}</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-fite-text-secondary">Setelah dikirim, dosen lain dan mahasiswa kelompok dapat melihat berkas ini.</p>
                <div class="mt-4 flex justify-end gap-3 border-t border-fite-border pt-3.5">
                    <x-ui.button variant="secondary" wire:click="batalKonfirmasiFeedback">Batal</x-ui.button>
                    <x-ui.button wire:click="kirimFeedback" wire:loading.attr="disabled" wire:target="kirimFeedback">Kirim</x-ui.button>
                </div>
            </div>
        </div>
    @endif

    {{-- Konfirmasi kirim --}}
    @if ($tampilkanKonfirmasi && $namaBerkas)
        <div class="fixed inset-x-0 bottom-0 top-16 z-30 flex items-start justify-center bg-black/40 p-4 pt-24 md:top-[72px] lg:left-[260px]" wire:keydown.escape.window="batalKonfirmasi">
            <div role="dialog" aria-modal="true" aria-labelledby="judul-kirim-daftar-hadir" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-xl">
                <h2 id="judul-kirim-daftar-hadir" class="text-lg font-semibold leading-7 text-fite-text">Kirim daftar hadir</h2>
                <div class="mt-3 flex items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3">
                    <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-fite-text">{{ $berkasContoh ? $namaContoh : $namaBerkas }}</p>
                        <p class="text-xs text-fite-text-secondary">{{ $berkasContoh ? 'Berkas contoh (demo) · hasil pengisian template di luar sistem' : 'Berkas pilihan Anda · hasil pengisian template di luar sistem' }}</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-fite-text-secondary">Setelah dikirim, Pembimbing 2, Penguji 1, dan Penguji 2 dapat melihat berkas ini.</p>
                <div class="mt-4 flex justify-end gap-3 border-t border-fite-border pt-3.5">
                    <x-ui.button variant="secondary" wire:click="batalKonfirmasi">Batal</x-ui.button>
                    <x-ui.button wire:click="kirim" wire:loading.attr="disabled" wire:target="kirim">Kirim</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
