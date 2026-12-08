{{--
    Akun Pengguna (Figma "PERUBAHAN · HTML v6" B02 + modal B02_02): tab Daftar akun · Impor akun dari Excel.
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
    <x-ui.page-header title="Akun Pengguna" description="Tambah, ubah peran, nonaktifkan akun, reset kata sandi, dan impor akun dari Excel." />

    @if ($notice) <x-ui.alert variant="success">{{ $notice }}</x-ui.alert> @endif
    @if ($problem) <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert> @endif

    @if ($credential)
        <x-ui.card class="border-[#F0B100] bg-[#FFFBEB] p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-[#7B3306]">{{ $credential['title'] }} — catat sekarang, kata sandi hanya tampil sekali</p>
                    <p class="mt-2 font-mono text-sm text-fite-text">NIM/NIP: <strong>{{ $credential['username'] }}</strong></p>
                    <p class="font-mono text-sm text-fite-text">Kata sandi awal: <strong>{{ $credential['password'] }}</strong></p>
                </div>
                <x-ui.button size="sm" variant="secondary" wire:click="$set('credential', null)">Sudah dicatat</x-ui.button>
            </div>
        </x-ui.card>
    @endif

    <div class="mb-6 flex gap-1 overflow-x-auto border-b border-fite-divider" role="tablist">
        @foreach (['daftar' => 'Daftar akun', 'impor' => 'Impor akun dari Excel'] as $key => $label)
            <button type="button" role="tab" wire:click="$set('tab', '{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                @class(['-mb-px h-12 shrink-0 whitespace-nowrap border-b-2 px-4 text-sm', 'border-fite-primary font-medium text-fite-primary' => $tab === $key, 'border-transparent text-fite-neutral hover:text-fite-text' => $tab !== $key])>
                {{ $label }}
                @if ($key === 'impor' && $import?->status === 'draft')<span class="ms-1 rounded-full bg-[#FEF3C7] px-2 py-0.5 text-[11px] font-medium text-[#92400E]">draf</span>@endif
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
                        <fieldset>
                            <legend class="mb-2 text-sm font-medium text-fite-text">Peran</legend>
                            @if ($editingBaaf)
                                <p class="rounded-lg border border-fite-border bg-[#F8FAFC] px-3 py-2.5 text-[13px]">BAAF · peran akun BAAF tidak dapat diubah.</p>
                            @else
                                <div class="grid grid-cols-3 gap-2">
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
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <flux:input wire:model="username" :label="$idLabel" :disabled="(bool) $editingId" :placeholder="$formRole === 'mahasiswa' ? 'mis. 11s24043' : 'mis. 0309198801'" />
                                @error('username') <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <flux:input wire:model="name" label="Nama lengkap" placeholder="Sesuai data akademik" />
                                @error('name') <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p> @enderror
                            </div>
                            @if ($formRole !== 'baaf')
                                <div>
                                    <flux:select wire:model="formProgram" label="Prodi">
                                        <flux:select.option value="">Pilih prodi</flux:select.option>
                                        @foreach ($programs as $p) <flux:select.option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</flux:select.option> @endforeach
                                    </flux:select>
                                    @error('formProgram') <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p> @enderror
                                </div>
                            @endif
                            @if ($formRole === 'mahasiswa')
                                <flux:input wire:model="formClass" label="Kelas (opsional)" placeholder="mis. 13IF1" />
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
            @php($target = \App\Models\User::find($resetId))
            <x-ui.card class="p-6">
                <h2 class="text-[17px] font-semibold text-fite-text">Reset kata sandi {{ $target?->username }}{{ $target?->id === $me->id ? ' (akun Anda)' : '' }}?</h2>
                <p class="mt-1 text-sm text-fite-text-secondary">Periksa identitas pemilik akun secara tatap muka. Semua sesi pengguna akan diakhiri.</p>
                <form wire:submit="confirmReset" class="mt-4 flex flex-wrap items-end gap-4">
                    <flux:select wire:model="identityType" label="Identitas yang diperiksa" class="w-52">
                        <flux:select.option value="KTM">KTM</flux:select.option>
                        <flux:select.option value="KTP">KTP</flux:select.option>
                        <flux:select.option value="kartu_pegawai">Kartu pegawai</flux:select.option>
                    </flux:select>
                    <label class="flex h-10 items-center gap-2 text-sm"><input type="checkbox" wire:model="identityVerified" class="size-4 accent-fite-primary"> Identitas sudah saya periksa</label>
                    <x-ui.button type="submit" variant="danger">Reset kata sandi</x-ui.button>
                    <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="closePanels" wire:click="closePanels">Batal</x-ui.button>
                </form>
                @error('identityVerified') <p class="mt-2 text-xs text-fite-danger">{{ $message }}</p> @enderror
            </x-ui.card>
        @endif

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
            <x-ui.button wire:loading.attr="disabled" wire:target="create" wire:click="create">+ Buat akun</x-ui.button>
        </x-ui.card>

        <x-ui.table :headers="['Pengguna', 'Peran', 'Prodi · Kelas', 'Status', 'Dibuat', '']" :empty="$users->isEmpty()" empty-title="Tidak ada akun yang cocok"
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
                    <td class="whitespace-nowrap">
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
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        <p class="text-[12.5px] text-fite-text-secondary">Akun dinonaktifkan, tidak dihapus. Membimbing/Menguji = jumlah kelompok yang sedang ditangani dosen (ditetapkan Koordinator TA).</p>
        <div>{{ $users->links() }}</div>
    @endif

    {{-- ============ Impor akun ============ --}}
    @if ($tab === 'impor')
        <x-ui.card class="p-6">
            <h2 class="text-[17px] font-semibold text-fite-text">Impor akun dari Excel</h2>
            <ol class="mt-2 list-decimal space-y-1 ps-5 text-sm text-fite-text-secondary">
                <li>Unduh template. Kolomnya sama dengan Daftar akun: <strong class="text-fite-text">NIM/NIP · Nama · Peran · Prodi · Kelas</strong> (maks. 500 baris).</li>
                <li>Peran: <em>Mahasiswa</em>, <em>Dosen</em>, atau <em>Koordinator TA</em>. Prodi: kode prodi, mis. S1IF.</li>
                <li>Unggah berkas → periksa <strong class="text-fite-text">draf</strong> → konfirmasi. NIM/NIP yang sudah terdaftar dilewati, tidak ditimpa.</li>
                <li>Unduh daftar kata sandi awal (hanya sekali), lalu serahkan langsung ke pemilik akun.</li>
            </ol>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-ui.button variant="secondary" icon="arrow-down-tray" :href="route('m1.akun.import-template')">Template .xlsx</x-ui.button>
                <x-ui.button variant="secondary" icon="arrow-down-tray" :href="route('m1.akun.import-template', ['format' => 'csv'])">Template .csv</x-ui.button>
            </div>
            <form wire:submit="startImport" class="mt-4 flex flex-wrap items-center gap-3 rounded-lg border border-dashed border-fite-input bg-[#FAFBFD] p-4">
                <input type="file" wire:model="importFile" accept=".xlsx,.csv" class="text-sm file:me-3 file:rounded-lg file:border file:border-fite-input file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold">
                <x-ui.button type="submit" icon="arrow-up-tray" wire:loading.attr="disabled" wire:target="importFile,startImport">Unggah &amp; buat draf</x-ui.button>
                <span wire:loading wire:target="importFile,startImport" class="text-xs text-fite-text-secondary">Membaca berkas…</span>
            </form>
            @error('importFile') <p class="mt-2 text-xs text-fite-danger">{{ $message }}</p> @enderror
        </x-ui.card>

        @if ($import && $import->status === 'draft')
            @php($pv = collect($import->preview_rows ?? []))
            <x-ui.card class="border-[#F0B100] p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-[17px] font-semibold text-fite-text">Draf impor · {{ $import->file_name }}</p>
                        <p class="mt-1 text-sm text-fite-text-secondary">Disimpan <x-ui.waktu :at="$import->created_at" :absolut="false" class="inline" /> · belum ada akun yang dibuat.</p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full bg-[#F0FDF4] px-3 py-1 font-medium text-[#166534]">{{ $pv->where('status', 'ok')->count() }} siap dibuat</span>
                        <span class="rounded-full bg-[#F1F5F9] px-3 py-1 font-medium text-[#334155]">{{ $pv->where('status', 'exists')->count() }} sudah terdaftar (dilewati)</span>
                        <span class="rounded-full bg-[#FFF1F2] px-3 py-1 font-medium text-[#BE123C]">{{ $pv->where('status', 'error')->count() }} bermasalah</span>
                    </div>
                </div>
                <x-ui.table class="mt-4" :headers="['NIM/NIP', 'Nama', 'Peran', 'Prodi', 'Kelas', 'Status']" :empty="$pv->isEmpty()">
                    @foreach ($pv as $r)
                        <tr wire:key="pv-{{ $r['row'] }}" @class(['bg-[#FFF1F2]/50' => $r['status'] === 'error'])>
                            <td class="font-mono text-xs">{{ $r['username'] ?: '—' }}</td>
                            <td>{{ $r['name'] ?: '—' }}</td>
                            <td>{{ $r['role_label'] }}</td>
                            <td>{{ $r['program'] ?: '—' }}</td>
                            <td>{{ $r['class'] ?: '—' }}</td>
                            <td class="text-xs">
                                @if ($r['status'] === 'ok')<x-ui.badge-status status="x" tone="success">Siap</x-ui.badge-status>
                                @elseif ($r['status'] === 'exists')<x-ui.badge-status status="x" tone="neutral">Dilewati</x-ui.badge-status>
                                @else<x-ui.badge-status status="x" tone="danger">Bermasalah</x-ui.badge-status>@endif
                                @foreach ($r['reasons'] as $why)<p class="mt-1 text-fite-text-secondary">{{ $why }} <span class="whitespace-nowrap">(baris Excel {{ $r['row'] }})</span></p>@endforeach
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
                <div class="mt-4 flex flex-wrap justify-end gap-2">
                    <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="cancelImport" wire:click="cancelImport" wire:confirm="Batalkan draf ini? Tidak ada akun yang dibuat.">Batalkan draf</x-ui.button>
                    <x-ui.button wire:click="confirmImport" wire:confirm="Buat akun untuk semua baris yang valid? Akun yang sudah dibuat tidak dapat dibatalkan lewat impor." wire:loading.attr="disabled" wire:target="confirmImport" :disabled="$pv->where('status', 'ok')->isEmpty()">
                        Impor {{ $pv->where('status', 'ok')->count() }} akun
                    </x-ui.button>
                </div>
            </x-ui.card>
        @endif

        <x-ui.card class="p-6">
            <h2 class="text-[17px] font-semibold text-fite-text">Riwayat impor</h2>
            <p class="mt-1 text-sm text-fite-text-secondary">Terbaru di atas. Buka baris untuk melihat akun yang dibuat dan baris yang dilewati.</p>
            <x-ui.table class="mt-4" :headers="['Waktu', 'Berkas', 'Oleh', 'Hasil', 'Status', '']" :empty="$history->isEmpty()" empty-title="Belum ada impor">
                @foreach ($history as $h)
                    <tr wire:key="h-{{ $h->id }}">
                        <td class="text-xs"><x-ui.waktu :at="$h->created_at" /></td>
                        <td class="max-w-[220px] truncate">{{ $h->file_name }}</td>
                        <td>{{ $h->importer?->name ?? '—' }}</td>
                        <td class="text-xs">
                            @if ($h->status === 'draft'){{ $h->total_rows - $h->failed_count }} siap dari {{ $h->total_rows }} baris
                            @else{{ $h->success_count }} dibuat · {{ $h->failed_count }} dilewati/gagal @endif
                        </td>
                        <td><x-ui.badge-status status="x" :tone="UserImport::STATUS[$h->status][0] ?? 'neutral'">{{ UserImport::STATUS[$h->status][1] ?? $h->status }}</x-ui.badge-status></td>
                        <td class="whitespace-nowrap text-end">
                            @if ($h->status === 'draft')
                                <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="openDraft" wire:click="openDraft({{ $h->id }})">Buka draf</x-ui.button>
                            @else
                                <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="toggleHistory" wire:click="toggleHistory({{ $h->id }})">{{ $historyOpen === $h->id ? 'Tutup' : 'Lihat akun' }}</x-ui.button>
                            @endif
                            @if ($h->status === 'done' && $h->success_count > 0 && ! $h->credentials_downloaded_at && $h->imported_by === $me->id)
                                <x-ui.button size="sm" icon="arrow-down-tray" :href="route('m1.akun.import-credentials', $h->id)">Kata sandi awal</x-ui.button>
                            @elseif ($h->credentials_downloaded_at)
                                <span class="text-xs text-fite-text-secondary">sandi sudah diunduh</span>
                            @endif
                        </td>
                    </tr>
                    @if ($historyOpen === $h->id)
                        <tr wire:key="h-{{ $h->id }}-isi" class="bg-[#F8FAFC]" data-no-number>
                            <td colspan="6">
                                <p class="text-xs font-semibold text-fite-text">Akun dibuat ({{ count($h->created_accounts ?? []) }})</p>
                                <div class="mt-1 flex flex-wrap gap-1.5">
                                    @forelse ($h->created_accounts ?? [] as $a)
                                        <span class="rounded-full border border-fite-border bg-white px-2.5 py-1 text-xs">{{ $a['username'] }} · {{ $a['name'] }} · {{ AccountRole::OPTIONS[$a['role']]['label'] ?? $a['role'] }}</span>
                                    @empty
                                        <span class="text-xs text-fite-text-secondary">Tidak ada (impor lama tidak mencatat daftar akun).</span>
                                    @endforelse
                                </div>
                                @if ($h->failed_rows)
                                    <p class="mt-3 text-xs font-semibold text-fite-text">Dilewati / gagal</p>
                                    <ul class="mt-1 list-disc ps-5 text-xs text-fite-text-secondary">
                                        @foreach ($h->failed_rows as $f) <li>Baris Excel {{ $f['row'] }}: {{ implode('; ', $f['reasons']) }}</li> @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @endif
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
</div>
