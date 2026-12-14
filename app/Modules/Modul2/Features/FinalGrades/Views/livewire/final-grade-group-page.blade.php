{{-- F10.1–F10.3: Nilai Akhir satu kelompok (Koordinator TA). Figma: M10 › 143:76 (isi nilai administrasi), 143:400 (TA-I tersimpan), 143:755 (rekap & huruf), 143:1111–143:2485 (finalisasi & publikasi; tanpa hash dan tanda tangan rekap). --}}
@php
    $angka = fn (?float $nilai): string => $nilai === null ? '—' : rtrim(rtrim(number_format($nilai, 2, ',', '.'), '0'), ',');
    $waktu = fn ($nilai) => str_replace(', ', ' · ', \App\Shared\Support\TanggalWib::tanggalWaktu($nilai));
    $titik = ['done' => 'bg-fite-success', 'current' => 'bg-fite-primary', 'todo' => 'bg-fite-danger'];
    $judulKartu = 'text-lg font-semibold leading-7 text-fite-text';
    $kepala = 'bg-fite-subtle text-xs text-fite-text-secondary';
    $masukan = 'h-11 rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text placeholder:text-fite-text-secondary focus:outline-2 focus:outline-offset-1 focus:outline-fite-primary';
    $tautan = 'text-sm font-semibold text-fite-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary';
    $langkah1 = $group['administrationFilled'] ? 'done' : 'current';
    $langkah2 = match (true) {
        $group['gradeRecap']['complete'] => 'done',
        $langkah1 === 'done' => 'current',
        default => 'todo',
    };
    $langkah3 = match (true) {
        $group['gradeState'] !== 'draft' => 'done',
        $langkah2 === 'done' => 'current',
        default => 'todo',
    };
    // Syarat finalisasi yang belum terpenuhi, untuk keterangan di bawah tombol nonaktif.
    $syaratKurang = array_merge(
        $group['completed'] ? [] : ["{$group['finalStage']} belum selesai."],
        collect($group['phases'])->filter(fn (array $f): bool => $f['componentId'] !== null && ! $f['complete'])->map(fn (array $f): string => "Nilai administrasi {$f['phase']->label()} belum terisi.")->values()->all(),
        collect($group['gradeRecap']['missing'])->map(fn (array $nama, string $f): string => 'Komponen '.$group['phases'][$f]['phase']->label().' belum tersedia: '.implode(', ', $nama).'.')->values()->all(),
        array_values($group['gradeRecap']['errors']),
    );
    $siapFinalisasi = $syaratKurang === [] && $group['gradeRecap']['complete'];
    if (! $siapFinalisasi && $syaratKurang === []) {
        $syaratKurang = ['Belum ada fase yang dapat direkap.'];
    }
@endphp

<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold text-fite-text">Nilai Akhir · {{ $group['code'] }}</h1>
        <p class="mt-1 text-sm text-fite-text-secondary">{{ $group['title'] ?? 'Judul belum ditetapkan' }}</p>
        <a href="{{ route('m2.final-grades.index') }}" wire:navigate class="mt-4 inline-flex items-center gap-2 rounded text-[13px] font-semibold text-fite-primary hover:underline">
            <img src="{{ asset('images/modul2/nilai-akhir/kembali.svg') }}" alt="" class="size-5">Kembali ke daftar
        </a>
    </div>

    <x-ui.alert />

    @if ($berhasil)
        <x-ui.alert variant="success">{{ $berhasil }}</x-ui.alert>
    @endif
    @if ($galat)
        <x-ui.alert variant="danger">{{ $galat }}</x-ui.alert>
    @endif

    <x-ui.card class="p-6">
        <h2 class="{{ $judulKartu }}">Kemajuan kelompok</h2>
        <p class="mt-0.5 text-xs text-fite-text-secondary">Status kegiatan asesmen kelompok</p>
        <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($group['stages'] as $tahap)
                <li class="flex items-center gap-3 rounded-[10px] border border-fite-border px-3 py-3">
                    <span aria-hidden="true" class="flex size-[22px] shrink-0 items-center justify-center rounded-full text-[10px] font-bold text-white {{ $titik[$tahap['state']] }}">@if ($tahap['state'] === 'done')✓@endif</span>
                    <span>
                        <span class="block text-sm font-medium text-fite-text">{{ $tahap['name'] }}</span>
                        <span class="block text-xs text-fite-text-secondary">{{ $tahap['label'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
        @if ($group['completed'])
            <x-ui.alert class="mt-4" variant="success">Kelompok sudah menyelesaikan {{ $group['finalStage'] }}. Nilai akhir dapat diproses.</x-ui.alert>
        @else
            <x-ui.alert class="mt-4" variant="warning">
                Kelompok belum menyelesaikan {{ $group['finalStage'] }} (posisi saat ini: {{ $group['position'] }}). Koordinator belum dapat menginput nilai administrasi, merekap nilai akhir, maupun memfinalisasi dan mempublikasikan nilai.
            </x-ui.alert>
        @endif
    </x-ui.card>

    <x-ui.stepper :steps="[
        ['label' => 'Nilai administrasi', 'state' => $langkah1],
        ['label' => 'Rekap & konversi', 'state' => $langkah2],
        ['label' => 'Finalisasi & kunci', 'state' => $langkah3],
        ['label' => 'Publikasi', 'state' => match (true) {
            $group['gradeState'] === 'published' => 'done',
            $langkah3 === 'done' => 'current',
            default => 'todo',
        }],
    ]" />

    <x-ui.card class="p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="{{ $judulKartu }}">1 · Nilai administrasi</h2>
                <p class="mt-0.5 text-xs text-fite-text-secondary">Satu skor 0–100 per mahasiswa untuk setiap fase.</p>
            </div>
            @unless ($group['completed'])
                <x-ui.badge-status tone="muted">Terkunci</x-ui.badge-status>
            @endunless
        </div>

        @foreach ($group['phases'] as $kodeFase => $fase)
            @php
                $label = $fase['phase']->label();
                $mode = match (true) {
                    ! $group['completed'] => 'terkunci',
                    $fase['componentId'] === null => 'belum-dikonfigurasi',
                    $group['students'] === [] => 'tanpa-mahasiswa',
                    $fase['complete'] && ! ($mengubah[$kodeFase] ?? false) => 'tersimpan',
                    default => 'form',
                };
            @endphp
            <section wire:key="fase-{{ $kodeFase }}" class="mt-6" aria-labelledby="judul-{{ $kodeFase }}">
                <h3 id="judul-{{ $kodeFase }}" class="text-base font-semibold text-fite-text">{{ $label }}</h3>

                @if ($mode === 'terkunci')
                    <x-ui.alert class="mt-2" variant="info">Terkunci: nilai administrasi dapat diinput setelah kelompok menyelesaikan {{ $group['finalStage'] }}.</x-ui.alert>
                @elseif ($mode === 'belum-dikonfigurasi')
                    <x-ui.alert class="mt-2" variant="warning">Komponen nilai administrasi {{ $label }} belum dikonfigurasi pada Konfigurasi Prodi, sehingga nilainya belum dapat diinput.</x-ui.alert>
                @elseif ($mode === 'tanpa-mahasiswa')
                    <p class="mt-2 text-sm text-fite-text-secondary">Belum ada mahasiswa aktif pada kelompok ini.</p>
                @elseif ($mode === 'tersimpan')
                    <div class="mt-3 overflow-x-auto">
                        {{-- Temuan demo 35: kolom No otomatis + Mahasiswa (nama, NIM di bawahnya), tanpa kolom NIM terpisah. --}}
                        <table class="w-full min-w-[640px] table-fixed text-left">
                            <colgroup><col class="w-12"><col class="w-[34%]"><col class="w-[22%]"><col></colgroup>
                            <caption class="sr-only">Nilai administrasi {{ $label }} yang tersimpan</caption>
                            <thead>
                                <tr class="{{ $kepala }}">
                                    <th scope="col" class="px-4 py-3 font-medium">Mahasiswa</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">Nilai administrasi</th>
                                    <th scope="col" class="px-4 py-3 font-medium">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($group['students'] as $m)
                                    <tr wire:key="tersimpan-{{ $kodeFase }}-{{ $m['id'] }}" class="border-t border-fite-border text-sm text-fite-text">
                                        <th scope="row" class="px-4 py-3.5 font-normal">
                                            <span class="block">{{ $m['name'] }}</span>
                                            <span class="block text-xs text-fite-text-secondary">{{ $m['username'] }}</span>
                                        </th>
                                        <td class="px-4 py-3.5 text-right font-bold">{{ $angka($fase['scores'][$m['id']]['score'] ?? null) }}</td>
                                        <td class="px-4 py-3.5">{{ $fase['scores'][$m['id']]['note'] ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-fite-text-secondary">
                        <span>Tersimpan {{ $waktu($fase['savedAt']) }}</span>
                        @if ($fase['finalized'])
                            <span>Nilai akhir sudah difinalisasi; nilai administrasi tidak dapat diubah.</span>
                        @else
                            {{-- Temuan demo 37: tombol bergaris yang jelas, bukan teks tautan. --}}
                            <button type="button" wire:click="ubah('{{ $kodeFase }}')"
                                class="inline-flex h-9 items-center gap-2 rounded-lg border border-fite-primary bg-white px-3.5 text-sm font-semibold text-fite-primary hover:bg-fite-tint focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                <flux:icon.pencil-square variant="outline" class="size-4" />Ubah nilai administrasi {{ $label }}
                            </button>
                        @endif
                    </div>
                @else
                    <form wire:submit="mintaSimpan('{{ $kodeFase }}')" novalidate>
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full min-w-[760px] table-fixed text-left">
                                <colgroup><col class="w-12"><col class="w-[30%]"><col class="w-[22%]"><col></colgroup>
                                <caption class="sr-only">Skor administrasi dan catatan alasan {{ $label }} untuk setiap mahasiswa</caption>
                                <thead>
                                    <tr class="{{ $kepala }}">
                                        <th scope="col" class="px-4 py-3 font-medium">Mahasiswa</th>
                                        <th scope="col" class="px-4 py-3 text-right font-medium">Skor administrasi (0–100)</th>
                                        <th scope="col" class="px-4 py-3 font-medium">Catatan alasan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($group['students'] as $m)
                                        <tr wire:key="form-{{ $kodeFase }}-{{ $m['id'] }}" class="border-t border-fite-border align-top text-sm text-fite-text">
                                            <th scope="row" class="px-4 py-3.5 font-normal">
                                                <span class="block">{{ $m['name'] }}</span>
                                                <span class="block text-xs text-fite-text-secondary">{{ $m['username'] }}</span>
                                            </th>
                                            <td class="px-4 py-3.5 text-right">
                                                <input type="number" min="0" max="100" step="0.01" inputmode="decimal"
                                                    wire:model="skor.{{ $kodeFase }}.{{ $m['id'] }}"
                                                    aria-label="Skor administrasi {{ $label }} untuk {{ $m['name'] }}"
                                                    @error("skor.{$kodeFase}.{$m['id']}") aria-invalid="true" @enderror
                                                    class="{{ $masukan }} w-[88px]">
                                                @error("skor.{$kodeFase}.{$m['id']}")
                                                    <p role="alert" class="mt-1 text-xs text-fite-danger-dark">{{ $message }}</p>
                                                @enderror
                                            </td>
                                            <td class="px-4 py-3.5">
                                                <input type="text" maxlength="500" placeholder="Opsional · mis. berkas terlambat"
                                                    wire:model="catatan.{{ $kodeFase }}.{{ $m['id'] }}"
                                                    aria-label="Catatan alasan {{ $label }} untuk {{ $m['name'] }}"
                                                    class="{{ $masukan }} w-full">
                                                @error("catatan.{$kodeFase}.{$m['id']}")
                                                    <p role="alert" class="mt-1 text-xs text-fite-danger-dark">{{ $message }}</p>
                                                @enderror
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-2">
                            <button type="submit" wire:loading.attr="disabled" wire:target="mintaSimpan('{{ $kodeFase }}')"
                                class="inline-flex h-11 items-center gap-2 rounded-lg bg-fite-primary px-5 text-sm font-semibold text-white hover:bg-fite-primary-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:opacity-60">
                                Simpan nilai administrasi {{ $label }}
                            </button>
                            @if ($mengubah[$kodeFase] ?? false)
                                <button type="button" wire:click="batalUbah('{{ $kodeFase }}')" class="{{ $tautan }}">Batal</button>
                            @endif
                        </div>
                        <p class="mt-2 text-xs text-fite-text-secondary">Nilai administrasi dapat diubah selama nilai akhir belum difinalisasi.</p>
                    </form>
                @endif
            </section>
        @endforeach

        {{-- Temuan demo 36: konfirmasi sebelum menyimpan nilai administrasi. --}}
        @if ($konfirmasiSimpan !== null && isset($group['phases'][$konfirmasiSimpan]))
            @php $faseKonfirmasi = $group['phases'][$konfirmasiSimpan]['phase']->label(); @endphp
            <div class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-4 pt-[10vh]" x-data
                x-on:keydown.escape.window="$wire.batalSimpan()" wire:click.self="batalSimpan">
                <div role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi-simpan" class="w-full max-w-[560px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                    <h3 id="judul-konfirmasi-simpan" class="text-lg font-semibold leading-7 text-fite-text">Simpan nilai administrasi {{ $faseKonfirmasi }}?</h3>
                    <p class="mt-1.5 text-sm text-fite-text-secondary">Periksa kembali skor setiap mahasiswa. Rekap dan nilai huruf {{ $faseKonfirmasi }} diperbarui setelah disimpan.</p>
                    <ul class="mt-4 divide-y divide-fite-border rounded-lg border border-fite-border">
                        @foreach ($group['students'] as $m)
                            <li wire:key="konfirmasi-{{ $m['id'] }}" class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                                <span class="min-w-0">
                                    <span class="block text-fite-text">{{ $m['name'] }}</span>
                                    <span class="block text-xs text-fite-text-secondary">{{ $m['username'] }}</span>
                                </span>
                                <span class="font-semibold tabular-nums text-fite-text">{{ $skor[$konfirmasiSimpan][$m['id']] ?? '—' }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                        <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="batalSimpan">Batal</x-ui.button>
                        <x-ui.button class="w-full sm:w-auto" wire:click="simpan('{{ $konfirmasiSimpan }}')" wire:loading.attr="disabled" wire:target="simpan">Ya, simpan</x-ui.button>
                    </div>
                </div>
            </div>
        @endif
    </x-ui.card>

    @foreach ($group['recaps'] as $rekap)
        <x-ui.card class="p-6" wire:key="rekap-{{ $loop->index }}">
            <h2 class="{{ $judulKartu }}">{{ $rekap['title'] }}</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[640px] text-left">
                    <thead>
                        <tr class="{{ $kepala }}">
                            <th scope="col" class="px-4 py-3 font-medium">Mahasiswa</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">{{ str_replace(' (NS)', '', $rekap['labelNs']) }}</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">{{ str_replace(' (NB)', '', $rekap['labelNb']) }}</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Nilai sementara</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rekap['rows'] as $baris)
                            <tr class="border-t border-fite-border text-sm text-fite-text">
                                <th scope="row" class="px-4 py-3.5 font-normal">{{ $baris['name'] }}</th>
                                <td class="px-4 py-3.5 text-right">{{ $angka($baris['ns']) }}</td>
                                <td class="px-4 py-3.5 text-right">{{ $angka($baris['nb']) }}</td>
                                <td class="px-4 py-3.5 text-right font-bold">{{ $angka($baris['provisional']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($rekap['error'])
                <p class="mt-3 text-xs text-fite-text-secondary">{{ $rekap['error'] }}</p>
            @endif
        </x-ui.card>
    @endforeach

    <x-ui.card class="p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="{{ $judulKartu }}">2 · Rekap nilai akhir &amp; nilai huruf</h2>
                <p class="mt-0.5 text-xs text-fite-text-secondary">Nilai akhir dihitung dari bobot komponen pada Konfigurasi Prodi, lalu dikonversi ke huruf sesuai skala nilai prodi.</p>
            </div>
            @unless ($group['completed'])
                <x-ui.badge-status tone="muted">Terkunci</x-ui.badge-status>
            @endunless
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[720px] text-left">
                <caption class="sr-only">Nilai akhir dan nilai huruf TA-I dan TA-II setiap mahasiswa</caption>
                <thead>
                    <tr class="{{ $kepala }}">
                        <th scope="col" class="px-4 py-3 font-medium">Mahasiswa</th>
                        @foreach ($group['phases'] as $fase)
                            <th scope="col" class="px-4 py-3 text-right font-medium">{{ $fase['phase']->label() }}</th>
                            <th scope="col" class="px-4 py-3 text-center font-medium">Huruf<span class="sr-only"> {{ $fase['phase']->label() }}</span></th>
                        @endforeach
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Rincian</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['students'] as $m)
                        @php
                            $rekapMahasiswa = $group['gradeRecap']['rows'][$m['id']] ?? [];
                            $terbuka = $telusur === $m['id'];
                        @endphp
                        <tr wire:key="rekap-akhir-{{ $m['id'] }}" class="border-t border-fite-border text-sm text-fite-text">
                            <th scope="row" class="px-4 py-3.5 font-normal">
                                {{ $m['name'] }}
                                <span class="block text-xs text-fite-text-secondary">{{ $m['username'] }}</span>
                            </th>
                            @foreach ($group['phases'] as $kodeFase => $fase)
                                <td class="px-4 py-3.5 text-right font-bold">{{ $rekapMahasiswa[$kodeFase]['display'] ?? '—' }}</td>
                                <td class="px-4 py-3.5 text-center font-bold">{{ $rekapMahasiswa[$kodeFase]['letter'] ?? '—' }}</td>
                            @endforeach
                            <td class="px-4 py-3.5 text-end">
                                @if ($group['completed'])
                                    <button type="button" wire:click="telusuri({{ $m['id'] }})" aria-expanded="{{ $terbuka ? 'true' : 'false' }}" aria-controls="telusur-{{ $m['id'] }}" class="{{ $tautan }}">
                                        {{ $terbuka ? 'Tutup' : 'Telusuri' }}<span class="sr-only"> nilai {{ $m['name'] }}</span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                        @if ($terbuka)
                            <tr wire:key="telusur-{{ $m['id'] }}" id="telusur-{{ $m['id'] }}" class="border-t border-fite-border bg-fite-subtle">
                                <td colspan="{{ 2 + 2 * count($group['phases']) }}" class="px-4 py-4">
                                    <div class="grid gap-5 lg:grid-cols-2">
                                        @foreach ($group['phases'] as $kodeFase => $fase)
                                            @php
                                                $rinci = $rekapMahasiswa[$kodeFase] ?? null;
                                            @endphp
                                            <div>
                                                <h3 class="text-sm font-semibold text-fite-text">Asal nilai {{ $fase['phase']->label() }}</h3>
                                                @if ($rinci === null || ! $rinci['configured'] || $rinci['components'] === [])
                                                    <p class="mt-1.5 text-xs text-fite-text-secondary">Komponen nilai {{ $fase['phase']->label() }} belum dapat dirinci.</p>
                                                @else
                                                    <table class="mt-2 w-full text-left text-xs text-fite-text">
                                                        <thead>
                                                            <tr class="text-fite-text-secondary">
                                                                <th scope="col" class="py-1.5 pr-3 font-medium">Komponen</th>
                                                                <th scope="col" class="px-3 py-1.5 text-right font-medium">Bobot</th>
                                                                <th scope="col" class="px-3 py-1.5 text-right font-medium">Nilai</th>
                                                                <th scope="col" class="py-1.5 pl-3 text-right font-medium">Kontribusi</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($rinci['components'] as $komponen)
                                                                <tr class="border-t border-fite-border">
                                                                    <th scope="row" class="py-1.5 pr-3 font-normal">
                                                                        {{ $komponen['name'] }}
                                                                        @if ($komponen['source'])
                                                                            <span class="block text-fite-text-secondary">{{ $komponen['source'] }}</span>
                                                                        @endif
                                                                    </th>
                                                                    <td class="px-3 py-1.5 text-right">{{ $angka($komponen['weight']) }}%</td>
                                                                    <td class="px-3 py-1.5 text-right">{{ $komponen['available'] ? $angka($komponen['score']) : 'Belum tersedia' }}</td>
                                                                    <td class="py-1.5 pl-3 text-right">{{ $angka($komponen['weighted']) }}</td>
                                                                </tr>
                                                            @endforeach
                                                            <tr class="border-t border-fite-border font-semibold">
                                                                <th scope="row" colspan="3" class="py-1.5 pr-3">Nilai akhir {{ $fase['phase']->label() }}</th>
                                                                <td class="py-1.5 pl-3 text-right">{{ $angka($rinci['raw']) }}</td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                    @if ($rinci['complete'])
                                                        <p class="mt-2 text-xs text-fite-text-secondary">Ditampilkan sebagai <strong class="text-fite-text">{{ $rinci['display'] }}</strong> (dibulatkan ke atas) · huruf <strong class="text-fite-text">{{ $rinci['letter'] }}</strong> · {{ $rinci['passed'] ? 'Lulus' : 'Tidak lulus' }}</p>
                                                    @else
                                                        <p class="mt-2 text-xs text-fite-text-secondary">Belum dihitung karena komponen berikut belum tersedia: {{ implode(', ', $rinci['missing']) }}.</p>
                                                    @endif
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>

        @if (! $group['completed'])
            <x-ui.alert class="mt-4" variant="info">Rekap nilai akhir dibuka setelah kelompok menyelesaikan {{ $group['finalStage'] }}.</x-ui.alert>
        @else
            @foreach ($group['gradeRecap']['skipped'] as $pesan)
                <x-ui.alert class="mt-4" variant="info">{{ $pesan }}</x-ui.alert>
            @endforeach
            @foreach ($group['gradeRecap']['errors'] as $pesan)
                <x-ui.alert class="mt-4" variant="warning">{{ $pesan }}</x-ui.alert>
            @endforeach
            @foreach ($group['gradeRecap']['missing'] as $kodeFase => $kurang)
                <x-ui.alert class="mt-4" variant="warning">Nilai akhir {{ $group['phases'][$kodeFase]['phase']->label() }} belum dihitung. Komponen yang belum tersedia: {{ implode(', ', $kurang) }}.</x-ui.alert>
            @endforeach
        @endif
    </x-ui.card>

    <x-ui.card class="p-6">
        <div class="flex items-start justify-between gap-3">
            <h2 class="{{ $judulKartu }}">3 · Finalisasi &amp; publikasi</h2>
            @unless ($group['completed'])
                <x-ui.badge-status tone="muted">Terkunci</x-ui.badge-status>
            @endunless
        </div>

        @if ($group['gradeState'] === 'draft')
            <p class="mt-3 text-sm text-fite-text-secondary">Finalisasi mengunci nilai akhir. Syarat: {{ $group['finalStage'] }} selesai, nilai administrasi setiap fase terisi, dan rekap nilai akhir lengkap.</p>
            @if ($siapFinalisasi)
                <button type="button" wire:click="bukaDialog('finalisasi')"
                    class="mt-4 inline-flex h-11 items-center gap-2 rounded-lg bg-fite-primary px-5 text-sm font-semibold text-white hover:bg-fite-primary-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                    <img src="{{ asset('images/modul2/nilai-akhir/kunci-nonaktif.svg') }}" alt="" class="size-5 brightness-0 invert">Finalisasi &amp; kunci nilai
                </button>
            @else
                <button type="button" disabled aria-describedby="syarat-finalisasi" class="mt-4 inline-flex h-11 cursor-not-allowed items-center gap-2 rounded-lg bg-fite-disabled px-5 text-sm font-semibold text-fite-text-secondary">
                    <img src="{{ asset('images/modul2/nilai-akhir/kunci-nonaktif.svg') }}" alt="" class="size-5">Finalisasi &amp; kunci nilai
                </button>
                <p id="syarat-finalisasi" class="mt-2 text-xs text-fite-text-secondary">Belum dapat difinalisasi: {{ implode(' ', $syaratKurang) }}</p>
            @endif
        @else
            <dl class="mt-4 grid gap-x-8 gap-y-3 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-fite-text-secondary">Difinalisasi</dt>
                    <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $waktu($group['finalizedAt']) }}</dd>
                </div>
                @if ($group['publishedAt'])
                    <div>
                        <dt class="text-xs text-fite-text-secondary">Dipublikasikan</dt>
                        <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ $waktu($group['publishedAt']) }}</dd>
                    </div>
                @endif
            </dl>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                @if ($group['gradeState'] === 'finalized')
                    <button type="button" wire:click="bukaDialog('publikasi')"
                        class="inline-flex h-11 items-center gap-2 rounded-lg bg-[#1E7E34] px-5 text-sm font-semibold text-white hover:bg-[#176428] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                        <flux:icon.paper-airplane variant="outline" class="size-5" />Publikasikan ke mahasiswa
                    </button>
                    <span class="text-xs text-fite-text-secondary">Nilai sudah terkunci; mahasiswa belum melihatnya.</span>
                @else
                    <x-ui.badge-status tone="success">Dipublikasikan ke mahasiswa</x-ui.badge-status>
                @endif
                {{-- F10.5: ekspor nilai final prodi pada periode kelompok ini --}}
                <a href="{{ route('m2.final-grades.export', ['periode' => $group['periodId']]) }}"
                    class="inline-flex h-11 items-center gap-2 rounded-lg border border-fite-primary bg-white px-5 text-sm font-semibold text-fite-primary hover:bg-fite-tint focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                    <flux:icon.arrow-down-tray variant="outline" class="size-5" />Ekspor Excel untuk BAA
                </a>
            </div>
        @endif
    </x-ui.card>

    @if ($dialog)
        @php
            $finalisasi = $dialog === 'finalisasi';
        @endphp
        <div class="fixed inset-x-0 bottom-0 top-16 z-30 flex items-start justify-center bg-black/40 p-4 pt-24 md:top-[72px] lg:left-[260px]" wire:keydown.escape.window="tutupDialog">
            <div role="dialog" aria-modal="true" aria-labelledby="judul-dialog-nilai" aria-describedby="isi-dialog-nilai" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-xl">
                <h2 id="judul-dialog-nilai" class="text-lg font-semibold leading-7 text-fite-text">{{ $finalisasi ? 'Finalisasi nilai akhir?' : 'Publikasikan nilai ke mahasiswa?' }}</h2>
                <p id="isi-dialog-nilai" class="mt-1 text-sm text-fite-text-secondary">
                    @if ($finalisasi)
                        Nilai akhir dan nilai administrasi dikunci dan tidak dapat diubah lagi. Mahasiswa belum melihat nilai sampai dipublikasikan.
                    @else
                        Mahasiswa {{ $group['code'] }} menerima notifikasi dan dapat melihat nilai akhir serta grade tiap fase.
                    @endif
                </p>
                <div class="mt-5 flex justify-end gap-3 border-t border-fite-border pt-4">
                    <x-ui.button variant="outline" wire:click="tutupDialog">Batal</x-ui.button>
                    @if ($finalisasi)
                        <x-ui.button wire:click="finalisasi" wire:loading.attr="disabled" wire:target="finalisasi">Finalisasi</x-ui.button>
                    @else
                        <x-ui.button variant="success" wire:click="publikasikan" wire:loading.attr="disabled" wire:target="publikasikan">Publikasikan</x-ui.button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
