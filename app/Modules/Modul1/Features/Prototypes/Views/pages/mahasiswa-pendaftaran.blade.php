{{-- PROTOTIPE · Figma M02 · Mahasiswa · Pendaftaran TA (Status & Riwayat Kelayakan). Data contoh. --}}
@php
    $syarat = [
        ['Jumlah sks lulus', '110 sks', '118', 'transkrip_nadia.pdf'],
        ['IPK', '2.00', '3.42', 'transkrip_nadia.pdf'],
        ['Nilai Perilaku', 'B', 'AB', 'ket_perilaku_nadia_ttd.pdf'],
        ['Sertifikat Bahasa Inggris', 'TOEFL ITP 475 / IELTS 5.5', 'IELTS 6.0', 'ielts_nadia_lengkap.pdf'],
    ];
    $riwayat = [
        ['Keputusan Koordinator TA', 'layak', '26 Nov 2026 · 10.05 WIB · oleh Koordinator TA S1IF', null, true],
        ['Diajukan ulang setelah perbaikan', 'menunggu_verifikasi', '25 Nov 2026 · 08.40 WIB · oleh Nadia Siregar', null, false],
        ['Keputusan Koordinator TA', 'perlu_perbaikan', '24 Nov 2026 · 11.20 WIB · oleh Koordinator TA S1IF',
            ['Bukti Nilai Perilaku belum ditandatangani pejabat Kemahasiswaan dan sertifikat IELTS terpotong pada halaman 2. Unggah ulang kedua berkas secara lengkap.', 'Item ditandai: Nilai Perilaku, Sertifikat Bahasa Inggris'], false],
        ['Pendaftaran diajukan', 'menunggu_verifikasi', '20 Nov 2026 · 09.14 WIB · oleh Nadia Siregar', null, false],
    ];
@endphp
<x-layouts::app title="Pendaftaran TA">
    <x-ui.prototype-note />
    <x-ui.page-header title="Status & Riwayat Kelayakan" description="No. REG-2026-IF-0042 · Periode 2026/2027 Ganjil">
        <x-ui.badge-status status="berkelompok" />
    </x-ui.page-header>

    <div class="space-y-4">
        <x-ui.stepper :steps="[['label' => 'Daftar', 'state' => 'done'], ['label' => 'Verifikasi', 'state' => 'done'], ['label' => 'Layak', 'state' => 'done'], ['label' => 'Dipetakan', 'state' => 'done']]" />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.info-box label="Status" value="Layak" />
            <x-ui.info-box label="Diajukan" value="25 Nov 2026 · 08.40 WIB" />
            <x-ui.info-box label="Diputuskan oleh" value="Koordinator TA S1IF" />
            <x-ui.info-box label="Tanggal keputusan" value="26 Nov 2026 · 10.05 WIB" />
        </div>

        <x-ui.card class="flex flex-wrap items-center gap-3 px-4 py-4">
            <flux:icon.users variant="outline" class="size-5 text-fite-primary" />
            <p class="flex-1 text-sm text-fite-text">Dipetakan ke kelompok <strong>TAIF-1</strong>.</p>
            <x-ui.button variant="secondary" :href="route('m1.kelompok.index')">Masuk Kelompok TA</x-ui.button>
        </x-ui.card>

        <h2 class="pt-4 text-[17px] font-semibold text-fite-text">Hasil cek per syarat</h2>
        <x-ui.table :headers="['Syarat', 'Minimum', 'Isian', 'Bukti', 'Hasil cek']">
            @foreach ($syarat as [$nama, $min, $isi, $file])
                <tr>
                    <td class="font-medium">{{ $nama }}</td>
                    <td class="text-fite-text-secondary">{{ $min }}</td>
                    <td>{{ $isi }}</td>
                    <td>
                        <p>{{ $file }}</p>
                        <p class="mt-1 flex gap-4 text-fite-primary">
                            <span class="inline-flex items-center gap-1"><flux:icon.magnifying-glass variant="micro" class="size-4" /> Pratinjau</span>
                            <span class="inline-flex items-center gap-1"><flux:icon.arrow-down-tray variant="micro" class="size-4" /> Unduh</span>
                        </p>
                    </td>
                    <td><x-ui.badge-status status="memenuhi" /></td>
                </tr>
            @endforeach
        </x-ui.table>

        <h2 class="pt-4 text-[17px] font-semibold text-fite-text">Riwayat keputusan</h2>
        <x-ui.card class="p-6">
            <ol class="space-y-5">
                @foreach ($riwayat as [$judul, $status, $meta, $catatan, $terbaru])
                    <li class="flex gap-3">
                        <span @class(['mt-1 size-3.5 shrink-0 rounded-full', 'bg-fite-primary' => $terbaru, 'border-2 border-fite-input bg-white' => ! $terbaru])></span>
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-fite-text">{{ $judul }} <x-ui.badge-status :status="$status" /></p>
                            <p class="mt-1 text-xs text-fite-text-secondary">{{ $meta }}</p>
                            @if ($catatan)
                                <div class="mt-3 rounded-lg bg-fite-subtle p-3 text-sm text-fite-text">
                                    <p>{{ $catatan[0] }}</p>
                                    <p class="mt-1 text-xs text-fite-text-secondary">{{ $catatan[1] }}</p>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </x-ui.card>
        <p class="text-xs text-fite-text-secondary">Riwayat bersifat tetap (hanya bertambah) dan tidak dapat diubah.</p>
    </div>
</x-layouts::app>
