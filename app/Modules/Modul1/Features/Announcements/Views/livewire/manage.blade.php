{{-- Kelola Pengumuman (Figma K18/B12). --}}
<div class="space-y-6">
    <x-ui.page-header title="Kelola Pengumuman" description="Buat, ubah, sematkan, dan hapus pengumuman berlampiran. Pengumuman langsung tayang sampai Exp. Date.">
        @unless ($showForm)
            <x-ui.button wire:click="create">+ Buat pengumuman</x-ui.button>
        @endunless
    </x-ui.page-header>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($showForm)
        <x-ui.card class="p-6">
            <h2 class="text-[17px] font-semibold text-fite-text">{{ $editingId ? 'Ubah pengumuman' : 'Pengumuman baru' }}</h2>

            <form wire:submit="save" class="mt-5 grid gap-5 lg:grid-cols-2">
                <flux:select wire:model="category" label="Kategori">
                    @foreach ($categories as $c)
                        <flux:select.option value="{{ $c->value }}">[{{ $c->label() }}]</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="expiresAt" type="date" label="Exp. Date (tayang sampai)" />

                <div class="lg:col-span-2">
                    <flux:input wire:model="title" label="Judul" placeholder="Contoh: Pendaftaran peserta TA 2026/2027 dibuka" />
                </div>

                <div class="lg:col-span-2">
                    <flux:textarea wire:model="content" label="Isi pengumuman" rows="5" placeholder="Tulis informasi lengkap: apa, kapan, di mana, dan apa yang harus dilakukan." />
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-fite-text">Target pembaca</p>
                    <label class="flex items-center gap-2 text-sm"><input type="radio" wire:model.live="targetType" value="all" class="accent-fite-primary"> Semua prodi</label>
                    <label class="flex items-center gap-2 text-sm"><input type="radio" wire:model.live="targetType" value="program" class="accent-fite-primary"> Prodi tertentu</label>
                    @if ($targetType === 'program')
                        <div class="ms-6 flex flex-wrap gap-x-5 gap-y-2 pt-1">
                            @foreach ($targetPrograms as $p)
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="programIds" value="{{ $p->id }}" class="accent-fite-primary"> {{ $p->code }}</label>
                            @endforeach
                        </div>
                    @endif
                    @error('programIds') <p class="text-xs text-fite-danger">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-medium text-fite-text">Lampiran PDF (opsional)</p>
                    <input type="file" wire:model="attachment" accept="application/pdf" class="block w-full text-sm text-fite-text-secondary file:me-3 file:rounded-lg file:border file:border-fite-input file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold file:text-fite-text hover:file:bg-fite-subtle">
                    <p class="text-xs text-fite-text-secondary">PDF · maks. 10 MB{{ $editingId ? ' · unggah baru untuk mengganti lampiran lama' : '' }}</p>
                    <div wire:loading wire:target="attachment" class="text-xs text-fite-primary">Mengunggah…</div>
                    @error('attachment') <p class="text-xs text-fite-danger">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-sm lg:col-span-2"><input type="checkbox" wire:model="pinned" class="size-4 accent-fite-primary"> Sematkan di atas daftar pengumuman</label>

                <div class="flex gap-2 lg:col-span-2">
                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save,attachment">{{ $editingId ? 'Simpan perubahan' : 'Terbitkan' }}</x-ui.button>
                    <x-ui.button variant="secondary" wire:click="cancel">Batal</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @endif

    <div class="max-w-xs">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari pengumuman" aria-label="Cari pengumuman" />
    </div>

    <x-ui.table
        :headers="['Pengumuman', 'Target', 'Terbit', 'Exp. Date', 'Pembuat', 'Status', '']"
        :empty="$items->isEmpty()"
        empty-title="Belum ada pengumuman"
        empty-description="Klik tombol + Buat pengumuman untuk menerbitkan pengumuman pertama."
    >
        @foreach ($items as $a)
            @php($expired = $a->expires_at->lt($today))
            <tr wire:key="a-{{ $a->id }}" class="align-top">
                <td class="max-w-[280px]">
                    <span class="flex flex-wrap gap-2">
                        @include('modul1-announcements::partials.category', ['category' => $a->category])
                        @if ($a->is_pinned) <x-ui.badge-status status="disematkan" /> @endif
                    </span>
                    <p class="mt-2 font-medium">{{ $a->title }}</p>
                    @isset($attachments[$a->id])
                        <div class="mt-1 text-xs"><livewire:modul1-files::file-link :file-id="$attachments[$a->id]['file_id']" :label="'Lampiran: '.$attachments[$a->id]['nama']" :key="'f-'.$a->id.'-'.$attachments[$a->id]['file_id']" /></div>
                    @endisset
                </td>
                <td>{{ $a->target_type === 'all' ? 'Semua' : implode(', ', $programs[$a->id] ?? []) }}</td>
                <td class="whitespace-nowrap text-xs text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::tanggal($a->published_at) }}</td>
                <td class="whitespace-nowrap text-xs text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::tanggal($a->expires_at) }}</td>
                <td>{{ $a->published_place }}</td>
                <td><x-ui.badge-status :status="$expired ? 'kedaluwarsa' : 'tayang'" /></td>
                <td class="whitespace-nowrap">
                    @if ($a->created_by === $me->id)
                        <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $a->id }})">Ubah</x-ui.button>
                        <x-ui.button size="sm" variant="ghost" wire:click="togglePin({{ $a->id }})">{{ $a->is_pinned ? 'Lepas sematan' : 'Sematkan' }}</x-ui.button>
                        <x-ui.button size="sm" variant="ghost-danger" wire:click="delete({{ $a->id }})" wire:confirm="Hapus pengumuman &quot;{{ $a->title }}&quot;? Tindakan ini tidak bisa dibatalkan.">Hapus</x-ui.button>
                    @else
                        <span class="text-xs text-fite-text-secondary">Milik {{ $a->published_place }}</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</div>
