{{-- F11.1: Artefak Akhir mahasiswa. Figma M11: checklist prodi, stepper Unggah → Pembimbing → BAAF → Diterima, modal kirim. --}}
@php
    use App\Modules\Modul2\Features\Graduation\Data\ArtifactStatus;
@endphp

<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-fite-text">Artefak Akhir</h1>
            <p class="mt-1 text-sm text-fite-text-secondary">Unggah artefak sesuai checklist prodi. Pembimbing menyetujui, lalu BAAF memverifikasi per item.</p>
        </div>
    </div>

    {{-- Stepper 4 tahap --}}
    <ol class="flex flex-wrap items-center gap-x-3 gap-y-2" aria-label="Tahap artefak akhir">
        @foreach ($steps as $step)
            <li class="flex items-center gap-2 {{ $loop->last ? '' : 'sm:flex-1' }}" @if ($step['state'] === 'current') aria-current="step" @endif>
                <span @class([
                    'flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                    'bg-fite-success text-white' => $step['state'] === 'done',
                    'bg-fite-primary text-white' => $step['state'] === 'current',
                    'border border-fite-input bg-white text-fite-text-secondary' => $step['state'] === 'todo',
                ])>
                    @if ($step['state'] === 'done')
                        <flux:icon.check variant="micro" class="size-3.5" />
                    @else
                        {{ $step['number'] }}
                    @endif
                </span>
                <span @class(['whitespace-nowrap text-[13px]', 'text-fite-text' => $step['state'] !== 'todo', 'text-fite-text-secondary' => $step['state'] === 'todo'])>{{ $step['label'] }}</span>
                @unless ($loop->last)
                    <span @class(['hidden h-px flex-1 sm:block', 'bg-fite-success' => $step['state'] === 'done', 'bg-fite-border' => $step['state'] !== 'done']) aria-hidden="true"></span>
                @endunless
            </li>
        @endforeach
    </ol>

    @if ($galat)
        <x-ui.alert variant="danger">{{ $galat }}</x-ui.alert>
    @elseif ($pesan)
        <x-ui.alert variant="success">{{ $pesan }}</x-ui.alert>
    @endif

    <x-ui.card class="p-6">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold text-fite-text">Checklist artefak akhir · {{ $programCode }}</h2>
                <p class="mt-1 text-xs text-fite-text-secondary">Item dibaca dari konfigurasi prodi, bukan ditanam di kode</p>
            </div>
            @if ($rows !== [])
                <p class="text-xs text-fite-text-secondary">{{ $uploaded }}/{{ count($rows) }} diunggah</p>
            @endif
        </div>

        @if ($rows === [])
            <div class="mt-5 rounded-lg bg-fite-subtle px-4 py-6 text-center text-sm text-fite-text-secondary">
                Checklist artefak akhir prodi belum dikonfigurasi. Hubungi Koordinator TA.
            </div>
        @else
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-fite-border bg-fite-subtle text-xs text-fite-text-secondary">
                            <th scope="col" class="px-4 py-3 font-normal">Artefak</th>
                            <th scope="col" class="px-4 py-3 font-normal">Berkas</th>
                            <th scope="col" class="px-4 py-3 font-normal">Status</th>
                            @if ($canEdit)
                                <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-b border-fite-border align-top last:border-b-0" wire:key="artefak-{{ $row->item->id }}">
                                <td class="px-4 py-4">
                                    <p class="text-sm text-fite-text">{{ $row->item->name }}@unless ($row->item->isRequired)<span class="text-fite-text-secondary"> (opsional)</span>@endunless</p>
                                    <p class="mt-0.5 text-xs text-fite-text-secondary">{{ $row->item->spec() }}</p>
                                </td>
                                <td class="px-4 py-4 text-xs text-fite-text">
                                    <span class="break-all">{{ $row->content ?? '—' }}</span>
                                    {{-- Temuan demo 39: berkas/tautan yang sudah diunggah dapat ditinjau sebelum dikirim. --}}
                                    @if ($row->fileId)
                                        <div class="mt-1">
                                            <livewire:modul1-files::file-link :file-id="$row->fileId" variant="tautan-pratinjau" label-pratinjau="Lihat" :wire:key="'artefak-berkas-'.$row->fileId" />
                                        </div>
                                    @elseif ($row->item->isLink() && $row->content && preg_match('#^https?://#i', $row->content))
                                        <a href="{{ $row->content }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center gap-1.5 rounded-md px-1.5 py-1 text-sm font-medium text-fite-primary hover:bg-fite-tint">
                                            <flux:icon.arrow-top-right-on-square variant="outline" class="size-4" /> Buka tautan
                                        </a>
                                    @endif
                                    @if ($row->note)
                                        <p class="mt-1 text-xs text-[#9F0712]">Catatan: {{ $row->note }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex h-6 items-center whitespace-nowrap rounded-full px-2.5 text-xs font-medium {{ $row->status->pillClass() }}">{{ $row->status->label() }}</span>
                                </td>
                                @if ($canEdit)
                                    <td class="px-4 py-3">
                                        @if ($row->status->editable())
                                            <div class="flex items-center gap-4">
                                                @php $label = $row->status === ArtifactStatus::NotUploaded ? 'Unggah' : ($row->status === ArtifactStatus::NeedsFix ? 'Unggah ulang' : 'Ganti'); @endphp
                                                @if ($row->item->isLink())
                                                    <x-ui.button variant="outline" size="sm" class="h-8! px-3" wire:click="bukaTautan({{ $row->item->id }})">{{ $label }}</x-ui.button>
                                                @else
                                                    <label class="inline-flex h-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-fite-primary bg-white px-3 text-sm font-semibold text-fite-primary hover:bg-fite-tint focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-fite-primary">
                                                        <span wire:loading.remove wire:target="berkas.{{ $row->item->id }}">{{ $label }}</span>
                                                        <span wire:loading wire:target="berkas.{{ $row->item->id }}">Mengunggah…</span>
                                                        <input type="file" class="sr-only" accept="{{ $row->item->accept() }}" wire:model="berkas.{{ $row->item->id }}" aria-label="{{ $label }} {{ $row->item->name }}">
                                                    </label>
                                                @endif
                                            </div>
                                            @error('berkas.'.$row->item->id)
                                                <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    @if ($canEdit && $rows !== [])
        <div class="flex flex-wrap items-center gap-4">
            <x-ui.button class="h-11! px-5" icon="paper-airplane" wire:click="mintaKirim" :disabled="$missing > 0">Kirim ke pembimbing</x-ui.button>
            <p class="text-sm text-fite-text-secondary">{{ $missing > 0 ? "Lengkapi $missing item lagi." : 'Semua item lengkap.' }}</p>
        </div>
    @endif

    {{-- Modal tautan (butir bertipe tautan, mis. Video demo sistem) --}}
    @if ($linkItem)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Tautan {{ $linkItem->name }}">
            <div class="absolute inset-0 bg-[#0F172A]/45" wire:click="tutupTautan"></div>
            <form wire:submit="simpanTautan" class="relative w-full max-w-[520px] rounded-xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-semibold text-fite-text">{{ $linkItem->name }}</h2>
                <p class="mt-1 text-sm text-fite-text-secondary">Tempel tautan ({{ $linkItem->spec() }}).</p>
                <input type="url" wire:model="tautan" placeholder="https://" class="mt-4 h-10 w-full rounded-lg border border-fite-input px-3 text-sm focus:border-fite-primary focus:outline-none" aria-label="Tautan">
                @error('tautan')
                    <p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>
                @enderror
                <div class="mt-5 flex justify-end gap-3 border-t border-fite-divider pt-4">
                    <x-ui.button variant="outline" class="h-11! px-6" wire:click="tutupTautan">Batal</x-ui.button>
                    <x-ui.button type="submit" class="h-11! px-6">Simpan</x-ui.button>
                </div>
            </form>
        </div>
    @endif

    {{-- Modal konfirmasi kirim (Figma M11 "Kirim artefak ke pembimbing?") --}}
    @if ($konfirmasi)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Kirim artefak ke pembimbing?">
            <div class="absolute inset-0 bg-[#0F172A]/45" wire:click="batalKirim"></div>
            <div class="relative w-full max-w-[520px] rounded-xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-semibold text-fite-text">Kirim artefak ke pembimbing?</h2>
                <p class="mt-2 text-sm text-fite-text-secondary">Pembimbing 1 memeriksa, lalu BAAF memverifikasi per item.</p>
                <div class="mt-5 flex justify-end gap-3 border-t border-fite-divider pt-4">
                    <x-ui.button variant="outline" class="h-11! px-6" wire:click="batalKirim">Batal</x-ui.button>
                    <x-ui.button class="h-11! px-6" wire:click="kirim" wire:loading.attr="disabled">Kirim</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
