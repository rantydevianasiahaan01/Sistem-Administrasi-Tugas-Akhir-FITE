{{--
    Alert/pesan baku. Otomatis menampilkan flash session('status') / session('error')
    bila dipakai tanpa isi: <x-ui.alert />
    Atau manual: <x-ui.alert variant="danger" heading="Gagal">Pesan...</x-ui.alert>
--}}
@props([
    'variant' => 'info', // info | success | warning | danger
    'heading' => null,
])

@php
    $styles = [
        'info' => ['blue', 'information-circle'],
        'success' => ['green', 'check-circle'],
        'warning' => ['amber', 'exclamation-triangle'],
        'danger' => ['red', 'x-circle'],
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

    [$color, $icon] = $styles[$variant] ?? $styles['info'];
@endphp

@if ($slot->isNotEmpty() || isset($message))
    <flux:callout :color="$color" :icon="$icon" {{ $attributes }}>
        @if ($heading)
            <flux:callout.heading>{{ $heading }}</flux:callout.heading>
        @endif
        <flux:callout.text>{{ $slot->isNotEmpty() ? $slot : $message }}</flux:callout.text>
    </flux:callout>
@endif
