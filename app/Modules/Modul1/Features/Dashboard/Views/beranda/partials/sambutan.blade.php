{{--
    Kepala Beranda (revisi 8 Des 2026): sapaan sesuai waktu WIB, identitas/periode, dan tahap timeline yang sedang
    berjalan beserta sisa harinya (tahap berjalan tidak tampil untuk mahasiswa, 12 Des 2026). Dipakai mahasiswa dan dosen.
    Variabel: $judul, $keterangan, $data (DashboardBuilder).
--}}
@php
    $jam = (int) now('Asia/Jakarta')->format('G');
    $sapaan = match (true) { $jam < 11 => 'Selamat pagi', $jam < 15 => 'Selamat siang', $jam < 18 => 'Selamat sore', default => 'Selamat malam' };
    // Mahasiswa: lencana "Tahap berjalan" dihapus (12 Des 2026); tetap tampil untuk dosen.
    $tahap = ($data['role'] ?? null) === 'mahasiswa' ? null : collect($data['timeline'] ?? [])->firstWhere('status', 'ongoing');
    $sisa = null;
    if ($tahap && $tahap['ends_at']) {
        $sisa = (int) now('Asia/Jakarta')->startOfDay()->diffInDays(\Carbon\CarbonImmutable::parse($tahap['ends_at'])->setTimezone('Asia/Jakarta')->startOfDay(), false);
    }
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

        @if ($tahap)
            <a @if (\Illuminate\Support\Facades\Route::has('m1.timeline.index')) href="{{ route('m1.timeline.index') }}" wire:navigate @endif
               class="group flex items-center gap-3 rounded-xl border border-fite-border bg-fite-subtle/80 px-4 py-2.5 transition hover:border-fite-primary/40 hover:bg-fite-tint">
                <span class="relative flex size-2.5">
                    <span class="absolute inline-flex size-full animate-ping rounded-full bg-fite-primary/40 motion-reduce:animate-none"></span>
                    <span class="relative inline-flex size-2.5 rounded-full bg-fite-primary"></span>
                </span>
                <span class="min-w-0">
                    <span class="block text-[11px] font-medium uppercase tracking-wide text-fite-text-secondary">Tahap berjalan</span>
                    <span class="block max-w-64 truncate text-sm font-semibold text-fite-text">{{ $tahap['name'] }}</span>
                </span>
                @if ($sisa !== null && $sisa >= 0)
                    <span @class(['shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold',
                        'bg-[#FEF2F2] text-[#B91C1C]' => $sisa <= 3,
                        'bg-white text-fite-text-secondary ring-1 ring-fite-border' => $sisa > 3])>
                        {{ $sisa === 0 ? 'berakhir hari ini' : $sisa.' hari lagi' }}
                    </span>
                @endif
            </a>
        @endif
    </div>
</section>
