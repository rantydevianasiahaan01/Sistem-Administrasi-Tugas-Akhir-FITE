{{--
    Koordinator TA · Penetapan Penguji (revisi 9 Des 2026; prototipe HTML v6 #/koor/penguji).
    Filter berangka: Semua · Belum ditetapkan · Draf · Dipublikasikan; pencarian; tabel Kelompok · Judul · Pembimbing ·
    Penguji · Status · Aksi; modal Tetapkan/Ubah (Simpan draf / Publikasikan); bagian "Belum dapat ditetapkan".
--}}
@php
    $filters = ['semua' => 'Semua', 'belum' => 'Belum ditetapkan', 'draf' => 'Draf', 'terbit' => 'Dipublikasikan'];
    $badge = [
        'belum' => ['bg-[#FFF7ED] text-[#B45309] ring-[#FED7AA]', 'bg-[#F59E0B]', 'Belum ditetapkan'],
        'draf' => ['bg-fite-subtle text-fite-text-secondary ring-fite-border', 'bg-fite-text-secondary', 'Draf'],
        'terbit' => ['bg-[#F0FDF4] text-[#15803D] ring-[#BBF7D0]', 'bg-fite-success', 'Dipublikasikan'],
    ];
@endphp
<div class="space-y-6">
    <x-ui.page-header title="Penetapan Penguji" description="Tetapkan dua dosen penguji untuk setiap kelompok. Simpan sebagai draf dulu bila belum final; dosen dan mahasiswa baru melihatnya setelah dipublikasikan." />

    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif
    @if ($problem !== '')<x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>@endif

    <div class="flex flex-wrap items-center gap-3">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Saring status penguji">
            @foreach ($filters as $kunci => $label)
                <button type="button" wire:click="$set('filter', '{{ $kunci }}')" aria-pressed="{{ $filter === $kunci ? 'true' : 'false' }}"
                    @class([
                        'inline-flex min-h-10 items-center gap-2 rounded-full border px-4 text-sm transition focus-visible:outline-2 focus-visible:outline-fite-primary',
                        'border-fite-primary bg-fite-tint font-semibold text-fite-primary-dark' => $filter === $kunci,
                        'border-fite-border bg-white text-fite-text hover:bg-fite-subtle' => $filter !== $kunci,
                    ])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-xs tabular-nums', 'bg-white text-fite-primary' => $filter === $kunci, 'bg-fite-subtle text-fite-text-secondary' => $filter !== $kunci])>{{ $counts[$kunci] }}</span>
                </button>
            @endforeach
        </div>
        <div class="ms-auto w-full sm:w-80">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari kelompok, judul, atau dosen" aria-label="Cari kelompok, judul, atau dosen" />
        </div>
    </div>

    @if ($rows->isEmpty())
        <x-ui.empty-state icon="academic-cap"
            :title="$counts['semua'] === 0 ? 'Belum ada kelompok yang dapat diberi penguji' : 'Tidak ada kelompok yang cocok'"
            :description="$counts['semua'] === 0 ? 'Penguji dapat ditetapkan setelah pembimbing kelompok dipublikasikan.' : 'Ubah filter atau kata pencarian.'" />
    @else
        <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel penetapan penguji, dapat digeser ke samping">
            <table class="w-full min-w-[960px] text-sm" data-no-number>
                <thead class="bg-fite-subtle text-left text-xs font-semibold text-fite-text-secondary">
                    <tr>
                        <th class="px-4 py-3">Kelompok</th>
                        <th class="px-4 py-3">Judul</th>
                        <th class="px-4 py-3">Pembimbing</th>
                        <th class="px-4 py-3">Penguji</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-fite-divider">
                    @foreach ($rows as $r)
                        <tr wire:key="penguji-{{ $r['id'] }}" class="align-top">
                            <td class="whitespace-nowrap px-4 py-4 font-semibold text-fite-text">{{ $r['name'] }}</td>
                            <td class="max-w-72 px-4 py-4 text-fite-text">{{ $r['title'] ?? '—' }}</td>
                            <td class="px-4 py-4">
                                @foreach ($r['supervisors'] as $s)
                                    <p @class(['text-fite-text' => $loop->first, 'text-[13px] text-fite-text-secondary' => ! $loop->first])>{{ $s }}</p>
                                @endforeach
                            </td>
                            <td class="px-4 py-4">
                                @php
                                    $tampil = $r['draft'] ?? $r['published'];
                                @endphp
                                @if ($tampil)
                                    @foreach ($tampil as $i => $nama)
                                        <p class="text-fite-text"><span class="me-1 text-xs font-semibold text-fite-text-secondary">P{{ $i + 1 }}</span>{{ $nama }}</p>
                                    @endforeach
                                    @if ($r['draft'] && $r['published'])
                                        <p class="mt-1 text-xs text-fite-text-secondary">Aktif saat ini: {{ implode(', ', $r['published']) }}</p>
                                    @endif
                                @else
                                    <span class="text-fite-text-secondary">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                @php
                                    [$warna, $titik, $label] = $badge[$r['status']];
                                @endphp
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $warna }}">
                                    <span class="size-1.5 rounded-full {{ $titik }}"></span>{{ $label }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-right">
                                @if ($r['status'] === 'belum')
                                    <x-ui.button size="sm" wire:click="edit({{ $r['id'] }})" wire:loading.attr="disabled" wire:target="edit({{ $r['id'] }})">Tetapkan</x-ui.button>
                                @elseif ($r['status'] === 'draf')
                                    <x-ui.button size="sm" wire:click="publishDraft({{ $r['id'] }})" wire:loading.attr="disabled" wire:target="publishDraft({{ $r['id'] }})"
                                        wire:confirm="Publikasikan penguji {{ $r['name'] }}? Kedua dosen penguji akan diberi tahu.">Publikasikan</x-ui.button>
                                    <x-ui.button size="sm" variant="secondary" wire:click="edit({{ $r['id'] }})" wire:loading.attr="disabled" wire:target="edit({{ $r['id'] }})">Ubah</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" class="!text-fite-danger" wire:click="cancel({{ $r['id'] }})" wire:loading.attr="disabled" wire:target="cancel({{ $r['id'] }})"
                                        wire:confirm="Hapus draf penguji {{ $r['name'] }}?">Hapus draf</x-ui.button>
                                @else
                                    <x-ui.button size="sm" variant="secondary" wire:click="edit({{ $r['id'] }})" wire:loading.attr="disabled" wire:target="edit({{ $r['id'] }})">Ubah</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" class="!text-fite-danger" wire:click="cancel({{ $r['id'] }})" wire:loading.attr="disabled" wire:target="cancel({{ $r['id'] }})"
                                        wire:confirm="Batalkan penetapan penguji {{ $r['name'] }}? Kedua dosen tidak lagi menjadi penguji kelompok ini.">Batalkan</x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <details class="group rounded-xl border border-fite-border bg-white shadow-fite-card">
        <summary class="flex cursor-pointer list-none items-center gap-2 px-5 py-4 text-sm font-semibold text-fite-text">
            <flux:icon.chevron-right class="size-4 text-fite-text-secondary transition group-open:rotate-90" />
            Belum dapat ditetapkan ({{ count($blocked) }})
            <span class="ms-auto text-xs font-normal text-fite-text-secondary">Pembimbing kelompok belum dipublikasikan</span>
        </summary>
        @if ($blocked === [])
            <p class="border-t border-fite-divider px-5 py-4 text-sm text-fite-text-secondary">Semua kelompok sudah dapat diberi penguji.</p>
        @else
            <ul class="divide-y divide-fite-divider border-t border-fite-divider">
                @foreach ($blocked as $b)
                    <li wire:key="blok-{{ $b['id'] }}" class="flex flex-wrap gap-x-4 px-5 py-3 text-sm">
                        <span class="w-24 shrink-0 font-semibold text-fite-text">{{ $b['name'] }}</span>
                        <span class="min-w-0 flex-1 text-fite-text-secondary">{{ $b['title'] ?? 'Belum ada judul yang disetujui' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </details>

    {{-- Modal Tetapkan / Ubah --}}
    <x-ui.modal name="penguji" :title="'Penguji '.($editing['name'] ?? '')">
        @if ($editing)
            <div class="space-y-4">
                <p class="text-fite-text-secondary">{{ $editing['title'] }}</p>
                @if ($editing['supervisors'])
                    <p class="text-xs text-fite-text-secondary">Pembimbing ({{ implode(', ', $editing['supervisors']) }}) tidak dapat menjadi penguji kelompok ini.</p>
                @endif
                <flux:select wire:model="examiner1" label="Penguji 1">
                    <flux:select.option value="">Pilih dosen…</flux:select.option>
                    @foreach ($candidates as $id => $nama)
                        @unless (in_array($id, $editing['supervisor_ids'], true))
                            <flux:select.option value="{{ $id }}">{{ $nama }}</flux:select.option>
                        @endunless
                    @endforeach
                </flux:select>
                <flux:select wire:model="examiner2" label="Penguji 2">
                    <flux:select.option value="">Pilih dosen…</flux:select.option>
                    @foreach ($candidates as $id => $nama)
                        @unless (in_array($id, $editing['supervisor_ids'], true))
                            <flux:select.option value="{{ $id }}">{{ $nama }}</flux:select.option>
                        @endunless
                    @endforeach
                </flux:select>
                @error('examiner1')<x-ui.alert variant="danger">{{ $message }}</x-ui.alert>@enderror
            </div>
        @endif
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'penguji')">Batal</x-ui.button>
            <x-ui.button variant="secondary" wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft,publish">Simpan draf</x-ui.button>
            <x-ui.button wire:click="publish" wire:loading.attr="disabled" wire:target="saveDraft,publish">Publikasikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
