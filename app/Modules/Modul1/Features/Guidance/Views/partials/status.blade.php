{{-- Badge status bimbingan (HTML v6 AP): jadwal, MoM, formulir. --}}
@php
    $map = [
        'sched_pending' => ['warning', 'Menunggu Konfirmasi'], 'confirmed' => ['success', 'Terkonfirmasi'], 'rejected' => ['danger', 'Ditolak'],
        'rescheduled' => ['info', 'Usulan Waktu Lain'], 'pending' => ['warning', 'Menunggu Persetujuan Pembimbing'], 'approved' => ['success', 'Disetujui'], 'validated' => ['success', 'Tervalidasi'],
        'pending_coordinator' => ['info', 'Menunggu Validasi Koordinator'],
        'returned' => ['danger', 'Dikembalikan'], 'cancelled' => ['neutral', 'Dibatalkan Koordinator'], 'form_pending' => ['warning', 'Menunggu Validasi Koordinator'],
        'revision_requested' => ['danger', 'Minta Revisi'], 'not_uploaded' => ['neutral', 'Belum Diunggah'],
    ];
    [$tone, $label] = $map[$s] ?? ['neutral', $s];
@endphp
<x-ui.badge-status status="x" :tone="$tone">{{ $label }}</x-ui.badge-status>
