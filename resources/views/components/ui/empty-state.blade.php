{{--
    State kosong ("Belum ada data").
    Pemakaian:
    <x-ui.empty-state title="Belum ada pendaftaran" description="Pendaftaran yang dikirim mahasiswa akan muncul di sini.">
        <x-ui.button href="#">Buat pendaftaran</x-ui.button>
    </x-ui.empty-state>
--}}
@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => null,
])

<div {{ $attributes->class('flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-fite-border px-6 py-12 text-center') }}>
    <flux:icon :name="$icon" class="size-10 text-fite-text-secondary" />

    <div class="space-y-1">
        <flux:heading size="lg">{{ $title }}</flux:heading>
        @if ($description)
            <flux:text>{{ $description }}</flux:text>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="mt-2 flex flex-wrap justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
