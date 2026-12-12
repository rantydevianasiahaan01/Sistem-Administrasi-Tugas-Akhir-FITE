{{--
    Kepala Beranda (revisi 8 Des 2026): sapaan sesuai waktu WIB dan identitas/periode. Dipakai mahasiswa dan dosen.
    Lencana "Tahap berjalan" dihapus untuk semua peran (12 Des 2026); tahap aktif tetap terlihat di kartu Timeline.
    Variabel: $judul, $keterangan.
--}}
@php
    $jam = (int) now('Asia/Jakarta')->format('G');
    $sapaan = match (true) { $jam < 11 => 'Selamat pagi', $jam < 15 => 'Selamat siang', $jam < 18 => 'Selamat sore', default => 'Selamat malam' };
@endphp

<section class="relative overflow-hidden rounded-2xl border border-fite-border bg-white px-6 py-5 shadow-fite-card sm:px-7">
    {{-- Aksen halus di pojok (bukan gambar): lingkaran tint biru transparan --}}
    <span class="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full bg-fite-primary/[0.06]" aria-hidden="true"></span>
    <span class="pointer-events-none absolute -right-4 top-10 size-24 rounded-full bg-fite-primary/[0.05]" aria-hidden="true"></span>

    <div class="relative flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <p class="text-[13px] font-medium text-fite-primary">{{ $sapaan }},</p>
            <h1 class="mt-0.5 text-[22px] font-semibold leading-7 text-fite-heading">{{ $judul }}</h1>
            <p class="mt-1 text-[13px] text-fite-text-secondary">{{ $keterangan }}</p>
        </div>
    </div>
</section>
