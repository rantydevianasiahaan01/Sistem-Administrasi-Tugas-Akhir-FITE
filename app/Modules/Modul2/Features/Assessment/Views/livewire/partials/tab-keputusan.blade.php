{{-- F08.6 + F08.5: Keputusan & berita acara, rekap nilai sementara (Figma 114:639, 114:868). Figma F08.6: M08 › 107:461 (Ketua Sidang, unggah & keputusan), 108:533 (terkirim, menunggu konfirmasi), 118:993 / 118:2957 / 120:2377 (Pembimbing 2 dan penguji mengonfirmasi). Memakai variabel halaman induk. --}}
@php
    $namaKetua = $ketuaName ?? 'Ketua Sidang';
    $namaTemplatBa = \App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::namaBerkas(\App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::BERITA_ACARA, $room['stageName']);
    $berkasTemplatBa = \App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::url(\App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::BERITA_ACARA, $room['stageName']);
    $adaBa = $minutes !== null;
    $bisaKirimBa = $isKetua && ! $room['closed'] && ! $kurangBa;
    $tombolUtama = 'inline-flex h-11 items-center gap-2 rounded-lg bg-[#0066CC] px-4 text-sm font-semibold text-white hover:bg-fite-primary-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary';
    $jumlahKonfirmasi = $adaBa ? count($minutes['confirmations']) + 1 : 0;
    $hasilBa = $adaBa ? $minutes['record']->outcome : null;
@endphp

{{-- Kartu 1: prasyarat --}}
<section class="{{ $kartu }} p-6" aria-labelledby="judul-keputusan">
    <h2 id="judul-keputusan" class="text-lg font-semibold leading-7 text-fite-text">Keputusan &amp; Berita Acara</h2>
    <p class="mt-0.5 text-xs text-fite-text-secondary">
        @if ($isKetua)
            Anda Ketua Sidang (Pembimbing 1): unduh template berita acara, isi keputusan di luar sistem, lalu unggah dan kirim ke mahasiswa dan seluruh dosen.
        @else
            Berita acara dibuat dan diunggah Ketua Sidang (Pembimbing 1) {{ $namaKetua }}{{ str_ends_with($namaKetua, '.') ? '' : '.' }} Setelah dikirim, Anda mengonfirmasi berita acara di sini.
        @endif
    </p>

    <ul class="mt-5 grid gap-x-10 gap-y-4 sm:grid-cols-2">
        <li class="flex items-start gap-2.5">
            <span class="mt-0.5 inline-flex size-[18px] shrink-0 items-center justify-center rounded-full bg-[#28A745] text-[10px] font-bold text-white">✓</span>
            <div>
                <p class="text-sm font-medium text-fite-text">Daftar hadir</p>
                <p class="text-xs text-fite-text-secondary">Diunggah {{ $waktu($attendance['record']->uploadedAt) }}</p>
            </div>
        </li>
        @foreach ($feedbackSemua as $baris)
            <li wire:key="syarat-{{ $baris['lecturerId'] }}" class="flex items-start gap-2.5">
                @if ($baris['record'])
                    <span class="mt-0.5 inline-flex size-[18px] shrink-0 items-center justify-center rounded-full bg-[#28A745] text-[10px] font-bold text-white">✓</span>
                @else
                    <span class="mt-0.5 inline-flex size-[18px] shrink-0 rounded-full border-2 border-[#F59E0B]"></span>
                @endif
                <div>
                    <p class="text-sm font-medium text-fite-text">Lembar feedback {{ $baris['label'] }}</p>
                    <p class="text-xs text-fite-text-secondary">{{ $baris['record'] ? 'Kiriman ke-'.$baris['record']->version.' · '.$waktu($baris['record']->submittedAt) : 'Belum dikirim' }}</p>
                </div>
            </li>
        @endforeach
        @if ($rekap)
            @foreach (\App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace::FEEDBACK_LABELS as $peranNilai => $labelNilai)
                <li wire:key="syarat-nilai-{{ $peranNilai }}" class="flex items-start gap-2.5">
                    @if ($rekap['locked'][$peranNilai])
                        <span class="mt-0.5 inline-flex size-[18px] shrink-0 items-center justify-center rounded-full bg-[#28A745] text-[10px] font-bold text-white">✓</span>
                    @else
                        <span class="mt-0.5 inline-flex size-[18px] shrink-0 rounded-full border-2 border-[#F59E0B]"></span>
                    @endif
                    <div>
                        <p class="text-sm font-medium text-fite-text">Nilai {{ $labelNilai }}</p>
                        <p class="text-xs text-fite-text-secondary">{{ $rekap['locked'][$peranNilai] ? 'Terkunci' : 'Belum dikirim' }}</p>
                    </div>
                </li>
            @endforeach
        @endif
    </ul>

    @if ($rekap)
        @php
            $angkaRekap = fn (?float $n): string => $n === null ? 'Belum dinilai' : number_format($n, 2, ',', '.');
        @endphp
        <h3 class="mt-6 text-sm font-medium text-fite-text">Rekap nilai sementara (informasi bagi panitia)</h3>
        <table class="mt-2 w-full text-left">
            <thead>
                <tr class="bg-[#F8FAFC] text-xs font-medium text-fite-text-secondary">
                    <th scope="col" class="px-4 py-3 font-medium">Mahasiswa</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">{{ $rekap['labelNs'] }} ({{ rtrim(rtrim(number_format($rekap['weightNs'], 2, ',', ''), '0'), ',') }}%)</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">{{ $rekap['labelNb'] }} ({{ rtrim(rtrim(number_format($rekap['weightNb'], 2, ',', ''), '0'), ',') }}%)</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">Nilai sementara</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekap['rows'] as $baris)
                    <tr wire:key="rekap-{{ $baris['id'] }}" class="border-t border-fite-border text-sm text-fite-text">
                        <th scope="row" class="px-4 py-3.5 font-normal">{{ $baris['name'] }}</th>
                        <td class="px-4 py-3.5 text-right {{ $baris['ns'] === null ? 'text-xs text-fite-text-secondary' : '' }}">{{ $angkaRekap($baris['ns']) }}</td>
                        <td class="px-4 py-3.5 text-right {{ $baris['nb'] === null ? 'text-xs text-fite-text-secondary' : '' }}">{{ $angkaRekap($baris['nb']) }}</td>
                        <td class="px-4 py-3.5 text-right font-bold {{ $baris['provisional'] === null ? 'text-xs font-normal text-fite-text-secondary' : '' }}">{{ $angkaRekap($baris['provisional']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($rekap['error'])
            <p role="alert" class="mt-3 text-xs text-[#B02A37]">{{ $rekap['error'] }}</p>
        @endif
        <p class="mt-3 text-xs leading-5 text-fite-text-secondary">{{ $rekap['footnote'] }}</p>
    @endif
</section>

{{-- Kartu 2: berita acara --}}
@if ($isKetua || $adaBa)
    <section class="{{ $kartu }} p-6" aria-labelledby="judul-berita-acara">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="judul-berita-acara" class="text-lg font-semibold leading-7 text-fite-text">Berita acara · {{ $nomorBa }}</h2>
                <p class="mt-0.5 text-xs text-fite-text-secondary">
                    @if ($isKetua)
                        Unggah berita acara yang sudah diisi dan ditandatangani, pilih hasilnya, lalu kirim. Bila salah kirim, unggah ulang sebelum semua dosen mengonfirmasi.
                    @else
                        Berkas berita acara terakhir dari Ketua Sidang.
                    @endif
                </p>
            </div>
            <span @class([$chip, 'mt-2', 'bg-[#F0FDF4] text-[#166534]' => $adaBa, 'bg-[#FFFBEB] text-[#92400E]' => ! $adaBa])>{{ $adaBa ? 'Terkirim' : 'Belum dikirim' }}</span>
        </div>

        @if ($adaBa)
            <p class="mt-2.5 flex flex-wrap items-center gap-2 text-xs text-fite-text-secondary">
                Hasil: <span class="{{ $chip }} bg-[#EFF6FF] text-[#004C99]">{{ $hasilBa->label() }}</span>
                · dikirim {{ $waktu($minutes['record']->submittedAt) }}
            </p>
        @endif

        @if ($isKetua)
            <div class="mt-4 border-t border-fite-border pt-3.5">
                <div class="flex items-center gap-2">
                    <span class="inline-flex size-[22px] items-center justify-center rounded-full bg-[#0066CC] text-[11px] font-bold text-white">1</span>
                    <h3 class="text-sm font-medium text-fite-text">Unduh template</h3>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3">
                    <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-fite-text">{{ $namaTemplatBa }}</p>
                        <p class="text-xs text-fite-text-secondary">Template Berita Acara · diisi di luar sistem</p>
                    </div>
                    <a href="{{ $berkasTemplatBa }}" download="{{ $namaTemplatBa }}" class="{{ $tombolGaris }}">
                        <img src="{{ $ikon('unduh') }}" alt="" class="size-5">Unduh template
                    </a>
                </div>
            </div>

            <div class="mt-4 border-t border-fite-border pt-3.5">
                <div class="flex items-center gap-2">
                    <span class="inline-flex size-[22px] items-center justify-center rounded-full bg-[#0066CC] text-[11px] font-bold text-white">2</span>
                    <h3 class="text-sm font-medium text-fite-text">{{ $adaBa ? 'Berkas terkirim' : 'Unggah berkas yang sudah diisi' }}</h3>
                </div>
@endif

        @if ($adaBa)
            <div class="mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-2.5">
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-[#F0FDF4]">
                    <img src="{{ $ikon('centang') }}" alt="" class="size-5">
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-fite-text">{{ $minutes['fileName'] }}</p>
                    <p class="text-xs text-fite-text-secondary">Kiriman ke-{{ $minutes['record']->version }} · {{ $minutes['uploaderName'] }} · {{ $waktu($minutes['record']->submittedAt) }}</p>
                </div>
                <span class="{{ $chip }} bg-[#F0FDF4] text-[#166534]">Terbaru</span>
                <button type="button" wire:click="pratinjau({{ $minutes['record']->fileId }})" class="{{ $tautan }}">
                    <img src="{{ $ikon('lihat') }}" alt="" class="size-5">{{ $isKetua ? 'Tinjau ulang' : 'Pratinjau' }}
                </button>
            </div>
        @endif

        @if ($isKetua)
                @if ($room['closed'])
                    <p class="mt-3 text-xs text-fite-text-secondary">Berita acara sudah dikonfirmasi lengkap; tidak dapat diunggah ulang.</p>
                @elseif ($kurangBa)
                    <div class="mt-3 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] px-3.5 py-3 text-[13px] text-[#92400E]">{{ $kurangBa }}</div>
                @elseif ($adaBa)
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                        <label class="{{ $tombolGaris }}">
                            <img src="{{ $ikon('ulang') }}" alt="" class="size-5">Unggah ulang
                            <input type="file" wire:model="berkasBa" accept=".pdf,.jpg,.jpeg,.png" class="sr-only">
                        </label>
                        @if ($demo)
                            <button type="button" wire:click="gunakanBaContoh" class="{{ $tautan }}">Gunakan berkas contoh (demo)</button>
                        @endif
                        <span class="text-xs text-fite-text-secondary">Salah kirim? Unggah ulang; pihak lain melihat kiriman terbaru.</span>
                    </div>
                @else
                    <div class="mt-3 flex min-h-[116px] flex-col items-center justify-center rounded-lg border border-dashed border-[#9AA3AF] bg-[#FAFBFD] px-3 py-4 text-center">
                        <p class="text-sm font-medium text-fite-text">Unggah berita acara yang sudah diisi</p>
                        <p class="text-xs text-fite-text-secondary">
                            <span wire:loading.remove wire:target="berkasBa">PDF/JPG/PNG (pindaian) · maks 10 MB</span>
                            <span wire:loading wire:target="berkasBa">Mengunggah…</span>
                        </p>
                        <div class="mt-3 flex flex-wrap items-center justify-center gap-4">
                            <label class="inline-flex h-[34px] cursor-pointer items-center gap-2 rounded-lg bg-[#0066CC] px-3 text-[13px] font-semibold text-white hover:bg-fite-primary-dark focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-fite-primary">
                                <img src="{{ $ikon('unggah') }}" alt="" class="size-5 brightness-0 invert">Pilih berkas
                                <input type="file" wire:model="berkasBa" accept=".pdf,.jpg,.jpeg,.png" class="sr-only">
                            </label>
                            @if ($demo)
                                <button type="button" wire:click="gunakanBaContoh" class="{{ $tautan }}">Gunakan berkas contoh (demo)</button>
                            @endif
                        </div>
                    </div>
                @endif
                @error('berkasBa')
                    <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $message }}</p>
                @enderror
            </div>
        @elseif ($adaBa)
            <p class="mt-3 text-xs text-fite-text-secondary">Ditampilkan kiriman terakhir dari {{ $namaKetua }}.</p>
        @endif
    </section>
@else
    <div class="rounded-xl bg-[#E8F1FC] px-6 py-5 text-[#004C99]">
        <p class="text-base font-semibold">Menunggu berita acara dari Ketua Sidang</p>
        <p class="mt-1 text-sm">Anda mengonfirmasi berita acara setelah Ketua Sidang{{ $ketuaName ? " ({$ketuaName})" : '' }} mengunggahnya.</p>
    </div>
@endif

{{-- Kartu 3: konfirmasi --}}
@if ($adaBa)
    <section class="{{ $kartu }} p-6" aria-labelledby="judul-konfirmasi-ba">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="judul-konfirmasi-ba" class="text-sm font-semibold text-fite-text">Konfirmasi berita acara</h2>
                <p class="text-xs text-fite-text-secondary">Seluruh dosen panitia mengonfirmasi kiriman terakhir berita acara.</p>
            </div>
            <span @class([$chip, 'bg-[#F0FDF4] text-[#166534]' => $jumlahKonfirmasi === 4, 'bg-[#FFFBEB] text-[#92400E]' => $jumlahKonfirmasi !== 4])>{{ $jumlahKonfirmasi }}/4 konfirmasi</span>
        </div>

        <table class="mt-4 w-full text-left">
            <thead>
                <tr class="bg-[#F8FAFC] text-xs font-medium text-fite-text-secondary">
                    <th scope="col" class="w-[40%] px-4 py-3 font-medium">Dosen</th>
                    <th scope="col" class="w-[30%] px-4 py-3 font-medium">Peran</th>
                    <th scope="col" class="px-4 py-3 font-medium">Konfirmasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($feedbackSemua as $baris)
                    @php
                        $konfirmasi = collect($minutes['confirmations'])->firstWhere('lecturerId', $baris['lecturerId']);
                    @endphp
                    <tr wire:key="konfirmasi-{{ $baris['lecturerId'] }}" class="border-t border-fite-border">
                        <td class="px-4 py-3.5 text-sm text-fite-text">{{ $baris['name'] }}</td>
                        <td class="px-4 py-3.5 text-sm text-fite-text">{{ \App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace::ROLE_LABELS[$baris['role']] }}</td>
                        <td class="px-4 py-3.5">
                            @if ($baris['role'] === 'supervisor_1')
                                <span class="{{ $chip }} bg-[#F0FDF4] text-[#166534]">Pengirim · {{ $waktu($minutes['record']->submittedAt) }}</span>
                            @elseif ($konfirmasi)
                                <span class="{{ $chip }} bg-[#F0FDF4] text-[#166534]">Terkonfirmasi · {{ $waktu($konfirmasi->confirmedAt) }}</span>
                            @else
                                <span class="{{ $chip }} bg-[#FFFBEB] text-[#92400E]">Menunggu</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button type="button" wire:click="pratinjau({{ $minutes['record']->fileId }})" class="{{ $tombolGaris }} h-11 px-4 text-sm">
                <img src="{{ $ikon('berkas') }}" alt="" class="size-5">Lihat berita acara
            </button>
            @if (! $isKetua && ! $konfirmasiSaya && ! $room['closed'])
                <button type="button" wire:click="konfirmasiBeritaAcara" wire:loading.attr="disabled" wire:target="konfirmasiBeritaAcara" class="{{ $tombolUtama }}">
                    <img src="{{ $ikon('centang') }}" alt="" class="size-5 brightness-0 invert">Konfirmasi berita acara
                </button>
            @endif
        </div>
    </section>
@endif
