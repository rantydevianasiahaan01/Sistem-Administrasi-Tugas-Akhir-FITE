{{--
    Pendaftaran TA mahasiswa (Figma GABUNGAN M-01a–M-01h):
    - Belum mendaftar / draf / perlu perbaikan: formulir (data hanya-baca, kartu syarat 2 kolom seperti HTML v6, unggah bukti, pernyataan).
    - Menunggu verifikasi / layak / tidak layak: "Status & Riwayat Kelayakan" (hasil cek per syarat + riwayat keputusan).
    Logika (simpan, kirim, unggah, hapus bukti) tetap dari RegistrationForm; draf dibuat otomatis saat pertama disimpan.
--}}
@use('App\Shared\Support\TanggalWib')
@php
    $status = $registration['status'] ?? null;
    $formulir = $status === null || in_array($status, ['draft', 'needs_fix'], true);
    $jendelaBuka = $window['open'] ?? true;
    $bisaUbah = $registration === null ? $jendelaBuka : (bool) $registration['can_edit'];
    $semester = $period ? ($period->semester === 'odd' ? 'Ganjil' : 'Genap') : '';
    $periodeLabel = $period ? $period->name.' '.$semester : '—';
    $chip = $registration === null ? 'Belum Mendaftar' : $registration['status_label'];
    $chipTone = match ($status) { 'eligible' => 'success', 'pending' => 'warning', 'needs_fix', 'ineligible' => 'danger', default => 'muted' };
    $noReg = $registration ? 'REG-'.\Illuminate\Support\Carbon::parse($registration['submitted_at'] ?? now())->setTimezone('Asia/Jakarta')->format('Y').'-'.($programCode ? preg_replace('/^S1/', '', $programCode) : 'TA').'-'.str_pad((string) $registration['id'], 4, '0', STR_PAD_LEFT) : null;

    // Kartu syarat: item pendaftaran bila sudah ada, atau syarat aktif periode bila belum mendaftar.
    $kartu = $registration
        ? $registration['items']
        : $requirements->map(fn ($q) => [
            'id' => 'q'.$q->id, 'eligibility_requirement_id' => $q->id, 'name' => $q->name, 'value_type' => $q->value_type,
            'min_value' => $q->min_value, 'alternatives' => $q->alternatives, 'requires_proof' => $q->requires_proof,
            'value' => null, 'selected_alternative' => null, 'proof' => null, 'check_result' => null, 'needs_fix' => false,
        ])->all();

    $keteranganBukti = function (string $nama): string {
        $n = mb_strtolower($nama);

        return match (true) {
            str_contains($n, 'sks'), str_contains($n, 'ipk') => 'Transkrip nilai resmi',
            str_contains($n, 'perilaku') => 'Surat keterangan Kemahasiswaan',
            str_contains($n, 'inggris'), str_contains($n, 'toefl'), str_contains($n, 'ielts') => 'Sertifikat hasil pindai',
            default => 'Dokumen pendukung',
        };
    };
    $minimum = function (array $k): string {
        if (! empty($k['alternatives'])) {
            return collect($k['alternatives'])->map(fn ($a) => $a['name'].' min. '.$a['min_value'])->implode(' · ');
        }

        return $k['min_value'] !== null && $k['min_value'] !== '' ? 'Minimum '.$k['min_value'].(str_contains(mb_strtolower($k['name']), 'sks') ? ' sks' : '') : 'Wajib dilampirkan';
    };
    $lengkap = function (array $k) use ($values, $alternatives, $uploads): bool {
        $rid = $k['eligibility_requirement_id'];
        $nilaiOk = $k['value_type'] === 'file_only' || filled($values[$rid] ?? $k['value']);
        $altOk = empty($k['alternatives']) || filled($alternatives[$rid] ?? $k['selected_alternative']);
        $buktiOk = ! $k['requires_proof'] || $k['proof'] !== null || ! empty($uploads[$rid]);

        return $nilaiOk && $altOk && $buktiOk;
    };
    $belumLengkap = collect($kartu)->reject(fn ($k) => $lengkap($k))->pluck('name')->all();
    $belumDiganti = $status === 'needs_fix'
        ? collect($kartu)->filter(fn ($k) => $k['needs_fix'] && empty($uploads[$k['eligibility_requirement_id']]))->pluck('name')->all()
        : [];
    $huruf = ['A', 'AB', 'B', 'BC', 'C', 'D', 'E'];
    // Petunjuk langsung di bawah isian (HTML v6): "118 memenuhi minimum 110." / "IELTS 6 memenuhi minimum IELTS 5,5."
    $petunjuk = function (array $k) use ($values, $alternatives, $huruf): ?array {
        $rid = $k['eligibility_requirement_id'];
        $nilai = trim((string) ($values[$rid] ?? $k['value'] ?? ''));
        if ($nilai === '') {
            return null;
        }
        $angka = fn ($v) => (float) str_replace(',', '.', (string) $v);
        $tampil = fn (float $v) => fmod($v, 1.0) == 0.0 ? (string) (int) $v : str_replace('.', ',', rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
        if (! empty($k['alternatives'])) {
            $alt = collect($k['alternatives'])->firstWhere('name', $alternatives[$rid] ?? $k['selected_alternative']);
            if ($alt === null) {
                return null;
            }
            $ok = $angka($nilai) >= $angka($alt['min_value']);

            return [$ok, $alt['name'].' '.$tampil($angka($nilai)).($ok ? ' memenuhi' : ' di bawah').' minimum '.$alt['name'].' '.$tampil($angka($alt['min_value'])).'.'];
        }
        if (($k['min_value'] ?? null) === null || $k['min_value'] === '') {
            return null;
        }
        if ($k['value_type'] === 'letter') {
            $ok = array_search(strtoupper($nilai), $huruf, true) !== false && array_search(strtoupper($nilai), $huruf, true) <= array_search(strtoupper((string) $k['min_value']), $huruf, true);

            return [$ok, ($ok ? 'Memenuhi' : 'Di bawah').' minimum '.$k['min_value'].'.'];
        }
        if (! is_numeric(str_replace(',', '.', $nilai))) {
            return [false, 'Isi dengan angka.'];
        }
        $ok = $angka($nilai) >= $angka($k['min_value']);

        return [$ok, $tampil($angka($nilai)).($ok ? ' memenuhi' : ' di bawah').' minimum '.$tampil($angka($k['min_value'])).'.'];
    };
    $judulKartu = 'text-lg font-semibold text-fite-text';
@endphp

<div class="space-y-6">
    <x-ui.page-header
        :title="match (true) { $status === 'needs_fix' => 'Perbaiki & Ajukan Ulang Pendaftaran', $formulir => 'Daftar sebagai Peserta TA', default => 'Status & Riwayat Kelayakan' }"
        :description="match (true) {
            $status === 'needs_fix' => 'Hanya item yang ditandai Koordinator TA yang dapat diganti; item lain tetap tersimpan.',
            $formulir => 'Isi nilai dan unggah bukti untuk setiap syarat.',
            default => 'No. '.$noReg.' · Periode '.$periodeLabel,
        }"
    >
        <x-ui.badge-status :tone="$chipTone" dot>{{ $chip }}</x-ui.badge-status>
    </x-ui.page-header>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($period === null)
        <x-ui.empty-state title="Pendaftaran belum dibuka" description="Prodi Anda belum punya periode aktif." />
    @else
        @include('modul1-registration::partials.form-stepper', ['status' => $status === 'eligible' && \App\Shared\Navigation\Menu::sudahBerkelompok() ? 'mapped' : $status])

        @if (! $jendelaBuka && $formulir)
            @php
                $w = $window['activities'][0] ?? null;
            @endphp
            <x-ui.alert variant="warning" heading="Jendela pendaftaran ditutup">
                Pendaftaran periode ini dibuka
                {{ $w ? TanggalWib::tanggal($w['normal_open_at']).' – '.TanggalWib::tanggal($w['normal_close_at']) : 'sesuai timeline prodi' }}.
                Isian dapat dilihat, tetapi tidak dapat diajukan.
            </x-ui.alert>
        @endif

        @if ($formulir)
            {{-- ============ Formulir (M-01a/c/d/f/h) ============ --}}
            @if ($status === 'needs_fix' && $registration['decision_reason'])
                <x-ui.alert variant="danger" icon="x-mark" heading="Perlu perbaikan">{{ $registration['decision_reason'] }}</x-ui.alert>
            @endif

            <x-ui.card class="p-6">
                <h2 class="{{ $judulKartu }}">Data mahasiswa · hanya baca</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <x-ui.info-box subtle label="Nama mahasiswa" :value="$student->name" />
                    <x-ui.info-box subtle label="NIM" :value="$student->username" />
                    <x-ui.info-box subtle label="Prodi · Kelas" :value="trim(($programCode ?? '—').($student->class ? ' · '.$student->class : ''))" />
                    <x-ui.info-box subtle label="Tahun akademik" :value="$periodeLabel" />
                </div>
            </x-ui.card>

            <x-ui.card class="p-6">
                <h2 class="{{ $judulKartu }}">Persyaratan kelayakan</h2>
                <p class="mt-1 text-[13px] text-fite-text-secondary">Isi nilai sesuai dokumen resmi, lalu unggah buktinya. Kartu berubah menjadi <span class="font-medium text-[#016630]">Lengkap</span> setelah nilai dan bukti terisi.</p>
                @if ($kartu === [])
                    <p class="mt-3 text-sm text-fite-text-secondary">Koordinator TA belum menetapkan syarat kelayakan.</p>
                @else
                    {{-- HTML v6 #/mhs/pendaftaran: kartu syarat 2 kolom; kartu terakhir yang ganjil memakai lebar penuh (12 Des 2026). --}}
                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        @foreach ($kartu as $k)
                            @php
                                $rid = $k['eligibility_requirement_id'];
                                $boleh = $bisaUbah && ($status !== 'needs_fix' || $k['needs_fix']);
                                $terkunci = $status === 'needs_fix' && ! $k['needs_fix'];
                                $ok = $lengkap($k);
                                $adaNilai = ! empty($k['alternatives']) || $k['value_type'] !== 'file_only';
                            @endphp
                            <section id="syarat-{{ $rid }}" wire:key="kartu-{{ $k['id'] }}" @class([
                                'flex scroll-mt-24 flex-col rounded-xl border p-5',
                                'lg:col-span-2' => $loop->last && $loop->count % 2 === 1,
                                'border-[#FDA4AF]' => $k['needs_fix'],
                                'border-fite-border' => ! $k['needs_fix'],
                            ])>
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-sm font-semibold text-fite-text">{{ $k['name'] }} <span class="text-fite-danger">*</span></h3>
                                        <p class="mt-1 text-xs text-fite-text-secondary">{{ $minimum($k) }}</p>
                                    </div>
                                    @if ($k['needs_fix'])
                                        <x-ui.badge-status tone="danger" dot>Perlu Perbaikan</x-ui.badge-status>
                                    @elseif ($terkunci)
                                        <x-ui.badge-status tone="muted">Terkunci · {{ $k['check_result'] === 'not_met' ? 'Tidak Memenuhi' : 'Memenuhi' }}</x-ui.badge-status>
                                    @elseif ($ok)
                                        <x-ui.badge-status tone="success">Lengkap</x-ui.badge-status>
                                    @else
                                        <x-ui.badge-status tone="warning">Belum lengkap</x-ui.badge-status>
                                    @endif
                                </div>
                                @if ($k['needs_fix'])
                                    <p class="mt-4 rounded-lg bg-[#FFF1F2] px-3 py-2.5 text-sm leading-[22px] text-[#BE123C]">Ditandai Koordinator TA. Ganti bukti item ini sebelum mengajukan ulang.</p>
                                @endif

                                {{-- Nilai --}}
                                @if ($adaNilai)
                                <div class="mt-4">
                                    @if (! empty($k['alternatives']))
                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="mb-2 block text-sm font-medium text-fite-text" for="alt-{{ $rid }}">Jenis sertifikat</label>
                                                <select id="alt-{{ $rid }}" wire:model.live="alternatives.{{ $rid }}" @disabled(! $boleh)
                                                    class="h-10 w-full rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text disabled:bg-fite-disabled">
                                                    <option value="">Pilih salah satu</option>
                                                    @foreach ($k['alternatives'] as $alt)
                                                        <option value="{{ $alt['name'] }}">{{ $alt['name'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="mb-2 block text-sm font-medium text-fite-text" for="nilai-{{ $rid }}">Skor</label>
                                                <input id="nilai-{{ $rid }}" type="text" inputmode="decimal" wire:model.blur="values.{{ $rid }}" placeholder="mis. 6,0" maxlength="50"
                                                    @disabled(! $boleh || blank($alternatives[$rid] ?? null))
                                                    class="h-10 w-full rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text placeholder:text-fite-placeholder disabled:bg-fite-disabled">
                                            </div>
                                        </div>
                                        @if (blank($alternatives[$rid] ?? null) && $boleh)
                                            <p class="mt-1.5 text-end text-xs text-fite-text-secondary">Pilih jenis sertifikat terlebih dahulu.</p>
                                        @endif
                                    @elseif ($k['value_type'] === 'letter')
                                        <label class="mb-2 block text-sm font-medium text-fite-text" for="nilai-{{ $rid }}">Nilai</label>
                                        <select id="nilai-{{ $rid }}" wire:model.live="values.{{ $rid }}" @disabled(! $boleh)
                                            class="h-10 w-full max-w-[200px] rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text disabled:bg-fite-disabled">
                                            <option value="">Pilih nilai</option>
                                            @foreach ($huruf as $h) <option value="{{ $h }}">{{ $h }}</option> @endforeach
                                        </select>
                                    @elseif ($k['value_type'] !== 'file_only')
                                        <label class="mb-2 block text-sm font-medium text-fite-text" for="nilai-{{ $rid }}">Nilai</label>
                                        <input id="nilai-{{ $rid }}" type="text" inputmode="decimal" wire:model.blur="values.{{ $rid }}" maxlength="50" @disabled(! $boleh)
                                            placeholder="{{ (float) $k['min_value'] >= 10 ? 'mis. 120' : 'mis. 3,25' }}"
                                            class="h-10 w-full max-w-[200px] rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text placeholder:text-fite-placeholder disabled:bg-fite-disabled">
                                    @endif
                                    @if ($p = $petunjuk($k))
                                        <p @class(['mt-1.5 text-xs', 'text-[#15803D]' => $p[0], 'text-fite-danger' => ! $p[0], 'text-end' => ! empty($k['alternatives'])])>{{ $p[1] }}</p>
                                    @endif
                                </div>
                                @endif

                                {{-- Bukti --}}
                                {{-- Pemeriksaan jenis & ukuran di peramban sebelum diunggah (resources/js/unggah-berkas.js). --}}
                                @php
                                    $maksBukti = (int) min($maxMb * 1024 * 1024, \App\Shared\Support\UkuranBerkas::batasServerByte());
                                @endphp
                                <div class="mt-4 flex flex-1 flex-col"
                                     x-data="unggahBerkas(@js(['model' => 'uploads.'.$rid, 'accept' => '.pdf,.jpg,.jpeg,.png', 'maksByte' => $maksBukti]))"
                                     x-on:change.capture="periksa($event)" x-on:livewire-upload-error="gagal()">
                                    <p class="mb-2 text-sm font-medium text-fite-text">Bukti · {{ $keteranganBukti((string) $k['name']) }}{{ $k['requires_proof'] ? '' : ' (opsional)' }}</p>

                                    @if ($k['proof'] && empty($uploads[$rid]))
                                        <div @class(['flex flex-wrap items-center justify-between gap-3 rounded-lg border px-3 py-3', 'border-[#FDA4AF] bg-[#FFF1F2]/50' => $k['needs_fix'], 'border-fite-border bg-white' => ! $k['needs_fix']])>
                                            <div class="flex min-w-0 items-center gap-3">
                                                <flux:icon.document-text variant="outline" class="size-5 shrink-0 text-fite-primary" />
                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-medium text-fite-text">{{ $k['proof']['original_name'] ?? 'Berkas bukti' }}</p>
                                                    @if ($k['proof']['size'])
                                                        <p class="truncate text-xs text-fite-text-secondary">{{ str_replace('.', ',', \Illuminate\Support\Number::fileSize($k['proof']['size'], 1)) }} · tersimpan</p>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <livewire:modul1-files::file-link :file-id="$k['proof']['file_id']" variant="tautan-pratinjau" wire:key="proof-{{ $k['proof']['file_id'] }}" />
                                                @if ($boleh)
                                                    <label class="cursor-pointer rounded-lg px-2 py-1 text-sm font-semibold text-fite-text hover:bg-fite-subtle">
                                                        Ganti
                                                        <input type="file" class="sr-only" wire:model="uploads.{{ $rid }}" accept=".pdf,.jpg,.jpeg,.png" aria-label="Ganti bukti {{ $k['name'] }}">
                                                    </label>
                                                    <button type="button" wire:click="removeEvidence({{ $k['id'] }})" wire:loading.attr="disabled"
                                                            class="rounded-lg px-2 py-1 text-sm font-semibold text-fite-danger hover:bg-[#FFF1F2]"
                                                            aria-label="Hapus bukti {{ $k['name'] }}">
                                                        Hapus
                                                    </button>
                                                @else
                                                    <span class="px-2 text-sm text-fite-text-secondary">Terkunci</span>
                                                @endif
                                            </div>
                                        </div>
                                    @elseif (! empty($uploads[$rid]))
                                        <div class="flex items-center justify-between gap-3 rounded-lg border border-fite-success/40 bg-[#F0FDF4] px-4 py-3">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <flux:icon.check-circle variant="solid" class="size-5 shrink-0 text-fite-success" />
                                                <p class="truncate text-sm text-fite-text">{{ $uploads[$rid]->getClientOriginalName() }} <span class="text-xs text-fite-text-secondary">· siap diunggah saat disimpan</span></p>
                                            </div>
                                            <button type="button" class="text-sm font-semibold text-fite-danger" wire:click="$set('uploads.{{ $rid }}', null)">Batal</button>
                                        </div>
                                    @elseif ($boleh)
                                        <label x-data="{ di: false }"
                                               x-on:dragover.prevent="di = true" x-on:dragleave.prevent="di = false"
                                               x-on:drop.prevent="di = false; $refs.f.files = $event.dataTransfer.files; $refs.f.dispatchEvent(new Event('change', { bubbles: true }))"
                                               :class="di ? 'border-fite-primary bg-fite-tint' : 'border-fite-input bg-fite-subtle/60'"
                                               class="flex flex-1 cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border border-dashed px-4 py-5 text-center">
                                            {{-- Kotak unggah HTML v6: ikon, teks, tombol Pilih berkas di tengah. --}}
                                            <flux:icon.arrow-up-tray variant="outline" class="size-5 text-fite-primary" />
                                            <span class="text-sm font-medium text-fite-text">Tarik &amp; lepaskan dokumen</span>
                                            <span class="text-xs text-fite-text-secondary" wire:loading.remove wire:target="uploads.{{ $rid }}">atau pilih berkas dari perangkat</span>
                                            <span wire:loading wire:target="uploads.{{ $rid }}" class="text-xs text-fite-primary">Mengunggah…</span>
                                            <span class="mt-2 inline-flex h-9 w-[200px] max-w-full items-center justify-center rounded-lg border border-fite-input bg-white text-sm font-semibold text-fite-text">Pilih berkas</span>
                                            <input x-ref="f" type="file" class="sr-only" wire:model="uploads.{{ $rid }}" accept=".pdf,.jpg,.jpeg,.png" aria-label="Unggah bukti {{ $k['name'] }}">
                                        </label>
                                    @else
                                        <div class="flex items-center justify-center rounded-lg border border-dashed border-fite-input bg-fite-disabled px-4 py-3 text-xs text-fite-text-secondary">Belum ada berkas</div>
                                    @endif
                                    <p x-show="status === 'galat'" x-cloak class="mt-1 text-xs text-fite-danger" role="alert"><span x-text="nama ? nama + ': ' : ''"></span><span x-text="pesan"></span></p>
                                    @error('uploads.'.$rid) <p class="mt-1 text-xs text-fite-danger" x-show="status !== 'galat'">{{ $message }}</p> @enderror
                                    <p class="mt-2 text-xs text-fite-text-secondary">PDF, JPG, PNG · Maksimal {{ \App\Shared\Support\UkuranBerkas::batas($maksBukti) }}</p>
                                </div>
                            </section>
                        @endforeach
                    </div>
                    <p class="mt-4 text-xs text-fite-text-secondary">Semua item bertanda <span class="text-fite-danger">*</span> wajib diisi dan dilampiri bukti sebelum pengajuan.</p>
                @endif
            </x-ui.card>

            <x-ui.card class="p-6" x-data="{ setuju: false }">
                <h2 class="{{ $judulKartu }}">Pernyataan dan pengajuan</h2>
                <label class="mt-4 flex items-start gap-3 rounded-lg border border-fite-input px-4 py-3 text-sm text-fite-text">
                    <input type="checkbox" x-model="setuju" class="mt-0.5 size-4 accent-fite-primary" @disabled(! $bisaUbah)>
                    Saya menyatakan nilai dan dokumen yang saya unggah benar dan asli.
                </label>

                @php
                    $idSyarat = collect($kartu)->mapWithKeys(fn ($k) => [$k['name'] => $k['eligibility_requirement_id']]);
                    $tautan = fn (array $nama) => collect($nama)->map(fn ($n) => '<a href="#syarat-'.$idSyarat[$n].'" class="underline">'.e($n).'</a>')->implode(', ');
                @endphp
                @if ($status === 'needs_fix' && $belumDiganti !== [])
                    <p class="mt-4 rounded-lg bg-[#FFF1F2] px-4 py-3 text-sm leading-[22px] text-[#BE123C]">Item ditandai yang belum diganti: {!! $tautan($belumDiganti) !!}.</p>
                @elseif ($status !== 'needs_fix' && $kartu !== [])
                    {{-- Ringkasan netral (12 Des 2026): progres syarat, bukan peringatan sejak halaman dibuka. --}}
                    @php
                        $jumlahLengkap = count($kartu) - count($belumLengkap);
                    @endphp
                    <div class="mt-4 rounded-lg bg-fite-subtle px-4 py-3 text-sm leading-[22px] text-fite-text">
                        <p><span class="font-semibold">{{ $jumlahLengkap }} dari {{ count($kartu) }} syarat lengkap.</span>
                            {{ $belumLengkap === [] ? 'Centang pernyataan lalu kirim pendaftaran.' : 'Kirim Pendaftaran aktif setelah semua syarat lengkap dan pernyataan dicentang.' }}</p>
                        @if ($belumLengkap !== [])
                            <p class="mt-1 text-fite-text-secondary">Belum lengkap: {!! $tautan($belumLengkap) !!}.</p>
                        @endif
                    </div>
                @endif

                @if (! $jendelaBuka)
                    <p class="mt-3 text-xs text-fite-text-secondary">Tombol Ajukan nonaktif · jendela pendaftaran sedang ditutup.</p>
                @endif

                {{-- Tombol (12 Des 2026): rata kanan, urutan Batal · Simpan Draf · Kirim; penuh lebar di ponsel. --}}
                @php
                    $siap = $bisaUbah && $jendelaBuka && ($status === 'needs_fix' ? $belumDiganti === [] : $belumLengkap === []);
                @endphp
                <div class="mt-5 flex flex-col-reverse gap-3 border-t border-fite-border pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <x-ui.button class="text-fite-text" variant="ghost" :href="route('m1.dashboard')" wire:navigate>Batal</x-ui.button>
                    @if ($status !== 'needs_fix')
                        <x-ui.button variant="secondary" wire:click="save" wire:loading.attr="disabled" :disabled="! $bisaUbah">Simpan Draf</x-ui.button>
                    @endif
                    <x-ui.button wire:click="submit" wire:loading.attr="disabled" x-bind:disabled="{{ $siap ? '! setuju' : 'true' }}"
                        wire:confirm="{{ $status === 'needs_fix' ? 'Ajukan ulang pendaftaran?' : 'Kirim pendaftaran? Isian tidak dapat diubah sampai diputuskan Koordinator TA.' }}">
                        {{ $status === 'needs_fix' ? 'Ajukan Ulang' : 'Kirim Pendaftaran' }}
                    </x-ui.button>
                </div>
            </x-ui.card>
        @else
            {{-- ============ Status & riwayat (Figma M02 · HTML v6 #/mhs/pendaftaran) ============ --}}
            {{-- 12 Des 2026: satu kartu ringkas; status cukup di lencana kepala, data keputusan tampil setelah diputuskan. --}}
            @php
                $ringkas = [['Diajukan', $registration['submitted_at'] ? TanggalWib::singkat($registration['submitted_at']) : '—']];
                if ($registration['decided_at']) {
                    $ringkas[] = ['Diputuskan oleh', $registration['decided_by']['name'] ?? '—'];
                    $ringkas[] = ['Tanggal keputusan', TanggalWib::singkat($registration['decided_at'])];
                }
            @endphp
            @if ($registration['decided_at'])
            <x-ui.card class="p-0">
                <dl class="grid divide-y divide-fite-border sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    @foreach ($ringkas as [$label, $nilai])
                        <div class="px-5 py-4">
                            <dt class="text-[13px] text-fite-text-secondary">{{ $label }}</dt>
                            <dd class="mt-1 font-medium text-fite-text">{{ $nilai }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>
            @endif
            @if ($status === 'pending')
                <x-ui.alert variant="warning" icon="clock" heading="Sedang diverifikasi">Diajukan {{ $registration['submitted_at'] ? TanggalWib::singkat($registration['submitted_at']) : '—' }}. Hasil cek per syarat tampil setelah Koordinator TA menetapkan keputusan.</x-ui.alert>
            @elseif ($status === 'eligible' && \App\Shared\Navigation\Menu::sudahBerkelompok())
                <x-ui.alert variant="success" icon="check" heading="Layak – sudah dipetakan ke kelompok">Ruang kelompok sudah terbuka di menu <a href="{{ route('m1.kelompok.index') }}" wire:navigate>Kelompok TA</a>.</x-ui.alert>
            @elseif ($status === 'eligible')
                <x-ui.alert variant="success" icon="check" heading="Layak – menunggu pemetaan kelompok">Anda akan menerima notifikasi setelah dipetakan.</x-ui.alert>
            @elseif ($status === 'ineligible')
                <x-ui.alert variant="danger" icon="x-mark" heading="Tidak Layak">{{ $registration['decision_reason'] ?: 'Hubungi Koordinator TA untuk informasi lebih lanjut.' }}</x-ui.alert>
            @endif

            <h2 class="pt-2 text-lg font-semibold text-fite-text">Hasil cek per syarat</h2>
            @include('modul1-registration::partials.checklist', ['items' => $registration['items'], 'mode' => 'result'])

            <h2 class="pt-2 text-lg font-semibold text-fite-text">Riwayat keputusan</h2>
            @include('modul1-registration::partials.history', [
                'history' => $registration['history'],
                'studentName' => $student->name,
                'itemNames' => collect($registration['items'])->mapWithKeys(fn ($i) => [$i['eligibility_requirement_id'] => $i['name']])->all(),
            ])
        @endif
    @endif
</div>
