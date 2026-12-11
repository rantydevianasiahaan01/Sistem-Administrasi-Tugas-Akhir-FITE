{{--
    Kelulusan › Penerbitan Surat (BAAF). Antrean & riwayat penerbitan; Pratinjau kelompok: informasi, syarat penerbitan,
    tabel STMS dan SKL per mahasiswa (Unggah berkas → Siap dikirim → Kirim → Terkirim), modal unggah dan modal kirim.
    Variabel dari BaafLetterIssuancePage.
--}}
@php
    use App\Modules\Modul2\Features\Graduation\Data\LetterRow;
    use App\Modules\Modul2\Features\Graduation\Models\GraduationLetter;
    use App\Shared\Support\TanggalWib;

    $waktuWib = fn ($nilai) => \Carbon\Carbon::parse($nilai)->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y · H.i').' WIB';
    $cardClass = 'rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6';
    $ikonMata = '<svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" /><circle cx="12" cy="12" r="3" /></svg>';
    $ikonUnggah = '<svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" /></svg>';
    $ikonKirim = '<svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4z" /></svg>';
    $ikonDokumen = '<svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z" /><path d="M14 3v5h5M8 13h8M8 17h6" /></svg>';
@endphp

<div class="space-y-5 sm:space-y-6">
    <div class="space-y-1.5">
        <h1 class="text-[22px] font-semibold leading-[27px] tracking-[-0.22px] text-fite-text sm:text-2xl">Penerbitan Surat</h1>
        <p class="text-[13px] leading-5 text-fite-text-secondary sm:text-sm">STMS dan SKL dibuat serta ditandatangani di luar sistem. BAAF mengunggah berkas per mahasiswa, lalu mengirimkannya ke mahasiswa.</p>
    </div>

    @if ($detailGroupId === null)
        {{-- Card 1: antrean --}}
        <section class="{{ $cardClass }}">
            <h2 class="text-base font-semibold leading-6 text-fite-text">Menunggu penerbitan surat</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Kelompok yang sudah menyelesaikan Sidang TA-II.</p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kelompok</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Judul &amp; anggota</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kegiatan</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Status surat</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-fite-text-secondary"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($queue as $row)
                            <tr wire:key="surat-antrean-{{ $row->groupId }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $row->groupCode }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    <p class="leading-5">{{ $row->title }}</p>
                                    <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ implode(', ', $row->memberNames) }}</p>
                                </td>
                                <td class="px-4 py-4 text-sm text-fite-text">STMS &amp; SKL</td>
                                <td class="px-4 py-4 text-sm text-fite-text">{{ $row->statusLabel() }}</td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <button type="button" wire:click="bukaDetail({{ $row->groupId }})"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-fite-primary bg-white px-3.5 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                        {!! $ikonMata !!}<span>Pratinjau<span class="sr-only"> {{ $row->groupCode }}</span></span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-fite-border">
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-fite-text-secondary">Tidak ada kelompok yang menunggu penerbitan surat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Card 2: riwayat --}}
        <section class="{{ $cardClass }}">
            <h2 class="text-base font-semibold leading-6 text-fite-text">Riwayat penerbitan surat</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Kelompok yang seluruh STMS dan SKL-nya sudah terkirim ke mahasiswa.</p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kelompok</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Judul</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kegiatan</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Waktu</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Hasil</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-fite-text-secondary"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $hx)
                            <tr wire:key="surat-riwayat-{{ $hx->groupId }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $hx->groupCode }}</td>
                                <td class="px-4 py-4 text-sm leading-5 text-fite-text">{{ $hx->title }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">STMS &amp; SKL</td>
                                <td class="px-4 py-4 text-sm text-fite-text">{{ $hx->completedAt ? $waktuWib($hx->completedAt) : '—' }}</td>
                                <td class="px-4 py-4 text-sm whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium leading-4 text-[#166534]">Siap yudisium</span>
                                </td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <button type="button" wire:click="bukaDetail({{ $hx->groupId }})"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                        {!! $ikonMata !!}<span>Tinjau</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-fite-border">
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-fite-text-secondary">Belum ada riwayat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @else
        <div>
            <button type="button" wire:click="kembaliKeDaftar"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-sm font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6" /></svg>
                <span>Kembali ke daftar</span>
            </button>
        </div>

        @if ($pesanGalat)
            <x-ui.alert variant="danger" heading="Surat Tidak Dapat Diproses">{{ $pesanGalat }}</x-ui.alert>
        @endif
        @if ($pesanSukses)
            <x-ui.alert variant="success" heading="Tersimpan">{{ $pesanSukses }}</x-ui.alert>
        @endif

        @if ($detail === null)
            <x-ui.empty-state icon="document-text" title="Belum dapat diterbitkan" description="Kelompok ini belum menyelesaikan Sidang TA-II.">
                <x-ui.button variant="secondary" wire:click="kembaliKeDaftar">Kembali ke daftar</x-ui.button>
            </x-ui.empty-state>
        @else
            {{-- Card 1: informasi kelompok --}}
            <section class="{{ $cardClass }}">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-center rounded-full bg-[#EFF6FF] px-2.5 py-1 text-xs font-medium leading-4 text-[#004C99]">{{ $detail->groupCode }}</span>
                    @if ($detail->studyProgramCode !== '')
                        <span class="inline-flex items-center rounded-full bg-[#F1F5F9] px-2.5 py-1 text-xs font-medium leading-4 text-[#334155]">{{ $detail->studyProgramCode }}</span>
                    @endif
                </div>
                <h2 class="mt-2 text-lg font-semibold leading-7 text-fite-text sm:text-[19px]">{{ $detail->title }}</h2>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Bidang {{ $detail->field }}</p>

                <div class="mt-5">
                    <p class="text-xs font-semibold leading-4 text-fite-text">Anggota kelompok</p>
                    <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($detail->members as $member)
                            <div wire:key="surat-anggota-{{ $member['id'] }}" class="flex items-center gap-3 rounded-[10px] border border-fite-border bg-white p-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#E6F0FB] text-[13px] font-semibold text-fite-primary">{{ $member['initials'] }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium leading-5 text-fite-text">{{ $member['name'] }}</p>
                                    <p class="truncate text-xs leading-4 text-fite-text-secondary">{{ $member['nim'] }} · {{ $member['classLabel'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Pembimbing 1</p>
                        <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->primarySupervisor }}</p>
                    </div>
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Pembimbing 2</p>
                        <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->secondarySupervisor ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Hasil Sidang TA-II</p>
                        @foreach ($detail->results as $hasil)
                            <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $hasil['name'] }}: {{ $hasil['label'] }}</p>
                        @endforeach
                    </div>
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Status</p>
                        <div class="mt-1">
                            @if ($detail->complete())
                                <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium leading-4 text-[#166534]">Siap yudisium</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-[#FFFBEB] px-2.5 py-1 text-xs font-medium leading-4 text-[#92400E]">Proses penerbitan</span>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            {{-- Card 2: syarat penerbitan --}}
            <section class="{{ $cardClass }}">
                <h3 class="text-base font-semibold leading-6 text-fite-text">Syarat penerbitan</h3>
                <ul class="mt-4 space-y-3">
                    @foreach ([
                        ['Hasil Sidang TA-II minimal Lulus Dengan Perbaikan dan revisi disetujui', $detail->resultOk],
                        ['Artefak akhir diterima BAAF', $detail->artifactsOk],
                        ['Nilai akhir sudah final dan tiap fase minimal BC', $detail->gradesOk],
                    ] as [$syarat, $terpenuhi])
                        <li class="flex items-center gap-3 text-sm leading-5 {{ $terpenuhi ? 'text-fite-text' : 'text-fite-text-secondary' }}">
                            @if ($terpenuhi)
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-[#F0FDF4] text-[#16A34A]">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-label="Terpenuhi"><path d="M5 12l5 5L20 7" /></svg>
                                </span>
                            @else
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full border-2 border-dashed border-[#CBD5E1]" aria-label="Belum terpenuhi"></span>
                            @endif
                            <span>{{ $syarat }}@unless ($terpenuhi)<span class="ml-1.5 text-xs text-[#B45309]">· Belum terpenuhi</span>@endunless</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Card 3 & 4: STMS dan SKL --}}
            @foreach ([
                GraduationLetter::TYPE_STMS => ['Surat Tanda Telah Menyelesaikan Sidang (STMS)', 'Dibuat dan ditandatangani BAAF di luar sistem. Unggah berkas STMS per mahasiswa, lalu kirim ke mahasiswa.', 'Butuh hasil Sidang TA-II minimal Lulus Dengan Perbaikan dan revisi disetujui.'],
                GraduationLetter::TYPE_SKL => ['Surat Keterangan Lulus TA (SKL)', 'Ditandatangani Prodi di luar sistem. Unggah berkas SKL per mahasiswa, lalu kirim ke mahasiswa.', 'Butuh seluruh syarat penerbitan terpenuhi.'],
            ] as $type => [$judul, $sub, $syaratTeks])
                @php
                    $rows = $detail->rows($type);
                    $terkirim = $detail->sentCount($type);
                    $lengkap = $detail->allSent($type);
                    $boleh = $detail->allows($type);
                @endphp
                <section wire:key="kartu-{{ $type }}" class="{{ $cardClass }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base font-semibold leading-6 text-fite-text sm:text-lg">{{ $judul }}</h3>
                            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ $sub }}</p>
                        </div>
                        <span @class([
                            'mt-4 inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-medium leading-4',
                            'bg-[#F0FDF4] text-[#166534]' => $lengkap,
                            'bg-[#F1F5F9] text-[#334155]' => ! $lengkap,
                        ])>{{ $terkirim }}/{{ count($rows) }} terkirim</span>
                    </div>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[820px] border-collapse text-left">
                            <thead>
                                <tr class="bg-[#F8FAFC]">
                                    <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Mahasiswa</th>
                                    <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Nomor surat</th>
                                    <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Berkas surat (PDF)</th>
                                    <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Status</th>
                                    <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr wire:key="baris-{{ $row->key() }}" class="border-b border-fite-border align-middle">
                                        <td class="px-4 py-4">
                                            <p class="text-sm font-medium leading-5 text-fite-text">{{ $row->name }}</p>
                                            <p class="text-xs leading-4 text-fite-text-secondary">{{ $row->nim }}</p>
                                        </td>
                                        <td class="px-4 py-4 text-sm whitespace-nowrap text-fite-text">{{ $row->state === LetterRow::NONE ? '—' : $row->number }}</td>
                                        <td class="px-4 py-4">
                                            @if ($row->state === LetterRow::NONE)
                                                <span class="text-sm text-[#9CA3AF]">Belum diunggah</span>
                                            @else
                                                <div class="flex items-center gap-3">
                                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#E6F0FB] text-fite-primary">{!! $ikonDokumen !!}</span>
                                                    <div class="min-w-0">
                                                        <p class="truncate text-sm font-medium leading-5 text-fite-text">{{ $row->fileName }}</p>
                                                        <p class="text-xs leading-4 text-fite-text-secondary">{{ $row->sizeLabel() }} · {{ $row->state === LetterRow::SENT ? 'terkirim' : 'diunggah' }} {{ TanggalWib::pendek($row->at) }}</p>
                                                    </div>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            <span @class([
                                                'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium leading-4',
                                                'bg-[#F0FDF4] text-[#166534]' => $row->state === LetterRow::SENT,
                                                'bg-[#EFF6FF] text-[#1C398E]' => $row->state === LetterRow::DRAFT,
                                                'bg-[#F1F5F9] text-[#1E2939]' => $row->state === LetterRow::NONE,
                                            ])>{{ $row->statusLabel() }}</span>
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            @if ($row->state === LetterRow::SENT)
                                                @php $url = $viewUrls[$row->key()] ?? null; @endphp
                                                @if ($url)
                                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                                        class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-fite-primary hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                                        {!! $ikonMata !!}<span>Lihat<span class="sr-only"> {{ strtoupper($type) }} {{ $row->name }}</span></span>
                                                    </a>
                                                @else
                                                    <span class="inline-flex h-9 items-center gap-1.5 px-2 text-sm font-semibold text-fite-text-secondary">{!! $ikonMata !!}<span>Lihat</span></span>
                                                @endif
                                            @elseif ($row->state === LetterRow::DRAFT)
                                                <div class="flex items-center gap-2">
                                                    <button type="button" wire:click="bukaKirim('{{ $type }}', {{ $row->studentId }})" @disabled(! $boleh)
                                                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-fite-primary px-3.5 text-sm font-semibold text-white transition-colors hover:bg-fite-primary-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:bg-fite-disabled disabled:text-fite-text-secondary">
                                                        {!! $ikonKirim !!}<span>Kirim<span class="sr-only"> {{ strtoupper($type) }} {{ $row->name }}</span></span>
                                                    </button>
                                                    @if ($url = $viewUrls[$row->key()] ?? null)
                                                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-fite-primary hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                                            {!! $ikonMata !!}<span>Lihat<span class="sr-only"> draf {{ strtoupper($type) }} {{ $row->name }}</span></span>
                                                        </a>
                                                    @endif
                                                    <button type="button" wire:click="bukaUnggah('{{ $type }}', {{ $row->studentId }})"
                                                        class="inline-flex h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-fite-primary hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">Ganti</button>
                                                </div>
                                            @else
                                                <button type="button" wire:click="bukaUnggah('{{ $type }}', {{ $row->studentId }})" @disabled(! $boleh)
                                                    @unless ($boleh) title="{{ $syaratTeks }}" @endunless
                                                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-fite-primary bg-white px-3.5 text-sm font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:border-fite-border disabled:text-fite-text-secondary disabled:hover:bg-white">
                                                    {!! $ikonUnggah !!}<span>Unggah berkas<span class="sr-only"> {{ strtoupper($type) }} {{ $row->name }}</span></span>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @unless ($boleh)
                        <p class="mt-3 text-xs leading-4 text-[#B45309]">{{ $syaratTeks }}</p>
                    @endunless

                    @if ($type === GraduationLetter::TYPE_SKL)
                        <div class="mt-5 rounded-lg border border-[#BFDBFE] bg-[#EFF6FF] px-4 py-3 text-[13px] leading-5 text-[#1C398E]">
                            @if ($detail->complete())
                                Semua STMS dan SKL sudah terkirim ke mahasiswa. Kelompok ditandai siap yudisium dan tercatat di Arsip Digital.
                            @else
                                Kirim STMS dan SKL ke setiap mahasiswa. Setelah semua surat terkirim, kelompok ditandai siap yudisium dan tercatat di Arsip Digital.
                            @endif
                        </div>
                    @endif
                </section>
            @endforeach

            {{-- Modal unggah berkas surat --}}
            @if ($unggahRow)
                @php
                    $jenis = $unggahRow->type === GraduationLetter::TYPE_SKL ? 'SKL' : 'STMS';
                    $berkasNama = $berkasSurat ? $berkasSurat->getClientOriginalName() : $berkasContoh;
                    $berkasUkuran = $berkasSurat ? max(1, (int) round($berkasSurat->getSize() / 1024)).' KB' : ($berkasContoh ? '214 KB' : null);
                @endphp
                {{-- Penanda "sedang mengunggah" lewat Alpine, bukan wire:loading.attr: Livewire memulihkan atribut disabled yang
                     tercatat saat unggahan dimulai (masih nonaktif karena belum ada berkas), sehingga tombol Unggah tetap
                     nonaktif walau server sudah mengaktifkannya (temuan demo 40). --}}
                <div class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-4 pt-[10vh]"
                    x-data="{ mengunggah: false }"
                    x-on:livewire-upload-start="mengunggah = true" x-on:livewire-upload-finish="mengunggah = false"
                    x-on:livewire-upload-error="mengunggah = false" x-on:livewire-upload-cancel="mengunggah = false"
                    x-on:keydown.escape.window="$wire.tutupUnggah()" wire:click.self="tutupUnggah">
                    <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-unggah" class="w-full max-w-[600px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                        <h3 id="judul-modal-unggah" class="text-lg font-semibold leading-7 text-fite-text">Unggah {{ $jenis }} · {{ $unggahRow->name }}</h3>
                        <p class="mt-1.5 text-sm leading-5 text-fite-text-secondary">
                            {{ $unggahRow->nim }} · {{ $detail->groupCode }}.
                            @if ($jenis === 'STMS')
                                STMS sudah dibuat, diberi nomor, dan ditandatangani di luar sistem. Cukup unggah berkas finalnya di sini.
                            @else
                                SKL sudah dibuat, diberi nomor, dan ditandatangani Prodi di luar sistem. Cukup unggah berkas finalnya di sini.
                            @endif
                        </p>

                        <div class="mt-4">
                            <label for="berkasSurat" class="block text-sm font-medium leading-5 text-fite-text">Berkas surat (PDF) <span class="text-fite-danger">*</span></label>
                            <label for="berkasSurat" x-data="{ seret: false }"
                                x-on:dragover.prevent="seret = true" x-on:dragleave.prevent="seret = false"
                                x-on:drop.prevent="seret = false; $refs.input.files = $event.dataTransfer.files; $refs.input.dispatchEvent(new Event('change', { bubbles: true }))"
                                x-bind:class="seret ? 'border-fite-primary bg-fite-tint' : 'border-[#CBD5E1] bg-[#F8FAFC] hover:border-fite-primary'"
                                class="mt-1.5 flex cursor-pointer items-center gap-3 rounded-lg border-2 border-dashed px-4 py-3.5 transition-colors focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-fite-primary">
                                <input x-ref="input" id="berkasSurat" type="file" wire:model="berkasSurat" accept=".pdf,application/pdf" class="sr-only">
                                <span class="text-fite-primary">{!! str_replace('size-4', 'size-5', $ikonUnggah) !!}</span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-fite-primary">Pilih berkas atau tarik ke sini</span>
                                    <span class="block text-xs text-fite-text-secondary">PDF · maks. {{ $maxMb }} MB · berkas final (bernomor &amp; bertanda tangan)</span>
                                </span>
                            </label>

                            <p wire:loading wire:target="berkasSurat" class="mt-2 text-xs text-fite-text-secondary">Mengunggah berkas…</p>

                            @if ($berkasNama)
                                <div class="mt-3 flex items-center gap-3 rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-[#16A34A]">{!! $ikonDokumen !!}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium leading-5 text-fite-text">{{ $berkasNama }}</p>
                                        <p class="text-xs leading-4 text-[#166534]">{{ $berkasUkuran }} · siap diunggah</p>
                                    </div>
                                    <button type="button" wire:click="hapusBerkas" class="rounded-md px-2 py-1 text-sm font-semibold text-fite-danger hover:bg-[#FFF1F2]">Hapus</button>
                                </div>
                            @endif

                            @error('berkasSurat')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $message }}</p>
                            @enderror

                            <p class="mt-3 text-xs leading-4 text-fite-text-secondary">Setelah diunggah, status menjadi Siap dikirim. Mahasiswa menerima surat setelah Anda menekan Kirim.</p>
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                            <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="tutupUnggah">Batal</x-ui.button>
                            <button type="button" wire:click="unggah" wire:loading.attr="disabled" wire:target="unggah" @disabled(! $berkasNama)
                                x-bind:class="mengunggah && 'pointer-events-none opacity-60'" x-bind:aria-busy="mengunggah"
                                class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-fite-primary px-5 text-sm font-semibold text-white transition-colors hover:bg-fite-primary-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto">
                                {!! $ikonUnggah !!}<span>Unggah</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Modal konfirmasi kirim --}}
            @if ($kirimRow)
                @php $jenis = $kirimRow->type === GraduationLetter::TYPE_SKL ? 'SKL' : 'STMS'; @endphp
                <div class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-4 pt-[10vh]" x-data
                    x-on:keydown.escape.window="$wire.tutupKirim()" wire:click.self="tutupKirim">
                    <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-kirim" class="w-full max-w-[600px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                        <h3 id="judul-modal-kirim" class="text-lg font-semibold leading-7 text-fite-text">Kirim {{ $jenis }} ke {{ $kirimRow->name }}?</h3>
                        <p class="mt-1.5 text-sm leading-5 text-fite-text-secondary">
                            @if ($jenis === 'STMS')
                                STMS akan diterbitkan dan dikirim ke mahasiswa. Pastikan nomor dan berkas sudah benar serta sudah ditandatangani di luar sistem.
                            @else
                                SKL akan diterbitkan dan dikirim ke mahasiswa. Pastikan berkas sudah benar serta sudah ditandatangani Prodi di luar sistem.
                            @endif
                        </p>

                        <div class="mt-4 flex items-start gap-3 rounded-lg border border-fite-border bg-[#F8FAFC] px-4 py-3.5">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#E6F0FB] text-fite-primary">{!! $ikonDokumen !!}</span>
                            <div class="min-w-0 text-sm leading-5">
                                <p class="truncate font-medium text-fite-text">{{ $kirimRow->fileName }}</p>
                                <p class="text-fite-text-secondary">{{ $jenis === 'STMS' ? 'Nomor '.$kirimRow->number : 'Surat Keterangan Lulus TA' }}</p>
                                <p class="text-fite-text-secondary">{{ $kirimRow->name }} · {{ $kirimRow->nim }}</p>
                            </div>
                            @if ($url = $viewUrls[$kirimRow->key()] ?? null)
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                    class="ml-auto inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-fite-primary hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                    {!! $ikonMata !!}<span>Lihat berkas</span>
                                </a>
                            @endif
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                            <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="tutupKirim">Batal</x-ui.button>
                            <button type="button" wire:click="kirim" wire:loading.attr="disabled" wire:target="kirim"
                                class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-fite-primary px-5 text-sm font-semibold text-white transition-colors hover:bg-fite-primary-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto">
                                {!! $ikonKirim !!}
                                <span wire:loading.remove wire:target="kirim">Ya, kirim</span>
                                <span wire:loading wire:target="kirim">Mengirim...</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    @endif
</div>
