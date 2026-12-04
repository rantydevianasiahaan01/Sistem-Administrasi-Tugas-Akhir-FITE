{{--
    PROTOTIPE Modul 2 · M06 Antrean pengajuan seminar/sidang (m2.submissions.queue, /pengajuan-sidang). Data contoh.
    Rantai: Pembimbing Utama (Surat Siap Maju) → BAAF (kelengkapan berkas) → Koordinator (persetujuan).
--}}
@php
    $role = auth()->user()?->getRoleNames()->first() ?? 'dosen';
    $giliran = ['dosen' => 'Pembimbing', 'baaf' => 'BAAF', 'koordinator' => 'Koordinator'][$role] ?? 'Koordinator';
    $rows = [
        ['TAIF-7', 'Klasifikasi Berita Hoaks Berbahasa Batak Toba', 'Seminar Proposal', '2 Des 2026', 'Pembimbing', 'Dr. Rosni Panjaitan, M.T.'],
        ['TAIF-8', 'Prediksi Hasil Panen Padi Berbasis Data Cuaca', 'Sidang TA-I', '3 Des 2026', 'BAAF', 'Samuel Pardede, M.Kom.'],
        ['TAIF-11', 'Optimasi Rute Angkutan Kota Balige', 'Seminar Proposal', '3 Des 2026', 'Koordinator', 'Dr. Arnaldo Sinaga, M.T.'],
        ['TAIF-4', 'Deteksi Penyakit Daun Kopi dengan CNN', 'Sidang TA-I', '1 Des 2026', 'Koordinator', 'Dr. Tiur Gultom, M.Sc.'],
        ['TAIF-1', 'Sistem Rekomendasi Topik TA Berbasis Kemiripan Semantik', 'Seminar Proposal', '2 Des 2026', 'Selesai', 'Dr. Rosni Panjaitan, M.T.'],
    ];
    $tone = ['Pembimbing' => 'warning', 'BAAF' => 'info', 'Koordinator' => 'cyan', 'Selesai' => 'success'];
@endphp
<x-layouts::app title="Pengajuan Seminar & Sidang">
    <x-ui.prototype-note />
    <x-ui.page-header title="Pengajuan Seminar & Sidang" :description="match ($role) {
        'dosen' => 'Isi Surat Siap Maju untuk kelompok bimbingan Anda sebelum pengajuan diteruskan ke BAAF.',
        'baaf' => 'Periksa kelengkapan berkas pengajuan sebelum diteruskan ke Koordinator TA.',
        default => 'Setujui pengajuan yang sudah dinyatakan siap maju dan berkasnya lengkap.',
    }" />

    <div x-data="{ filter: 'saya' }">
        <x-ui.pills class="mb-4" :pills="['saya' => ['Menunggu '.$giliran, collect($rows)->where(4, $giliran)->count()], 'semua' => ['Semua', count($rows)]]" />

        <x-ui.table :headers="['Kelompok', 'Tahap', 'Diajukan', 'Pembimbing Utama', 'Langkah berjalan', '']">
            @foreach ($rows as [$kel, $judul, $tahap, $tgl, $langkah, $pbu])
                <tr class="align-top" x-show="filter === 'semua' || @js($langkah === $giliran)">
                    <td class="max-w-[300px]"><p class="font-medium">{{ $kel }}</p><p class="text-xs text-fite-text-secondary">{{ $judul }}</p></td>
                    <td class="whitespace-nowrap">{{ $tahap }}</td>
                    <td class="whitespace-nowrap">{{ $tgl }}</td>
                    <td class="text-xs">{{ $pbu }}</td>
                    <td><x-ui.badge-status :tone="$tone[$langkah]">{{ $langkah === 'Selesai' ? 'Disetujui' : 'Menunggu '.$langkah }}</x-ui.badge-status></td>
                    <td class="whitespace-nowrap text-right">
                        @if ($langkah === $giliran)
                            <x-ui.button size="sm">{{ ['dosen' => 'Isi Siap Maju', 'baaf' => 'Periksa berkas'][$role] ?? 'Tinjau' }}</x-ui.button>
                        @else
                            <x-ui.button size="sm" variant="ghost">Detail</x-ui.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </div>

    <x-ui.card class="mt-6 p-5">
        <h2 class="text-[17px] font-semibold text-fite-text">
            {{ ['dosen' => 'Surat Siap Maju · TAIF-7', 'baaf' => 'Kelengkapan berkas · TAIF-8'][$role] ?? 'Persetujuan · TAIF-11' }}
        </h2>
        @if ($role === 'dosen')
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <x-ui.info-box subtle label="Sesi bimbingan sah" value="9 sesi" />
                <x-ui.info-box subtle label="LA mingguan" value="11 / 12 minggu" />
                <x-ui.info-box subtle label="Kemiripan Turnitin" value="14%" />
            </div>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <x-ui.field label="Keputusan" :options="['Siap maju', 'Belum siap']" />
                <x-ui.field label="Mode pelaksanaan" :options="['Luring', 'Daring']" />
                <x-ui.field label="Catatan untuk kelompok" type="textarea" class="md:col-span-2" />
            </div>
            <x-ui.button class="mt-4">Kirim Surat Siap Maju</x-ui.button>
        @elseif ($role === 'baaf')
            <ul class="mt-4 space-y-3 text-sm">
                @foreach ([['Dokumen TA-I (PDF)', true], ['Hasil cek Turnitin', true], ['Surat Siap Maju bertanda tangan', true], ['Rekap MoM bimbingan', false]] as [$d, $ok])
                    <li class="flex items-center justify-between gap-3 border-b border-fite-divider pb-3 last:border-0">
                        <span>{{ $d }}</span>
                        <label class="flex items-center gap-2 text-xs"><input type="checkbox" @checked($ok) class="accent-fite-primary"> Lengkap</label>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 flex gap-3">
                <x-ui.button>Berkas lengkap</x-ui.button>
                <x-ui.button variant="outline">Kembalikan ke kelompok</x-ui.button>
            </div>
        @else
            <p class="mt-2 text-sm text-fite-text-secondary">Siap maju (Dr. Arnaldo Sinaga, M.T., 4 Des) · berkas lengkap (BAAF, 5 Des).</p>
            <div class="mt-4 flex gap-3">
                <x-ui.button>Setujui</x-ui.button>
                <x-ui.button variant="ghost-danger">Tolak dengan catatan</x-ui.button>
            </div>
        @endif
    </x-ui.card>
</x-layouts::app>
