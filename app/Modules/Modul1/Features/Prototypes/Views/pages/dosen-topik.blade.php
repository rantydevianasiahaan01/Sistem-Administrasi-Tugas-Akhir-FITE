{{-- PROTOTIPE · Figma D11 · Dosen · Topik TA. Data contoh. --}}
<x-layouts::app title="Topik TA Saya">
    <x-ui.prototype-note />
    <x-ui.page-header title="Topik TA Saya" description="Topik yang Anda tawarkan ke mahasiswa; tampil setelah diverifikasi Koordinator TA.">
        <x-ui.button>+ Tambah topik</x-ui.button>
    </x-ui.page-header>

    <x-ui.table :headers="['Judul', 'Bidang', 'Status verifikasi', 'Pengambil', '']">
        <tr>
            <td class="max-w-[300px]"><p class="font-medium">Pencarian Semantik Dokumen Akademik Berbahasa Indonesia</p><p class="mt-1 text-xs text-fite-text-secondary">Mesin pencari berbasis embedding untuk repositori TA dan jurnal FITE.</p></td>
            <td>Information Retrieval</td>
            <td><x-ui.badge-status status="terverifikasi" /></td>
            <td><x-ui.badge-status status="tersedia" /></td>
            <td class="whitespace-nowrap"><x-ui.button size="sm" variant="secondary">Ubah</x-ui.button> <x-ui.button size="sm" variant="ghost">Tutup topik</x-ui.button></td>
        </tr>
        <tr>
            <td class="max-w-[300px]"><p class="font-medium">Chatbot Layanan Perpustakaan IT Del</p><p class="mt-1 text-xs text-fite-text-secondary">Asisten tanya-jawab koleksi perpustakaan berbasis RAG.</p></td>
            <td>Natural Language Processing</td>
            <td><x-ui.badge-status status="menunggu_verifikasi" /></td>
            <td>—</td>
            <td class="whitespace-nowrap"><x-ui.button size="sm" variant="secondary">Ubah</x-ui.button> <x-ui.button size="sm" variant="ghost-danger">Hapus</x-ui.button></td>
        </tr>
    </x-ui.table>
</x-layouts::app>
