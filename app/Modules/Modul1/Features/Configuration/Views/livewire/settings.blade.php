{{-- Konfigurasi Prodi (Figma K19). --}}
@php
    $tabs = ['profil' => 'Profil prodi', 'tahapan' => 'Tahapan TA', 'lainnya' => 'Syarat · Dokumen · Template'];
    $phase = ['ta_1' => 'TA-I', 'ta_2' => 'TA-II'];
@endphp
<div class="space-y-4">
    <x-ui.page-header title="Konfigurasi Prodi" description="Aturan pedoman prodi yang dipakai seluruh fitur, tanpa mengubah kode program.">
        @if ($config) <x-ui.badge-status status="v" tone="info">Konfigurasi v{{ $config->version }}</x-ui.badge-status> @endif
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

    <x-ui.card class="flex flex-wrap items-center gap-x-8 gap-y-2 px-4 py-3 text-xs text-fite-text-secondary">
        <span>Prodi <strong class="text-sm text-fite-text">{{ $programCode }}</strong> (akun Koordinator prodi)</span>
        <span>Periode aktif <strong class="text-sm text-fite-text">{{ $period ? $period->name.' '.($period->semester === 'odd' ? 'Ganjil' : 'Genap') : 'belum ada' }}</strong></span>
        <a href="{{ route('m1.master.periods') }}" wire:navigate class="ms-auto text-sm text-fite-primary">Kelola periode di Master Data</a>
    </x-ui.card>

    @if ($notice) <x-ui.alert variant="success">{{ $notice }}</x-ui.alert> @endif
    @if ($problem) <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert> @endif
    @if (! $period) <x-ui.alert variant="warning">Prodi belum punya periode aktif. Konfigurasi disimpan per periode; aktifkan periode dulu.</x-ui.alert> @endif

    <div class="flex gap-1 overflow-x-auto border-b border-fite-divider" role="tablist">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" wire:click="$set('tab', '{{ $key }}')" @class(['-mb-px h-12 shrink-0 whitespace-nowrap border-b-2 px-4 text-sm', 'border-fite-primary font-medium text-fite-primary' => $tab === $key, 'border-transparent text-fite-neutral hover:text-fite-text' => $tab !== $key])>{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'profil')
        <form wire:submit="saveProfile" class="space-y-4">
            @foreach ([
                'Kelompok mahasiswa' => [['p.max_group_members', 'Maksimum anggota per kelompok', '1–10 (pedoman SI/TE: maks. 3).', 'number']],
                'Kuota dosen pembimbing' => [['p.co_supervisor_count', 'Jumlah pembimbing pendamping', '0–1 (0 = hanya Pembimbing Utama).', 'number']],
                'Minimum bimbingan valid' => [['p.min_guidance.count', 'Jumlah sesi minimum', 'Syarat kesiapan maju. 1–50 sesi.', 'number'], ['p.min_guidance.semester', 'Per semester', 'Batas minimal sesi sah dalam satu semester (ditampilkan di Ringkasan). 1–40 sesi.', 'number']],
                'Pemantauan tidak aktif' => [['p.inactive_weeks_n', 'N minggu tidak aktif', '1–22 minggu tanpa MoM disetujui atau LA.', 'number']],
                'LA mingguan & kode kelompok' => [['p.la_deadline.time', 'Jam tenggat LA', 'Format 24 jam, mis. 23:59.', 'text'], ['p.group_code_format', 'Format kode kelompok', 'Wajib memuat {seq} atau {seq:02}. Hasil mis. TAIF-2026/2027-01.', 'text']],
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
                        @if ($judul === 'Minimum bimbingan valid')
                            <flux:select wire:model="p.min_guidance.per" label="Dihitung per"><flux:select.option value="phase">fase (TA-I / TA-II)</flux:select.option><flux:select.option value="semester">semester</flux:select.option></flux:select>
                        @endif
                        @if ($judul === 'LA mingguan & kode kelompok')
                            <flux:select wire:model="p.la_deadline.day" label="Hari tenggat LA">@foreach ($days as $v => $l)<flux:select.option value="{{ $v }}">{{ $l }}</flux:select.option>@endforeach</flux:select>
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
        @if (! $config)
            <x-ui.alert variant="warning">Simpan tab Profil prodi dulu; tahapan baru bisa dibuat setelah profil ada.</x-ui.alert>
        @endif
        <x-ui.table :headers="['Urutan', 'Tahap', 'Fase', 'Mode', 'Rantai approval', 'Status', '']" :empty="$stages->isEmpty()" empty-title="Belum ada tahapan" empty-description="Tambahkan tahap seperti Seminar Proposal, Sidang TA-I, Seminar Hasil, Sidang TA-II.">
            @foreach ($stages as $s)
                <tr wire:key="s-{{ $s->id }}">
                    <td class="whitespace-nowrap">
                        {{ $s->order }}
                        <button type="button" wire:click="moveStage({{ $s->id }}, -1)" class="ms-2 text-fite-text-secondary hover:text-fite-primary" aria-label="Naik">▲</button>
                        <button type="button" wire:click="moveStage({{ $s->id }}, 1)" class="text-fite-text-secondary hover:text-fite-primary" aria-label="Turun">▼</button>
                    </td>
                    <td class="font-medium">{{ $s->name }}</td>
                    <td>{{ $phase[$s->phase] ?? $s->phase }}</td>
                    <td>{{ $s->mode === 'approval_chain' ? 'Rantai approval' : 'Timeline saja' }}</td>
                    <td class="text-xs">{{ $s->approvalSteps->sortBy('order')->map(fn ($a) => $a->role === 'supervisor' ? 'Pembimbing' : 'Koordinator')->implode(' → ') ?: '—' }}</td>
                    <td><x-ui.badge-status :status="$s->is_active ? 'aktif' : 'nonaktif'" /></td>
                    <td class="whitespace-nowrap">
                        <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="toggleStage" wire:click="toggleStage({{ $s->id }})">{{ $s->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</x-ui.button>
                        <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="deleteStage" wire:click="deleteStage({{ $s->id }})" wire:confirm="Hapus tahap {{ $s->name }}?">Hapus</x-ui.button>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        <x-ui.card class="p-5">
            <h2 class="text-[17px] font-semibold text-fite-text">Tambah tahap</h2>
            <form wire:submit="addStage" class="mt-4 grid items-end gap-4 md:grid-cols-[1fr_130px_180px_auto]">
                <flux:input wire:model="stageName" label="Nama tahap" placeholder="mis. Seminar Proposal" />
                <flux:select wire:model="stagePhase" label="Fase"><flux:select.option value="ta_1">TA-I</flux:select.option><flux:select.option value="ta_2">TA-II</flux:select.option></flux:select>
                <flux:select wire:model.live="stageMode" label="Mode"><flux:select.option value="approval_chain">Rantai approval</flux:select.option><flux:select.option value="timeline_only">Timeline saja</flux:select.option></flux:select>
                <x-ui.button type="submit" :disabled="! $config">Tambah</x-ui.button>
                @if ($stageMode === 'approval_chain')
                    <div class="flex gap-4 text-sm md:col-span-4">
                        <span class="text-fite-text-secondary">Approval:</span>
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="stageSteps" value="supervisor" class="accent-fite-primary"> Pembimbing</label>
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="stageSteps" value="coordinator" class="accent-fite-primary"> Koordinator</label>
                    </div>
                @endif
                @error('stageName') <p class="text-xs text-fite-danger md:col-span-4">{{ $message }}</p> @enderror
            </form>
        </x-ui.card>
    @endif

    @if ($tab === 'lainnya')
        @php
            $tautan = [
                ['m1.config.eligibility.home', 'check-badge', 'Syarat kelayakan', 'Syarat sks, IPK, nilai perilaku, dan bahasa Inggris untuk pendaftaran TA (FR-M01-05).'],
                ['m1.config.required-documents.home', 'document-check', 'Dokumen wajib per tahap', 'Dokumen yang harus diunggah kelompok pada setiap tahap (FR-M01-04).'],
                ['m1.config.form-templates.home', 'document-duplicate', 'Template form resmi', 'Template MoM, LA, dan form lain yang diunduh mahasiswa (FR-M04-10).'],
            ];
        @endphp
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($tautan as [$route, $icon, $judul, $isi])
                <x-ui.card class="flex flex-col gap-3 p-5">
                    <flux:icon :icon="$icon" variant="outline" class="size-6 text-fite-primary" />
                    <h2 class="text-[15px] font-semibold text-fite-text">{{ $judul }}</h2>
                    <p class="flex-1 text-sm text-fite-text-secondary">{{ $isi }}</p>
                    @if (Route::has($route))
                        <x-ui.button variant="outline" size="sm" :href="route($route)" wire:navigate class="self-start">Buka</x-ui.button>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
