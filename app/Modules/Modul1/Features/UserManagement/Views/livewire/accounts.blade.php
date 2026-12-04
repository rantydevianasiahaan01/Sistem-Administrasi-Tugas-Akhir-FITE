{{-- Kelola Akun (Figma B02): tab Daftar akun · Pemegang akun Koordinator · Impor akun dari Excel. --}}
<div class="space-y-6">
    <x-ui.page-header title="Kelola Akun" description="Tambah, ubah, nonaktifkan akun, dan reset kata sandi. Akun dinonaktifkan, tidak dihapus." />

    @if ($notice) <x-ui.alert variant="success">{{ $notice }}</x-ui.alert> @endif
    @if ($problem) <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert> @endif

    @if ($credential)
        <x-ui.card class="border-[#F0B100] bg-[#FFFBEB] p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-[#7B3306]">{{ $credential['title'] }} — catat sekarang, kata sandi hanya tampil sekali</p>
                    <p class="mt-2 font-mono text-sm text-fite-text">Nama pengguna: <strong>{{ $credential['username'] }}</strong></p>
                    <p class="font-mono text-sm text-fite-text">Kata sandi awal: <strong>{{ $credential['password'] }}</strong></p>
                </div>
                <x-ui.button size="sm" variant="secondary" wire:click="$set('credential', null)">Sudah dicatat</x-ui.button>
            </div>
        </x-ui.card>
    @endif

    <div class="mb-6 flex gap-1 overflow-x-auto border-b border-fite-divider" role="tablist">
        @foreach (['daftar' => 'Daftar akun', 'koordinator' => 'Pemegang akun Koordinator', 'impor' => 'Impor akun dari Excel'] as $key => $label)
            <button type="button" role="tab" wire:click="$set('tab', '{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                @class(['-mb-px h-12 shrink-0 whitespace-nowrap border-b-2 px-4 text-sm', 'border-fite-primary font-medium text-fite-primary' => $tab === $key, 'border-transparent text-fite-neutral hover:text-fite-text' => $tab !== $key])>{{ $label }}</button>
        @endforeach
    </div>

    {{-- ============ Daftar akun ============ --}}
    @if ($tab === 'daftar')
        @if ($showForm)
            <x-ui.card class="p-6">
                <h2 class="text-[17px] font-semibold text-fite-text">{{ $editingId ? 'Ubah akun' : 'Buat akun' }}</h2>
                <form wire:submit="save" class="mt-5 grid gap-4 md:grid-cols-2">
                    <flux:input wire:model="name" label="Nama lengkap" placeholder="Nama sesuai data akademik" />
                    <flux:input wire:model="username" label="Nama pengguna (NIM / NIP / username)" :disabled="(bool) $editingId" placeholder="mis. ifs24043" />
                    <flux:select wire:model.live="formRole" label="Peran" :disabled="(bool) $editingId">
                        @foreach ($roles as $value => $label) <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option> @endforeach
                    </flux:select>
                    @if ($formRole !== 'baaf')
                        <flux:select wire:model="formProgram" label="Prodi">
                            <flux:select.option value="">Pilih prodi</flux:select.option>
                            @foreach ($programs as $p) <flux:select.option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</flux:select.option> @endforeach
                        </flux:select>
                    @endif
                    @if ($formRole === 'mahasiswa')
                        <flux:input wire:model="formClass" label="Kelas (opsional)" placeholder="mis. IF-24" />
                    @endif
                    <p class="text-xs text-fite-text-secondary md:col-span-2">
                        @if ($editingId) Peran dan nama pengguna tidak dapat diubah setelah akun dibuat. @else Kata sandi awal dibuat sistem dan tampil sekali setelah disimpan. Satu prodi hanya boleh punya satu akun Koordinator TA aktif. @endif
                    </p>
                    <div class="flex gap-2 md:col-span-2">
                        <x-ui.button type="submit">{{ $editingId ? 'Simpan perubahan' : 'Buat akun' }}</x-ui.button>
                        <x-ui.button variant="secondary" wire:click="closePanels">Batal</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        @if ($resetId)
            @php($target = $users->firstWhere('id', $resetId) ?? \App\Models\User::find($resetId))
            <x-ui.card class="p-6">
                <h2 class="text-[17px] font-semibold text-fite-text">Reset kata sandi {{ $target?->username }}?</h2>
                <p class="mt-1 text-sm text-fite-text-secondary">Periksa identitas pemilik akun secara tatap muka. Semua sesi pengguna akan diakhiri.</p>
                <form wire:submit="confirmReset" class="mt-4 flex flex-wrap items-end gap-4">
                    <flux:select wire:model="identityType" label="Identitas yang diperiksa" class="w-52">
                        <flux:select.option value="KTM">KTM</flux:select.option>
                        <flux:select.option value="KTP">KTP</flux:select.option>
                        <flux:select.option value="kartu_pegawai">Kartu pegawai</flux:select.option>
                    </flux:select>
                    <label class="flex h-10 items-center gap-2 text-sm"><input type="checkbox" wire:model="identityVerified" class="size-4 accent-fite-primary"> Identitas sudah saya periksa</label>
                    <x-ui.button type="submit" variant="danger">Reset kata sandi</x-ui.button>
                    <x-ui.button variant="secondary" wire:click="closePanels">Batal</x-ui.button>
                </form>
                @error('identityVerified') <p class="mt-2 text-xs text-fite-danger">{{ $message }}</p> @enderror
            </x-ui.card>
        @endif

        <x-ui.card class="grid items-end gap-3 p-4 md:grid-cols-[1fr_170px_150px_130px_auto]">
            <flux:input wire:model.live.debounce.300ms="search" label="Cari" icon="magnifying-glass" placeholder="Username atau nama" />
            <flux:select wire:model.live="role" label="Peran">
                <flux:select.option value="">Semua</flux:select.option>
                @foreach ($roles as $value => $label) <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option> @endforeach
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
            <x-ui.button wire:click="create">+ Buat akun</x-ui.button>
        </x-ui.card>

        <x-ui.table :headers="['Pengguna', 'Peran', 'Prodi · Kelas', 'Status', '']" :empty="$users->isEmpty()" empty-title="Tidak ada akun yang cocok">
            @foreach ($users as $u)
                <tr wire:key="u-{{ $u->id }}">
                    <td><p class="font-medium">{{ $u->name }}</p><p class="text-xs text-fite-text-secondary">{{ $u->username }}</p></td>
                    <td>{{ $u->account_type->label() }}</td>
                    <td>{{ $u->study_program_id ? ($programCodes[$u->study_program_id] ?? '—') : '—' }}{{ $u->class ? ' · '.$u->class : '' }}</td>
                    <td><x-ui.badge-status :status="$u->is_active ? 'aktif' : 'nonaktif'" /></td>
                    <td class="whitespace-nowrap">
                        <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $u->id }})">Ubah</x-ui.button>
                        <x-ui.button size="sm" variant="ghost" wire:click="startReset({{ $u->id }})">Reset sandi</x-ui.button>
                        @if ($u->id !== $me->id)
                            @if ($u->is_active)
                                <x-ui.button size="sm" variant="ghost-danger" wire:click="toggleActive({{ $u->id }})" wire:confirm="Nonaktifkan akun {{ $u->username }}? Pengguna tidak bisa login dan semua sesinya diakhiri.">Nonaktifkan</x-ui.button>
                            @else
                                <x-ui.button size="sm" variant="ghost" wire:click="toggleActive({{ $u->id }})">Aktifkan</x-ui.button>
                            @endif
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        <div>{{ $users->links() }}</div>
    @endif

    {{-- ============ Pemegang akun Koordinator ============ --}}
    @if ($tab === 'koordinator')
        <p class="text-sm text-fite-text-secondary">Akun Koordinator TA dipakai bergantian setiap tahun. Catat dosen yang memegang akun; pemegang lama otomatis ditutup.</p>
        @if ($holderAccountId)
            <x-ui.card class="p-6">
                <h2 class="text-[17px] font-semibold text-fite-text">Ganti pemegang akun {{ $coordinators->firstWhere('id', $holderAccountId)?->username }}</h2>
                <form wire:submit="saveHolder" class="mt-4 flex flex-wrap items-end gap-4">
                    <flux:select wire:model="holderLecturerId" label="Dosen pemegang" class="w-80">
                        <flux:select.option value="">Pilih dosen</flux:select.option>
                        @foreach ($lecturers as $l) <flux:select.option value="{{ $l->id }}">{{ $l->name }}</flux:select.option> @endforeach
                    </flux:select>
                    <flux:input wire:model="holderStartedAt" type="date" label="Mulai" class="w-44" />
                    <x-ui.button type="submit">Simpan</x-ui.button>
                    <x-ui.button variant="secondary" wire:click="closePanels">Batal</x-ui.button>
                </form>
                @error('holderLecturerId') <p class="mt-2 text-xs text-fite-danger">{{ $message }}</p> @enderror
            </x-ui.card>
        @endif
        <x-ui.table :headers="['Akun Koordinator', 'Prodi', 'Pemegang saat ini', 'Sejak', 'Status', '']" :empty="$coordinators->isEmpty()" empty-title="Belum ada akun Koordinator TA">
            @foreach ($coordinators as $c)
                @php($h = $holders[$c->id] ?? null)
                <tr wire:key="c-{{ $c->id }}">
                    <td class="font-medium">{{ $c->username }}</td>
                    <td>{{ $programCodes[$c->study_program_id] ?? '—' }}</td>
                    <td>{{ $h ? ($lecturerNames[$h->lecturer_id] ?? 'Dosen #'.$h->lecturer_id) : '—' }}</td>
                    <td class="text-xs text-fite-text-secondary">{{ $h ? \App\Shared\Support\TanggalWib::tanggal($h->started_at) : '—' }}</td>
                    <td><x-ui.badge-status :status="$c->is_active ? 'aktif' : 'nonaktif'" /></td>
                    <td><x-ui.button size="sm" variant="ghost" wire:click="startHolder({{ $c->id }})">Ganti pemegang</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif

    {{-- ============ Impor akun ============ --}}
    @if ($tab === 'impor')
        <x-ui.card class="p-6">
            <h2 class="text-[17px] font-semibold text-fite-text">Impor akun dari Excel</h2>
            <ol class="mt-2 list-decimal space-y-1 ps-5 text-sm text-fite-text-secondary">
                <li>Unduh template, isi satu baris per akun (maks. 500 baris).</li>
                <li>Unggah berkas .xlsx/.csv. Baris yang salah dilewati dan dilaporkan.</li>
                <li>Unduh daftar kata sandi awal (hanya bisa sekali), lalu serahkan langsung ke pemilik akun.</li>
            </ol>
            <form wire:submit="startImport" class="mt-4 flex flex-wrap items-center gap-3">
                <x-ui.button variant="secondary" icon="arrow-down-tray" :href="route('m1.akun.import-template')">Unduh template</x-ui.button>
                <input type="file" wire:model="importFile" accept=".xlsx,.csv" class="text-sm file:me-3 file:rounded-lg file:border file:border-fite-input file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold">
                <x-ui.button type="submit" icon="arrow-up-tray" wire:loading.attr="disabled" wire:target="importFile,startImport">Unggah &amp; impor</x-ui.button>
            </form>
            @error('importFile') <p class="mt-2 text-xs text-fite-danger">{{ $message }}</p> @enderror
        </x-ui.card>

        @if ($import)
            <x-ui.card class="p-5" wire:poll.3s>
                <p class="text-sm font-semibold text-fite-text">Impor #{{ $import->id }} · {{ $import->file_name }}</p>
                <p class="mt-1 text-sm text-fite-text-secondary">
                    Status: <strong>{{ ['queued' => 'Diproses…', 'done' => 'Selesai', 'failed' => 'Gagal'][$import->status] ?? $import->status }}</strong>
                    · {{ $import->success_count }} berhasil · {{ $import->failed_count }} gagal dari {{ $import->total_rows }} baris
                </p>
                @if ($import->failed_rows)
                    <ul class="mt-2 list-disc ps-5 text-xs text-fite-danger">
                        @foreach (array_slice($import->failed_rows, 0, 10) as $f) <li>Baris {{ $f['row'] }}: {{ implode('; ', $f['reasons']) }}</li> @endforeach
                    </ul>
                @endif
                @if ($import->status === 'done' && $import->success_count > 0 && ! $import->credentials_downloaded_at)
                    <x-ui.button class="mt-3" icon="arrow-down-tray" :href="route('m1.akun.import-credentials', $import->id)">Unduh kata sandi awal (sekali)</x-ui.button>
                @elseif ($import->credentials_downloaded_at)
                    <p class="mt-2 text-xs text-fite-text-secondary">Daftar kata sandi awal sudah diunduh.</p>
                @endif
            </x-ui.card>
        @endif
    @endif
</div>
