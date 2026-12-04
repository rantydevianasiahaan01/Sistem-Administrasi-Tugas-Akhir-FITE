@if (auth()->user()?->hasRole('baaf'))
    {{-- BAAF: Figma "PERUBAHAN · HTML v6" --}}
    @include('modul1-prototypes::pages.m2-baaf-ruang-zoom')
@else
{{--
    PROTOTIPE Modul 2 · M07 Jadwal sidang (m2.schedules.index, /jadwal-sidang). Data contoh.
    Mahasiswa: alur Seminar & Sidang kelompoknya. Dosen/Koordinator/BAAF: daftar jadwal sesuai peran.
    Diganti otomatis begitu Kelompok 5 mendaftarkan route m2.schedules.index.
--}}
@php
    $role = auth()->user()?->getRoleNames()->first() ?? 'mahasiswa';
    $jadwal = [
        ['Rab, 16 Des 2026', '09.00–10.30', 'Seminar Proposal', 'TAIF-1', 'Sistem Rekomendasi Topik TA Berbasis Kemiripan Semantik', 'GD 711', 'Luring', 'Dr. Arnaldo Sinaga, M.T.', 'Samuel Pardede, M.Kom.', 'dipublikasikan'],
        ['Rab, 16 Des 2026', '13.00–14.30', 'Seminar Proposal', 'TAIF-2', 'Analisis Sentimen Ulasan Wisata Danau Toba dengan IndoBERT', 'GD 712', 'Luring', 'Dr. Rosni Panjaitan, M.T.', 'Dr. Arnaldo Sinaga, M.T.', 'dipublikasikan'],
        ['Kam, 17 Des 2026', '09.00–10.30', 'Seminar Proposal', 'TAIF-7', 'Klasifikasi Berita Hoaks Berbahasa Batak Toba', 'Zoom', 'Daring', 'Dr. Tiur Gultom, M.Sc.', 'Samuel Pardede, M.Kom.', 'draf'],
        ['Jum, 18 Des 2026', '10.00–11.30', 'Sidang TA-I', 'TAIF-8', 'Prediksi Hasil Panen Padi Berbasis Data Cuaca', 'GD 711', 'Luring', 'Dr. Rosni Panjaitan, M.T.', 'Dr. Tiur Gultom, M.Sc.', 'draf'],
    ];
@endphp
<x-layouts::app title="Seminar & Sidang">
    <x-ui.prototype-note />

    @if ($role === 'mahasiswa')
        <x-ui.page-header title="Seminar & Sidang" description="Pengajuan, jadwal, hasil, dan revisi seminar atau sidang kelompok TAIF-1." />

        <x-ui.card class="mb-6 p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-[17px] font-semibold text-fite-text">Seminar Proposal · TA-I</h2>
                <x-ui.badge-status status="dipublikasikan">Jadwal terbit</x-ui.badge-status>
            </div>
            <x-ui.stepper :steps="[
                ['label' => 'Diajukan', 'state' => 'done'],
                ['label' => 'Siap Maju (Pembimbing)', 'state' => 'done'],
                ['label' => 'Disetujui Koordinator', 'state' => 'done'],
                ['label' => 'Ruang & undangan (BAAF)', 'state' => 'done'],
                ['label' => 'Pelaksanaan', 'state' => 'current'],
                ['label' => 'Revisi', 'state' => 'todo'],
            ]" />
            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.info-box subtle label="Tanggal" value="Rabu, 16 Desember 2026" />
                <x-ui.info-box subtle label="Waktu" value="09.00–10.30 WIB" />
                <x-ui.info-box subtle label="Ruangan" value="GD 711 · Luring" />
                <x-ui.info-box subtle label="Ketua sidang" value="Dr. Arnaldo Sinaga, M.T." />
            </div>
            <div class="mt-4 flex flex-wrap gap-3">
                <x-ui.button icon="document-arrow-down" variant="outline">Unduh undangan</x-ui.button>
                <x-ui.button icon="folder-open" variant="ghost">Berkas yang dikirim ke penguji</x-ui.button>
            </div>
        </x-ui.card>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card class="p-5">
                <h2 class="text-[17px] font-semibold text-fite-text">Syarat pengajuan Sidang TA-I</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ([['Bimbingan sah minimal 8 sesi', '8 / 8', true], ['LA mingguan lengkap', '12 / 12', true], ['Dokumen TA-I + cek Turnitin ≤ 25%', '18%', true], ['Revisi seminar proposal selesai', 'Belum', false]] as [$s, $v, $ok])
                        <li class="flex items-center justify-between gap-3">
                            <span class="flex items-center gap-2 text-fite-text">
                                <flux:icon :icon="$ok ? 'check-circle' : 'x-circle'" variant="solid" @class(['size-5', 'text-fite-success' => $ok, 'text-fite-danger' => ! $ok]) /> {{ $s }}
                            </span>
                            <span class="text-fite-text-secondary">{{ $v }}</span>
                        </li>
                    @endforeach
                </ul>
                <x-ui.button class="mt-5" disabled>Ajukan Sidang TA-I</x-ui.button>
                <p class="mt-2 text-xs text-fite-text-secondary">Tombol aktif setelah semua syarat terpenuhi dan jendela pengajuan dibuka.</p>
            </x-ui.card>

            <x-ui.card class="p-5">
                <h2 class="text-[17px] font-semibold text-fite-text">Riwayat</h2>
                <ol class="mt-4 space-y-4 border-s border-fite-border ps-4 text-sm">
                    @foreach ([['10 Des 2026 14.12', 'Ruang GD 711 ditetapkan & undangan dipublikasikan BAAF'], ['8 Des 2026 09.40', 'Disetujui Koordinator TA'], ['3 Des 2026 16.20', 'Surat Siap Maju diisi Pembimbing Utama'], ['2 Des 2026 10.00', 'Pengajuan dikirim Nadia Siregar']] as [$t, $e])
                        <li><p class="font-medium text-fite-text">{{ $e }}</p><p class="text-xs text-fite-text-secondary">{{ $t }}</p></li>
                    @endforeach
                </ol>
            </x-ui.card>
        </div>
    @else
        <x-ui.page-header title="Jadwal Seminar & Sidang" :description="match ($role) {
            'baaf' => 'Susun jadwal dari pengajuan yang sudah disetujui Koordinator, cek bentrok ruangan dan dosen, lalu publikasikan.',
            'dosen' => 'Jadwal ketika Anda menjadi pembimbing, penguji, atau ketua sidang.',
            default => 'Seluruh jadwal seminar dan sidang prodi pada periode aktif.',
        }">
            @if ($role === 'baaf')
                <x-ui.button icon="plus">Buat jadwal</x-ui.button>
            @endif
        </x-ui.page-header>

        <div class="mb-4 flex flex-wrap items-end gap-3">
            <x-ui.field label="Tahap" :options="['Semua tahap', 'Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II']" class="w-[200px]" />
            <x-ui.field label="Status" :options="['Semua', 'Draf', 'Dipublikasikan', 'Selesai']" class="w-[170px]" />
            <x-ui.field label="Cari" placeholder="Kelompok, judul, atau dosen" class="w-full max-w-[300px]" />
        </div>

        <x-ui.table :headers="['Waktu', 'Tahap', 'Kelompok', 'Tempat', 'Penguji', 'Status', '']">
            @foreach ($jadwal as [$tgl, $jam, $tahap, $kel, $judul, $ruang, $mode, $p1, $p2, $status])
                <tr class="align-top">
                    <td class="whitespace-nowrap"><p class="font-medium">{{ $tgl }}</p><p class="text-xs text-fite-text-secondary">{{ $jam }} WIB</p></td>
                    <td class="whitespace-nowrap">{{ $tahap }}</td>
                    <td class="max-w-[260px]"><p class="font-medium">{{ $kel }}</p><p class="text-xs text-fite-text-secondary">{{ $judul }}</p></td>
                    <td class="whitespace-nowrap">{{ $ruang }}<p class="text-xs text-fite-text-secondary">{{ $mode }}</p></td>
                    <td class="text-xs"><p>{{ $p1 }}</p><p class="text-fite-text-secondary">{{ $p2 }}</p></td>
                    <td><x-ui.badge-status :status="$status" /></td>
                    <td class="whitespace-nowrap text-right">
                        @if ($role === 'baaf' && $status === 'draf')
                            <x-ui.button size="sm">Publikasikan</x-ui.button>
                        @elseif ($role === 'dosen')
                            <x-ui.button size="sm" variant="outline" :href="Route::has('m2.sessions.scores') ? route('m2.sessions.scores', 1) : null">Beri nilai</x-ui.button>
                        @else
                            <x-ui.button size="sm" variant="ghost">Detail</x-ui.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>

        @if ($role === 'baaf')
            <x-ui.alert class="mt-4" variant="warning">Kam, 17 Des 09.00: Samuel Pardede, M.Kom. juga terjadwal di Sidang TAIF-4 (GD 712). Ubah salah satu jadwal sebelum dipublikasikan.</x-ui.alert>
        @endif
    @endif
</x-layouts::app>
@endif
