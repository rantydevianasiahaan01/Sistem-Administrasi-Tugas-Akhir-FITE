{{-- Konfigurasi Prodi (Figma K19). --}}
@php
    $tabs = ['profil' => 'Profil prodi', 'tahapan' => 'Tahapan TA', 'syarat' => 'Syarat', 'dokumen' => 'Dokumen Wajib'];
@endphp
<div class="space-y-4">
    <x-ui.page-header title="Konfigurasi Prodi" description="Aturan prodi untuk periode aktif.">
        @if ($period && $sourcePeriods !== [])
            <x-ui.button size="sm" variant="secondary" icon="document-duplicate" x-on:click="$dispatch('buka-modal', 'salin-konfigurasi')">Salin dari periode lain</x-ui.button>
        @endif
    </x-ui.page-header>

    <x-ui.modal name="salin-konfigurasi" title="Salin konfigurasi dari periode lain">
        <p class="mb-3 text-[13px] text-fite-text-secondary">Menyalin profil &amp; parameter, tahapan (rantai approval, dokumen wajib), syarat kelayakan, komponen &amp; skala nilai, klasifikasi hasil, dan timeline (tanggal digeser mengikuti tanggal mulai periode).</p>
        <flux:select wire:model="copySource" label="Periode sumber">
            <flux:select.option value="">Pilih periode</flux:select.option>
            @foreach ($sourcePeriods as $sp)<flux:select.option value="{{ $sp->id }}">{{ $sp->name }} {{ $sp->semester === 'odd' ? 'Ganjil' : 'Genap' }}</flux:select.option>@endforeach
        </flux:select>
        <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" wire:model="copyOverwrite" class="size-4 accent-fite-primary"> Timpa konfigurasi periode aktif yang sudah ada</label>
        @if ($problem)<p class="mt-2 text-xs text-fite-danger">{{ $problem }}</p>@endif
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'salin-konfigurasi')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="copyConfig" wire:click="copyConfig">Salin</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.card class="flex flex-wrap items-center gap-x-8 gap-y-2 px-5 py-3 text-[13px] text-fite-text-secondary">
        <span>Prodi <strong class="ms-1 text-[15px] text-fite-text">{{ $programCode }}</strong></span>
        <span>Periode aktif <strong class="ms-1 text-[15px] text-fite-text">{{ $period ? $period->name.' '.($period->semester === 'odd' ? 'Ganjil' : 'Genap') : 'belum ada' }}</strong></span>
        <a href="{{ route('m1.master.periods') }}" wire:navigate class="ms-auto text-sm text-fite-primary">Kelola periode di Master Data</a>
    </x-ui.card>

    @if ($notice) <x-ui.alert variant="success">{{ $notice }}</x-ui.alert> @endif
    @if ($problem) <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert> @endif
    @if (! $period) <x-ui.alert variant="warning">Prodi belum punya periode aktif. Konfigurasi disimpan per periode; aktifkan periode dulu.</x-ui.alert> @endif

    <div class="flex gap-1 overflow-x-auto overflow-y-hidden border-b border-fite-divider" role="tablist">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" wire:click="$set('tab', '{{ $key }}')" @class(['-mb-px h-12 shrink-0 whitespace-nowrap border-b-2 px-4 text-sm', 'border-fite-primary font-medium text-fite-primary' => $tab === $key, 'border-transparent text-fite-neutral hover:text-fite-text' => $tab !== $key])>{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'profil')
        <form wire:submit="saveProfile" class="space-y-4">
            @foreach ([
                'Kelompok mahasiswa' => [['p.max_group_members', 'Maksimum anggota per kelompok', '1–10 (pedoman SI/TE: maks. 3).', 'number']],
                'Kuota dosen pembimbing' => [['p.co_supervisor_count', 'Jumlah pembimbing pendamping', '0–1 (0 = hanya Pembimbing Utama).', 'number']],
                'Pemantauan tidak aktif' => [['p.inactive_weeks_n', 'N minggu tidak aktif', '1–22 minggu tanpa MoM disetujui atau LA.', 'number']],
                'Kode kelompok' => [['p.group_code_format', 'Format kode kelompok', 'Wajib memuat {seq} atau {seq:02}. Hasil mis. TAIF-2026/2027-01.', 'text']],
            ] as $judul => $fields)
                <x-ui.card class="grid gap-6 p-5 lg:grid-cols-2">
                    <div class="space-y-4">
                        <h2 class="text-[17px] font-semibold text-fite-text">{{ $judul }}</h2>
                        @foreach ($fields as [$model, $label, $hint, $type])
                            <div>
                                <flux:input wire:model="{{ $model }}" :type="$type" :label="$label" />
                                <p class="mt-1 text-xs text-fite-text-secondary">{{ $hint }}</p>
                                @error($model) <p class="text-xs text-fite-danger">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                        @if ($judul === 'Kuota dosen pembimbing')
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="useQuota" class="size-4 accent-fite-primary"> Batasi kuota bimbingan per dosen</label>
                            @if ($useQuota)
                                <div class="flex gap-2">
                                    <flux:input wire:model="p.lecturer_quota.count" type="number" label="Kuota maksimum" />
                                    <flux:select wire:model="p.lecturer_quota.per" label="Per"><flux:select.option value="group">kelompok</flux:select.option><flux:select.option value="student">mahasiswa</flux:select.option></flux:select>
                                </div>
                            @endif
                        @endif
                    </div>
                    <div class="self-start rounded-lg bg-fite-subtle px-4 py-3 text-xs text-fite-text-secondary">
                        <p class="font-medium text-fite-primary">ⓘ Cara kerja aturan ini</p>
                        <p class="mt-1">Nilai disimpan per prodi per periode. Setiap kelompok membekukan salinan konfigurasi saat dibentuk, jadi perubahan tidak mengubah kelompok yang sudah berjalan.</p>
                    </div>
                </x-ui.card>
            @endforeach
            <x-ui.button type="submit" :disabled="! $period">Simpan konfigurasi</x-ui.button>
        </form>
    @endif

    @if ($tab === 'tahapan')
        @php
            $pilihanRantai = ['sv_co' => 'Pembimbing → Koordinator TA', 'sv' => 'Pembimbing saja', 'co' => 'Koordinator TA saja', 'co_sv' => 'Koordinator TA → Pembimbing'];
            $langkahRantai = ['sv_co' => ['Pembimbing', 'Koordinator TA'], 'sv' => ['Pembimbing'], 'co' => ['Koordinator TA'], 'co_sv' => ['Koordinator TA', 'Pembimbing']];
            $tgl = fn (?string $d) => $d ? \Illuminate\Support\Carbon::parse($d)->locale('id')->translatedFormat('j M Y') : null;
        @endphp
        @if (! $config)
            <x-ui.alert variant="warning">Simpan tab Profil prodi dulu; tahapan baru bisa dibuat setelah profil ada.</x-ui.alert>
        @endif
        <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-tahapan">
            <div class="px-5 py-4">
                <h2 id="judul-tahapan" class="text-[17px] font-semibold text-fite-heading">Tahapan TA{{ $period ? ' · '.$period->name : '' }}</h2>
                <p class="mt-0.5 text-sm text-fite-text-secondary">Tahapan menuju setiap tahap utama.</p>
            </div>

            @if ($config)
                <div class="border-t border-fite-divider px-5 py-5">
                    <h3 class="text-base font-semibold text-fite-heading">LA mingguan</h3>
                    <div class="mt-3 grid gap-6 lg:grid-cols-2 lg:divide-x lg:divide-fite-divider">
                        <form wire:submit="simpanLa" class="space-y-2" aria-labelledby="judul-la">
                            <p id="judul-la" class="text-sm font-medium text-fite-text">Tenggat pengumpulan</p>
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="w-36">
                                    <flux:select wire:model="p.la_deadline.day" aria-label="Hari tenggat">
                                        @foreach (['mon' => 'Senin', 'tue' => 'Selasa', 'wed' => 'Rabu', 'thu' => 'Kamis', 'fri' => 'Jumat', 'sat' => 'Sabtu', 'sun' => 'Minggu'] as $v => $l)<flux:select.option value="{{ $v }}">{{ $l }}</flux:select.option>@endforeach
                                    </flux:select>
                                </div>
                                <div class="w-24"><flux:input wire:model="p.la_deadline.time" aria-label="Jam tenggat" placeholder="23:59" /></div>
                                <span class="text-sm text-fite-text-secondary">WIB</span>
                                <x-ui.button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="simpanLa">Simpan</x-ui.button>
                            </div>
                            @error('p.la_deadline.day')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
                            @error('p.la_deadline.time')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
                        </form>
                        <div class="space-y-2 lg:ps-6" aria-labelledby="judul-template-la">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p id="judul-template-la" class="text-sm font-medium text-fite-text">Template LA</p>
                                <a href="{{ route('m1.form-templates.unduh', ['jenis' => 'la']) }}" download data-reload class="text-[13px] font-medium text-fite-primary hover:underline">Unduh</a>
                            </div>
                            <p class="text-[13px] text-fite-text-secondary">
                                @if ($templateLaAktif)
                                    <span class="font-medium text-fite-text">{{ $templateLaAktif['file']['original_name'] ?? 'Template prodi' }}</span> · {{ \App\Shared\Support\TanggalWib::pendek($templateLaAktif['uploaded_at']) }}
                                @else
                                    Memakai template bawaan sistem.
                                @endif
                            </p>
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="min-w-[220px] flex-1">
                                    <x-ui.unggah-berkas model="templateLa" id="template-la" accept=".doc,.docx" :maks-mb="5" ringkas />
                                </div>
                                <x-ui.button variant="secondary" wire:click="unggahTemplateLa" wire:loading.attr="disabled" wire:target="templateLa,unggahTemplateLa" x-bind:disabled="! $wire.$get('templateLa')">Unggah</x-ui.button>
                            </div>
                            @error('templateLa')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            @endif

            @if ($utamaList->isEmpty())
                <div class="flex flex-col items-center gap-3 border-t border-fite-divider px-5 py-10 text-center">
                    <p class="text-sm text-fite-text-secondary">Belum ada tahap utama.</p>
                    @if ($config)
                        <x-ui.button icon="plus" wire:loading.attr="disabled" wire:target="buatTahapUtama" wire:click="buatTahapUtama">Buat Seminar Proposal, Sidang TA-I, Seminar Hasil, Sidang TA-II</x-ui.button>
                    @endif
                </div>
            @else
                <nav class="flex flex-wrap gap-1 border-t border-fite-divider px-5 py-3" aria-label="Tahap utama">
                    @foreach ($utamaList as $u)
                        <button type="button" wire:click="$set('tahapId', {{ $u->id }})" aria-pressed="{{ $tahapUtama?->id === $u->id ? 'true' : 'false' }}"
                            @class([
                                'rounded-lg px-3 py-1.5 text-sm transition focus-visible:outline-2 focus-visible:outline-fite-primary',
                                'bg-[#E6F0FB] font-semibold text-fite-primary-dark' => $tahapUtama?->id === $u->id,
                                'text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text' => $tahapUtama?->id !== $u->id,
                            ])>{{ $u->name }}@unless ($u->is_active) <span class="text-xs font-normal">(nonaktif)</span>@endunless</button>
                    @endforeach
                </nav>

                <form wire:submit="simpanSyarat" class="flex flex-wrap items-end gap-x-4 gap-y-3 border-t border-fite-divider px-5 py-4" aria-labelledby="judul-syarat">
                    <div class="min-w-[220px] flex-1">
                        <h3 id="judul-syarat" class="text-base font-semibold text-fite-heading">Syarat kesiapan maju · {{ $tahapUtama?->name }}</h3>
                        <p class="text-[13px] text-fite-text-secondary">Dihitung sejak tahap utama sebelumnya.</p>
                    </div>
                    <div class="w-44"><flux:input type="number" min="0" max="50" wire:model="syarat.mom" label="Minimum MoM disetujui"
                        placeholder="Bawaan: {{ (int) ($p['min_guidance']['count'] ?? 8) }}" description="Kosongkan untuk memakai minimum profil prodi." /></div>
                    <div class="w-44"><flux:input type="number" min="1" max="30" wire:model="syarat.la" label="Minimum LA mingguan" /></div>
                    <x-ui.button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="simpanSyarat">Simpan</x-ui.button>
                    @error('syarat.mom')<p class="w-full text-xs text-fite-danger">{{ $message }}</p>@enderror
                    @error('syarat.la')<p class="w-full text-xs text-fite-danger">{{ $message }}</p>@enderror
                </form>

                {{-- Jadwal pengumpulan tahap utama (Normal + Tambahan): menentukan buka-tutup unggahan dokumen tahap ini
                     di ruang kelompok. Menggantikan halaman Timeline yang dilepas (15 Des 2026). --}}
                <form wire:submit="simpanJadwalUtama" class="grid gap-x-4 gap-y-3 border-t border-fite-divider px-5 py-4 lg:grid-cols-[minmax(220px,1fr)_auto]" aria-labelledby="judul-jadwal-utama">
                    <div>
                        <h3 id="judul-jadwal-utama" class="text-base font-semibold text-fite-heading">Jadwal pengumpulan dokumen · {{ $tahapUtama?->name }}</h3>
                        <p class="text-[13px] text-fite-text-secondary">Mahasiswa hanya bisa mengunggah dokumen {{ $tahapUtama?->name }} di dalam jendela ini. Jendela Tambahan opsional dan dimulai setelah jendela utama ditutup.</p>
                    </div>
                    <div class="flex flex-wrap items-end gap-3">
                        <fieldset class="flex gap-3">
                            <legend class="sr-only">Jendela utama</legend>
                            <div class="w-40"><flux:input type="date" wire:model="jadwalUtama.buka" label="Buka" /></div>
                            <div class="w-40"><flux:input type="date" wire:model="jadwalUtama.tutup" label="Tutup" /></div>
                        </fieldset>
                        <fieldset class="flex gap-3">
                            <legend class="sr-only">Jendela Tambahan</legend>
                            <div class="w-40"><flux:input type="date" wire:model="jadwalUtama.tambahan_buka" label="Buka tambahan" /></div>
                            <div class="w-40"><flux:input type="date" wire:model="jadwalUtama.tambahan_tutup" label="Tutup tambahan" /></div>
                        </fieldset>
                        <x-ui.button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="simpanJadwalUtama">Simpan</x-ui.button>
                    </div>
                    @foreach (['buka', 'tutup', 'tambahan_buka', 'tambahan_tutup'] as $kolom)
                        @error('jadwalUtama.'.$kolom)<p class="text-xs text-fite-danger lg:col-span-2">{{ $message }}</p>@enderror
                    @endforeach
                </form>

                <div class="grid gap-4 border-t border-fite-divider bg-[#F8FAFC] p-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($kartu as $i => $k)
                        @if ($ubahId === $k['id'])
                            @include('modul1-configuration::partials.form-tahap', ['judulForm' => 'Ubah tahap', 'pilihanRantai' => $pilihanRantai, 'kunci' => 'ubah-'.$k['id']])
                        @else
                            <article wire:key="kartu-{{ $k['id'] }}" @class(['flex flex-col rounded-xl border border-fite-border bg-white shadow-fite-card', 'opacity-70' => ! $k['is_active']])>
                                <div class="flex items-start gap-3 px-4 pt-4">
                                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#E6F0FB] text-xs font-semibold text-fite-primary">{{ $i + 1 }}</span>
                                    <div class="min-w-0 flex-1 pt-0.5">
                                        <h3 class="break-words text-[15px] font-semibold leading-snug text-fite-text">{{ $k['name'] }}</h3>
                                        @unless ($k['is_active'])<x-ui.badge-status status="x" tone="neutral" class="mt-1">Nonaktif</x-ui.badge-status>@endunless
                                    </div>
                                    <div class="-me-1 flex shrink-0">
                                        <button type="button" wire:click="pindahTahap({{ $k['id'] }}, -1)" @disabled($i === 0) class="rounded p-1 text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-primary disabled:invisible" aria-label="Geser {{ $k['name'] }} ke kiri"><flux:icon.chevron-left class="size-4" /></button>
                                        <button type="button" wire:click="pindahTahap({{ $k['id'] }}, 1)" @disabled($i === count($kartu) - 1) class="rounded p-1 text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-primary disabled:invisible" aria-label="Geser {{ $k['name'] }} ke kanan"><flux:icon.chevron-right class="size-4" /></button>
                                    </div>
                                </div>

                                <dl class="mx-4 mb-0 mt-4 flex-1 space-y-2.5 border-t border-fite-divider pt-3 text-[13px]">
                                    <div class="grid grid-cols-[104px_1fr] gap-2">
                                        <dt class="text-fite-text-secondary">Syarat dimulai</dt>
                                        <dd @class(['font-medium', 'text-fite-text' => $k['syarat'], 'text-fite-text-secondary' => ! $k['syarat']])>{{ $k['syarat'] ?: 'Tidak ada' }}</dd>
                                    </div>
                                    <div class="grid grid-cols-[104px_1fr] gap-2">
                                        <dt class="text-fite-text-secondary">Approval</dt>
                                        <dd class="flex flex-wrap items-center gap-1">
                                            @if ($k['mode'] === 'approval_chain')
                                                @foreach ($langkahRantai[$k['rantai']] as $n => $peran)
                                                    @if ($n > 0)<span class="text-fite-text-secondary" aria-hidden="true">→</span>@endif
                                                    <span class="rounded-md bg-fite-subtle px-2 py-0.5 text-xs font-medium text-fite-text">{{ $peran }}</span>
                                                @endforeach
                                            @else
                                                <span class="text-fite-text-secondary">Cukup timeline (tidak perlu approval)</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div class="grid grid-cols-[104px_1fr] gap-2">
                                        <dt class="text-fite-text-secondary">Timeline</dt>
                                        <dd @class(['font-medium', 'text-fite-text' => $k['buka'], 'text-[#B45309]' => ! $k['buka']])>
                                            {{ $k['buka'] ? $tgl($k['buka']).' – '.($tgl($k['tutup']) ?? '…') : 'Belum dijadwalkan' }}
                                            @if ($k['tambahan_buka'])<span class="mt-0.5 block text-[13px] font-normal text-fite-text-secondary">Tambahan {{ $tgl($k['tambahan_buka']) }} – {{ $tgl($k['tambahan_tutup']) }}</span>@endif
                                        </dd>
                                    </div>
                                </dl>

                                <div class="mx-4 mt-3 flex items-center gap-1 border-t border-fite-divider py-2">
                                    <x-ui.button size="sm" variant="ghost" icon="pencil-square" wire:click="ubahTahap({{ $k['id'] }})">Ubah</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="toggleAktif" wire:click="toggleAktif({{ $k['id'] }})">{{ $k['is_active'] ? 'Nonaktifkan' : 'Aktifkan' }}</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost-danger" class="ms-auto" wire:loading.attr="disabled" wire:target="hapusTahap" wire:click="hapusTahap({{ $k['id'] }})" wire:confirm="Hapus tahap {{ $k['name'] }} beserta jadwalnya?">Hapus</x-ui.button>
                                </div>
                            </article>
                        @endif
                    @endforeach

                    @if ($tambah)
                        @include('modul1-configuration::partials.form-tahap', ['judulForm' => 'Tahap baru · '.$tahapUtama?->name, 'pilihanRantai' => $pilihanRantai, 'kunci' => 'tambah'])
                    @else
                        <button type="button" wire:click="tambahTahap" class="flex min-h-[220px] flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-fite-border bg-white text-sm font-medium text-fite-primary transition hover:border-fite-primary hover:bg-[#F0F7FF] focus-visible:outline-2 focus-visible:outline-fite-primary">
                            <flux:icon.plus class="size-6" />
                            Tambah tahap
                            <span class="text-xs font-normal text-fite-text-secondary">ke {{ $tahapUtama?->name }}</span>
                        </button>
                    @endif
                </div>
            @endif
        </section>
    @endif

    @if ($tab === 'syarat' && $period)
        <livewire:modul1-registration::eligibility-requirements :study-program="$programId" :period="$period->id" :tertanam="true" key="tab-syarat" />
    @endif

    @if ($tab === 'dokumen' && $period)
        <livewire:modul1-configuration::required-documents :study-program="$programId" :period="$period->id" :stage-id="$dokumenTahapId" :tanpa-judul="true" :key="'tab-dokumen-'.($dokumenTahapId ?? 0)" />
    @endif
</div>
