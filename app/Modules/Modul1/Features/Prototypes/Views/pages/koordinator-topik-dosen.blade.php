{{-- PROTOTIPE · Figma K04 · Koordinator TA · Verifikasi Topik Dosen. Data contoh. --}}
<x-layouts::app title="Verifikasi Topik Dosen">
    <x-ui.prototype-note />
    <x-ui.page-header title="Verifikasi Topik Dosen" description="Topik yang ditawarkan dosen tampil ke mahasiswa setelah diverifikasi." />

    <div x-data="{ filter: 'menunggu' }">
        <x-ui.pills class="mb-4" :pills="['menunggu' => ['Menunggu', 2], 'terverifikasi' => ['Terverifikasi', 3], 'ditolak' => ['Ditolak', 0], 'semua' => ['Semua', null]]" />
        <x-ui.table :headers="['Topik', 'Dosen', 'Bidang', 'Status', 'Pengambil', '']">
            @foreach ([
                ['Aplikasi Pemantauan Mutu Kode Mahasiswa', 'Analisis statis dan dasbor kualitas kode tugas pemrograman.', 'Dr. Tiur Gultom, M.Sc.', 'Rekayasa Perangkat Lunak'],
                ['Chatbot Layanan Perpustakaan IT Del', 'Asisten tanya-jawab koleksi perpustakaan berbasis RAG.', 'Dr. Rosni Panjaitan, M.T.', 'Natural Language Processing'],
            ] as [$judul, $desk, $dosen, $bidang])
                <tr>
                    <td class="max-w-[260px]"><p class="font-medium">{{ $judul }}</p><p class="mt-1 text-xs text-fite-text-secondary">{{ $desk }}</p></td>
                    <td>{{ $dosen }}</td>
                    <td>{{ $bidang }}</td>
                    <td><x-ui.badge-status status="menunggu_verifikasi" /></td>
                    <td>—</td>
                    <td class="whitespace-nowrap"><x-ui.button size="sm">Verifikasi</x-ui.button> <x-ui.button size="sm" variant="ghost-danger">Tolak</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
    </div>
</x-layouts::app>
