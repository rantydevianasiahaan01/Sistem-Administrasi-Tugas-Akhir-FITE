{{--
    Akun Pengguna (Figma "PERUBAHAN · HTML v6" B02 + modal B02_02): tab Daftar akun · Impor akun dari Excel.
    Tab "Pemegang akun Koordinator" dihapus di revisi; Koordinator TA memakai akun khusus terpisah.
--}}
<div class="space-y-6">
    <x-ui.page-header title="Akun Pengguna" description="Tambah, ubah, nonaktifkan akun, dan reset kata sandi." />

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
        @foreach (['daftar' => 'Daftar akun', 'impor' => 'Impor akun dari Excel'] as $key => $label)
            <button type="button" role="tab" wire:click="$set('tab', '{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                @class(['-mb-px h-12 shrink-0 whitespace-nowrap border-b-2 px-4 text-sm', 'border-fite-primary font-medium text-fite-primary' => $tab === $key, 'border-transparent text-fite-neutral hover:text-fite-text' => $tab !== $key])>{{ $label }}</button>
        @endforeach
    </div>

    {{-- ============ Daftar akun ============ --}}
    @if ($tab === 'daftar')
        @if ($showForm)
            {{-- Modal Ubah/Buat akun (B02_02): 512 px, backdrop diklik = tutup --}}
            <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-labelledby="judul-akun">
                <div class="absolute inset-0 bg-[#0F172A]/50" wire:click="closePanels"></div>
                <div class="relative w-full max-w-[512px] rounded-t-2xl bg-white p-6 shadow-xl sm:rounded-xl">
                    <div class="flex items-start justify-between gap-4">
                        <h2 id="judul-akun" class="text-[17px] font-semibold text-fite-text">{{ $editingId ? 'Ubah akun '.$username : 'Buat akun' }}</h2>
                        <button type="button" wire:click="closePanels" class="-me-1 rounded p-1 text-fite-text-secondary hover:text-fite-text" aria-label="Tutup">✕</button>
                    </div>
                    <form wire:submit="save" class="mt-5 space-y-4">
                        <flux:input wire:model="username" label="Nama pengguna (NIM/NIP)" :disabled="(bool) $editingId" placeholder="mis. ifs24043" />
                        <flux:input wire:model="name" label="Nama" placeholder="Nama sesuai data akademik" />
                        <div>
                            <flux:select wire:model.live="formRole" label="Peran" :disabled="(bool) $editingId">
                                @foreach ($roles as $value => $label) <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option> @endforeach
                            </flux:select>
                            <p class="mt-1.5 text-xs text-fite-text-secondary">Peran akun tetap (BR-16). Koordinator TA memakai akun khusus terpisah.</p>
                        </div>
                        @if ($formRole !== 'baaf')
                            <flux:select wire:model="formProgram" label="Prodi">
                                <flux:select.option value="">Pilih prodi</flux:select.option>
                                @foreach ($programs as $p) <flux:select.option value="{{ $p->id }}">{{ $p->code }}</flux:select.option> @endforeach
                            </flux:select>
                        @endif
                        @if ($formRole === 'mahasiswa')
                            <flux:input wire:model="formClass" label="Kelas (mahasiswa, opsional)" placeholder="mis. 13IF1" />
                        @endif
                        @unless ($editingId)
                            <p class="text-xs text-fite-text-secondary">Kata sandi awal dibuat sistem dan tampil sekali setelah disimpan. Satu prodi hanya boleh punya satu akun Koordinator TA aktif.</p>
                        @endunless
                        <div class="flex justify-end gap-2 pt-2">
                            <x-ui.button variant="secondary" wire:click="closePanels">Batal</x-ui.button>
                            <x-ui.button type="submit">Simpan</x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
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

        <x-ui.card class="grid items-end gap-3 p-4 md:grid-cols-[1fr_192px_160px_auto]">
            <flux:input wire:model.live.debounce.300ms="search" label="Cari" placeholder="Username atau nama" />
            <flux:select wire:model.live="role" label="Peran">
                <flux:select.option value="">Semua</flux:select.option>
                @foreach ($roles as $value => $label) <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option> @endforeach
            </flux:select>
            <flux:select wire:model.live="program" label="Prodi">
                <flux:select.option value="">Semua</flux:select.option>
                @foreach ($programs as $p) <flux:select.option value="{{ $p->id }}">{{ $p->code }}</flux:select.option> @endforeach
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
        <p class="text-[12.5px] text-fite-text-secondary">Akun dinonaktifkan, tidak dihapus.</p>
        <div>{{ $users->links() }}</div>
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
