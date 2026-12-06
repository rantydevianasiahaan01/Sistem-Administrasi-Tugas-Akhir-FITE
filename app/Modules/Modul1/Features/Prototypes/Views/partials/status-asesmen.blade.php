{{-- Lencana status asesmen kelompok (Figma K11/K14). --}}
@php($tone = match ($status) {
    'Siap diajukan' => 'muted',
    'Menunggu Pembimbing', 'Menunggu Approval Koordinator' => 'warning',
    'Revisi' => 'danger',
    'Terjadwal' => 'cyan',
    default => 'muted',
})
<x-ui.badge-status :tone="$tone">{{ $status }}</x-ui.badge-status>
