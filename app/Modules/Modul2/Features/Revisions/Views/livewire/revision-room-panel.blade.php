{{-- Temuan demo 22: tab Revisi di Ruang Ujian (gambar desain Ketua Sidang & dosen lain). Tenggat hanya untuk Ketua Sidang. --}}
@php
    $waktu = fn ($nilai) => str_replace(', ', ' · ', \App\Shared\Support\TanggalWib::tanggalWaktu($nilai));
    $tglPanjang = fn ($nilai) => \Carbon\CarbonImmutable::parse($nilai)->locale('id')->translatedFormat('l, j F Y');
    $ikon = fn (string $nama) => asset("images/modul2/ruang-ujian/{$nama}.svg");
    $kartu = 'rounded-xl border border-fite-border bg-white shadow-[0_2px_4px_rgba(16,24,40,0.06)]';
    $chip = 'inline-flex h-6 shrink-0 items-center whitespace-nowrap rounded-xl px-2.5 text-xs font-medium';
    $nada = [
        'kuning' => 'bg-[#FFFBEB] text-[#92400E]',
        'hijau' => 'bg-[#F0FDF4] text-[#166534]',
        'netral' => 'bg-[#F1F5F9] text-[#334155]',
        'merah' => 'bg-[#FEF2F2] text-[#991B1B]',
    ];
    $isKetua = $role === 'supervisor_1';
    $keputusanSaya = $decisions[$lecturerId]['decision'] ?? null;
    $tanggapan = collect($kiriman['record']->responses ?? [])->keyBy('lecturerId');

    [$labelStatus, $nadaStatus] = match (true) {
        $selesai => ['Revisi selesai', 'hijau'],
        $kiriman === null => ['Belum dikirim mahasiswa', 'netral'],
        $menunggu => ['Menunggu Anda', 'kuning'],
        $keputusanSaya === 'approved' => ['Anda sudah menyetujui', 'hijau'],
        $keputusanSaya === 'returned' => ['Dikembalikan', 'merah'],
        default => ['Menunggu dosen lain', 'netral'],
    };
    $tenggatTeks = $revision->due_date ? 'tenggat '.$tglPanjang($revision->due_date) : 'tenggat belum ditetapkan Ketua Sidang';
@endphp

<div class="flex flex-col gap-6">
    @if ($berhasil)
        <x-ui.alert variant="success">{{ $berhasil }}</x-ui.alert>
    @endif
    @if ($galat && $dialog === null)
        <x-ui.alert variant="danger">{{ $galat }}</x-ui.alert>
    @endif

    {{-- Kartu tenggat: hanya Ketua Sidang (Pembimbing 1) --}}
    @if ($isKetua)
        <section class="{{ $kartu }} p-6" aria-labelledby="judul-tenggat-revisi">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="judul-tenggat-revisi" class="text-lg font-semibold leading-7 text-fite-text">Tenggat revisi</h2>
                    <p class="mt-0.5 text-xs text-fite-text-secondary">Hanya Ketua Sidang (Pembimbing 1) yang menetapkan tenggat revisi untuk mahasiswa.</p>
                </div>
                <span @class([$chip, 'mt-1', $revision->due_date ? $nada['hijau'] : $nada['kuning']])>{{ $revision->due_date ? 'Ditetapkan' : 'Belum ditetapkan' }}</span>
            </div>

            @if ($selesai)
                <p class="mt-4 text-sm text-fite-text">
                    {{ $revision->due_date ? $tglPanjang($revision->due_date) : '—' }}
                    <span class="text-xs text-fite-text-secondary">· revisi sudah selesai, tenggat tidak dapat diubah.</span>
                </p>
            @else
                <form wire:submit="simpanTenggat">
                    <div class="mt-4 grid gap-x-6 gap-y-3 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] md:items-start">
                        <div>
                            <label for="tenggat-revisi" class="block text-sm font-medium text-fite-text">Tanggal tenggat revisi <span class="text-[#DC3545]">*</span></label>
                            <input
                                id="tenggat-revisi"
                                type="date"
                                wire:model.live="tenggat"
                                min="{{ $examDate->format('Y-m-d') }}"
                                @error('tenggat') aria-invalid="true" @enderror
                                @class([
                                    'mt-1.5 block h-11 w-full rounded-lg border bg-white px-3.5 text-sm text-fite-text focus:outline-none',
                                    'border-fite-danger ring-2 ring-fite-danger/15' => $errors->has('tenggat'),
                                    'border-[#9AA3AF] focus:border-2 focus:border-fite-primary' => ! $errors->has('tenggat'),
                                ])
                            >
                            @error('tenggat')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $message }}</p>
                            @else
                                <p class="mt-1.5 text-xs text-fite-text-secondary">Minimal tanggal pelaksanaan. Mahasiswa menerima notifikasi.</p>
                            @enderror
                        </div>
                        <div aria-live="polite" class="md:pt-6">
                            @if ($pilihan)
                                <p class="text-xs text-fite-text-secondary">Tenggat yang dipilih</p>
                                <p class="mt-0.5 text-lg font-semibold leading-7 text-fite-text">{{ $pilihan['label'] }}</p>
                                <p class="text-xs text-fite-text-secondary">
                                    {{ $pilihan['selisih'] > 0 ? $pilihan['selisih'].' hari setelah' : ($pilihan['selisih'] === 0 ? 'Hari yang sama dengan' : 'Sebelum') }}
                                    pelaksanaan ({{ $tglPanjang($examDate) }})
                                </p>
                            @else
                                <p class="text-xs text-fite-text-secondary">Belum ada tanggal dipilih.</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-4">
                        <x-ui.button type="submit" icon="clock" wire:loading.attr="disabled" wire:target="simpanTenggat">
                            {{ $revision->due_date ? 'Simpan perubahan tenggat' : 'Tetapkan tenggat revisi' }}
                        </x-ui.button>
                        @if ($revision->due_set_at)
                            <span class="text-xs text-fite-text-secondary">Ditetapkan {{ $waktu($revision->due_set_at) }}</span>
                        @endif
                    </div>
                </form>
            @endif
        </section>
    @endif

    {{-- Kartu persetujuan revisi: seluruh dosen penilai --}}
    <section class="{{ $kartu }} p-6" aria-labelledby="judul-persetujuan-revisi">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="judul-persetujuan-revisi" class="text-lg font-semibold leading-7 text-fite-text">Persetujuan revisi</h2>
                <p class="mt-0.5 text-xs text-fite-text-secondary">
                    {{ $kiriman ? 'Kiriman ke-'.$kiriman['record']->version.' · '.$tenggatTeks : 'Belum ada kiriman · '.$tenggatTeks }}
                </p>
            </div>
            <span class="flex flex-wrap justify-end gap-1.5">
                @if ($terlambat)
                    <span class="{{ $chip }} mt-1 {{ $nada['merah'] }}">Lewat tenggat</span>
                @endif
                <span class="{{ $chip }} mt-1 {{ $nada[$nadaStatus] }}">{{ $labelStatus }}</span>
            </span>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[720px] table-fixed text-left">
                <colgroup><col class="w-12"><col class="w-[200px]"><col class="w-[300px]"><col></colgroup>
                <thead>
                    <tr class="bg-[#F8FAFC] text-xs font-medium text-fite-text-secondary">
                        <th scope="col" class="px-4 py-3 font-medium">Lembar feedback</th>
                        <th scope="col" class="px-4 py-3 font-medium">Berkas</th>
                        <th scope="col" class="px-4 py-3 font-medium">Respon &amp; catatan mahasiswa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lecturers as $dosen)
                        <tr wire:key="revisi-lembar-{{ $dosen['id'] }}" class="border-t border-fite-border align-top">
                            <td class="px-4 py-4">
                                <p class="text-sm text-fite-text">{{ $dosen['title'] }}</p>
                                <p class="text-xs text-fite-text-secondary">{{ $dosen['name'] }}</p>
                            </td>
                            <td class="px-4 py-4">
                                @if ($dosen['id'] === $lecturerId && $dosen['sheet']->feedbackFileId)
                                    <livewire:modul1-files::file-link
                                        :file-id="$dosen['sheet']->feedbackFileId"
                                        variant="tautan-pratinjau"
                                        :label-pratinjau="$dosen['file']"
                                        :wire:key="'revisi-feedback-'.$dosen['sheet']->feedbackFileId"
                                    />
                                @else
                                    {{-- Temuan demo 19: isi lembar feedback dosen lain tidak dibuka. --}}
                                    <p class="break-all text-sm text-fite-text-secondary">{{ $dosen['file'] }}</p>
                                @endif
                            </td>
                            <td class="whitespace-pre-line px-4 py-4 text-sm text-fite-text">{{ $tanggapan[$dosen['id']]->response ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($kiriman)
            @if ($kiriman['record']->note)
                <div class="mt-4 rounded-lg border border-fite-border bg-[#F8FAFC] px-4 py-3 text-[13px] text-fite-text">
                    <span class="font-semibold">Catatan umum mahasiswa:</span> {{ $kiriman['record']->note }}
                </div>
            @endif

            <div class="mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-4 py-3">
                <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-fite-text">{{ $kiriman['fileName'] }}</p>
                    <p class="text-xs text-fite-text-secondary">Berkas revisi kiriman ke-{{ $kiriman['record']->version }} · dikirim {{ $waktu($kiriman['record']->submittedAt) }}</p>
                </div>
                <livewire:modul1-files::file-link :file-id="$kiriman['record']->fileId" variant="tautan-pratinjau" label-pratinjau="Lihat" :wire:key="'revisi-berkas-'.$kiriman['record']->fileId" />
            </div>
        @endif

        @if ($menunggu)
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <button type="button" wire:click="bukaDialog('setujui')" class="inline-flex h-11 items-center gap-2 rounded-lg bg-[#28A745] px-5 text-sm font-semibold text-white hover:bg-[#218838] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#28A745]">
                    <flux:icon.check variant="mini" class="size-5" /> Setujui revisi
                </button>
                <button type="button" wire:click="bukaDialog('kembalikan')" class="inline-flex h-11 items-center rounded-lg border border-[#0066CC] bg-white px-5 text-sm font-semibold text-[#0066CC] hover:bg-fite-tint focus-visible:outline-2 focus-visible:outline-fite-primary">
                    Kembalikan dengan catatan
                </button>
            </div>
        @endif

        <p class="mt-3 text-xs text-fite-text-secondary">Bila lembar feedback Anda keliru, unggah ulang di tab Pelaksanaan &amp; masukan. Mahasiswa melihat kiriman terakhir dan menulis ulang respon.</p>
    </section>

    {{-- F09.4: pengingat & eskalasi tenggat (dari halaman Persetujuan Revisi lama) --}}
    @if ($pengingat !== [])
        <section class="{{ $kartu }} p-6" aria-labelledby="judul-pengingat-revisi">
            <h2 id="judul-pengingat-revisi" class="text-lg font-semibold leading-7 text-fite-text">Pengingat dan eskalasi tenggat</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">Diperiksa otomatis setiap hari. Pengingat dikirim ke mahasiswa saat tenggat mendekat; revisi yang lewat tenggat dieskalasi ke Ketua Sidang.</p>
            <ul class="mt-3 divide-y divide-fite-border text-sm text-fite-text">
                @foreach ($pengingat as $catatanPengingat)
                    <li wire:key="pengingat-{{ $catatanPengingat['id'] }}" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <span>{{ $catatanPengingat['type'] }} · {{ $catatanPengingat['recipient'] }}</span>
                        <span class="flex items-center gap-2 text-xs text-fite-text-secondary">
                            {{ $waktu($catatanPengingat['sentAt']) }}
                            <span class="{{ $chip }} {{ $catatanPengingat['sent'] ? $nada['hijau'] : $nada['merah'] }}">{{ $catatanPengingat['sent'] ? 'Terkirim' : 'Gagal, dicoba lagi' }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($dialog !== null)
        <div class="fixed inset-0 z-[60] flex items-start justify-center bg-black/40 p-4 pt-24" x-data x-on:keydown.escape.window="$wire.tutupDialog()" wire:click.self="tutupDialog">
            <div role="dialog" aria-modal="true" aria-labelledby="judul-keputusan-revisi" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-xl">
                <h2 id="judul-keputusan-revisi" class="text-lg font-semibold leading-7 text-fite-text">{{ $dialog === 'setujui' ? 'Setujui revisi?' : 'Kembalikan revisi?' }}</h2>
                <p class="mt-2 text-sm text-fite-text-secondary">
                    {{ $dialog === 'setujui' ? 'Anda menyatakan revisi mahasiswa sudah sesuai dengan masukan Anda.' : 'Mahasiswa akan diminta memperbaiki dan mengirim versi baru. Catatan wajib diisi.' }}
                </p>
                <label for="catatan-keputusan-revisi" class="mt-4 block text-sm font-medium text-fite-text">Catatan{{ $dialog === 'setujui' ? ' (opsional)' : '' }}</label>
                <textarea id="catatan-keputusan-revisi" wire:model="catatan" class="mt-1.5 block h-24 w-full resize-none rounded-lg border border-[#9AA3AF] bg-white px-3.5 py-2.5 text-sm text-fite-text focus:border-fite-primary focus:outline-none focus:ring-1 focus:ring-fite-primary"></textarea>
                @error('catatan')
                    <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $message }}</p>
                @enderror
                @if ($galat)
                    <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $galat }}</p>
                @endif
                <div class="mt-5 flex justify-end gap-3">
                    <x-ui.button variant="secondary" wire:click="tutupDialog">Batal</x-ui.button>
                    <x-ui.button wire:click="putuskan" wire:loading.attr="disabled" wire:target="putuskan">{{ $dialog === 'setujui' ? 'Setujui revisi' : 'Kembalikan revisi' }}</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
