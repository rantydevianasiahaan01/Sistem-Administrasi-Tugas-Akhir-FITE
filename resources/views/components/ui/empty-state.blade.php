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

<div {{ $attributes->class('flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-fite-input bg-white px-6 py-12 text-center') }}>
    <flux:icon :name="$icon" class="size-10 text-fite-text-secondary" />

    <div class="space-y-1">
        <p class="text-[15px] font-semibold text-fite-text">{{ $title }}</p>
        @if ($description)
            <p class="text-[13px] leading-5 text-fite-text-secondary">{{ $description }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="mt-2 flex flex-wrap justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
