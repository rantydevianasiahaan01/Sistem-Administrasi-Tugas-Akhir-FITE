{{-- Tab Daftar akun. Figma: B02 · BAAF · Kelola Akun + modal B02_01–B02_05. --}}
<div class="space-y-6">
    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($secret)
        {{-- R9: kata sandi hanya tampil sekali; tidak disimpan dalam bentuk asli. --}}
        <div class="rounded-xl border border-[#F5C26B] bg-[#FFF6D6] p-4" x-data="{ copied: false }">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1">
                    <p class="text-sm font-semibold text-[#8A6100]">Kata sandi untuk {{ $secretFor }} (tampil sekali)</p>
                    <p class="text-sm text-[#8A6100]">Serahkan langsung ke pemiliknya. Setelah pesan ini ditutup, kata sandi tidak dapat ditampilkan lagi.</p>
                    <p class="font-mono text-lg font-semibold tracking-wider text-fite-text" x-ref="secret">{{ $secret }}</p>
                </div>
                <div class="flex gap-2">
                    <x-ui.button size="sm" variant="secondary"
                        x-on:click="navigator.clipboard.writeText($refs.secret.textContent.trim()).then(() => copied = true)">
                        <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                    </x-ui.button>
                    <x-ui.button size="sm" variant="ghost" wire:click="dismissSecret">Tutup</x-ui.button>
                </div>
            </div>
        </div>
    @endif

    <div class="flex flex-col gap-3 rounded-xl border border-fite-border bg-white p-4 sm:flex-row sm:items-end">
        <div class="flex-1">
            <flux:input wire:model.live.debounce.300ms="search" label="Cari" placeholder="Username atau nama" />
        </div>
        <div class="sm:w-44">
            <flux:select wire:model.live="role" label="Peran">
                <flux:select.option value="">Semua</flux:select.option>
                @foreach ($roles as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="sm:w-44">
            <flux:select wire:model.live="programId" label="Prodi">
                <flux:select.option value="">Semua</flux:select.option>
                @foreach ($programs as $p)
                    <flux:select.option value="{{ $p->id }}">{{ $p->code }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <x-ui.button icon="plus" wire:click="openCreate">Buat akun</x-ui.button>
    </div>

    <x-ui.table
        :headers="['Pengguna', 'Peran', 'Prodi · Kelas', 'Status', '']"
        :empty="$users->isEmpty()"
        empty-title="Tidak ada akun"
        empty-description="Ubah kata kunci atau filter, atau buat akun baru."
    >
        @foreach ($users as $u)
            <tr wire:key="user-{{ $u->id }}">
                <td>
                    <div class="font-medium text-fite-text">{{ $u->name }}</div>
                    <div class="text-xs text-fite-text-secondary">{{ $u->username }}</div>
                </td>
                <td>{{ $u->account_type->label() }}</td>
                <td>
                    {{ $u->study_program_id ? ($programs->get($u->study_program_id)?->code ?? '—') : '—' }}{{ $u->class ? ' · '.$u->class : '' }}
                </td>
                <td><x-ui.badge-status :status="$u->is_active ? 'aktif' : 'nonaktif'" /></td>
                <td class="text-end">
                    <div class="flex flex-wrap justify-end gap-1">
                        <x-ui.button size="sm" variant="ghost" wire:click="openEdit({{ $u->id }})">Ubah</x-ui.button>
                        <x-ui.button size="sm" variant="ghost" wire:click="openReset({{ $u->id }})">Reset sandi</x-ui.button>
                        @if ($u->id !== $actorId)
                            @if ($u->is_active)
                                <x-ui.button size="sm" variant="ghost" class="text-fite-danger" wire:click="openStatus({{ $u->id }})">Nonaktifkan</x-ui.button>
                            @else
                                <x-ui.button size="sm" variant="ghost" wire:click="openStatus({{ $u->id }})">Aktifkan</x-ui.button>
                            @endif
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:text>Akun dinonaktifkan, tidak dihapus.</flux:text>
        {{ $users->links() }}
    </div>

    {{-- Modal --}}
    @if ($modal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:keydown.escape.window="closeModal">
            <div role="dialog" aria-modal="true" aria-labelledby="akun-modal-title" class="w-full max-w-lg rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-fite-border px-6 py-4">
                    <h2 id="akun-modal-title" class="text-lg font-semibold text-fite-text">
                        @switch($modal)
                            @case('create') Buat akun @break
                            @case('edit') Ubah akun {{ $target?->username }} @break
                            @case('reset') Reset kata sandi {{ $target?->username }}? @break
                            @case('status') {{ $target?->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $target?->username }}? @break
                        @endswitch
                    </h2>
                    <button type="button" wire:click="closeModal" class="rounded p-1 text-fite-text-secondary hover:bg-fite-bg" aria-label="Tutup">
                        <flux:icon name="x-mark" class="size-5" />
                    </button>
                </div>

                @if ($modal === 'create' || $modal === 'edit')
                    <form wire:submit="{{ $modal === 'create' ? 'storeAccount' : 'saveChanges' }}">
                        <div class="space-y-4 px-6 py-5">
                            <flux:input wire:model="username" label="Nama pengguna (NIM/NIP)" placeholder="mis. 11322071"
                                :disabled="$modal === 'edit'" />
                            <flux:input wire:model="name" label="Nama" placeholder="Nama lengkap" />

                            @if ($modal === 'create')
                                <flux:select wire:model.live="roleName" label="Peran">
                                    @foreach ($roles as $value => $label)
                                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                @if ($roleName === 'koordinator')
                                    <flux:text class="text-xs">Satu akun Koordinator TA aktif per prodi. Kata sandi awal tampil sekali setelah akun dibuat.</flux:text>
                                @endif
                            @else
                                <div class="space-y-1">
                                    <flux:input label="Peran" :value="$roles[$roleName] ?? $roleName" disabled />
                                    <flux:text class="text-xs">Peran akun tetap (BR-16). Koordinator TA memakai akun terpisah per prodi; buat lewat Buat akun, bukan dengan mengubah peran akun ini.</flux:text>
                                </div>
                            @endif

                            @if ($roleName !== 'baaf')
                                <flux:select wire:model="studyProgramId" label="Prodi" placeholder="Pilih prodi"
                                    :disabled="$modal === 'edit' && $roleName === 'koordinator'">
                                    @foreach ($programs as $p)
                                        <flux:select.option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                            @else
                                <flux:input label="Prodi" value="— (BAAF tingkat fakultas)" disabled />
                            @endif

                            @if ($roleName === 'mahasiswa')
                                <flux:input wire:model="className" label="Kelas (mahasiswa, opsional)" placeholder="mis. 13IF1" />
                            @endif
                        </div>
                        <div class="flex justify-end gap-2 border-t border-fite-border px-6 py-4">
                            <x-ui.button variant="secondary" wire:click="closeModal">Batal</x-ui.button>
                            <x-ui.button type="submit">{{ $modal === 'create' ? 'Buat akun' : 'Simpan' }}</x-ui.button>
                        </div>
                    </form>
                @elseif ($modal === 'reset')
                    <form wire:submit="resetPassword">
                        <div class="space-y-4 px-6 py-5">
                            <flux:text>{{ $target?->name }} · {{ $target?->account_type->label() }}</flux:text>
                            <flux:select wire:model="identityType" label="Jenis identitas">
                                @foreach ($identityTypes as $value => $label)
                                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:checkbox wire:model="identityVerified" label="Identitas sudah diverifikasi" />
                            <flux:text class="text-xs">Kata sandi sementara tampil sekali dan semua sesi pengguna diakhiri.</flux:text>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-fite-border px-6 py-4">
                            <x-ui.button variant="secondary" wire:click="closeModal">Batal</x-ui.button>
                            <x-ui.button type="submit">Reset</x-ui.button>
                        </div>
                    </form>
                @elseif ($modal === 'status')
                    <div class="px-6 py-5">
                        <flux:text>
                            @if ($target?->is_active)
                                Pemilik tidak dapat login ("Akun Anda tidak aktif. Hubungi BAAF.") dan semua sesinya diakhiri. Data akun tetap tersimpan.
                            @else
                                Pemilik dapat login kembali.
                            @endif
                        </flux:text>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-fite-border px-6 py-4">
                        <x-ui.button variant="secondary" wire:click="closeModal">Batal</x-ui.button>
                        <x-ui.button :variant="$target?->is_active ? 'danger' : 'primary'" wire:click="toggleStatus">
                            {{ $target?->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </x-ui.button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
