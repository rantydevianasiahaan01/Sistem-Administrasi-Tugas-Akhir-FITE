{{-- PROTOTIPE Modul 2 · Nilai Tugas Akhir mahasiswa (HTML v6 #/m2/mhs-nilai), m2.final-grades.mine. Data contoh. --}}
<x-layouts::app title="Nilai Tugas Akhir">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Nilai Tugas Akhir" description="Nilai ditampilkan setelah difinalisasi dan dipublikasikan Koordinator (BR-12). Anda melihat nilai huruf dan total tiap fase; rincian per penilai hanya dilihat penilai yang bersangkutan dan Koordinator." />
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ([['TA-I', 'Seminar Proposal + Sidang TA-I', '85,90', 'A'], ['TA-II', 'Seminar Hasil + Sidang TA-II', '—', '—']] as [$f, $isi, $n, $h])
            <x-ui.card class="p-6">
                <p class="text-xs text-fite-text-secondary">Nilai akhir {{ $f }} · {{ $isi }}</p>
                <div class="mt-3 flex items-end gap-3"><span class="text-[28px] font-semibold leading-8 text-fite-text">{{ $n }}</span><x-ui.badge-status :tone="$h === '—' ? 'muted' : 'success'">{{ $h }}</x-ui.badge-status></div>
                <p class="mt-3 text-xs text-fite-text-secondary">Skala nilai huruf S1IF · batas lulus tiap fase: BC (≥ 57)</p>
            </x-ui.card>
        @endforeach
    </div>
    <x-ui.card class="mt-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div><h2 class="text-[15px] font-semibold text-fite-text">Integritas nilai</h2><p class="mt-1 text-xs text-fite-text-secondary">Nilai terkunci saat finalisasi. Hash SHA-256:</p></div>
            <x-ui.button size="sm" variant="secondary" icon="eye">Lihat rekap bertanda tangan</x-ui.button>
        </div>
        <p class="mt-3 break-all rounded-md border border-fite-border bg-fite-subtle px-3 py-2 font-mono text-[11.5px] text-fite-text-secondary">9f2c4a7e1b6d3c08a5e4f1d2b7c9e0a3f6d8b1c4e7a2f5d9c3b6e8a1f4d7c2b5</p>
    </x-ui.card>
</x-layouts::app>
