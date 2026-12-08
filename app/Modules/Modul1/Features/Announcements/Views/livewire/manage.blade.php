<div class="space-y-6">
    <x-ui.page-header title="Kelola Pengumuman" description="Buat draf, terbitkan, sematkan, dan lampirkan PDF (maks. 10 MB). Hanya pembuat yang dapat mengubah pengumumannya.">
        @unless ($showForm)
            <x-ui.button icon="plus" wire:loading.attr="disabled" wire:target="create" wire:click="create">Pengumuman baru</x-ui.button>
        @endunless
    </x-ui.page-header>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($showForm)
        <section class="rounded-xl border border-fite-border bg-white p-6">
            <h2 class="text-lg font-semibold text-fite-text">{{ $editingId ? 'Ubah pengumuman' : 'Pengumuman baru' }}</h2>

            <form wire:submit="save" class="mt-4 grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="category" label="Kategori">
                    @foreach ($categories as $key => $label)
                        <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="expiresAt" type="date" min="{{ $today }}" label="Exp. Date (berlaku sampai)" />

                <div class="sm:col-span-2">
                    <flux:input wire:model="title" label="Judul" maxlength="255" />
                </div>
                <div class="sm:col-span-2">
                    <flux:textarea wire:model="body" label="Isi" rows="6" description="Teks biasa; tag HTML dibuang." />
                </div>

                @if ($isCoordinator)
                    <p class="text-sm text-fite-text-secondary sm:col-span-2">Target: prodi Anda.</p>
                @else
                    <flux:radio.group wire:model.live="targetType" label="Target">
                        <flux:radio value="all" label="Semua prodi" />
                        <flux:radio value="program" label="Prodi tertentu" />
                    </flux:radio.group>
                    @if ($targetType === 'program')
                        <flux:checkbox.group wire:model="programIds" label="Prodi">
                            @foreach ($programs as $p)
                                <flux:checkbox value="{{ $p->id }}" label="{{ $p->name }}" />
                            @endforeach
                        </flux:checkbox.group>
                    @endif
                    @error('targetType') <p class="text-sm text-fite-danger sm:col-span-2">{{ $message }}</p> @enderror
                @endif

                <flux:input wire:model="publishedPlace" label="Tempat terbit" placeholder="{{ config('modul1.announcements.default_place') }}" maxlength="100" />
                <div class="flex items-end">
                    <flux:checkbox wire:model="pinned" label="Sematkan di atas" />
                </div>

                <div class="sm:col-span-2">
                    <label for="ann-attachment" class="block text-sm font-medium text-fite-text">Lampiran PDF (opsional, maks. 10 MB, menggantikan lampiran lama)</label>
                    <input id="ann-attachment" type="file" wire:model="attachment" accept="application/pdf,.pdf"
                        class="mt-1 block w-full text-sm text-fite-text file:me-3 file:rounded-lg file:border file:border-fite-primary file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold file:text-fite-primary" />
                    @error('attachment') <p class="mt-1 text-sm text-fite-danger">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="attachment" class="mt-1 text-xs text-fite-text-secondary">Mengunggah…</div>
                </div>

                <div class="flex flex-wrap gap-2 sm:col-span-2">
                    <x-ui.button type="submit" variant="secondary">Simpan draf</x-ui.button>
                    <x-ui.button wire:loading.attr="disabled" wire:target="saveAndPublish" wire:click="saveAndPublish">Simpan &amp; terbitkan</x-ui.button>
                    <x-ui.button variant="ghost" wire:loading.attr="disabled" wire:target="cancel" wire:click="cancel">Batal</x-ui.button>
                </div>
            </form>
        </section>
    @endif

    <x-ui.table
        :headers="['Pengumuman', 'Kategori', 'Status', 'Exp. Date', 'Lampiran', '']"
        :empty="$rows === []"
        empty-title="Belum ada pengumuman"
        empty-description="Pengumuman yang Anda buat akan muncul di sini."
    >
        @foreach ($rows as $p)
            <tr wire:key="manage-{{ $p['id'] }}">
                <td class="font-medium">
                    {{ $p['title'] !== '' ? $p['title'] : '(tanpa judul)' }}
                    @if ($p['is_pinned'])
                        <span class="ms-1 text-xs font-medium text-fite-primary">· Disematkan</span>
                    @endif
                </td>
                <td>{{ $p['category_label'] }}</td>
                <td>
                    @switch($p['status'])
                        @case('draft') <x-ui.badge-status status="draf" /> @break
                        @case('expired') <x-ui.badge-status status="nonaktif">Kedaluwarsa</x-ui.badge-status> @break
                        @default <x-ui.badge-status status="aktif">Terbit</x-ui.badge-status>
                    @endswitch
                </td>
                <td>{{ \App\Shared\Support\TanggalWib::tanggal($p['expires_at']) }}</td>
                <td>
                    @if ($p['attachment'])
                        <span class="text-xs">{{ $p['attachment']['original_name'] }}</span>
                        <button type="button" class="ms-1 text-xs text-fite-danger hover:underline"
                            wire:click="removeAttachment({{ $p['id'] }}, {{ $p['attachment']['file_id'] }})"
                            wire:confirm="Hapus lampiran ini?">Hapus</button>
                    @else
                        <span class="text-fite-text-secondary">—</span>
                    @endif
                </td>
                <td class="text-end">
                    <div class="flex flex-wrap justify-end gap-1">
                        <x-ui.button size="sm" variant="ghost" href="{{ route('m1.announcements.show', $p['id']) }}">Lihat</x-ui.button>
                        <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="edit" wire:click="edit({{ $p['id'] }})">Ubah</x-ui.button>
                        @if ($p['status'] === 'draft')
                            <x-ui.button size="sm" wire:loading.attr="disabled" wire:target="publish" wire:click="publish({{ $p['id'] }})" wire:confirm="Terbitkan pengumuman ini? Penerima mendapat notifikasi.">Terbitkan</x-ui.button>
                        @endif
                        <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="togglePin" wire:click="togglePin({{ $p['id'] }})">{{ $p['is_pinned'] ? 'Lepas sematan' : 'Sematkan' }}</x-ui.button>
                        <x-ui.button size="sm" variant="danger" wire:loading.attr="disabled" wire:target="delete" wire:click="delete({{ $p['id'] }})" wire:confirm="Hapus pengumuman ini?">Hapus</x-ui.button>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    {{ $items->links() }}
</div>
