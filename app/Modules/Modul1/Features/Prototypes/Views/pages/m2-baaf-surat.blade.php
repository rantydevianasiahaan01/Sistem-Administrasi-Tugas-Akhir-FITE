{{-- PROTOTIPE Modul 2 · Penerbitan Surat (Figma "PERUBAHAN · HTML v6" B07). Route usulan m2.graduation.letters (/kelulusan/surat). --}}
<x-layouts::app title="Penerbitan Surat">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Penerbitan Surat" description="Penerbitan STMS dan Surat Keterangan Lulus TA per kelompok." />
    <div class="space-y-5">
        <x-ui.panel-table title="Menunggu penerbitan surat" description="Kelompok yang sudah menyelesaikan Sidang TA-II."
            :headers="['Kelompok', 'Judul & anggota', 'Kegiatan', 'Status surat', '']" :empty="true" />
        <x-ui.panel-table title="Riwayat penerbitan surat" description="Kelompok yang seluruh suratnya sudah terbit."
            :headers="['Kelompok', 'Judul', 'Kegiatan', 'Waktu', 'Hasil', '']" :empty="true" empty-text="Belum ada riwayat." />
    </div>
</x-layouts::app>
