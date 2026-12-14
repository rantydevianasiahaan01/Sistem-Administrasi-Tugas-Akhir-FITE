{{-- PROTOTIPE Modul 2 · Kunci Nilai (Figma K15), route usulan m2.score-locks.index (/kunci-nilai). --}}
<x-layouts::app title="Kunci Nilai">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Kunci Nilai" description="Nilai terkunci otomatis setelah dikirim penilai, dengan hash integritas SHA-256. Pembukaan kunci hanya oleh Koordinator dengan alasan." />
    <x-ui.table :headers="['Tahap', 'Penilai', 'Nama', 'Status', 'Hash', 'Dikunci']" :empty="true" empty-title="Belum ada nilai terkunci." />
</x-layouts::app>
