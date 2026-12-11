{{-- F11.3–F11.5: Kelulusan & Surat mahasiswa. Figma M11: menu terkunci sebelum surat terbit; STMS, SKL, arsip & repositori. --}}
@php
    $tanggal = fn ($nilai) => \App\Shared\Support\TanggalWib::tanggal($nilai);
@endphp

<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-6">
    @if ($locked)
        <h1 class="text-2xl font-semibold text-fite-text">Kelulusan &amp; Surat</h1>

        <x-ui.card class="flex flex-col items-center px-6 py-10 text-center">
            <span class="flex size-14 items-center justify-center rounded-full bg-fite-disabled">
                <img src="{{ asset('images/modul2/nilai-akhir/kunci-nonaktif.svg') }}" alt="" class="size-5">
            </span>
            <h2 class="mt-4 text-sm font-semibold text-fite-text">Menu terkunci</h2>
            <p class="mt-1.5 text-sm text-fite-text-secondary">Tersedia setelah surat diterbitkan BAAF.</p>
            <x-ui.button class="mt-5 h-11!" variant="outline" :href="route('m1.dashboard')" wire:navigate>Kembali ke Dashboard</x-ui.button>
        </x-ui.card>
    @else
        <div>
            <h1 class="text-2xl font-semibold text-fite-text">Kelulusan &amp; Surat</h1>
            <p class="mt-1 text-sm text-fite-text-secondary">STMS diterbitkan BAAF dengan tanda tangan digital. SKL diterbitkan Prodi dengan tanda tangan basah atau resmi; BAAF mengunggah pindaian suratnya.</p>
        </div>

        @if ($pesan)
            <x-ui.alert variant="warning">{{ $pesan }}</x-ui.alert>
        @endif

        {{-- Banner status yudisium --}}
        @if ($yudisiumReady)
            <div class="rounded-xl bg-[#F0FDF4] px-6 py-5 text-[#016630]">
                <h2 class="text-base font-semibold">Siap yudisium</h2>
                <p class="mt-1.5 text-sm">SKL telah terbit. Anda dinyatakan lulus Tugas Akhir dan ditandai siap yudisium.</p>
            </div>
        @else
            <div class="rounded-xl bg-fite-tint px-6 py-5 text-fite-primary-dark">
                <h2 class="text-base font-semibold">Belum siap yudisium</h2>
                <p class="mt-1.5 text-sm">SKL terbit bila artefak diterima BAAF, nilai final, dan nilai tiap fase minimal BC.</p>
            </div>
        @endif

        {{-- Kartu STMS --}}
        <x-ui.card class="p-6">
            <div class="flex gap-4">
                <span @class(['flex size-11 shrink-0 items-center justify-center rounded-lg', 'bg-[#F0FDF4] text-[#016630]' => $stms, 'bg-fite-subtle text-fite-text-secondary' => ! $stms])>
                    <flux:icon :name="$stms ? 'check-badge' : 'clock'" variant="outline" class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-semibold text-fite-text">Surat Tanda Telah Menyelesaikan Sidang</h2>
                            <p class="mt-1 text-xs text-fite-text-secondary">Untuk hasil Sidang TA-II minimal Lulus Dengan Perbaikan.</p>
                        </div>
                        @if ($stms)
                            <span class="inline-flex h-6 items-center whitespace-nowrap rounded-full bg-[#F0FDF4] px-2.5 text-xs font-medium text-[#016630]">Terbit · tanda tangan digital</span>
                        @else
                            <span class="inline-flex h-6 items-center whitespace-nowrap rounded-full bg-[#F1F5F9] px-2.5 text-xs font-medium text-[#1E2939]">Belum terbit</span>
                        @endif
                    </div>

                    @if ($stms)
                        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-fite-text-secondary">Nomor</dt>
                                <dd class="mt-1 text-sm text-fite-text">{{ $stms['number'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-fite-text-secondary">Kode verifikasi</dt>
                                <dd class="mt-1 font-mono text-sm text-fite-text">{{ $stms['code'] }}</dd>
                            </div>
                        </dl>
                        <x-ui.button variant="outline" class="mt-4 h-11! px-5" wire:click="lihatPdf('stms')">Lihat PDF</x-ui.button>
                    @endif
                </div>
            </div>
        </x-ui.card>

        {{-- Kartu SKL --}}
        <x-ui.card class="p-6">
            <div class="flex gap-4">
                <span @class(['flex size-11 shrink-0 items-center justify-center rounded-lg', 'bg-[#F0FDF4] text-[#016630]' => $skl, 'bg-fite-subtle text-fite-text-secondary' => ! $skl])>
                    <flux:icon :name="$skl ? 'check-badge' : 'clock'" variant="outline" class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-semibold text-fite-text">Surat Keterangan Lulus Tugas Akhir</h2>
                            <p class="mt-1 text-xs text-fite-text-secondary">Diterbitkan Prodi · tanda tangan basah atau resmi · tanpa angka nilai.</p>
                        </div>
                        @if ($skl)
                            <span class="inline-flex h-6 items-center whitespace-nowrap rounded-full bg-[#F0FDF4] px-2.5 text-xs font-medium text-[#016630]">Terbit · tanda tangan Prodi</span>
                        @else
                            <span class="inline-flex h-6 items-center whitespace-nowrap rounded-full bg-[#F1F5F9] px-2.5 text-xs font-medium text-[#1E2939]">Belum terbit</span>
                        @endif
                    </div>

                    @if ($skl)
                        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-fite-text-secondary">Nomor</dt>
                                <dd class="mt-1 text-sm text-fite-text">{{ $skl['number'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-fite-text-secondary">Kode verifikasi</dt>
                                <dd class="mt-1 font-mono text-sm text-fite-text">{{ $skl['code'] }}</dd>
                            </div>
                        </dl>
                        <x-ui.button variant="outline" class="mt-4 h-11! px-5" wire:click="lihatPdf('skl')">Lihat PDF</x-ui.button>
                    @endif
                </div>
            </div>
        </x-ui.card>

        {{-- Arsip & repositori --}}
        <x-ui.card class="p-6">
            <h2 class="text-lg font-semibold text-fite-text">Arsip &amp; repositori</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-fite-text-secondary">Arsip digital</dt>
                    <dd class="mt-1 text-sm font-medium text-fite-text">
                        {{ $archive['archivedAt'] ? 'Diarsipkan · '.$tanggal($archive['archivedAt']) : 'Belum diarsipkan' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-fite-text-secondary">Repositori judul &amp; abstrak</dt>
                    <dd class="mt-1 text-sm font-medium text-fite-text">
                        @if ($archive['published'])
                            Terpublikasi di repositori
                        @elseif ($archive['archivedAt'])
                            Menunggu publikasi
                        @else
                            Setelah arsip
                        @endif
                    </dd>
                </div>
            </dl>
        </x-ui.card>
    @endif
</div>
