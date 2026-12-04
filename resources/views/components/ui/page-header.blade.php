{{--
    Judul halaman baku + tombol aksi di kanan.
    <x-ui.page-header title="Kelola Akun" description="Akun mahasiswa, dosen, dan koordinator.">
        <x-ui.button icon="plus">Tambah akun</x-ui.button>
    </x-ui.page-header>
--}}
@props(['title', 'description' => null])

<div {{ $attributes->class('mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="space-y-1">
        <flux:heading size="xl" level="1">{{ $title }}</flux:heading>
        @if ($description)
            <flux:text>{{ $description }}</flux:text>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap gap-2">{{ $slot }}</div>
    @endif
</div>
