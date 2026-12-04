{{--
    Alert/pesan baku. Otomatis menampilkan flash session('status') / session('error')
    bila dipakai tanpa isi: <x-ui.alert />
    Atau manual: <x-ui.alert variant="danger" heading="Gagal">Pesan...</x-ui.alert>
    Figma "figma-proyek" > Box pengingat (M01): latar tint, teks 14 px warna gelap senada,
    radius 8 px, tanpa border. Slot `action` untuk tautan di kanan ("Ingatkan nanti").
--}}
@props([
    'variant' => 'info', // info | success | warning | danger
    'heading' => null,
])

@php
    $styles = [
        'info' => ['bg-[#EFF6FF] text-[#1C398E]', 'information-circle'],
        'success' => ['bg-[#F0FDF4] text-[#016630]', 'check-circle'],
        'warning' => ['bg-[#FFFBEB] text-[#7B3306]', 'exclamation-triangle'],
        'danger' => ['bg-[#FEF2F2] text-[#82181A]', 'x-circle'],
    ];

    // Mode otomatis dari flash session.
    if ($slot->isEmpty()) {
        if (session('error')) {
            $variant = 'danger';
            $message = session('error');
        } elseif (session('status')) {
            $variant = 'success';
            $message = session('status');
        }
    }

    [$classes, $icon] = $styles[$variant] ?? $styles['info'];
@endphp

@if ($slot->isNotEmpty() || isset($message))
    <div role="{{ $variant === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class('flex items-start gap-3 rounded-lg px-4 py-3.5 text-sm leading-5 '.$classes) }}>
        <flux:icon :name="$icon" variant="outline" class="mt-px size-5 shrink-0" />
        <div class="min-w-0 flex-1 [&_a]:font-medium [&_a]:underline">
            @if ($heading)
                <p class="font-semibold">{{ $heading }}</p>
            @endif
            <div>{{ $slot->isNotEmpty() ? $slot : $message }}</div>
        </div>
        @isset($action)
            <div class="shrink-0 text-[12.5px] [&_a]:underline [&_button]:underline">{{ $action }}</div>
        @endisset
    </div>
@endif
