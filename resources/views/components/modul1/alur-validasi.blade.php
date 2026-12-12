{{--
    Alur validasi berjenjang (HTML v6 chainLine): Diunggah kelompok → Persetujuan pembimbing → Validasi Koordinator TA.
    Titik hijau = selesai, kuning = sedang menunggu, abu-abu = belum. Dipakai kartu MoM, LA mingguan, dan LA MoM.
--}}
@props(['status', 'pembimbing' => 'Persetujuan Pembimbing 1', 'disetujui' => null, 'divalidasi' => null])
@php
    $pembimbingOk = in_array($status, ['pending_coordinator', 'approved'], true);
    $titik = fn (bool $ok, bool $kini = false) => $ok ? 'bg-fite-success' : ($kini ? 'bg-[#F59E0B]' : 'bg-[#CBD5E1]');
@endphp
<ol {{ $attributes->merge(['class' => 'mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px] text-fite-text']) }} aria-label="Alur validasi">
    <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-full {{ $titik(true) }}" aria-hidden="true"></span>Diunggah kelompok</li>
    <li class="text-fite-text-secondary" aria-hidden="true">→</li>
    <li class="flex items-center gap-1.5">
        <span class="size-2.5 rounded-full {{ $titik($pembimbingOk, $status === 'pending') }}" aria-hidden="true"></span>{{ $pembimbing }}
        @if ($pembimbingOk && $disetujui)<span class="text-xs text-fite-text-secondary">· {{ $disetujui }}</span>@endif
    </li>
    <li class="text-fite-text-secondary" aria-hidden="true">→</li>
    <li class="flex items-center gap-1.5">
        <span class="size-2.5 rounded-full {{ $titik($status === 'approved', $status === 'pending_coordinator') }}" aria-hidden="true"></span>Validasi Koordinator TA
        @if ($status === 'approved' && $divalidasi)<span class="text-xs text-fite-text-secondary">· {{ $divalidasi }}</span>@endif
    </li>
</ol>
