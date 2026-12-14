{{-- PROTOTIPE · Figma K06 · Koordinator TA · Penetapan Penguji. Data contoh. --}}
@php
    $rows = [
        ['TAIF-1', 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE', ['Dr. Rosni Panjaitan, M.T.', 'Dr. Tiur Gultom, M.Sc.'], ['Samuel Pardede, S.T., M.Kom.', 'Jaya Santoso, S.Si., M.Si.'], 'dipublikasikan'],
        ['TAIF-7', 'Klasifikasi Berita Hoaks Berbahasa Batak Toba', ['Dr. Rosni Panjaitan, M.T.'], ['Dr. Tiur Gultom, M.Sc.', 'Samuel Pardede, S.T., M.Kom.'], 'dipublikasikan'],
        ['TAIF-8', 'Prediksi Hasil Panen Padi Berbasis Data Cuaca', ['Samuel Pardede, S.T., M.Kom.'], ['Dr. Rosni Panjaitan, M.T.', 'Dr. Tiur Gultom, M.Sc.'], 'dipublikasikan'],
        ['TAIF-9', 'Deteksi Kemiripan Kode Program Tugas Mahasiswa', ['Dr. Tiur Gultom, M.Sc.', 'Samuel Pardede, S.T., M.Kom.'], [], 'belum_ditetapkan'],
        ['TAIF-10', 'Sistem Informasi Inventaris Laboratorium FITE', ['Dr. Tiur Gultom, M.Sc.'], [], 'belum_ditetapkan'],
        ['TAIF-11', 'Optimasi Rute Angkutan Kota Balige', ['Dr. Arnaldo Sinaga, M.T.'], [], 'belum_ditetapkan'],
    ];
@endphp
<x-layouts::app title="Penetapan Penguji">
    <x-ui.prototype-note />
    <x-ui.page-header title="Penetapan Penguji" description="Tetapkan dua dosen penguji untuk setiap kelompok." />

    <x-ui.stepper class="mb-5 max-w-[640px]" :steps="[['label' => 'Pilih kelompok', 'state' => 'current'], ['label' => 'Isi Penguji 1 & 2', 'state' => 'current'], ['label' => 'Publikasikan ke dosen & mahasiswa', 'state' => 'current']]" />

    <div x-data="{ filter: 'semua' }">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <x-ui.pills :pills="['semua' => ['Semua', 6], 'belum' => ['Belum ditetapkan', 3], 'draf' => ['Draf', 0], 'publik' => ['Dipublikasikan', 3]]" />
            <x-ui.field placeholder="Cari kelompok, judul, atau dosen" class="w-full max-w-[260px]" />
        </div>
        <x-ui.table :headers="['Kelompok', 'Judul', 'Pembimbing', 'Penguji', 'Status', '']">
            @foreach ($rows as [$kode, $judul, $pembimbing, $penguji, $status])
                <tr class="align-top">
                    <td class="font-semibold">{{ $kode }}</td>
                    <td class="max-w-[220px]">{{ $judul }}</td>
                    <td class="text-xs">
                        @foreach ($pembimbing as $p)<p @class(['text-fite-text-secondary' => ! $loop->first])>{{ $p }}</p>@endforeach
                    </td>
                    <td class="text-xs">
                        @forelse ($penguji as $i => $p)<p><span class="text-fite-text-secondary">P{{ $i + 1 }}</span> {{ $p }}</p>@empty — @endforelse
                    </td>
                    <td><x-ui.badge-status :status="$status" /></td>
                    <td class="whitespace-nowrap">
                        @if ($status === 'dipublikasikan')
                            <x-ui.button size="sm" variant="secondary">Ubah</x-ui.button> <x-ui.button size="sm" variant="ghost-danger">Batalkan</x-ui.button>
                        @else
                            <x-ui.button size="sm">Tetapkan</x-ui.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        <x-ui.card class="mt-4 px-6 py-4 text-sm font-medium text-fite-text">Belum dapat ditetapkan (4)</x-ui.card>
    </div>
</x-layouts::app>
