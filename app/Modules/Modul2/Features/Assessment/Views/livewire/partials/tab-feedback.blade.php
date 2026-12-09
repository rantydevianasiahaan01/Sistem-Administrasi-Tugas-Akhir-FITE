{{-- F08.3: lembar feedback dosen. Figma: M08 › 106:736 (Pembimbing 1), 117:941 (Pembimbing 2), 118:2712 (Penguji 1), 120:2171 (Penguji 2). Memakai variabel halaman induk. --}}
@php
    $jenis = str_starts_with($role, 'supervisor') ? 'pembimbing' : 'penguji';
    $jenisTemplat = $jenis === 'pembimbing' ? \App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::FEEDBACK_PEMBIMBING : \App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::FEEDBACK_PENGUJI;
    $namaTemplatFeedback = \App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::namaBerkas($jenisTemplat, $room['stageName']);
    $berkasTemplatFeedback = \App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen::url($jenisTemplat, $room['stageName']);
    $sudahKirim = $feedbackSaya !== null;
    $bisaKirim = ! $room['closed'];
@endphp

<section class="{{ $kartu }} p-6" aria-labelledby="judul-feedback">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h2 id="judul-feedback" class="text-lg font-semibold leading-7 text-fite-text">Lembar feedback {{ $jenis }} · {{ \App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace::FEEDBACK_LABELS[$role] }}</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">Unduh template lembar feedback {{ $jenis }}, isi masukan untuk kelompok, lalu unggah. Mahasiswa melihat kiriman terakhir Anda.</p>
        </div>
        <span @class([$chip, 'mt-2', 'bg-[#F0FDF4] text-[#166534]' => $sudahKirim, 'bg-[#FFFBEB] text-[#92400E]' => ! $sudahKirim])>{{ $sudahKirim ? 'Terkirim' : 'Belum dikirim' }}</span>
    </div>

    <div class="mt-4 border-t border-fite-border pt-3.5">
        <div class="flex items-center gap-2">
            <span class="inline-flex size-[22px] items-center justify-center rounded-full bg-[#0066CC] text-[11px] font-bold text-white">1</span>
            <h3 class="text-sm font-medium text-fite-text">Unduh template</h3>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3">
            <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-fite-text">{{ $namaTemplatFeedback }}</p>
                <p class="text-xs text-fite-text-secondary">Template Lembar Feedback {{ ucfirst($jenis) }} · diisi di luar sistem</p>
            </div>
            <a href="{{ $berkasTemplatFeedback }}" download="{{ $namaTemplatFeedback }}" class="{{ $tombolGaris }}">
                <img src="{{ $ikon('unduh') }}" alt="" class="size-5">Unduh template
            </a>
        </div>
    </div>

    <div class="mt-4 border-t border-fite-border pt-3.5">
        <div class="flex items-center gap-2">
            <span class="inline-flex size-[22px] items-center justify-center rounded-full bg-[#0066CC] text-[11px] font-bold text-white">2</span>
            <h3 class="text-sm font-medium text-fite-text">{{ $sudahKirim ? 'Berkas terkirim' : 'Unggah berkas yang sudah diisi' }}</h3>
        </div>

        @if ($sudahKirim)
            <div class="mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-2.5">
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-[#F0FDF4]">
                    <img src="{{ $ikon('centang') }}" alt="" class="size-5">
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-fite-text">{{ $feedbackSaya['fileName'] }}</p>
                    <p class="text-xs text-fite-text-secondary">Kiriman ke-{{ $feedbackSaya['record']->version }} · {{ $feedbackSaya['uploaderName'] }} · {{ $waktu($feedbackSaya['record']->submittedAt) }}</p>
                </div>
                <span class="{{ $chip }} bg-[#F0FDF4] text-[#166534]">Terbaru</span>
                <button type="button" wire:click="pratinjau({{ $feedbackSaya['record']->feedbackFileId }})" class="{{ $tautan }}">
                    <img src="{{ $ikon('lihat') }}" alt="" class="size-5">Tinjau ulang
                </button>
            </div>
        @endif

        @if ($bisaKirim)
            @if ($sudahKirim)
                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                    <label class="{{ $tombolGaris }}">
                        <img src="{{ $ikon('ulang') }}" alt="" class="size-5">Unggah ulang
                        <input type="file" wire:model="berkasFeedback" accept=".pdf,.docx" class="sr-only">
                    </label>
                    @if ($demo)
                        <button type="button" wire:click="gunakanFeedbackContoh" class="{{ $tautan }}">Gunakan berkas contoh (demo)</button>
                    @endif
                    <span class="text-xs text-fite-text-secondary">Salah kirim? Unggah ulang; pihak lain melihat kiriman terbaru.</span>
                </div>
            @else
                <div class="mt-3 flex min-h-[116px] flex-col items-center justify-center rounded-lg border border-dashed border-[#9AA3AF] bg-[#FAFBFD] px-3 py-4 text-center">
                    <p class="text-sm font-medium text-fite-text">Unggah lembar feedback yang sudah diisi</p>
                    <p class="text-xs text-fite-text-secondary">
                        <span wire:loading.remove wire:target="berkasFeedback">PDF/DOCX · maks 10 MB</span>
                        <span wire:loading wire:target="berkasFeedback">Mengunggah…</span>
                    </p>
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-4">
                        <label class="inline-flex h-[34px] cursor-pointer items-center gap-2 rounded-lg bg-[#0066CC] px-3 text-[13px] font-semibold text-white hover:bg-fite-primary-dark focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-fite-primary">
                            <img src="{{ $ikon('unggah') }}" alt="" class="size-5 brightness-0 invert">Pilih berkas
                            <input type="file" wire:model="berkasFeedback" accept=".pdf,.docx" class="sr-only">
                        </label>
                        @if ($demo)
                            <button type="button" wire:click="gunakanFeedbackContoh" class="{{ $tautan }}">Gunakan berkas contoh (demo)</button>
                        @endif
                    </div>
                </div>
            @endif
            @error('berkasFeedback')
                <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $message }}</p>
            @enderror
        @else
            <p class="mt-3 text-xs text-fite-text-secondary">Sidang sudah ditutup; lembar feedback tidak dapat diubah.</p>
        @endif
    </div>
</section>

@if ($room['stageName'] === 'Seminar Proposal')
    <section class="{{ $kartu }} p-6">
        <div class="rounded-lg border border-[#C9DDF5] bg-[#E8F1FC] px-3.5 py-3 text-[13px] text-[#004C99]">
            Seminar Proposal tidak memiliki nilai angka. Dosen mengunggah lembar feedback untuk kelompok; keputusan ditulis Ketua Sidang pada berita acara.
        </div>
    </section>
@endif

@if ($bagianRubrik !== [])
    @if ($dataBimbingan !== null)
        @include('modul2-assessment::livewire.partials.data-bimbingan')
    @endif

    @include('modul2-assessment::livewire.partials.form-rubrik')
@endif

<section class="{{ $kartu }} p-6" aria-labelledby="judul-feedback-lain">
    <h2 id="judul-feedback-lain" class="text-lg font-semibold leading-7 text-fite-text">Lembar feedback dosen lain</h2>
    <p class="mt-0.5 text-xs text-fite-text-secondary">Kiriman terakhir setiap dosen panitia untuk kelompok ini.</p>

    <table class="mt-5 w-full text-left">
        <thead>
            <tr class="bg-[#F8FAFC] text-xs font-medium text-fite-text-secondary">
                <th scope="col" class="w-[58%] px-4 py-3 font-medium">Dosen</th>
                <th scope="col" class="w-[30%] px-4 py-3 font-medium">Status</th>
                <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Berkas</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($feedbackLain as $baris)
                <tr wire:key="feedback-lain-{{ $baris['lecturerId'] }}" class="border-t border-fite-border">
                    <td class="px-4 py-3.5">
                        <p class="text-sm text-fite-text">{{ $baris['label'] }}</p>
                        <p class="text-xs text-fite-text-secondary">{{ $baris['name'] }}</p>
                    </td>
                    <td class="px-4 py-3.5">
                        @if ($baris['record'])
                            <span class="{{ $chip }} bg-[#F0FDF4] text-[#166534]">Terkirim</span>
                        @else
                            <span class="{{ $chip }} bg-[#FFFBEB] text-[#92400E]">Menunggu</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-sm text-fite-text">
                        @if ($baris['record'] && $baris['record']->feedbackFileId)
                            <button type="button" wire:click="pratinjau({{ $baris['record']->feedbackFileId }})" class="{{ $tautan }}">
                                <img src="{{ $ikon('lihat') }}" alt="" class="size-5">Lihat
                            </button>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
