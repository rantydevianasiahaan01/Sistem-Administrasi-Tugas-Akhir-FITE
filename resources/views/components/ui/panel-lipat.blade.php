{{--
    Panel lipat (revisi 9 Des 2026): judul panel dengan panah bawah/atas; isi turun saat ditekan.
    Keadaan buka/tutup diingat di peramban per `kunci`. Dipakai ruang kelompok agar semua panel seragam.

    <x-ui.panel-lipat id="panel-fitur-ruang" kunci="ruang-fitur-6" judul="Fitur ruang kelompok" keterangan="10 terbuka" ikon="squares-2x2">
        ...isi...
    </x-ui.panel-lipat>
--}}
@props(['id', 'kunci', 'judul', 'keterangan' => null, 'ikon' => 'squares-2x2'])

<section x-data="{ buka: $persist(false).as({{ \Illuminate\Support\Js::from($kunci) }}) }"
         {{ $attributes->class('overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card') }}>
    <button type="button" x-on:click="buka = ! buka" x-bind:aria-expanded="buka" aria-controls="{{ $id }}"
            class="flex w-full items-center gap-4 px-6 py-4 text-left transition-colors hover:bg-fite-subtle focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-fite-primary">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-fite-nav-active text-fite-primary">
            <flux:icon :name="$ikon" class="size-5" />
        </span>
        <span class="min-w-0 flex-1">
            <span class="block text-[17px] font-semibold leading-[21px] text-fite-heading">{{ $judul }}</span>
            @if ($keterangan)
                <span class="mt-1 block text-[13px] text-fite-text-secondary">{{ $keterangan }}</span>
            @endif
        </span>
        <span class="hidden text-[13px] font-medium text-fite-text-secondary sm:inline" x-text="buka ? 'Tutup' : 'Lihat'">Lihat</span>
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full border border-fite-border text-fite-text-secondary">
            <flux:icon.chevron-down class="size-4" x-show="! buka" />
            <flux:icon.chevron-up class="size-4" x-show="buka" x-cloak />
        </span>
    </button>
    <div id="{{ $id }}" x-show="buka" x-collapse x-cloak>
        <div class="border-t border-fite-border">
            {{ $slot }}
        </div>
    </div>
</section>
