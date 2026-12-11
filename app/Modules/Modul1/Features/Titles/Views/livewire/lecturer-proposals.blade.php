<div class="space-y-6">
    {{-- Usulan judul untuk dosen (FR-M03-03). 12 Des 2026: kalimat dipersingkat, "Ambil" → "Setujui", aksi di kaki kartu. --}}
    <x-ui.page-header title="Usulan judul" description="Tinjau proposal kelompok, lalu setujui atau tolak dengan alasan." />

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problems)
        <x-ui.alert variant="danger">{{ implode(' ', $problems) }}</x-ui.alert>
    @endif

    <x-ui.alert variant="info">
        Nama anggota tidak ditampilkan. Usulan dari topik Anda hanya terlihat oleh Anda.
    </x-ui.alert>

    <section class="space-y-3">
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Menunggu tanggapan ({{ $pending->count() }})</h2>

        @if ($pending->isEmpty())
            <x-ui.empty-state title="Tidak ada usulan yang menunggu" description="Usulan baru dari kelompok di prodi Anda akan muncul di sini." />
        @else
            @foreach ($pending as $p)
                @php
                    $kode = $codes[$p->ta_group_id] ?? '—';
                @endphp
                <article wire:key="pending-{{ $p->id }}" class="rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="usulan-{{ $p->id }}">
                    <div class="p-5 sm:p-6">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-md bg-fite-tint px-2 py-0.5 font-mono text-xs font-semibold text-fite-primary">{{ $kode }}</span>
                            @if ($p->topic)
                                <x-ui.badge-status status="x" tone="info">Mengambil topik Anda</x-ui.badge-status>
                            @else
                                <x-ui.badge-status status="x" tone="neutral">Judul sendiri</x-ui.badge-status>
                            @endif
                            <span class="text-xs text-fite-text-secondary">· {{ \App\Shared\Support\TanggalWib::singkat($p->submitted_at) }}</span>
                        </div>
                        <h3 id="usulan-{{ $p->id }}" class="mt-3 break-words text-[17px] font-semibold leading-6 text-fite-text">{{ $p->title }}</h3>
                        <p class="mt-1 text-[13px] text-fite-text-secondary">{{ $p->field }}</p>
                        {{-- Deskripsi dipadatkan, rata kanan-kiri: baris kosong dibuang, 3 baris pertama + "Selengkapnya" / "Ringkas". --}}
                        <div class="mt-3" x-data="{ buka: false, panjang: false }" x-init="$nextTick(() => panjang = $refs.isi.scrollHeight > $refs.isi.clientHeight + 2)">
                            <p x-ref="isi" class="line-clamp-3 whitespace-pre-line break-words text-justify text-sm leading-6 text-fite-text-secondary" x-bind:class="buka && 'line-clamp-none'">{{ preg_replace("/\n\s*\n+/", "\n", trim((string) $p->description)) }}</p>
                            <button type="button" x-show="panjang" x-cloak x-on:click="buka = ! buka" class="mt-1 text-[13px] font-medium text-fite-primary hover:underline"
                                    x-text="buka ? 'Ringkas' : 'Selengkapnya'">Selengkapnya</button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-fite-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="text-fite-text-secondary">Proposal:</span>
                            @if ($p->short_proposal_file_id)
                                <livewire:modul1-files::file-link :file-id="$p->short_proposal_file_id" variant="tautan" :preview="true" :key="'lp-file-'.$p->id" />
                            @else
                                <span class="text-fite-text-secondary">Tidak ada</span>
                            @endif
                        </div>
                        @if ($decliningId !== $p->id)
                            <div class="flex flex-col-reverse gap-2 sm:flex-row">
                                <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="startDecline" wire:click="startDecline({{ $p->id }})">Tolak</x-ui.button>
                                <x-ui.button wire:loading.attr="disabled" wire:target="claim" wire:click="claim({{ $p->id }})"
                                    wire:confirm="Setujui usulan {{ $kode }}? Anda menjadi calon Pembimbing Utama setelah divalidasi Koordinator TA.">Setujui</x-ui.button>
                            </div>
                        @endif
                    </div>

                    @if ($decliningId === $p->id)
                        <form wire:submit="decline" class="space-y-3 border-t border-fite-border bg-fite-bg/60 px-5 py-4 sm:px-6">
                            <flux:textarea wire:model="reason" label="Alasan penolakan" placeholder="mis. Ruang lingkup terlalu luas untuk satu semester." rows="3" required />
                            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <x-ui.button variant="ghost" wire:loading.attr="disabled" wire:target="cancelDecline" wire:click="cancelDecline">Batal</x-ui.button>
                                <x-ui.button type="submit" variant="danger" wire:confirm="Tolak usulan ini? Kelompok akan menerima alasannya.">Tolak usulan</x-ui.button>
                            </div>
                        </form>
                    @endif
                </article>
            @endforeach
        @endif
    </section>

    @if ($claimed->isNotEmpty())
        <section class="space-y-3">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Usulan yang Anda setujui</h2>
            <x-ui.table :headers="['Kelompok', 'Judul', 'Proposal', 'Status']">
                @foreach ($claimed as $p)
                    <tr wire:key="claimed-{{ $p->id }}">
                        <td class="whitespace-nowrap font-mono text-xs font-semibold">{{ $codes[$p->ta_group_id] ?? '—' }}</td>
                        <td>
                            <div class="font-medium">{{ $p->title }}</div>
                            @if ($p->topic)<div class="text-xs text-fite-text-secondary">Topik: {{ $p->topic->title }}</div>@endif
                        </td>
                        <td>
                            @if ($p->short_proposal_file_id)
                                <livewire:modul1-files::file-link :file-id="$p->short_proposal_file_id" variant="tautan" :preview="true" :key="'lc-file-'.$p->id" />
                            @else
                                —
                            @endif
                        </td>
                        <td><x-ui.badge-status :status="$p->status->badge()">{{ $p->status->label() }}</x-ui.badge-status></td>
                    </tr>
                @endforeach
            </x-ui.table>
        </section>
    @endif
</div>
