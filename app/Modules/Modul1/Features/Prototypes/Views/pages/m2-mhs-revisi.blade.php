{{-- PROTOTIPE Modul 2 · Revisi mahasiswa (HTML v6 #/m2/mhs-revisi), usulan m2.revisions.mine (/revisi-saya). --}}
<x-layouts::app title="Revisi">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Revisi" description="Tanggapi setiap poin revisi wajib, unggah dokumen revisi, lalu kirim ke seluruh penguji dan pembimbing." />
    <x-ui.card class="p-6">
        <x-ui.empty-state icon="clipboard-document-list" title="Belum ada revisi" description="Daftar revisi dibentuk otomatis setelah ketua sidang menyetujui keputusan hasil." class="border-0" />
    </x-ui.card>
</x-layouts::app>
