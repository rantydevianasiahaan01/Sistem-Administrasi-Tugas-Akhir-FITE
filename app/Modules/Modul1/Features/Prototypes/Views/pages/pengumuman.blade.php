{{--
    PROTOTIPE · Figma M12/D13 (daftar pengumuman) dan K18/B12 (Kelola Pengumuman). Data contoh.
    Mahasiswa & Dosen melihat daftar; Koordinator TA & BAAF melihat tabel kelola.
--}}
@php
    $role = \App\Shared\Navigation\CurrentRole::for(auth()->user());
    $kelola = in_array($role, ['koordinator', 'baaf'], true);
    $tone = ['FITE' => 'bg-[#EFF6FF] text-fite-primary-dark', 'Info' => 'bg-[#F1F5F9] text-[#314158]', 'BAAF' => 'bg-[#FFFBEB] text-[#973C00]', 'Koordinator TA' => 'bg-[#ECFEFF] text-[#005F78]'];
    $data = [
        ['FITE', true, 'Pendaftaran peserta TA 2026/2027 dibuka', 'Ajukan pendaftaran dan lengkapi berkas kelayakan sebelum 30 November 2026. Panduan: https://fite.del.ac.id/ta', 'Semua', '16 Nov 2026', '30 Nov 2026', 'BAAF FITE', 'tayang', null],
        ['Koordinator TA', false, 'Pembekalan TA S1TE', 'Pembekalan peserta TA S1TE di Auditorium, Jumat 4 Desember 2026 pukul 09.00 WIB.', 'S1TE', '21 Nov 2026', '20 Des 2026', 'Koordinator TA S1TE', 'tayang', null],
        ['Koordinator TA', false, 'Jadwal seminar proposal Genap 2025/2026', 'Jadwal seminar proposal semester Genap 2025/2026.', 'S1IF', '2 Mei 2026', '30 Jun 2026', 'Koordinator TA S1IF', 'kedaluwarsa', null],
        ['Info', false, 'Panduan penggunaan Sistem Administrasi TA', 'Pelajari tahapan pendaftaran, verifikasi, dan akses ruang kelompok.', 'Semua', '20 Nov 2026', '28 Feb 2027', 'Koordinator TA S1IF', 'tayang', null],
        ['BAAF', false, 'Layanan administrasi dokumen TA', 'Periksa kelengkapan dokumen administrasi melalui layanan BAAF. SOP terlampir.', 'Semua', '22 Nov 2026', '28 Feb 2027', 'BAAF FITE', 'tayang', 'SOP_Layanan_Dokumen_TA.pdf'],
        ['Koordinator TA', false, 'Verifikasi kelayakan dan pemetaan kelompok', 'Pemetaan kelompok hanya dilakukan oleh Koordinator TA untuk mahasiswa yang berstatus Layak.', 'S1IF', '23 Nov 2026', '31 Des 2026', 'Koordinator TA S1IF', 'tayang', null],
    ];
    $milik = $role === 'baaf' ? 'BAAF FITE' : 'Koordinator TA S1IF';
@endphp
<x-layouts::app :title="$kelola ? 'Kelola Pengumuman' : 'Pengumuman'">
    <x-ui.prototype-note />

    @if ($kelola)
        <x-ui.page-header title="Kelola Pengumuman" description="Buat, ubah, sematkan, dan arsipkan pengumuman berlampiran.">
            <x-ui.button>+ Buat pengumuman</x-ui.button>
        </x-ui.page-header>
        <x-ui.field placeholder="Cari pengumuman" class="mb-4 max-w-[320px]" />
        <x-ui.table :headers="['Pengumuman', 'Target', 'Terbit', 'Exp. Date', 'Pembuat', 'Status', '']">
            @foreach ($data as [$kat, $pin, $judul, $isi, $target, $terbit, $exp, $pembuat, $status, $lampiran])
                <tr>
                    <td class="max-w-[260px]">
                        <span class="flex gap-2">
                            <span class="inline-flex h-[22px] items-center rounded-md px-2 text-xs font-semibold {{ $tone[$kat] }}">[{{ $kat }}]</span>
                            @if ($pin) <x-ui.badge-status status="disematkan" /> @endif
                        </span>
                        <p class="mt-2 font-medium">{{ $judul }}</p>
                        @if ($lampiran) <p class="mt-1 text-xs text-fite-text-secondary">Lampiran: {{ $lampiran }}</p> @endif
                    </td>
                    <td>{{ $target }}</td>
                    <td class="text-xs text-fite-text-secondary">{{ $terbit }}</td>
                    <td class="text-xs text-fite-text-secondary">{{ $exp }}</td>
                    <td>{{ $pembuat }}</td>
                    <td><x-ui.badge-status :status="$status" /></td>
                    <td class="whitespace-nowrap">
                        @if ($pembuat === $milik)
                            <x-ui.button size="sm" variant="ghost">Ubah</x-ui.button>
                            <x-ui.button size="sm" variant="ghost">{{ $pin ? 'Lepas sematan' : 'Sematkan' }}</x-ui.button>
                            <x-ui.button size="sm" variant="ghost-danger">Hapus</x-ui.button>
                        @else
                            <span class="text-xs text-fite-text-secondary">Milik {{ $pembuat }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @else
        <x-ui.page-header title="Pengumuman" description="Informasi dari fakultas, BAAF, dan Koordinator TA." />
        <div class="space-y-3">
            @foreach ($data as [$kat, $pin, $judul, $isi, $target, $terbit, $exp, $pembuat, $status, $lampiran])
                @continue($status !== 'tayang')
                <x-ui.card class="p-5">
                    <div class="flex items-start gap-2">
                        <span class="inline-flex h-[22px] items-center rounded-md px-2.5 text-xs font-semibold shadow-fite-card {{ $tone[$kat] }}">[{{ $kat }}]</span>
                        @if ($pin) <x-ui.badge-status status="disematkan" /> @endif
                        @if ($lampiran) <x-ui.badge-status status="lampiran" tone="muted">Lampiran PDF</x-ui.badge-status> @endif
                        <span class="ms-auto text-[12.5px] text-fite-text-secondary">{{ $terbit }}</span>
                    </div>
                    <h3 class="mt-3.5 text-sm font-medium text-fite-text">{{ $judul }}</h3>
                    <p class="mt-2 text-sm text-fite-text-secondary">{{ $isi }}</p>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</x-layouts::app>
