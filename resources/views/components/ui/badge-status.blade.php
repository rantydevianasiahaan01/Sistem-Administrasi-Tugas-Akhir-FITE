{{--
    Badge status baku. Figma: FITE M1 / 02 · Core components > 02 / Status badges.
    12 px / 500, rounded-full, padding 4 x 10 px, teks status selalu ditulis (tidak hanya warna).

    <x-ui.badge-status status="menunggu" />
    <x-ui.badge-status status="layak">Layak</x-ui.badge-status>
--}}
@props(['status' => 'draf'])

@php
    // Tone: tint latar + teks gelap agar tetap terbaca.
    $tones = [
        'success' => 'bg-[#E6F4EA] text-[#1E7B34]',
        'warning' => 'bg-[#FFF6D6] text-[#8A6100]',
        'danger' => 'bg-[#FDECEE] text-[#B02A37]',
        'neutral' => 'bg-[#EEF0F3] text-[#4B5563]',
        'info' => 'bg-[#E3F5F8] text-[#0F6674]',
    ];

    $map = [
        'disetujui' => ['success', 'Disetujui'],
        'layak' => ['success', 'Layak'],
        'aktif' => ['success', 'Aktif'],
        'menunggu' => ['warning', 'Menunggu'],
        'dikembalikan' => ['danger', 'Dikembalikan'],
        'perlu_perbaikan' => ['danger', 'Perlu perbaikan'],
        'tidak_layak' => ['danger', 'Tidak layak'],
        'ditolak' => ['danger', 'Ditolak'],
        'dibatalkan' => ['neutral', 'Dibatalkan'],
        'draf' => ['neutral', 'Draf'],
        'nonaktif' => ['neutral', 'Nonaktif'],
        'menunggu_validasi' => ['info', 'Menunggu Validasi Koordinator'],
        'diproses' => ['info', 'Diproses'],
    ];

    [$tone, $label] = $map[$status] ?? ['neutral', str($status)->replace('_', ' ')->ucfirst()];
@endphp

<span {{ $attributes->class('inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium leading-4 '.$tones[$tone]) }}>
    {{ $slot->isEmpty() ? $label : $slot }}
</span>
