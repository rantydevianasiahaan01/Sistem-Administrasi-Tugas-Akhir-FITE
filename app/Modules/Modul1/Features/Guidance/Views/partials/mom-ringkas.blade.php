{{-- Ringkasan MoM di kotak Validasi / Beri umpan balik (12 Des 2026): kelompok, sesi, dan persetujuan pembimbing. --}}
@php use App\Shared\Support\TanggalWib; @endphp
<dl class="grid grid-cols-[110px_1fr] gap-x-4 gap-y-2 rounded-lg bg-[#F8FAFC] px-4 py-3 text-sm">
    <dt class="text-fite-text-secondary">Kelompok</dt>
    <dd class="font-medium text-fite-text">{{ $kelompok }}</dd>
    <dt class="text-fite-text-secondary">Sesi</dt>
    <dd class="text-fite-text">{{ TanggalWib::pendek($m->meeting_date) }} · Bimbingan ke-{{ $m->sequence_number }}</dd>
    <dt class="text-fite-text-secondary">Disetujui</dt>
    <dd class="text-fite-text">{{ $penyetuju }}@if ($m->approved_at) <span class="text-fite-text-secondary">· {{ TanggalWib::singkat($m->approved_at) }}</span>@endif</dd>
</dl>
