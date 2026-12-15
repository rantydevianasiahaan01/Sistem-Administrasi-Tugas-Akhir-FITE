{{--
    Akun Pengguna (Figma "PERUBAHAN · HTML v6" B02 + modal B02_02): tab Daftar Akun · Impor Akun.
    Revisi 7 Des 2026: peran Mahasiswa / Dosen / Koordinator TA, ubah peran, BAAF tidak dapat mengubah/menonaktifkan
    akunnya sendiri (hanya reset sandi), impor dua langkah (draf → konfirmasi) + riwayat impor, waktu realtime.
--}}
@php
    use App\Modules\Modul1\Features\UserManagement\Data\AccountRole;
    use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
    $idLabel = ['mahasiswa' => 'NIM', 'koordinator' => 'Nama pengguna', 'baaf' => 'Nama pengguna'][$formRole] ?? 'NIP';
    $roleHint = [
        'mahasiswa' => 'Mahasiswa mendaftar TA, bergabung ke kelompok, dan mengunggah dokumen.',
        'dosen' => 'Dosen dapat ditetapkan Koordinator TA sebagai pembimbing maupun penguji kelompok.',
        'koordinator' => 'Akun khusus Koordinator TA satu prodi. Satu prodi hanya boleh punya satu akun Koordinator aktif.',
        'baaf' => 'Biro Administrasi Akademik tingkat fakultas, tanpa prodi.',
    ][$formRole] ?? '';
@endphp
<div class="space-y-6">
    <x-ui.page-header title="Akun Pengguna" description="Akun mahasiswa, dosen, Koordinator TA, dan BAAF." />

    @if ($notice) <x-ui.alert variant="success">{{ $notice }}</x-ui.alert> @endif
    @if ($problem) <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert> @endif

    {{-- Kata sandi awal satu akun (akun baru / reset): tersamar sampai dibuka, tampil sekali. Sama seperti hasil impor. --}}
    @if ($credential)
        <x-ui.card class="!border-[#F0B100] !bg-[#FFFBEB] p-5" wire:key="kredensial-{{ md5($credential['username'].$credential['password']) }}" x-data="{ lihat: false, salin: false }">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-[#7B3306]">{{ $credential['title'] }} · kata sandi awal hanya tampil sekali</p>
                    <p class="mt-0.5 text-xs text-[#92400E]">Serahkan langsung ke pemilik akun. Kata sandi wajib diganti saat login pertama; bila hilang, gunakan Reset sandi.</p>
                    <dl class="mt-3 grid grid-cols-[auto_1fr] items-center gap-x-4 gap-y-1.5 text-sm">
                        @if (($credential['name'] ?? '') !== '')
                            <dt class="text-fite-text-secondary">Nama</dt>
                            <dd class="font-medium text-fite-text">{{ $credential['name'] }}</dd>
                        @endif
                        <dt class="text-fite-text-secondary">NIM/NIP</dt>
                        <dd class="font-mono text-fite-text">{{ $credential['username'] }}</dd>
                        <dt class="text-fite-text-secondary">Kata sandi awal</dt>
                        <dd class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span x-show="lihat" x-cloak x-ref="sandi" class="font-mono font-semibold text-fite-text">{{ $credential['password'] }}</span>
                            <span x-show="! lihat" aria-label="Kata sandi disamarkan" class="font-mono tracking-widest text-fite-text-secondary">••••••••••</span>
                            <span class="flex gap-1">
                                <x-ui.button size="sm" variant="ghost" icon="eye" x-on:click="lihat = ! lihat"><span x-text="lihat ? 'Sembunyikan' : 'Lihat'">Lihat</span></x-ui.button>
                                <x-ui.button size="sm" variant="ghost" icon="clipboard-document"
                                    x-on:click="salinTeks($refs.sandi.textContent.trim()).then((ok) => { if (ok) { salin = true; setTimeout(() => salin = false, 2000) } })">
                                    <span x-text="salin ? 'Disalin' : 'Salin'">Salin</span>
                                </x-ui.button>
                            </span>
                        </dd>
                    </dl>
                </div>
                <x-ui.button size="sm" variant="secondary" wire:click="$set('credential', null)"
                    wire:confirm="Kata sandi awal tidak dapat ditampilkan lagi setelah ditutup. Sudah dicatat atau diserahkan?">Sudah dicatat, tutup</x-ui.button>
            </div>
        </x-ui.card>
    @endif

    <div class="mb-6 flex gap-1 overflow-x-auto border-b border-fite-divider" role="tablist">
        @foreach (['daftar' => 'Daftar Akun', 'impor' => 'Impor Akun'] as $key => $label)
            <button type="button" role="tab" wire:click="$set('tab', '{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                @class(['-mb-px h-12 shrink-0 whitespace-nowrap border-b-2 px-4 text-sm', 'border-fite-primary font-medium text-fite-primary' => $tab === $key, 'border-transparent text-fite-neutral hover:text-fite-text' => $tab !== $key])>
                {{ $label }}
                @if ($key === 'impor' && $importCredentials)<span class="ms-1 rounded-full bg-[#FEF3C7] px-2 py-0.5 text-[11px] font-medium text-[#92400E]">kata sandi</span>
                @elseif ($key === 'impor' && $import?->status === 'draft')<span class="ms-1 rounded-full bg-[#FEF3C7] px-2 py-0.5 text-[11px] font-medium text-[#92400E]">draf</span>@endif
            </button>
        @endforeach
    </div>

    {{-- ============ Daftar akun ============ --}}
    @if ($tab === 'daftar')
        @if ($showForm)
            {{-- Modal Buat/Ubah akun (B02_02): 560 px, backdrop diklik = tutup --}}
            <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-labelledby="judul-akun">
                <div class="absolute inset-0 bg-[#0F172A]/50" wire:click="closePanels"></div>
                <div class="relative max-h-[92dvh] w-full max-w-[560px] overflow-y-auto rounded-t-2xl bg-white shadow-xl sm:rounded-xl">
                    <div class="flex items-start justify-between gap-4 border-b border-fite-divider px-6 py-5">
                        <div>
                            <h2 id="judul-akun" class="text-[17px] font-semibold text-fite-text">{{ $editingId ? 'Ubah akun' : 'Buat akun baru' }}</h2>
                            <p class="mt-0.5 text-xs text-fite-text-secondary">{{ $editingId ? $username.' · NIM/NIP tidak dapat diubah' : 'Kata sandi awal dibuat sistem dan tampil sekali setelah disimpan.' }}</p>
                        </div>
                        <button type="button" wire:click="closePanels" class="-me-1 rounded p-1 text-fite-text-secondary hover:text-fite-text" aria-label="Tutup">✕</button>
                    </div>
                    <form wire:submit="save" class="space-y-4 px-6 py-5">
                        @if ($problem) <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert> @endif
                        <fieldset>
                            <legend class="mb-2 text-sm font-medium text-fite-text">Peran</legend>
                            @if ($editingBaaf)
                                <p class="rounded-lg border border-fite-border bg-[#F8FAFC] px-3 py-2.5 text-[13px]">BAAF · peran akun BAAF tidak dapat diubah.</p>
                            @else
                                <div class="grid gap-2 sm:grid-cols-3">
                                    @foreach ($roles as $value => $label)
                                        @php($dikunci = $lockedType !== null && AccountRole::type($value) !== $lockedType)
                                        <label wire:key="peran-{{ $value }}" @class(['flex min-h-11 items-center gap-2 rounded-lg border px-3 py-2.5 text-[13px] leading-[18px]',
                                            'border-fite-primary bg-fite-nav-active font-medium text-fite-primary' => $formRole === $value,
                                            'cursor-pointer border-fite-border text-fite-text hover:border-fite-primary' => $formRole !== $value && ! $dikunci,
                                            'cursor-not-allowed border-fite-border bg-[#F8FAFC] text-fite-text-secondary' => $dikunci])>
                                            <input type="radio" wire:model.live="formRole" value="{{ $value }}" class="accent-fite-primary" @disabled($dikunci)>
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="mt-2 text-xs text-fite-text-secondary">{{ $roleHint }}</p>
                                @if ($lockedType !== null)<p class="mt-1 text-xs text-[#92400E]">{{ $roleLock }}</p>@endif
                            @endif
                            @error('formRole') <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p> @enderror
                        </fieldset>
                        {{-- Pesan galat tiap kolom ditampilkan otomatis oleh flux:input/flux:select (wire:model), jangan ditulis ulang.
                             items-start: kolom bersebelahan tetap sejajar walau salah satunya menampilkan galat. --}}
                        <div class="grid items-start gap-x-4 gap-y-5 border-t border-fite-divider pt-5 sm:grid-cols-2">
                            <flux:input wire:model="username" :label="$idLabel" :disabled="(bool) $editingId"
                                :placeholder="['mahasiswa' => 'mis. 11S24043', 'koordinator' => 'mis. koor.s1if', 'baaf' => 'mis. baaf.fite'][$formRole] ?? 'mis. 0309198801'" />
                            <flux:input wire:model="name" label="Nama lengkap" placeholder="Sesuai data akademik" />
                            @if ($formRole !== 'baaf')
                                {{-- Mahasiswa: Prodi | Kelas; peran lain: Prodi selebar form --}}
                                <div @class(['sm:col-span-2' => $formRole !== 'mahasiswa'])>
                                    <flux:select wire:model="formProgram" label="Prodi">
                                        <flux:select.option value="">Pilih prodi</flux:select.option>
                                        @foreach ($programs as $p) <flux:select.option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</flux:select.option> @endforeach
                                    </flux:select>
                                </div>
                            @endif
                            @if ($formRole === 'mahasiswa')
                                <flux:input wire:model="formClass" label="Kelas" badge="Opsional" placeholder="mis. 13IF1" />
                            @endif
                        </div>
                        <div class="flex justify-end gap-2 border-t border-fite-divider pt-4">
                            <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="closePanels" wire:click="closePanels">Batal</x-ui.button>
                            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ $editingId ? 'Simpan perubahan' : 'Buat akun' }}</x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @if ($resetId)
            {{-- Modal Reset kata sandi: sama dengan modal Ubah akun --}}
            @php($target = \App\Models\User::find($resetId))
            <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-labelledby="judul-reset">
                <div class="absolute inset-0 bg-[#0F172A]/50" wire:click="closePanels"></div>
                <div class="relative max-h-[92dvh] w-full max-w-[480px] overflow-y-auto rounded-t-2xl bg-white shadow-xl sm:rounded-xl">
                    <div class="flex items-start justify-between gap-4 border-b border-fite-divider px-6 py-5">
                        <div class="min-w-0">
                            <h2 id="judul-reset" class="text-[17px] font-semibold text-fite-text">Reset kata sandi</h2>
                            <p class="mt-0.5 truncate text-xs text-fite-text-secondary">{{ $target?->name }} · {{ $target?->username }}{{ $target?->id === $me->id ? ' (akun Anda)' : '' }}</p>
                        </div>
                        <button type="button" wire:click="closePanels" class="-me-1 rounded p-1 text-fite-text-secondary hover:text-fite-text" aria-label="Tutup">✕</button>
                    </div>
                    <form wire:submit="confirmReset" class="space-y-4 px-6 py-5">
                        <p class="rounded-lg bg-[#FFFBEB] px-3 py-2.5 text-[13px] leading-5 text-[#7B3306]">
                            Sistem membuat kata sandi awal baru dan mengakhiri semua sesi login pengguna ini.
                            Pastikan yang meminta adalah pemilik akun dengan memeriksa identitasnya secara tatap muka.
                        </p>
                        <flux:select wire:model="identityType" label="Identitas yang diperiksa">
                            <flux:select.option value="KTM">KTM</flux:select.option>
                            <flux:select.option value="KTP">KTP</flux:select.option>
                            <flux:select.option value="kartu_pegawai">Kartu pegawai</flux:select.option>
                        </flux:select>
                        <div>
                            <label class="flex items-start gap-2 text-sm text-fite-text">
                                <input type="checkbox" wire:model="identityVerified" class="mt-0.5 size-4 shrink-0 accent-fite-primary">
                                Identitas sudah saya cocokkan dengan pemilik akun.
                            </label>
                            @error('identityVerified') <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex justify-end gap-2 border-t border-fite-divider pt-4">
                            <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="closePanels" wire:click="closePanels">Batal</x-ui.button>
                            <x-ui.button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="confirmReset">Reset kata sandi</x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @php($disaring = $search !== '' || $role !== '' || $program !== '' || $status !== '')
        <x-ui.card class="grid items-end gap-3 p-4 md:grid-cols-[1fr_190px_140px_130px_auto]">
            <flux:input wire:model.live.debounce.300ms="search" label="Cari" placeholder="NIM/NIP atau nama" />
            <flux:select wire:model.live="role" label="Peran">
                <flux:select.option value="">Semua</flux:select.option>
                @foreach ($filterRoles as $value => $label) <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option> @endforeach
            </flux:select>
            <flux:select wire:model.live="program" label="Prodi">
                <flux:select.option value="">Semua</flux:select.option>
                @foreach ($programs as $p) <flux:select.option value="{{ $p->id }}">{{ $p->code }}</flux:select.option> @endforeach
            </flux:select>
            <flux:select wire:model.live="status" label="Status">
                <flux:select.option value="">Semua</flux:select.option>
                <flux:select.option value="aktif">Aktif</flux:select.option>
                <flux:select.option value="nonaktif">Nonaktif</flux:select.option>
            </flux:select>
            <x-ui.button icon="plus" wire:loading.attr="disabled" wire:target="create" wire:click="create">Buat akun</x-ui.button>
            @if ($disaring)
                <p class="flex flex-wrap items-center gap-x-2 text-xs text-fite-text-secondary md:col-span-full">
                    {{ $users->total() }} akun cocok dengan filter.
                    <button type="button" wire:click="clearFilters" class="font-medium text-fite-primary hover:underline">Hapus filter</button>
                </p>
            @endif
        </x-ui.card>

        <x-ui.table :headers="['Pengguna', 'Peran', 'Prodi · Kelas', 'Status', 'Dibuat', '']" :empty="$users->isEmpty()"
            :empty-title="$disaring ? 'Tidak ada akun yang cocok' : 'Belum ada akun'"
            :empty-description="$disaring ? 'Ubah kata kunci atau hapus filter.' : 'Buat akun satu per satu atau lewat tab Impor Akun.'"
            :start="$users->firstItem() ?? 1">
            @foreach ($users as $u)
                @php($tugas = $assignments[$u->id] ?? [])
                <tr wire:key="u-{{ $u->id }}">
                    <td><p class="font-medium">{{ $u->name }}@if ($u->id === $me->id) <span class="ms-1 rounded-full bg-fite-nav-active px-2 py-0.5 text-[11px] font-medium text-fite-primary">Anda</span>@endif</p><p class="text-xs text-fite-text-secondary">{{ $u->username }}</p></td>
                    <td>
                        <p>{{ AccountRole::label($u) }}</p>
                        @if ($tugas !== [])
                            {{-- Penugasan nyata dari data kelompok: BAAF dapat melihat siapa yang sedang membimbing / menguji. --}}
                            <div class="mt-1 flex flex-wrap gap-1">
                                @isset($tugas['pembimbing'])<span class="whitespace-nowrap rounded-full bg-[#EFF6FF] px-2 py-0.5 text-[11px] font-medium text-[#004C99]">Membimbing {{ $tugas['pembimbing'] }} kelompok</span>@endisset
                                @isset($tugas['penguji'])<span class="whitespace-nowrap rounded-full bg-[#ECFEFF] px-2 py-0.5 text-[11px] font-medium text-[#155E75]">Menguji {{ $tugas['penguji'] }} kelompok</span>@endisset
                            </div>
                        @endif
                    </td>
                    <td>{{ $u->study_program_id ? ($programCodes[$u->study_program_id] ?? '—') : '—' }}{{ $u->class ? ' · '.$u->class : '' }}</td>
                    <td><x-ui.badge-status :status="$u->is_active ? 'aktif' : 'nonaktif'" /></td>
                    <td class="text-xs"><x-ui.waktu :at="$u->created_at" /></td>
                    <td class="whitespace-nowrap text-end">
                        {{-- BAAF tidak dapat mengubah atau menonaktifkan akunnya sendiri; hanya reset kata sandi (masukan 11). --}}
                        @if ($u->id !== $me->id)
                            <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="edit" wire:click="edit({{ $u->id }})">Ubah</x-ui.button>
                        @endif
                        <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="startReset" wire:click="startReset({{ $u->id }})">Reset sandi</x-ui.button>
                        @if ($u->id !== $me->id)
                            @if ($u->is_active)
                                <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="toggleActive" wire:click="toggleActive({{ $u->id }})" wire:confirm="Nonaktifkan akun {{ $u->username }}? Pengguna tidak bisa login dan semua sesinya diakhiri.">Nonaktifkan</x-ui.button>
                            @else
                                <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="toggleActive" wire:click="toggleActive({{ $u->id }})">Aktifkan</x-ui.button>
                            @endif
                            <x-ui.button size="sm" variant="ghost-danger" icon="trash" wire:loading.attr="disabled" wire:target="deleteAccount" wire:click="deleteAccount({{ $u->id }})" wire:confirm="Hapus permanen akun {{ $u->username }} ({{ $u->name }})? Tindakan ini tidak dapat dibatalkan. Akun yang sudah punya riwayat data TA tidak dapat dihapus; nonaktifkan saja.">Hapus</x-ui.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        <p class="text-[12.5px] text-fite-text-secondary">Akun yang dinonaktifkan tidak dihapus dan dapat diaktifkan kembali. <em>Hapus</em> menghapus akun secara permanen dan hanya bisa untuk akun yang belum punya riwayat data TA (mis. salah buat atau salah impor). Label <em>Membimbing</em>/<em>Menguji</em> menunjukkan jumlah kelompok yang sedang ditangani dosen, sesuai penetapan Koordinator TA.</p>
        <div>{{ $users->links() }}</div>
    @endif

    {{-- ============ Impor akun ============ --}}
    @if ($tab === 'impor')
        <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-impor">
            <div class="px-5 py-4">
                <h2 id="judul-impor" class="text-base font-semibold text-fite-heading">Impor Akun</h2>
                <p class="mt-0.5 text-[13px] text-fite-text-secondary">Berkas .xlsx atau .csv, maks. 500 baris.</p>
            </div>
            <div class="grid border-t border-fite-divider lg:grid-cols-[1fr_1fr]">
                {{-- Kiri: langkah beserta aksinya --}}
                <ol class="space-y-5 px-5 py-5">
                    <li class="flex gap-3">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-fite-primary text-xs font-semibold text-white">1</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-fite-text">Unduh template</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                {{-- download: tautan berkas tidak boleh dibawa Livewire.navigate (resources/js/navigasi.js) --}}
                                <x-ui.button size="sm" variant="secondary" icon="arrow-down-tray" :href="route('m1.akun.import-template')" download>Template .xlsx</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" icon="arrow-down-tray" :href="route('m1.akun.import-template', ['format' => 'csv'])" download>Template .csv</x-ui.button>
                            </div>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-fite-primary text-xs font-semibold text-white">2</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-fite-text">Unggah berkas</p>
                            <form wire:submit="startImport" class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-start">
                                <x-ui.unggah-berkas model="importFile" id="impor-akun" accept=".xlsx,.csv" :maks-mb="5" ringkas class="sm:flex-1" />
                                <x-ui.button type="submit" icon="arrow-up-tray" wire:loading.attr="disabled" wire:target="importFile,startImport"
                                    x-bind:disabled="! $wire.$get('importFile')" class="sm:mt-1.5">Unggah</x-ui.button>
                            </form>
                            <p wire:loading wire:target="startImport" class="mt-2 text-xs text-fite-text-secondary">Membaca berkas…</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-fite-primary text-xs font-semibold text-white">3</span>
                        <div>
                            <p class="text-sm font-medium text-fite-text">Periksa draf, lalu buat akun</p>
                            <p class="mt-0.5 text-[13px] text-fite-text-secondary">NIM/NIP yang sudah terdaftar dilewati.</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-fite-primary text-xs font-semibold text-white">4</span>
                        <div>
                            <p class="text-sm font-medium text-fite-text">Unduh kata sandi awal</p>
                            <p class="mt-0.5 text-[13px] text-fite-text-secondary">Hanya tersedia sekali.</p>
                        </div>
                    </li>
                </ol>
                {{-- Kanan: isi kolom template --}}
                <div class="border-t border-fite-divider px-5 py-5 lg:border-s lg:border-t-0">
                    <p class="text-sm font-medium text-fite-text">Isi kolom</p>
                    <dl class="mt-2 divide-y divide-fite-divider text-[13px]">
                        @foreach ([
                            ['NIM/NIP', true, '3–30 karakter'],
                            ['Nama', true, 'Nama lengkap'],
                            ['Peran', true, 'Mahasiswa, Dosen, atau Koordinator TA'],
                            ['Prodi', true, 'S1IF, S1SI, atau S1TE'],
                            ['Kelas', false, 'Khusus mahasiswa, mis. 13IF1'],
                        ] as [$kolom, $wajib, $isi])
                            <div class="flex gap-4 py-2">
                                <dt class="w-20 shrink-0 font-medium text-fite-text">{{ $kolom }}@if ($wajib)<span class="text-fite-danger"> *</span>@endif</dt>
                                <dd class="text-fite-text-secondary">{{ $isi }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <p class="mt-2 text-xs text-fite-text-secondary"><span class="text-fite-danger">*</span> wajib</p>
                </div>
            </div>
        </section>

        {{-- Hasil impor: kata sandi awal tiap akun, tersamar (••••) sampai dibuka per baris. Tampil sekali, lalu hilang permanen. --}}
        @if ($importCredentials)
            @php($teksSandi = collect($importCredentials)->map(fn ($c) => implode("\t", [$c['username'], $c['name'], $c['role'] ?? '', $c['program'] ?? '', $c['class'] ?? '', $c['password']]))->prepend("NIM/NIP\tNama\tPeran\tProdi\tKelas\tKata sandi awal")->implode("\n"))
            <x-ui.card class="!border-[#F0B100] p-6" wire:key="impor-{{ md5($teksSandi) }}" x-data="{ semua: false, disalin: false, teks: {{ \Illuminate\Support\Js::from($teksSandi) }} }">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-[17px] font-semibold text-fite-text">Kata sandi awal · {{ count($importCredentials) }} akun dibuat</p>
                        <p class="mt-1 text-sm text-[#92400E]">Unduh sekarang. Setelah ditutup, kata sandi tidak dapat ditampilkan lagi. Pengguna wajib menggantinya saat login pertama.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button size="sm" icon="arrow-down-tray" wire:click="downloadImportResult" wire:loading.attr="disabled" wire:target="downloadImportResult">Unduh hasil (.xlsx)</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" icon="eye" x-on:click="semua = ! semua">
                            <span x-text="semua ? 'Samarkan semua' : 'Tampilkan semua'">Tampilkan semua</span>
                        </x-ui.button>
                        <x-ui.button size="sm" variant="secondary" icon="clipboard-document"
                            x-on:click="salinTeks(teks).then((ok) => { if (ok) { disalin = true; setTimeout(() => disalin = false, 2000) } })">
                            <span x-text="disalin ? 'Disalin' : 'Salin semua'">Salin semua</span>
                        </x-ui.button>
                    </div>
                </div>
                <x-ui.table class="mt-4" :headers="['NIM/NIP', 'Nama', 'Peran', 'Prodi', 'Kelas', 'Kata sandi awal', '']">
                    @foreach ($importCredentials as $c)
                        <tr wire:key="sandi-{{ $c['username'] }}" x-data="{ lihat: false, salin: false }">
                            <td class="font-mono text-xs">{{ $c['username'] }}</td>
                            <td>{{ $c['name'] }}</td>
                            <td>{{ ($c['role'] ?? '') ?: '—' }}</td>
                            <td>{{ ($c['program'] ?? '') ?: '—' }}</td>
                            <td>{{ ($c['class'] ?? '') ?: '—' }}</td>
                            <td class="font-mono text-sm font-semibold">
                                <span x-show="lihat || semua" x-cloak x-ref="sandi">{{ $c['password'] }}</span>
                                <span x-show="! (lihat || semua)" aria-label="Kata sandi disamarkan" class="tracking-widest text-fite-text-secondary">••••••••••</span>
                            </td>
                            <td class="whitespace-nowrap text-end">
                                <x-ui.button size="sm" variant="ghost" x-on:click="lihat = ! lihat">
                                    <span x-text="(lihat || semua) ? 'Sembunyikan' : 'Lihat'">Lihat</span>
                                </x-ui.button>
                                <x-ui.button size="sm" variant="ghost" x-on:click="salinTeks($refs.sandi.textContent.trim()).then((ok) => { if (ok) { salin = true; setTimeout(() => salin = false, 2000) } })">
                                    <span x-text="salin ? 'Disalin' : 'Salin'">Salin</span>
                                </x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
                <div class="mt-4 flex justify-end">
                    <x-ui.button wire:click="dismissImportCredentials" wire:loading.attr="disabled" wire:target="dismissImportCredentials"
                        wire:confirm="Sudah mengunduh hasil? Kata sandi awal tidak dapat ditampilkan lagi.">Tutup</x-ui.button>
                </div>
            </x-ui.card>
        @endif

        {{-- Draf impor: pratinjau tiap baris berkas sebelum akun dibuat. Baris = nomor baris di Excel; sel yang salah disorot merah. --}}
        @if ($import && $import->status === 'draft')
            @php($pv = collect($import->preview_rows ?? []))
            @php($jumlah = ['ok' => $pv->where('status', 'ok')->count(), 'exists' => $pv->where('status', 'exists')->count(), 'error' => $pv->where('status', 'error')->count()])
            {{-- label, nada badge, warna tombol saring --}}
            @php($statusDraf = ['ok' => ['Siap dibuat', 'success', 'bg-[#F0FDF4] text-[#166534]'], 'exists' => ['Dilewati', 'neutral', 'bg-[#F1F5F9] text-[#334155]'], 'error' => ['Perlu diperbaiki', 'danger', 'bg-[#FFF1F2] text-[#BE123C]']])
            <x-ui.card class="!border-[#F0B100] p-6" x-data="{ saring: 'semua' }">
                <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-[#FEF3C7] text-[#92400E]">
                            <flux:icon name="document-text" variant="outline" class="size-5" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-[17px] font-semibold text-fite-text">Draf impor</h2>
                            <p class="truncate text-sm text-fite-text" title="{{ $import->file_name }}">{{ $import->file_name }}</p>
                            <p class="mt-0.5 text-xs text-fite-text-secondary">
                                Diunggah <x-ui.waktu :at="$import->created_at" :absolut="false" class="inline" /> · {{ $pv->count() }} baris
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Ringkasan sekaligus penyaring tabel --}}
                <div class="mt-5 flex flex-wrap gap-2" role="group" aria-label="Saring baris draf">
                    <button type="button" x-on:click="saring = 'semua'" x-bind:aria-pressed="saring === 'semua'"
                        class="rounded-full border border-fite-border bg-white px-3 py-1 text-xs font-medium text-fite-text transition-colors hover:border-fite-primary"
                        x-bind:class="saring === 'semua' && '!border-fite-primary ring-1 ring-fite-primary'">
                        Semua <span class="ms-1 font-semibold">{{ $pv->count() }}</span>
                    </button>
                    @foreach ($statusDraf as $kunci => $s)
                        <button type="button" x-on:click="saring = '{{ $kunci }}'" x-bind:aria-pressed="saring === '{{ $kunci }}'" @disabled($jumlah[$kunci] === 0)
                            class="rounded-full border px-3 py-1 text-xs font-medium transition-colors disabled:cursor-default disabled:opacity-50 {{ $s[2] }}"
                            x-bind:class="saring === '{{ $kunci }}' ? 'border-fite-primary ring-1 ring-fite-primary' : 'border-transparent'">
                            {{ $s[0] }} <span class="ms-1 font-semibold">{{ $jumlah[$kunci] }}</span>
                        </button>
                    @endforeach
                </div>

                <x-ui.table class="mt-3" :nomor="false" :headers="['Baris', 'NIM/NIP', 'Nama', 'Peran', 'Prodi', 'Kelas', 'Status']" :empty="$pv->isEmpty()"
                    empty-title="Berkas tidak berisi baris data">
                    @foreach ($pv as $r)
                        @php($salah = array_flip($r['fields'] ?? []))
                        @php($sel = fn (string $kolom) => isset($salah[$kolom]) ? 'font-medium text-[#BE123C]' : '')
                        <tr wire:key="pv-{{ $r['row'] }}" x-show="saring === 'semua' || saring === '{{ $r['status'] }}'"
                            @class(['align-top', 'bg-[#FFF1F2]/40' => $r['status'] === 'error'])>
                            <td class="w-px whitespace-nowrap text-end text-xs tabular-nums text-fite-text-secondary">{{ $r['row'] }}</td>
                            <td class="whitespace-nowrap font-mono text-xs {{ $sel('username') }}">@if ($r['username'] !== ''){{ $r['username'] }}@else<span class="font-sans">kosong</span>@endif</td>
                            <td class="{{ $sel('name') }}">@if ($r['name'] !== ''){{ $r['name'] }}@else kosong @endif</td>
                            <td class="whitespace-nowrap {{ $sel('role') }}">{{ $r['role_label'] }}</td>
                            <td class="whitespace-nowrap {{ $sel('program') }}">{{ $r['program'] !== '' ? $r['program'] : (isset($salah['program']) ? 'kosong' : '—') }}</td>
                            <td class="whitespace-nowrap {{ $sel('class') }}">{{ $r['class'] ?: '—' }}</td>
                            <td class="min-w-[16rem]">
                                <x-ui.badge-status status="x" :tone="$statusDraf[$r['status']][1] ?? 'neutral'">{{ $statusDraf[$r['status']][0] ?? $r['status'] }}</x-ui.badge-status>
                                @if ($r['reasons'] !== [])
                                    <ul @class(['mt-1.5 space-y-0.5 text-xs', 'list-disc ps-4' => count($r['reasons']) > 1, 'text-[#9F1239]' => $r['status'] === 'error', 'text-fite-text-secondary' => $r['status'] !== 'error'])>
                                        @foreach ($r['reasons'] as $why)<li>{{ $why }}</li>@endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="mt-4 flex flex-col gap-3 border-t border-fite-divider pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-fite-text-secondary">
                        @if ($jumlah['ok'] === 0)
                            Tidak ada baris yang siap. Perbaiki berkas, lalu unggah ulang.
                        @elseif ($jumlah['error'] > 0)
                            <strong class="font-medium text-fite-text">{{ $jumlah['error'] }} baris perlu diperbaiki</strong> dan tidak ikut dibuat.
                        @elseif ($jumlah['exists'] > 0)
                            {{ $jumlah['exists'] }} baris dilewati (NIM/NIP sudah terdaftar atau ganda).
                        @else
                            Semua baris siap dibuat.
                        @endif
                    </p>
                    <div class="flex shrink-0 flex-wrap justify-end gap-2">
                        <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="cancelImport" wire:click="cancelImport"
                            wire:confirm="Batalkan draf ini?">Batalkan draf</x-ui.button>
                        <x-ui.button icon="user-plus" wire:click="confirmImport" wire:loading.attr="disabled" wire:target="confirmImport" :disabled="$jumlah['ok'] === 0"
                            wire:confirm="Buat {{ $jumlah['ok'] }} akun baru?">
                            Buat {{ $jumlah['ok'] }} akun
                        </x-ui.button>
                    </div>
                </div>
            </x-ui.card>
        @endif

        {{-- Riwayat impor: satu baris per impor (berkas + pengimpor + waktu, hasil, status, aksi); detail dibuka di bawah barisnya. --}}
        <x-ui.card class="p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h2 class="text-base font-semibold text-fite-heading">Riwayat impor</h2>
                @if ($history->isNotEmpty())<p class="text-xs text-fite-text-secondary">{{ $history->count() }} impor terakhir</p>@endif
            </div>
            <x-ui.table class="mt-4" :headers="['Berkas', 'Hasil', 'Status', '']" :empty="$history->isEmpty()" empty-title="Belum ada impor">
                @foreach ($history as $h)
                    @php($terbuka = $historyOpen === $h->id)
                    @php($siap = max(0, $h->total_rows - $h->failed_count))
                    <tr wire:key="h-{{ $h->id }}" @class(['bg-fite-subtle' => $terbuka])>
                        {{-- w-full + max-w-0: kolom berkas mengisi sisa lebar dan nama panjang dipotong; di layar sempit minimal 13rem (tabel digeser ke samping) --}}
                        <td class="w-full min-w-[13rem] max-w-0">
                            <div class="flex items-center gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-fite-subtle text-fite-text-secondary">
                                    <flux:icon name="document-text" variant="outline" class="size-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-fite-text" title="{{ $h->file_name }}">{{ $h->file_name }}</p>
                                    <p class="truncate text-xs text-fite-text-secondary">
                                        {{ $h->importer?->name ?? '—' }} · <x-ui.waktu :at="$h->created_at" :absolut="false" class="inline" />
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($h->status === 'draft')
                                <p class="text-sm text-fite-text"><span class="font-semibold">{{ $siap }}</span> siap dibuat</p>
                                <p class="text-xs text-fite-text-secondary">dari {{ $h->total_rows }} baris</p>
                            @elseif ($h->status === 'failed')
                                <p class="text-sm text-fite-text-secondary">Berkas tidak terbaca</p>
                            @elseif ($h->status === 'cancelled')
                                <p class="text-sm text-fite-text-secondary">Tidak ada akun dibuat</p>
                            @else
                                <p class="text-sm text-fite-text">
                                    <span class="font-semibold text-[#166534]">{{ $h->success_count }}</span> dibuat
                                    @if ($h->failed_count > 0)<span class="text-fite-text-secondary"> · </span><span class="font-semibold">{{ $h->failed_count }}</span> dilewati @endif
                                </p>
                                <p class="text-xs text-fite-text-secondary">dari {{ $h->total_rows }} baris</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <x-ui.badge-status status="x" :tone="UserImport::STATUS[$h->status][0] ?? 'neutral'">{{ UserImport::STATUS[$h->status][1] ?? $h->status }}</x-ui.badge-status>
                            @if ($h->credentials_downloaded_at)
                                <p class="mt-1 text-xs text-fite-text-secondary">Kata sandi diserahkan</p>
                            @elseif ($h->status === 'done' && $h->success_count > 0 && $h->imported_by === $me->id)
                                <a href="{{ route('m1.akun.import-credentials', $h->id) }}" download class="mt-1 flex w-fit items-center gap-1 text-xs font-medium text-fite-primary hover:underline">
                                    <flux:icon name="arrow-down-tray" variant="micro" class="size-3.5" /> Unduh kata sandi awal
                                </a>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-end">
                            @if ($h->status === 'draft')
                                <x-ui.button size="sm" variant="outline" wire:loading.attr="disabled" wire:target="openDraft" wire:click="openDraft({{ $h->id }})">Buka draf</x-ui.button>
                            @elseif ($h->status !== 'cancelled')
                                <x-ui.button size="sm" variant="ghost" :icon="$terbuka ? 'chevron-up' : 'chevron-down'" aria-expanded="{{ $terbuka ? 'true' : 'false' }}"
                                    wire:loading.attr="disabled" wire:target="toggleHistory" wire:click="toggleHistory({{ $h->id }})">{{ $terbuka ? 'Tutup' : 'Detail' }}</x-ui.button>
                            @endif
                        </td>
                    </tr>
                    @if ($terbuka)
                        @php($dibuat = $h->created_accounts ?? [])
                        @php($dilewati = collect($h->failed_rows ?? [])->where('row', '>', 0)->values()->all())
                        @php($galat = collect($h->failed_rows ?? [])->firstWhere('row', 0))
                        <tr wire:key="h-{{ $h->id }}-isi" class="bg-fite-subtle" data-no-number>
                            <td colspan="4" class="!pt-0 !pb-4">
                                @if ($galat)
                                    <p class="mb-3 rounded-lg border border-[#FECDD3] bg-[#FFF1F2] px-4 py-2.5 text-xs text-[#BE123C]">{{ implode(' ', $galat['reasons'] ?? []) }}</p>
                                @endif
                                <div class="grid gap-3 md:grid-cols-2">
                                    <section class="min-w-0 overflow-hidden rounded-lg border border-fite-border bg-white">
                                        <h3 class="flex items-center justify-between gap-2 border-b border-fite-divider px-4 py-2.5 text-xs font-semibold text-fite-text">
                                            Akun dibuat <span class="rounded-full bg-[#F0FDF4] px-2 py-0.5 font-medium text-[#166534]">{{ count($dibuat) }}</span>
                                        </h3>
                                        @if ($dibuat === [])
                                            <p class="px-4 py-3 text-xs text-fite-text-secondary">{{ $h->success_count > 0 ? 'Impor lama tidak mencatat daftar akun.' : 'Tidak ada akun yang dibuat.' }}</p>
                                        @else
                                            <ul class="max-h-64 divide-y divide-fite-divider overflow-y-auto text-xs">
                                                @foreach ($dibuat as $a)
                                                    <li class="flex items-center gap-3 px-4 py-2">
                                                        <span class="w-24 shrink-0 truncate font-mono text-fite-text">{{ $a['username'] }}</span>
                                                        <span class="min-w-0 flex-1 truncate text-fite-text">{{ $a['name'] }}</span>
                                                        <span class="shrink-0 text-fite-text-secondary">{{ AccountRole::OPTIONS[$a['role']]['label'] ?? $a['role'] }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </section>
                                    <section class="min-w-0 overflow-hidden rounded-lg border border-fite-border bg-white">
                                        <h3 class="flex items-center justify-between gap-2 border-b border-fite-divider px-4 py-2.5 text-xs font-semibold text-fite-text">
                                            Dilewati / gagal <span class="rounded-full bg-[#F1F5F9] px-2 py-0.5 font-medium text-[#334155]">{{ count($dilewati) }}</span>
                                        </h3>
                                        @if ($dilewati === [])
                                            <p class="px-4 py-3 text-xs text-fite-text-secondary">{{ $galat ? 'Tidak ada baris yang diproses.' : 'Tidak ada. Semua baris berhasil dibuat.' }}</p>
                                        @else
                                            <ul class="max-h-64 divide-y divide-fite-divider overflow-y-auto text-xs">
                                                @foreach ($dilewati as $f)
                                                    <li class="flex items-start gap-3 px-4 py-2">
                                                        <span class="w-14 shrink-0 rounded bg-[#F1F5F9] py-0.5 text-center font-medium text-[#334155]">Baris {{ $f['row'] }}</span>
                                                        <span class="min-w-0 flex-1 text-fite-text-secondary">{{ implode(' ', $f['reasons']) }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </section>
                                </div>
                            </td>
                        </tr>
                    @endif
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
</div>
