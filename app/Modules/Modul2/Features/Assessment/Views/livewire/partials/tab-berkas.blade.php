{{-- F08.1 / Tahap 2 F06: Tab "Berkas sidang" pada Ruang Ujian (pratinjau read-only untuk Pembimbing & Penguji). --}}
@if (! $berkasTersedia)
    {{-- Kondisi 1: Belum Ada Pengajuan (Empty State) --}}
    <section class="{{ $kartu }} px-5 py-12 text-center sm:px-8 sm:py-14" aria-labelledby="judul-berkas-kosong">
        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#F1F5F9]">
            <img src="{{ $ikon('berkas') }}" alt="" class="size-5 opacity-75">
        </div>
        <h2 id="judul-berkas-kosong" class="mt-4 text-sm font-semibold leading-5 text-fite-text sm:text-[15px]">
            Berkas sidang belum ada
        </h2>
        <p class="mx-auto mt-1.5 max-w-[540px] text-xs leading-5 text-fite-text-secondary sm:text-[13px]">
            Mahasiswa {{ $group->officialCode }} belum mengajukan {{ $room['stageName'] }}. Berkas sidang baru dapat dilihat dan ditinjau oleh pembimbing dan penguji setelah mahasiswa menekan <strong class="font-semibold text-fite-text-secondary">Ajukan {{ $room['stageName'] }}</strong> beserta berkasnya.
        </p>
    </section>
@elseif ($berkasTerkunci)
    {{-- Kondisi 1b: sudah diajukan, jadwal belum diterbitkan BAAF (AC-F08.1-03) --}}
    <section class="{{ $kartu }} px-5 py-12 text-center sm:px-8 sm:py-14" aria-labelledby="judul-berkas-terkunci">
        <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#F1F5F9]">
            <img src="{{ $ikon('kunci') }}" alt="" class="size-5 opacity-75">
        </div>
        <h2 id="judul-berkas-terkunci" class="mt-4 text-sm font-semibold leading-5 text-fite-text sm:text-[15px]">
            Berkas sidang belum dapat dibuka
        </h2>
        <p class="mx-auto mt-1.5 max-w-[540px] text-xs leading-5 text-fite-text-secondary sm:text-[13px]">
            Mahasiswa {{ $group->officialCode }} sudah mengajukan {{ $room['stageName'] }}. Berkas sidang baru dapat dibuka pembimbing dan penguji setelah BAAF menerbitkan jadwal sidang.
        </p>
    </section>
@else
    {{-- Kondisi 2: Sudah Diajukan (Daftar 7 Berkas Read-Only + Audit Trail) --}}
    @php
        $totalBerkasSidang = count(array_filter($berkasSidang, static fn ($f): bool => $f->isAvailable()));
        $semuaDipratinjau = $totalBerkasSidang > 0 && $jumlahBerkasDipratinjau === $totalBerkasSidang;
    @endphp
    <section class="{{ $kartu }} p-5 sm:p-6" aria-labelledby="judul-berkas-sidang">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="judul-berkas-sidang" class="text-lg font-semibold leading-7 text-fite-text">Berkas sidang</h2>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">
                    Pratinjau setiap berkas sebelum pelaksanaan. Tab ini bertanda ✓ setelah semua berkas dipratinjau.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if (! $semuaDipratinjau && $totalBerkasSidang > 0)
                    <button type="button" wire:click="tandaiSemuaPratinjau" wire:loading.attr="disabled" wire:target="tandaiSemuaPratinjau" class="{{ $tautan }}">
                        <img src="{{ $ikon('centang') }}" alt="" class="size-4">Tandai semua pratinjau
                    </button>
                @endif
                <span @class([
                    $chip,
                    'bg-[#F0FDF4] text-[#166534]' => $semuaDipratinjau,
                    'bg-[#FFFBEB] text-[#92400E]' => ! $semuaDipratinjau,
                ])>
                    {{ $jumlahBerkasDipratinjau }}/{{ $totalBerkasSidang }} dipratinjau
                </span>
            </div>
        </div>

        <div class="mt-4 space-y-2.5">
            @foreach ($berkasSidang as $item)
                <div
                    wire:key="berkas-sidang-{{ $item->key }}"
                    class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3 sm:flex-nowrap"
                >
                    <span @class([
                        'inline-flex size-9 shrink-0 items-center justify-center rounded-[10px]',
                        'bg-[#F0FDF4]' => $item->previewed,
                        'bg-[#F1F5F9]' => ! $item->previewed,
                    ])>
                        <img src="{{ $ikon($item->previewed ? 'centang' : 'berkas') }}" alt="" class="size-5">
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium leading-5 text-fite-text">{{ $item->label }}</p>
                        <p class="mt-0.5 break-all text-xs leading-4 text-fite-text-secondary sm:truncate">
                            {{ $item->subtitle() }}
                        </p>
                    </div>

                    @if (! $item->isAvailable())
                        <span class="{{ $chip }} shrink-0 bg-[#FFFBEB] text-[#92400E]">Belum diunggah</span>
                    @else
                    <button
                        type="button"
                        wire:click="bukaPratinjauBerkasSidang('{{ $item->key }}')"
                        @class([
                            'inline-flex h-[34px] shrink-0 items-center justify-center gap-1.5 rounded-lg px-3 text-[13px] font-semibold text-[#0066CC] transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                            'border border-[#0066CC] bg-white hover:bg-fite-tint' => ! $item->previewed,
                            'border border-fite-border bg-[#F8FAFC] hover:bg-[#E6F0FB]' => $item->previewed,
                        ])
                    >
                        <img src="{{ $ikon('lihat') }}" alt="" class="size-4">
                        <span>{{ $item->previewed ? 'Tinjau ulang' : 'Pratinjau' }}</span>
                    </button>
                    @endif
                </div>
            @endforeach
        </div>

        <p class="mt-3.5 text-xs leading-4 text-fite-text-secondary">
            Setiap pratinjau tercatat di audit trail. Penguji kelompok lain tidak dapat membuka berkas ini.
        </p>
    </section>

    {{-- Modal Pratinjau Berkas Sidang (Read-Only) --}}
    @if ($berkasPratinjauAktif !== null)
        <div
            class="fixed inset-x-0 bottom-0 top-16 z-40 flex items-center justify-center bg-black/45 p-3 sm:p-4 md:top-[72px] lg:left-[260px]"
            wire:keydown.escape.window="tutupPratinjauBerkasSidang"
            wire:click.self="tutupPratinjauBerkasSidang"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="judul-modal-pratinjau-berkas"
                class="flex max-h-[85dvh] w-full max-w-[640px] flex-col overflow-hidden rounded-xl bg-white shadow-xl"
            >
                <div class="flex items-start justify-between gap-3 border-b border-fite-border px-5 py-4">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-[#0066CC]">Pratinjau Berkas Sidang · {{ $room['stageName'] }}</p>
                        <h3 id="judul-modal-pratinjau-berkas" class="mt-0.5 truncate text-base font-semibold leading-6 text-fite-text">
                            {{ $berkasPratinjauAktif->label }}
                        </h3>
                        <p class="mt-0.5 break-all text-xs text-fite-text-secondary">
                            {{ $berkasPratinjauAktif->fileName }} · {{ $berkasPratinjauAktif->sizeLabel }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="tutupPratinjauBerkasSidang"
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-fite-text-secondary transition-colors hover:bg-[#F1F5F9] hover:text-fite-text focus-visible:outline-2 focus-visible:outline-fite-primary"
                        aria-label="Tutup pratinjau berkas"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6L6 18M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-4 overflow-y-auto px-5 py-4">
                    <div class="rounded-lg border border-fite-border bg-[#F8FAFC] px-4 py-3 text-xs leading-5 text-fite-text-secondary">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-fite-text">{{ $group->officialCode }} — {{ $group->currentTitle }}</span>
                            <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-0.5 text-[11px] font-medium text-[#166534]">
                                ✓ Tercatat di audit trail
                            </span>
                        </div>
                        <p class="mt-1">
                            {{ $berkasPratinjauAktif->requirementLabel !== '' ? $berkasPratinjauAktif->requirementLabel.' · ' : '' }}{{ $berkasPratinjauAktif->validationLabel }}
                        </p>
                        @if ($pratinjauBerkasSidangWaktu)
                            <p class="mt-0.5 text-[11px] text-fite-text-secondary">
                                Dipratinjau oleh {{ auth()->user()?->name }} ({{ $roleLabel }}) · {{ $pratinjauBerkasSidangWaktu }}
                            </p>
                        @endif
                    </div>

                    <div class="flex min-h-[220px] flex-col items-center justify-center rounded-lg border border-dashed border-[#CBD5E1] bg-[#FAFBFD] px-5 py-8 text-center">
                        <span class="inline-flex size-12 items-center justify-center rounded-xl bg-[#E6F0FB]">
                            <img src="{{ $ikon('berkas') }}" alt="" class="size-6">
                        </span>
                        <p class="mt-3 break-all text-sm font-semibold text-fite-text">{{ $berkasPratinjauAktif->fileName }}</p>
                        <p class="mt-1 max-w-md text-xs leading-5 text-fite-text-secondary">
                            Pratinjau dokumen {{ $berkasPratinjauAktif->label }} untuk kelompok {{ $group->officialCode }} dalam mode baca saja (read-only).
                        </p>
                        @if ($pratinjauBerkasSidangUrl)
                            <a
                                href="{{ $pratinjauBerkasSidangUrl }}"
                                target="_blank"
                                rel="noopener"
                                class="mt-3 inline-flex h-9 items-center gap-1.5 rounded-lg border border-[#0066CC] bg-white px-3.5 text-xs font-semibold text-[#0066CC] hover:bg-fite-tint"
                            >
                                <img src="{{ $ikon('lihat') }}" alt="" class="size-4">
                                <span>Buka dokumen asli di tab baru</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-fite-border bg-[#F8FAFC] px-5 py-3.5">
                    <p class="text-xs text-fite-text-secondary">
                        Akses baca saja untuk {{ $roleLabel }}.
                    </p>
                    <x-ui.button variant="secondary" wire:click="tutupPratinjauBerkasSidang">Tutup</x-ui.button>
                </div>
            </div>
        </div>
    @endif
@endif
