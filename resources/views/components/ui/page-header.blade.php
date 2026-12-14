{{--
    Judul halaman baku + tombol aksi di kanan.
    Figma "figma-proyek" > Box judul halaman: judul 22/600 (#111827, tracking -1%),
    deskripsi 13/400 (#4B5563), garis bawah #E5E7EB, jarak 24 px ke isi.
    <x-ui.page-header title="Kelola Akun" description="Akun mahasiswa, dosen, dan koordinator.">
        <x-ui.button icon="plus">Tambah akun</x-ui.button>
    </x-ui.page-header>
--}}
@props(['title', 'description' => null, 'subjudul' => null])

<div {{ $attributes->class('mb-6 flex flex-col gap-4 border-b border-fite-border pb-5 sm:flex-row sm:items-start sm:justify-between') }}>
    <div class="min-w-0 space-y-1.5">
        <h1 class="text-[22px] font-semibold leading-[27px] tracking-[-0.22px] text-fite-text">{{ $title }}{{ $subjudul ?? '' }}</h1>
        @if ($description)
            <p class="text-[13px] leading-4 text-fite-text-secondary">{{ $description }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex shrink-0 flex-wrap gap-2">{{ $slot }}</div>
    @endif
</div>
