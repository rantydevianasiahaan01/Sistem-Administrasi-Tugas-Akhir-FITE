{{-- F09.2. Figma: frame 126:45, 126:302, 126:579, 127:196, 127:458, 127:771. Temuan demo 23–25: revisi per tahap, tanpa contoh demo, tabel feedback rapi. --}}
@php
    $namaTahap = $terpilih['name'] ?? 'Seminar Proposal';
@endphp
<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-4">
    <div>
        <h1 class="text-2xl font-semibold text-fite-text">Revisi Pasca {{ $namaTahap }}</h1>
        <p class="mt-1 text-sm text-fite-text-secondary">Lihat lembar feedback dari 2 penguji dan 2 pembimbing, unggah berkas revisi, lalu tulis respon &amp; catatan untuk setiap lembar.</p>
    </div>

    {{-- Temuan demo 23: keempat tahap dapat dipilih --}}
    <div role="tablist" aria-label="Tahap asesmen" class="flex w-fit max-w-full gap-1 overflow-x-auto rounded-lg border border-fite-border bg-white p-[3px]">
        @foreach ($tahapan as $t)
            @php
                $dipilih = $t['id'] === ($terpilih['id'] ?? null);
                $keterangan = match (true) {
                    $t['cleared'] => ' · selesai',
                    $t['revision'] !== null => ' · aktif',
                    default => '',
                };
            @endphp
            <button
                type="button"
                role="tab"
                wire:key="tab-tahap-{{ $t['id'] }}"
                wire:click="pilihTahap({{ $t['id'] }})"
                aria-selected="{{ $dipilih ? 'true' : 'false' }}"
                @class([
                    'flex h-9 items-center whitespace-nowrap rounded-md px-2.5 text-sm focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'bg-[#E6F0FB] font-semibold text-[#0066CC]' => $dipilih,
                    'font-medium text-fite-text-secondary hover:text-fite-text' => ! $dipilih,
                ])
            >{{ $t['name'] }}{{ $keterangan }}</button>
        @endforeach
    </div>

@if ($revision === null)
    @if (! ($terpilih['configured'] ?? true))
        <x-ui.empty-state icon="document-text" title="Tidak ada revisi" :description="$namaTahap.' tidak termasuk tahapan asesmen pada konfigurasi program studi Anda.'" />
    @elseif ($terkunciOleh)
        <div role="status" class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] px-6 py-5 text-[#92400E]">
            <p class="text-base font-semibold">Revisi {{ $namaTahap }} belum bisa dilakukan</p>
            <p class="mt-1 text-sm">Selesaikan revisi {{ $terkunciOleh['name'] }} terlebih dahulu. Revisi tahap ini terbuka setelah seluruh dosen menyetujui revisi {{ $terkunciOleh['name'] }}.</p>
        </div>
    @elseif (($terpilih['outcome'] ?? null) === 'passed_without_revision')
        <x-ui.empty-state icon="check-circle" title="Tidak ada revisi" :description="'Hasil '.$namaTahap.' Lulus Tanpa Perbaikan, sehingga tidak ada revisi untuk tahap ini.'" />
    @else
        <x-ui.empty-state icon="document-text" title="Belum ada revisi" :description="'Revisi '.$namaTahap.' dibuka setelah berita acara dikonfirmasi dengan keputusan Lulus Dengan Perbaikan.'" />
    @endif
</div>
@else
@php
    $waktu = fn ($nilai) => str_replace(', ', ' · ', \App\Shared\Support\TanggalWib::tanggalWaktu($nilai));
    $ikon = fn (string $nama) => asset("images/modul2/revisi/{$nama}.svg");

    $total = count($lecturers);
    $selesai = $status === \App\Modules\Modul2\Features\Revisions\Data\RevisionStatus::Completed;
    $dikembalikan = $status === \App\Modules\Modul2\Features\Revisions\Data\RevisionStatus::Returned;
    $diperiksa = $status === \App\Modules\Modul2\Features\Revisions\Data\RevisionStatus::InProgress && $submissions !== [];
    $disetujui = collect($decisions)->where('decision', 'approved')->count();
    $ditulis = collect($lecturers)->filter(fn ($d) => trim($tanggapan[$d['id']] ?? '') !== '')->count();
    $kirimanTerakhir = $submissions === [] ? null : $submissions[count($submissions) - 1];
    $pengembali = collect($lecturers)->first(fn ($d) => ($decisions[$d['id']]['decision'] ?? null) === 'returned');
    $daftarNama = collect($lecturers)->pluck('shortName')->implode(', ');

    $nada = [
        'kuning' => 'bg-[#FFFBEB] text-[#92400E]',
        'hijau' => 'bg-[#F0FDF4] text-[#166534]',
        'netral' => 'bg-[#F1F5F9] text-[#334155]',
        'merah' => 'bg-[#FEF2F2] text-[#991B1B]',
        'biru' => 'bg-[#EFF6FF] text-[#004C99]',
    ];
    $chip = 'inline-flex h-6 shrink-0 items-center whitespace-nowrap rounded-xl px-3 text-xs font-medium';

    $persen = 0;
    $warnaBar = 'bg-[#FFC107]';
    if ($selesai) {
        [$labelTenggat, $nadaTenggat, $persen, $warnaBar] = ['Revisi selesai', 'hijau', 100, 'bg-[#28A745]'];
    } elseif ($dueDate === null) {
        [$labelTenggat, $nadaTenggat] = ['Belum ditetapkan', 'kuning'];
    } else {
        $sisa = (int) now('Asia/Jakarta')->startOfDay()->diffInDays($dueDate->startOfDay(), false);
        $rentang = max(1, (int) $openedAt->startOfDay()->diffInDays($dueDate->startOfDay(), false) + 1);
        $persen = min(100, max(0, (int) round(($rentang - $sisa) / $rentang * 100)));
        [$labelTenggat, $nadaTenggat] = match (true) {
            $sisa > 0 => ["Sisa {$sisa} hari", 'kuning'],
            $sisa === 0 => ['Hari terakhir', 'kuning'],
            default => ['Lewat tenggat', 'merah'],
        };
    }

    [$labelSetuju, $nadaSetuju] = match (true) {
        $selesai => ['Lengkap', 'hijau'],
        $diperiksa => ['Diperiksa', 'kuning'],
        default => ['Belum dikirim', 'netral'],
    };

    $statusDosen = function (int $id) use ($decisions, $diperiksa) {
        return match ($decisions[$id]['decision'] ?? null) {
            'approved' => ['Disetujui', 'hijau'],
            'returned' => ['Dikembalikan', 'merah'],
            default => $diperiksa ? ['Menunggu', 'kuning'] : ['Belum dikirim', 'netral'],
        };
    };

    $kartu = 'rounded-xl border border-fite-border bg-white shadow-[0_2px_4px_rgba(16,24,40,0.06)]';
    $judulKartu = 'text-lg font-semibold leading-7 text-fite-text';
    $isian = 'block w-full rounded-lg border border-[#9AA3AF] bg-white px-3.5 py-2.5 text-sm text-fite-text placeholder:text-[#99A3B0] focus:border-fite-primary focus:outline-none focus:ring-1 focus:ring-fite-primary';
    $tautan = 'inline-flex items-center gap-2 rounded text-[13px] font-semibold text-[#0066CC] hover:underline';
@endphp

    {{-- Ringkasan --}}
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="{{ $kartu }} min-h-[208px] p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs text-fite-text-secondary">Tenggat revisi</span>
                <span class="{{ $chip }} {{ $nada[$nadaTenggat] }}">{{ $labelTenggat }}</span>
            </div>
            <p @class(['mt-3 font-semibold text-fite-text', 'text-[28px] leading-9' => $dueDate !== null, 'text-lg leading-7' => $dueDate === null])>
                {{ $dueDate === null ? 'Belum ditetapkan' : $dueDate->locale('id')->translatedFormat('l, j F Y') }}
            </p>
            <div class="mt-3 h-2 overflow-hidden rounded bg-[#F1F5F9]">
                <div class="h-full {{ $warnaBar }}" style="width: {{ $persen }}%"></div>
            </div>
            <p class="mt-2 text-xs text-fite-text-secondary">
                @if ($selesai)
                    Semua dosen telah menyetujui revisi.
                @elseif ($dueDate === null)
                    Tenggat revisi ditetapkan Ketua Sidang (Pembimbing 1).
                @else
                    Ditetapkan Ketua Sidang {{ $waktu($openedAt) }}.
                @endif
            </p>
        </section>

        <section class="{{ $kartu }} min-h-[208px] p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs text-fite-text-secondary">Lembar feedback dosen</span>
                <span class="{{ $chip }} {{ $nada['hijau'] }}">{{ $total }}/{{ $total }} diterima</span>
            </div>
            <p class="mt-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-semibold leading-9 text-fite-text">{{ $total }}</span>
                <span class="text-[13px] font-semibold text-fite-text-secondary">berkas</span>
            </p>
            <div class="mt-3 h-2 overflow-hidden rounded bg-[#F1F5F9]">
                <div class="h-full w-full bg-[#28A745]"></div>
            </div>
            <p class="mt-2 text-xs text-fite-text-secondary">{{ $canUpload ? "{$ditulis}/{$total} respon ditulis" : 'Respon terkirim.' }}</p>
        </section>

        <section class="{{ $kartu }} min-h-[208px] p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs text-fite-text-secondary">Persetujuan dosen</span>
                <span class="{{ $chip }} {{ $nada[$nadaSetuju] }}">{{ $labelSetuju }}</span>
            </div>
            <p class="mt-3 text-[28px] font-semibold leading-9 text-fite-text">{{ $disetujui }}/{{ $total }}</p>
            <ul class="mt-2">
                @foreach ($lecturers as $dosen)
                    @php($keputusan = $decisions[$dosen['id']]['decision'] ?? null)
                    <li class="flex h-6 items-center gap-2 text-xs">
                        <span @class([
                            'flex size-4 shrink-0 items-center justify-center rounded-full text-[10px] font-bold text-white',
                            'bg-[#28A745]' => $keputusan === 'approved',
                            'bg-[#DC3545]' => $keputusan === 'returned',
                            'bg-[#9AA3AF]' => $keputusan === null,
                        ]) aria-hidden="true">{{ $keputusan === 'approved' ? '✓' : ($keputusan === 'returned' ? '!' : '') }}</span>
                        <span class="min-w-0 flex-1 truncate text-fite-text">{{ $dosen['shortName'] }}</span>
                        <span class="text-fite-text-secondary">{{ $dosen['summaryRole'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    @if ($dikembalikan && $pengembali)
        <div role="alert" class="rounded-xl bg-[#FDECEF] px-4 py-3.5 text-[#B02A37]">
            <p class="text-sm font-semibold">Revisi dikembalikan oleh {{ $pengembali['shortName'] }}</p>
            <p class="mt-1 text-[13px]">{{ $decisions[$pengembali['id']]['note'] }} · Perbaiki lalu kirim kiriman baru.</p>
        </div>
    @endif

    @if ($galat)
        <x-ui.alert variant="danger" heading="Revisi tidak dapat dikirim">{{ $galat }}</x-ui.alert>
    @endif

    {{-- Berita acara --}}
    <section class="{{ $kartu }} p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="{{ $judulKartu }}">Berita acara {{ $namaTahap }}</h2>
                <p class="mt-0.5 text-xs text-fite-text-secondary">Diunggah Ketua Sidang (Pembimbing 1) {{ $minutes['uploadedBy'] }} · {{ $waktu($minutes['submittedAt']) }}</p>
            </div>
            <span class="{{ $chip }} {{ $minutes['confirmed'] ? $nada['hijau'] : $nada['kuning'] }}">{{ $minutes['confirmed'] ? 'Dikonfirmasi seluruh dosen' : 'Menunggu konfirmasi dosen' }}</span>
        </div>
        <div class="mt-3 flex items-center gap-3 text-xs text-fite-text-secondary">
            <span>Hasil:</span>
            <span class="{{ $chip }} {{ $nada['biru'] }}">{{ $minutes['outcome'] }}</span>
        </div>
        <div class="mt-3 flex min-h-[62px] items-center gap-3 rounded-lg border border-fite-border px-3.5 py-2">
            <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-fite-text">{{ $minutes['fileName'] }}</p>
                <p class="text-xs text-fite-text-secondary">Berita acara · kiriman terbaru</p>
            </div>
            {{-- Temuan demo 32: pratinjau dokumen sungguhan (PDF/DOCX) di jendela dalam halaman. --}}
            <livewire:modul1-files::file-link :file-id="$minutes['fileId']" variant="tautan-pratinjau" label-pratinjau="Lihat" :wire:key="'ba-'.$minutes['fileId']" />
        </div>
    </section>

    {{-- Lembar feedback dan respon --}}
    <section class="{{ $kartu }} p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="{{ $judulKartu }}">Lembar feedback dosen untuk kelompok</h2>
                <p class="mt-0.5 text-xs text-fite-text-secondary">Buka setiap lembar feedback, lalu tulis respon &amp; catatan agar dosen tahu bagian yang direvisi.</p>
            </div>
        </div>

        @error('responses')
            <div role="alert" class="mt-3 rounded-lg bg-[#FDECEF] px-3.5 py-2.5 text-[13px] text-[#B02A37]">
                @foreach ($errors->get('responses') as $pesan)
                    <p>{{ $pesan }}</p>
                @endforeach
            </div>
        @enderror

        <div class="mt-4 overflow-x-auto rounded-[10px] border border-fite-border">
            {{-- Temuan demo 25: kolom No disisipkan otomatis oleh CSS (app.css), jadi ikut mendapat lebar sendiri. --}}
            <table class="w-full min-w-[820px] table-fixed text-left">
                <colgroup><col class="w-12"><col class="w-[200px]"><col class="w-[230px]"><col></colgroup>
                <thead class="bg-[#F8FAFC] text-xs text-fite-text-secondary">
                    <tr class="h-10">
                        <th scope="col" class="px-3 font-medium">Dosen</th>
                        <th scope="col" class="px-3 font-medium">Lembar feedback</th>
                        <th scope="col" class="px-3 font-medium">Respon &amp; catatan mahasiswa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lecturers as $dosen)
                        <tr wire:key="lembar-{{ $dosen['id'] }}" class="border-t border-fite-border align-top">
                            <td class="px-3 py-3">
                                <p class="text-sm font-medium text-fite-text">{{ $dosen['title'] }}</p>
                                <p class="text-xs text-fite-text-secondary">{{ $dosen['name'] }}</p>
                            </td>
                            <td class="px-3 py-3">
                                @if ($dosen['sheet']->feedbackFileId)
                                    <livewire:modul1-files::file-link :file-id="$dosen['sheet']->feedbackFileId" variant="tautan-pratinjau" label-pratinjau="Lihat lembar" :wire:key="'lembar-berkas-'.$dosen['sheet']->feedbackFileId" />
                                @endif
                                <p class="mt-1 break-all text-xs text-fite-text-secondary">{{ $dosen['file'] }}</p>
                                <p class="text-xs text-fite-text-secondary">Kiriman ke-{{ $dosen['sheet']->version }} · {{ $waktu($dosen['submittedAt']) }}</p>
                            </td>
                            <td class="px-3 py-3">
                                @if ($canUpload)
                                    <textarea
                                        wire:model.live.debounce.400ms="tanggapan.{{ $dosen['id'] }}"
                                        aria-label="Respon untuk {{ $dosen['title'] }}"
                                        placeholder="Respon &amp; catatan: bagian mana yang direvisi dan bagaimana"
                                        class="{{ $isian }} h-24 resize-y"
                                    ></textarea>
                                @else
                                    <p class="whitespace-pre-line text-sm text-fite-text">{{ $tanggapan[$dosen['id']] ?? '—' }}</p>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid gap-4 lg:grid-cols-2">
        {{-- Berkas revisi --}}
        <section class="{{ $kartu }} min-h-[350px] p-6">
            <h2 class="{{ $judulKartu }}">Berkas revisi</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">PDF maks. 10 MB · satu berkas revisi untuk kelompok</p>

            @if ($canUpload)
                {{-- Temuan demo 33: berkas yang dipilih dapat ditinjau sebelum dikirim. Dibuka langsung dari berkas di
                     perangkat mahasiswa (URL objek peramban), tanpa disimpan ke server lebih dulu. --}}
                <div x-data="{ pratinjau: null }"
                    x-on:change="if ($event.target.type === 'file') { if (pratinjau) URL.revokeObjectURL(pratinjau); pratinjau = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null }"
                    @class([
                    'mt-4 flex min-h-[116px] flex-col items-center justify-center rounded-lg border border-dashed px-3 py-3 text-center',
                    'border-[#86EFAC] bg-[#F0FDF4]' => $namaBerkas,
                    'border-[#9AA3AF]' => ! $namaBerkas,
                ])>
                    <p class="break-all text-sm font-medium text-fite-text">{{ $namaBerkas ?? 'Unggah berkas revisi' }}</p>
                    <p class="text-xs text-fite-text-secondary">
                        <span wire:loading.remove wire:target="berkas">{{ $namaBerkas ? 'Siap dikirim' : 'PDF · maks 10 MB' }}</span>
                        <span wire:loading wire:target="berkas">Mengunggah…</span>
                    </p>
                    <div class="mt-2.5 flex flex-wrap items-center justify-center gap-2">
                        <label class="inline-flex h-[34px] cursor-pointer items-center rounded-lg border border-[#0066CC] bg-white px-3 text-[13px] font-semibold text-[#0066CC] focus-within:outline-2 focus-within:outline-fite-primary hover:bg-fite-tint">
                            {{ $namaBerkas ? 'Ganti berkas' : 'Pilih berkas' }}
                            <input type="file" wire:model="berkas" accept="application/pdf,.pdf" class="sr-only">
                        </label>
                        @if ($namaBerkas)
                            <a x-show="pratinjau" x-cloak x-bind:href="pratinjau" target="_blank" rel="noopener"
                                class="{{ $tautan }} h-[34px] px-3"><img src="{{ $ikon('lihat') }}" alt="" class="size-5">Lihat berkas</a>
                        @endif
                    </div>
                </div>
                @error('berkas')
                    <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $message }}</p>
                @enderror

                <label for="catatan-umum" class="mt-3.5 block text-sm font-medium text-fite-text">Catatan umum (opsional)</label>
                <textarea id="catatan-umum" wire:model="catatan" placeholder="mis. Perubahan ditandai warna kuning pada berkas revisi" class="{{ $isian }} mt-1.5 h-20 resize-none"></textarea>
            @elseif ($kirimanTerakhir && $kirimanTerakhir['record']->note)
                <div class="mt-4 rounded-lg border border-fite-border bg-[#F8FAFC] px-3.5 py-3 text-[13px] text-fite-text">
                    <span class="font-semibold">Catatan umum:</span> {{ $kirimanTerakhir['record']->note }}
                </div>
            @endif

            @forelse (array_reverse($submissions) as $kiriman)
                <div wire:key="kiriman-{{ $kiriman['record']->version }}" class="mt-2.5 flex items-center gap-3 rounded-lg border border-fite-border px-3.5 py-3">
                    <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-fite-text">{{ $kiriman['fileName'] }}</p>
                        <p class="text-xs text-fite-text-secondary">Kiriman ke-{{ $kiriman['record']->version }} · {{ $waktu($kiriman['record']->submittedAt) }}</p>
                    </div>
                    <span class="ml-auto shrink-0">
                        <livewire:modul1-files::file-link :file-id="$kiriman['record']->fileId" variant="tautan-pratinjau" label-pratinjau="Lihat" :wire:key="'kiriman-berkas-'.$kiriman['record']->fileId" />
                    </span>
                </div>
            @empty
                <p class="mt-2.5 text-xs text-fite-text-secondary">Belum ada kiriman.</p>
            @endforelse
        </section>

        {{-- Persetujuan revisi --}}
        <section class="{{ $kartu }} p-6">
            <h2 class="{{ $judulKartu }}">Persetujuan revisi</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">Setiap pembimbing dan penguji menyetujui revisi</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-xs text-fite-text-secondary">
                        <tr class="h-10">
                            <th scope="col" class="px-3 font-medium">Dosen</th>
                            <th scope="col" class="px-3 font-medium">Peran</th>
                            <th scope="col" class="px-3 font-medium">Status</th>
                            <th scope="col" class="px-3 font-medium">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lecturers as $dosen)
                            @php([$labelStatus, $nadaStatus] = $statusDosen($dosen['id']))
                            <tr class="border-t border-fite-border align-top text-fite-text">
                                <td class="px-3 py-3">{{ $dosen['name'] }}</td>
                                <td class="px-3 py-3">{{ $dosen['tableRole'] }}</td>
                                <td class="px-3 py-3"><span class="{{ $chip }} {{ $nada[$nadaStatus] }}">{{ $labelStatus }}</span></td>
                                <td class="px-3 py-3">{{ $decisions[$dosen['id']]['note'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    @if ($canUpload)
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" wire:click="mintaKonfirmasi" wire:loading.attr="disabled" wire:target="mintaKonfirmasi,berkas" class="inline-flex h-11 items-center gap-2 rounded-lg bg-[#0066CC] px-4 text-sm font-semibold text-white hover:bg-fite-primary-dark disabled:opacity-60">
                <img src="{{ $ikon('kirim') }}" alt="" class="size-5">Kirim revisi
            </button>
            <p class="text-xs text-fite-text-secondary">Revisi dikirim ke {{ $total }} dosen: {{ $daftarNama }}.</p>
        </div>
    @endif

    @if ($tampilkanKonfirmasi)
        <div class="fixed inset-x-0 bottom-0 top-16 z-30 flex items-start justify-center bg-black/40 p-4 pt-24 md:top-[72px] lg:left-[260px]" wire:keydown.escape.window="batalKonfirmasi">
            <div role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-xl">
                <h2 id="judul-konfirmasi" class="{{ $judulKartu }}">Kirim revisi?</h2>
                <p class="mt-2 text-sm text-fite-text-secondary">Berkas revisi <strong class="font-semibold text-fite-text">{{ $namaBerkas }}</strong> beserta respon &amp; catatan untuk {{ $total }} lembar feedback dikirim ke {{ $total }} dosen.</p>
                <div class="mt-5 flex justify-end gap-3">
                    <x-ui.button variant="secondary" wire:click="batalKonfirmasi">Batal</x-ui.button>
                    <x-ui.button wire:click="kirim" wire:loading.attr="disabled" wire:target="kirim">Kirim revisi</x-ui.button>
                </div>
            </div>
        </div>
    @endif

</div>
@endif
