{{--
    Badge status baku. Figma "figma-proyek" > Badge: tinggi 22 px, 12/600, rounded-full,
    padding 3 × 10 px, bayangan tipis; teks status selalu ditulis (tidak hanya warna).

    <x-ui.badge-status status="menunggu" />
    <x-ui.badge-status status="layak">Layak</x-ui.badge-status>
--}}
@props(['status' => 'draf', 'tone' => null, 'dot' => false])

@php
    // Tone: tint latar + teks gelap agar tetap terbaca.
    $tones = [
        'success' => 'bg-[#F0FDF4] text-[#016630]',
        'warning' => 'bg-[#FFFBEB] text-[#973C00]',
        'danger' => 'bg-[#FEF2F2] text-[#9F0712]',
        'neutral' => 'bg-[#E5E7EB] text-[#1E2939]',
        'muted' => 'bg-[#F1F5F9] text-[#314158]',
        'info' => 'bg-[#EFF6FF] text-[#1C398E]',
        'cyan' => 'bg-[#ECFEFF] text-[#005F78]',
        'none' => '', // warna diberikan lewat atribut class
    ];

    $map = [
        'disetujui' => ['success', 'Disetujui'],
        'layak' => ['success', 'Layak'],
        'aktif' => ['success', 'Aktif'],
        'menunggu' => ['warning', 'Menunggu'],
        'dikembalikan' => ['danger', 'Dikembalikan'],
        'perlu_perbaikan' => ['danger', 'Perlu Perbaikan'],
        'tidak_layak' => ['danger', 'Tidak Layak'],
        'ditolak' => ['danger', 'Ditolak'],
        'dibatalkan' => ['neutral', 'Dibatalkan'],
        'draf' => ['neutral', 'Draf'],
        // Kunci status pendaftaran & hasil cek (ta_registrations.status, check_result) — label Figma K02/M02.
        'pending' => ['warning', 'Menunggu Verifikasi'],
        'needs_fix' => ['danger', 'Perlu Perbaikan'],
        'eligible' => ['success', 'Layak'],
        'ineligible' => ['danger', 'Tidak Layak'],
        'met' => ['success', 'Memenuhi'],
        'not_met' => ['danger', 'Tidak Memenuhi'],
        'unchecked' => ['neutral', 'Belum Diperiksa'],
        'grouped' => ['info', 'Berkelompok'],
        'nonaktif' => ['neutral', 'Nonaktif'],
        'menunggu_validasi' => ['info', 'Menunggu Validasi Koordinator'],
        'diproses' => ['info', 'Diproses'],
        'berkelompok' => ['info', 'Berkelompok'],
        'selesai' => ['success', 'Selesai'],
        'berjalan' => ['info', 'Sedang berjalan'],
        'disematkan' => ['muted', 'Disematkan'],
        'memenuhi' => ['success', 'Memenuhi'],
        'tidak_memenuhi' => ['danger', 'Tidak memenuhi'],
        'tayang' => ['success', 'Tayang'],
        'kedaluwarsa' => ['muted', 'Kedaluwarsa'],
        'menunggu_verifikasi' => ['warning', 'Menunggu Verifikasi'],
        'diajukan' => ['warning', 'Diajukan'],
        'dibuka' => ['success', 'Dibuka'],
        'ditutup' => ['muted', 'Ditutup'],
        'tidak_aktif' => ['danger', 'Tidak aktif'],
        'valid' => ['success', 'Valid'],
        'lolos' => ['success', 'Lolos'],
        'terbit' => ['success', 'Terbit'],
        'terverifikasi' => ['success', 'Terverifikasi'],
        'tersedia' => ['success', 'Tersedia'],
        'diambil' => ['info', 'Diambil'],
        'dipublikasikan' => ['success', 'Dipublikasikan'],
        'belum_ditetapkan' => ['warning', 'Belum ditetapkan'],
        'menunggu_koordinator' => ['warning', 'Menunggu Koordinator'],
        'menunggu_validasi_koordinator' => ['warning', 'Menunggu Validasi Koordinator'],
        'tervalidasi' => ['success', 'Tervalidasi'],
        'dalam_batas' => ['success', 'Dalam batas'],
    ];

    [$mappedTone, $label] = $map[$status] ?? ['neutral', str($status)->replace('_', ' ')->ucfirst()];
    $tone ??= $mappedTone; // prop `tone` menimpa warna bawaan status
@endphp

<span {{ $attributes->class('inline-flex h-[22px] items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 text-xs font-semibold leading-4 shadow-fite-card '.($tones[$tone] ?? $tones['neutral'])) }}>
    @if ($dot)<span class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>@endif
    {{ $slot->isEmpty() ? $label : $slot }}
</span>
