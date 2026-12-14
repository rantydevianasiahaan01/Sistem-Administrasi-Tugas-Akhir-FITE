{{--
    Figma K03 "Pemetaan Kelompok" (HTML v6 K-13): "Daftar kelompok (n)" (kotak alur 5 langkah dihapus, revisi 9 Des 2026) dengan anggota,
    status, usulan judul, aksi Pratinjau/Buka ruang · Ubah · Hapus; modal K03_01 Buat / K03_03 Ubah / K03_02 Pratinjau.
    Kelompok baru berstatus Draf (belum terlihat anggota) sampai Koordinator TA menekan Publikasikan (12 Des 2026).
--}}
@php
    $usulan = [
        'pending_lecturer' => ['warning', 'Menunggu Dosen'],
        'selected' => ['info', 'Dipilih · Perlu Validasi'],
        'approved' => ['success', 'Disetujui'],
        'rejected' => ['danger', 'Ditolak'],
    ];
@endphp
<div>
    <x-ui.page-header title="Pemetaan Kelompok" description="Bentuk kelompok dari mahasiswa Layak, lalu publikasikan.">
        @if ($canCreate)
            <x-ui.button x-on:click="$dispatch('buka-form-kelompok')">+ Buat kelompok</x-ui.button>
        @endif
    </x-ui.page-header>


    @if ($notice)
        <x-ui.alert variant="success" class="mt-5">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problems)
        <x-ui.alert variant="danger" class="mt-5">
            <ul class="list-disc ps-4">
                @foreach ($problems as $p)
                    <li>{{ $p }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <section id="daftar-kelompok" class="mt-5 scroll-mt-24 overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
        <div class="flex flex-wrap items-center justify-between gap-3 p-5 pb-4">
            <div>
                <h2 class="text-lg font-semibold text-fite-text">Daftar kelompok ({{ $rows->count() }})</h2>
                @if ($canCreate)
                    <p class="mt-0.5 text-xs text-fite-text-secondary">1–{{ $max ?: '∞' }} anggota per kelompok · {{ $available }} mahasiswa Layak belum masuk kelompok</p>
                @endif
            </div>
            <div class="w-[320px] max-w-full">
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari kelompok, nama, atau NIM" aria-label="Cari kelompok, nama, atau NIM" />
            </div>
        </div>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
            <table class="w-full min-w-[920px] text-sm">
                <thead class="bg-fite-subtle text-left text-xs text-fite-text-secondary">
                    <tr>
                        <th class="p-4 font-medium">Kelompok</th>
                        <th class="p-4 font-medium">Anggota</th>
                        <th class="p-4 font-medium">Status</th>
                        <th class="p-4 font-medium">Usulan judul</th>
                        <th class="p-4"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as ['g' => $g, 'p' => $p])
                        @php
                            $terkunci = $p !== null && in_array($p->status, ['selected', 'approved'], true);
                            $siapPublikasi = $p?->status === 'approved' && ! $g->supervisorsPublished;
                            $draf = isset($drafts[$g->id]);
                        @endphp
                        <tr wire:key="group-{{ $g->id }}" class="border-t border-fite-divider align-top">
                            <td class="p-4">
                                <p class="font-semibold text-fite-text">{{ $g->name }}</p>
                                <p class="text-xs text-fite-text-secondary">{{ $g->officialCode }}</p>
                            </td>
                            <td class="max-w-[320px] p-4 text-[13px]">
                                @foreach ($g->members as $m)
                                    <p class="text-fite-text">{{ $m->name }} <span class="text-fite-text-secondary">{{ $m->username }}</span></p>
                                @endforeach
                                <p class="mt-1 text-xs text-fite-text-secondary">{{ count($g->members) }}{{ $max ? '/'.$max : '' }} anggota</p>
                            </td>
                            <td class="p-4">
                                @if ($draf)
                                    <x-ui.badge-status tone="neutral" dot>Draf</x-ui.badge-status>
                                    <p class="mt-1 text-xs text-fite-text-secondary">Belum terlihat oleh anggota</p>
                                @else
                                    <x-ui.badge-status status="dipublikasikan" dot />
                                @endif
                            </td>
                            <td class="p-4">
                                @if ($p)
                                    <x-ui.badge-status :tone="$usulan[$p->status][0] ?? 'neutral'" dot>{{ $usulan[$p->status][1] ?? $p->statusLabel }}</x-ui.badge-status>
                                    @if ($p->status === 'approved')
                                        <p @class(['mt-1 text-xs', 'text-[#15803D]' => $g->supervisorsPublished, 'text-fite-text-secondary' => ! $g->supervisorsPublished])>
                                            {{ $g->supervisorsPublished ? 'Pembimbing dipublikasikan' : 'Pembimbing belum dipublikasikan' }}
                                        </p>
                                    @endif
                                @else
                                    <span class="text-xs text-fite-text-secondary">Belum ada</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap p-4 text-right">
                                <div class="inline-flex items-center gap-1">
                                    @if ($canCreate && $draf)
                                        <x-ui.button size="sm" x-on:click="$dispatch('buka-modal', 'publikasi-kelompok-{{ $g->id }}')">Publikasikan</x-ui.button>
                                    @endif
                                    @if ($canCreate && $siapPublikasi)
                                        <x-ui.button size="sm" x-on:click="$dispatch('buka-modal', 'publikasi-{{ $g->id }}')">Publikasikan pembimbing</x-ui.button>
                                    @endif
                                    @if ($canCreate && $g->supervisorsPublished && Route::has('m1.groups.workspace'))
                                        <x-ui.button size="sm" variant="link" :href="route('m1.groups.workspace', $g->id)" wire:navigate>Buka ruang</x-ui.button>
                                    @else
                                        <x-ui.button size="sm" variant="link" wire:loading.attr="disabled" wire:target="pratinjau" wire:click="pratinjau({{ $g->id }})">Pratinjau</x-ui.button>
                                    @endif
                                    @if ($canCreate)
                                        <x-ui.button size="sm" variant="secondary" :disabled="$terkunci || $g->supervisorsPublished"
                                            :title="$terkunci ? 'Anggota terkunci: usulan judul sudah Dipilih/Disetujui' : ''"
                                            x-on:click="$dispatch('buka-form-kelompok', { id: {{ $g->id }} })">Ubah</x-ui.button>
                                        <x-ui.button size="sm" variant="ghost-danger" :disabled="$p !== null && $p->status !== 'rejected'"
                                            :title="$p !== null && $p->status !== 'rejected' ? 'Kelompok dengan usulan judul aktif tidak dapat dihapus' : ''"
                                            x-on:click="$dispatch('buka-modal', 'hapus-{{ $g->id }}')">Hapus</x-ui.button>
                                    @endif
                                </div>

                                @if ($canCreate)
                                    <div class="text-left whitespace-normal">
                                        <x-ui.modal :name="'hapus-'.$g->id" :title="'Hapus kelompok '.$g->name.'?'">
                                            Kelompok dan susunan anggotanya dihapus. Anggota kembali ke daftar mahasiswa Layak yang belum berkelompok.
                                            <x-slot:footer>
                                                <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'hapus-{{ $g->id }}')">Batal</x-ui.button>
                                                <x-ui.button variant="danger" wire:loading.attr="disabled" wire:target="delete" wire:click="delete({{ $g->id }})" x-on:click="$dispatch('tutup-modal', 'hapus-{{ $g->id }}')">Hapus</x-ui.button>
                                            </x-slot:footer>
                                        </x-ui.modal>
                                        @if ($draf)
                                            <x-ui.modal :name="'publikasi-kelompok-'.$g->id" :title="'Publikasikan kelompok '.$g->name.'?'">
                                                <p>Setelah dipublikasikan, anggota menerima notifikasi, menu Kelompok TA terbuka, dan kelompok dapat mengajukan usulan judul.</p>
                                                <ul class="mt-3 divide-y divide-fite-divider rounded-lg border border-fite-border text-[13px]">
                                                    <li class="px-3 py-2"><b>{{ $g->name }}</b> · {{ $g->officialCode }}</li>
                                                    @foreach ($g->members as $m)
                                                        <li class="px-3 py-2">{{ $m->name }} <span class="text-fite-text-secondary">{{ $m->username }}</span></li>
                                                    @endforeach
                                                </ul>
                                                <x-slot:footer>
                                                    <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'publikasi-kelompok-{{ $g->id }}')">Batal</x-ui.button>
                                                    <x-ui.button wire:loading.attr="disabled" wire:target="publishGroup" wire:click="publishGroup({{ $g->id }})" x-on:click="$dispatch('tutup-modal', 'publikasi-kelompok-{{ $g->id }}')">Publikasikan</x-ui.button>
                                                </x-slot:footer>
                                            </x-ui.modal>
                                        @endif
                                        @if ($siapPublikasi)
                                            <x-ui.modal :name="'publikasi-'.$g->id" :title="'Publikasikan pembimbing '.$g->name.'?'">
                                                <p>Setelah dipublikasikan, pembimbing dan anggota menerima notifikasi, ruang kelompok tahap C terbuka, dan bimbingan dapat dimulai.</p>
                                                <ul class="mt-3 divide-y divide-fite-divider rounded-lg border border-fite-border text-[13px]">
                                                    <li class="px-3 py-2"><b>{{ $g->name }}</b> · {{ $g->currentTitle }}</li>
                                                    @foreach ($assigned[$g->id] ?? [] as $l)
                                                        <li class="px-3 py-2">{{ $l['role'] === 'supervisor_1' ? 'Pembimbing 1' : 'Pembimbing 2' }} · {{ $l['name'] }}</li>
                                                    @endforeach
                                                </ul>
                                                <x-slot:footer>
                                                    <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'publikasi-{{ $g->id }}')">Batal</x-ui.button>
                                                    <x-ui.button wire:loading.attr="disabled" wire:target="publish" wire:click="publish({{ $g->id }})" x-on:click="$dispatch('tutup-modal', 'publikasi-{{ $g->id }}')">Publikasikan</x-ui.button>
                                                </x-slot:footer>
                                            </x-ui.modal>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-10 text-center">
                                <p class="font-medium text-fite-text">{{ trim($search) !== '' ? 'Tidak ada kelompok yang cocok' : 'Belum ada kelompok' }}</p>
                                @if ($canCreate && trim($search) === '')
                                    <x-ui.button class="mt-3" x-on:click="$dispatch('buka-form-kelompok')">+ Buat kelompok</x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- K03_02 Pratinjau kelompok --}}
    @if ($preview)
        @php($g = $preview['g'])
        @php($p = $preview['p'])
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="{{ $g->name }}" x-data x-on:keydown.escape.window="$wire.pratinjau(null)">
            <div class="absolute inset-0 bg-[#0F172A]/45" wire:click="pratinjau(null)"></div>
            <div class="relative w-full max-w-[512px] overflow-hidden rounded-xl bg-white shadow-2xl dark:bg-[#111C2E]">
                <div class="flex items-center justify-between gap-3 border-b border-fite-divider px-6 py-5">
                    <h2 class="text-lg font-semibold text-fite-text">{{ $g->name }} · {{ $g->officialCode }}</h2>
                    <button type="button" wire:click="pratinjau(null)" class="rounded p-1 text-fite-text-secondary hover:bg-fite-subtle" aria-label="Tutup"><flux:icon.x-mark class="size-5" /></button>
                </div>
                <div class="space-y-4 px-6 py-5 text-sm">
                    <div class="flex flex-wrap gap-2">
                        <x-ui.badge-status status="dipublikasikan" dot />
                        <x-ui.badge-status tone="muted">{{ count($g->members) }}{{ $max ? '/'.$max : '' }} anggota</x-ui.badge-status>
                    </div>
                    <div>
                        <p class="mb-2 font-medium text-fite-text">Anggota</p>
                        <ul class="divide-y divide-fite-divider rounded-lg border border-fite-border">
                            @foreach ($g->members as $m)
                                <li class="flex justify-between px-3 py-2"><span>{{ $m->name }}</span><span class="text-xs text-fite-text-secondary">{{ $m->username }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <p class="mb-2 font-medium text-fite-text">Usulan judul</p>
                        @if ($p)
                            <p class="font-medium text-fite-text">{{ $p->title }}</p>
                            <x-ui.badge-status class="mt-1" :tone="$usulan[$p->status][0] ?? 'neutral'" dot>{{ $usulan[$p->status][1] ?? $p->statusLabel }}</x-ui.badge-status>
                            @if ($p->selectedByName)<p class="mt-1 text-xs text-fite-text-secondary">Dipilih {{ $p->selectedByName }}</p>@endif
                        @else
                            <p class="text-fite-text-secondary">Belum ada usulan.</p>
                        @endif
                    </div>
                </div>
                <div class="flex justify-end border-t border-fite-divider px-6 py-3">
                    <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="pratinjau" wire:click="pratinjau(null)">Tutup</x-ui.button>
                </div>
            </div>
        </div>
    @endif

    @if ($canCreate)
        <livewire:modul1-grouping::create-group :modal="true" />
    @endif
</div>
