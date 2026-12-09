{{-- F08.4 + F08.8: form penilaian rubrik penguji. Figma: M08 › 119:1331 (Penguji 1, Sidang TA-I), 120:1862 (TA-II), 120:2583 (Penguji 2). Memakai variabel halaman induk. --}}
@php
    $angka = fn (?float $nilai): string => $nilai === null ? '—' : number_format($nilai, 2, ',', '.');
    $terkunci = $mahasiswa !== [] && collect($bagianRubrik)->every(fn (array $b): bool => collect($mahasiswa)->every(fn (array $m): bool => isset($lembarNilai[$b['type']][$m['id']]) && $lembarNilai[$b['type']][$m['id']]['status']->isLocked()));
    $semuaButir = collect($bagianRubrik)->every(fn (array $b): bool => $b['items'] !== []);
    $bisaIsi = ! $terkunci && ! $room['closed'] && $semuaButir && $mahasiswa !== [];
    $persen = fn (float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
    $kolom = 'px-4 py-3 align-top';
    $masukan = 'h-11 rounded-lg border border-[#9AA3AF] bg-white px-2.5 text-sm text-fite-text focus:outline-2 focus:outline-offset-1 focus:outline-fite-primary disabled:bg-[#F8FAFC] disabled:text-fite-text-secondary';
@endphp

<section class="{{ $kartu }} p-6" aria-labelledby="judul-rubrik">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h2 id="judul-rubrik" class="text-lg font-semibold leading-7 text-fite-text">Form penilaian rubrik · {{ \App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace::FEEDBACK_LABELS[$role] }}</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">Rentang 0–100 per butir · bobot dari konfigurasi prodi</p>
        </div>
        @if ($terkunci)
            <span class="{{ $chip }} bg-[#F0FDF4] text-[#166534]">Terkirim · terkunci</span>
        @elseif ($bisaIsi && $demo)
            <button type="button" wire:click="isiContohNilai" class="{{ $tautan }} mt-2">Isi contoh (demo)</button>
        @endif
    </div>

    <div class="mt-4 rounded-lg border border-[#C9DDF5] bg-[#E8F1FC] px-3.5 py-3 text-[13px] leading-5 text-[#004C99]">
        Aturan rubrik: nilai <strong>E</strong> bila laporan TA tidak diserahkan atau pembimbing tidak menyetujui. Isi kolom <strong>Fakta</strong> (bukti pengamatan) pada setiap butir; nilai dan fakta terkunci saat dikirim.
    </div>

    @if (! $semuaButir)
        <p class="mt-5 text-sm text-fite-text-secondary">Butir rubrik untuk komponen ini belum dikonfigurasi Koordinator, sehingga nilai belum dapat diisi.</p>
    @elseif ($mahasiswa === [])
        <p class="mt-5 text-sm text-fite-text-secondary">Belum ada mahasiswa aktif pada kelompok ini.</p>
    @else
        @foreach ($bagianRubrik as $bagian)
            <div wire:key="bagian-{{ $bagian['type'] }}" class="mt-5">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h3 class="text-sm font-medium text-fite-text">{{ $bagian['label'] }}</h3>
                    <p class="text-xs text-fite-text-secondary">Bobot komponen {{ $persen($bagian['weight']) }}% · bobot Anda sebagai {{ \App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace::FEEDBACK_LABELS[$role] }} {{ $persen($bagian['share']) }}%</p>
                </div>

                <div class="mt-2 overflow-x-auto">
                    <table class="w-full min-w-[900px] table-fixed text-left">
                        <caption class="sr-only">Nilai dan fakta per butir rubrik {{ $bagian['label'] }} untuk setiap mahasiswa</caption>
                        <thead>
                            <tr class="bg-[#F8FAFC] text-xs font-medium text-fite-text-secondary">
                                <th scope="col" class="w-[24%] px-4 py-3 font-medium">Butir</th>
                                @foreach ($mahasiswa as $m)
                                    <th scope="col" class="px-4 py-3 text-right font-medium">{{ $m['name'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bagian['items'] as $butir)
                                <tr wire:key="butir-{{ $butir['id'] }}" class="border-t border-fite-border">
                                    <th scope="row" class="{{ $kolom }} font-normal">
                                        <p class="text-sm text-fite-text">{{ $butir['name'] }} <span class="text-xs text-fite-text-secondary">({{ $persen($butir['weight']) }}%)</span></p>
                                        @if ($butir['description'])
                                            <p class="mt-0.5 text-xs text-fite-text-secondary">{{ $butir['description'] }}</p>
                                        @endif
                                    </th>
                                    @foreach ($mahasiswa as $m)
                                        @php($tersimpan = $lembarNilai[$bagian['type']][$m['id']]['items'][$butir['id']] ?? null)
                                        <td wire:key="sel-{{ $m['id'] }}-{{ $butir['id'] }}" class="{{ $kolom }}">
                                            <div class="flex items-start gap-2">
                                                <div class="w-[72px] shrink-0">
                                                    @if ($bisaIsi)
                                                        <input type="number" min="0" max="100" step="0.01" inputmode="decimal"
                                                            wire:model.live.blur="nilai.{{ $m['id'] }}.{{ $butir['id'] }}"
                                                            aria-label="Nilai {{ $butir['name'] }} untuk {{ $m['name'] }}"
                                                            class="{{ $masukan }} w-full">
                                                    @else
                                                        <input type="text" disabled value="{{ $tersimpan ? $angka($tersimpan['score']) : '' }}"
                                                            aria-label="Nilai {{ $butir['name'] }} untuk {{ $m['name'] }}" class="{{ $masukan }} w-full">
                                                    @endif
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    @if ($bisaIsi)
                                                        <input type="text" maxlength="500" placeholder="Fakta"
                                                            wire:model.blur="fakta.{{ $m['id'] }}.{{ $butir['id'] }}"
                                                            aria-label="Fakta {{ $butir['name'] }} untuk {{ $m['name'] }}"
                                                            class="{{ $masukan }} w-full text-xs">
                                                    @else
                                                        <input type="text" disabled value="{{ $tersimpan['evidence'] ?? '' }}"
                                                            aria-label="Fakta {{ $butir['name'] }} untuk {{ $m['name'] }}" class="{{ $masukan }} w-full text-xs">
                                                    @endif
                                                </div>
                                            </div>
                                            @error("nilai.{$m['id']}.{$butir['id']}")
                                                <p role="alert" class="mt-1 text-xs text-[#B02A37]">{{ $message }}</p>
                                            @enderror
                                            @error("fakta.{$m['id']}.{$butir['id']}")
                                                <p role="alert" class="mt-1 text-xs text-[#B02A37]">{{ $message }}</p>
                                            @enderror
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr class="border-t border-fite-border">
                                <th scope="row" class="px-4 py-3.5 text-sm font-bold text-fite-text">Nilai {{ strtolower(str_replace(' (NS)', '', str_replace(' (NB)', '', $bagian['label']))) }} ({{ $bagian['code'] }})</th>
                                @foreach ($mahasiswa as $m)
                                    <td class="px-4 py-3.5 text-right text-sm font-bold text-fite-text">
                                        {{ $angka($terkunci ? ($lembarNilai[$bagian['type']][$m['id']]['total'] ?? null) : ($totalNilai[$bagian['type']][$m['id']] ?? null)) }}
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        @if ($galatNilai)
            <p role="alert" class="mt-3 text-xs text-[#B02A37]">{{ $galatNilai }}</p>
        @endif

        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2">
            @if ($bisaIsi)
                <button type="button" wire:click="simpanDraf" wire:loading.attr="disabled" wire:target="simpanDraf"
                    class="inline-flex h-11 items-center gap-2 rounded-lg border border-[#0066CC] bg-white px-5 text-sm font-semibold text-[#0066CC] hover:bg-fite-tint focus:outline-2 focus:outline-offset-2 focus:outline-fite-primary disabled:opacity-60">
                    Simpan sebagai draf
                </button>
                <button type="button" wire:click="kirimNilai" wire:loading.attr="disabled" wire:target="kirimNilai"
                    wire:confirm="Nilai dan fakta yang dikirim akan terkunci. Lanjutkan?"
                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-[#0066CC] px-5 text-sm font-semibold text-white hover:bg-fite-primary-dark focus:outline-2 focus:outline-offset-2 focus:outline-fite-primary disabled:opacity-60">
                    <img src="{{ $ikon('kunci') }}" alt="" class="size-5 brightness-0 invert">Kirim &amp; kunci nilai
                </button>
                <span class="text-xs text-fite-text-secondary">Draf boleh belum lengkap dan tidak terkunci. Nilai yang sudah dikirim terkunci; hanya Koordinator TA yang dapat membuka kuncinya.</span>
            @elseif ($terkunci)
                <span class="text-xs text-fite-text-secondary">Nilai sudah dikirim dan terkunci; hanya Koordinator TA yang dapat membuka kuncinya.</span>
            @else
                <span class="text-xs text-fite-text-secondary">Sidang sudah ditutup; nilai tidak dapat dikirim.</span>
            @endif
        </div>
    @endif
</section>
