{{--
    Kotak unggah berkas baku (masukan 8 Des 2026: pemilihan berkas harus jelas, peringatan harus logis).
    Logika di resources/js/unggah-berkas.js. Berkas yang jenisnya salah atau melebihi batas ditolak di peramban
    sebelum diunggah; batas yang ditampilkan = batas dokumen atau batas server, mana yang lebih kecil.

    <x-ui.unggah-berkas model="berkas" accept=".pdf,.docx" :maks-mb="10" label="File Form LA terisi" />
    <x-ui.unggah-berkas model="uploads.{{ $id }}" accept=".pdf" :maks-mb="5" :label="'Unggah '.$nama" ringkas />

    Tombol kirim di luar komponen sebaiknya diberi:
      wire:loading.attr="disabled" wire:target="<model>,<aksi>"   (tidak bisa diklik saat berkas masih diunggah)
      x-bind:disabled="! $wire.$get('<model>')"                    (tidak bisa diklik sebelum berkas siap)
--}}
@props([
    'model',
    'accept' => '.pdf',
    'maksMb' => 10,
    'label' => null,
    'id' => null,
    'bantuan' => null,
    'wajib' => false,
    'ringkas' => false,
    'nonaktif' => false,
])

@php
    use App\Shared\Support\UkuranBerkas;

    $id ??= 'unggah-'.str_replace(['.', '[', ']'], '-', $model);
    $server = UkuranBerkas::batasServerByte();
    $maksByte = (int) min($maksMb * 1024 * 1024, $server);
    $dibatasiServer = $server < $maksMb * 1024 * 1024;
    $jenis = collect(explode(',', $accept))->map(fn ($x) => trim($x))->filter(fn ($x) => str_starts_with($x, '.'))
        ->map(fn ($x) => strtoupper(ltrim($x, '.')))->unique()->implode('/');
    $catatanServer = $dibatasiServer
        ? (app()->isLocal()
            ? 'Server lokal Anda hanya menerima '.UkuranBerkas::batas($server).' (php.ini). Jalankan aplikasi dengan "composer run serve" agar batasnya '.$maksMb.' MB.'
            : 'Batas unggah server '.UkuranBerkas::batas($server).'.')
        : '';
    $galatServer = $errors->first($model);
    $teksMaks = UkuranBerkas::batas($maksByte);
@endphp

<div {{ $attributes->class('w-full') }}
     x-data="unggahBerkas(@js(['model' => $model, 'accept' => $accept, 'maksByte' => $maksByte]))"
     x-on:change.capture="periksa($event)"
     x-on:livewire-upload-start="mulai()" x-on:livewire-upload-progress="progres($event)"
     x-on:livewire-upload-finish="selesai()" x-on:livewire-upload-error="gagal()" x-on:livewire-upload-cancel="kosongkan()">
    @if ($label)
        <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium text-fite-text">
            {{ $label }} @if ($wajib)<span class="text-fite-danger" aria-hidden="true">*</span>@endif
        </label>
    @endif

    {{-- Kosong / gagal: kotak pilih berkas --}}
    <label for="{{ $id }}" x-show="status === 'kosong' || status === 'galat'"
         x-on:dragover.prevent="seret = true" x-on:dragleave.prevent="seret = false" x-on:drop.prevent="jatuhkan($event)"
         x-bind:class="seret ? 'border-fite-primary bg-fite-tint' : (status === 'galat' ? 'border-fite-danger bg-[#FEF2F2]' : 'border-fite-input bg-[#FAFBFD] hover:border-fite-primary hover:bg-fite-tint')"
         @class([
             'flex w-full cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed text-start transition-colors focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-fite-primary',
             'px-3 py-2.5' => $ringkas,
             'flex-col justify-center px-4 py-6 text-center sm:py-7' => ! $ringkas,
             'pointer-events-none opacity-60' => $nonaktif,
         ])>
        <input x-ref="f" id="{{ $id }}" type="file" wire:model="{{ $model }}" accept="{{ $accept }}" class="sr-only"
               @if ($wajib) aria-required="true" @endif @disabled($nonaktif)
               aria-describedby="{{ $id }}-info" @if ($galatServer) aria-invalid="true" @endif>

        <span @class(['flex shrink-0 items-center justify-center rounded-full bg-white text-fite-primary shadow-sm', 'size-9' => $ringkas, 'size-12' => ! $ringkas])>
            <flux:icon.arrow-up-tray @class(['size-4' => $ringkas, 'size-6' => ! $ringkas]) />
        </span>
        <span class="min-w-0 flex-1">
            <span class="block text-sm text-fite-text">
                <span class="font-semibold text-fite-primary">Pilih berkas</span>
                <span class="text-fite-text-secondary">atau seret ke sini</span>
            </span>
            <span id="{{ $id }}-info" class="mt-0.5 block text-xs text-fite-text-secondary">
                {{ $jenis }} · maks. {{ $teksMaks }}@if ($bantuan) · {{ $bantuan }}@endif
            </span>
            @if ($dibatasiServer && app()->isLocal())
                <span class="mt-1 block text-xs text-[#9A6700]">{{ $catatanServer }}</span>
            @endif
        </span>
    </label>

    {{-- Mengunggah / siap: kartu berkas terpilih --}}
    <div x-show="status === 'mengunggah' || status === 'siap'" x-cloak
         class="flex w-full items-center gap-3 rounded-xl border px-3 py-2.5"
         x-bind:class="status === 'siap' ? 'border-[#86C99A] bg-[#F0FAF3]' : 'border-fite-input bg-white'">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-fite-primary shadow-sm">
            <flux:icon.document-text class="size-5" />
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-medium text-fite-text" x-text="nama"></span>
            <span class="block text-xs text-fite-text-secondary">
                <span x-text="ukuran"></span> ·
                <span x-show="status === 'mengunggah'">Mengunggah <span x-text="persen + '%'"></span>…</span>
                <span x-show="status === 'siap'" class="font-semibold text-[#1E7B34]">Siap dikirim</span>
            </span>
            <span x-show="status === 'mengunggah'" class="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-fite-subtle" aria-hidden="true">
                <span class="block h-full rounded-full bg-fite-primary transition-[width]" x-bind:style="'width:' + persen + '%'"></span>
            </span>
        </span>
        <span x-show="status === 'siap'" class="flex shrink-0 items-center gap-1">
            <button type="button" x-on:click="pilih()" class="rounded-md px-2 py-1 text-xs font-semibold text-fite-primary hover:bg-fite-tint">Ganti</button>
            <button type="button" x-on:click="hapus()" class="rounded-md p-1 text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-danger" aria-label="Batalkan berkas terpilih">
                <flux:icon.x-mark class="size-4" />
            </button>
        </span>
    </div>

    <p x-show="status === 'galat'" x-cloak class="mt-1.5 text-sm text-fite-danger" role="alert">
        <span x-text="nama ? nama + ': ' : ''" class="font-medium"></span><span x-text="pesan"></span>
    </p>
    @if ($galatServer)
        <p class="mt-1.5 text-sm text-fite-danger" role="alert" x-show="status !== 'galat'">{{ $galatServer }}</p>
    @endif
    <span class="sr-only" aria-live="polite" x-text="status === 'siap' ? nama + ' siap dikirim' : (status === 'galat' ? pesan : '')"></span>
</div>
