{{-- PROTOTIPE · Figma K10 · Koordinator TA · Validasi Dokumen. Data contoh. --}}
<x-layouts::app title="Validasi Dokumen">
    <x-ui.prototype-note />
    <x-ui.page-header title="Validasi Dokumen" description="Formulir bimbingan dan hasil Turnitin & GenAI menunggu keputusan Anda." />

    <h2 class="mb-3 text-[17px] font-semibold text-fite-text">Formulir bimbingan</h2>
    <x-ui.table :headers="['Kelompok', 'Fase', 'Berkas', 'Status', 'Aksi']">
        <tr>
            <td class="font-semibold">TAIF-1</td>
            <td>TA-I</td>
            <td>Formulir_Bimbingan_TAIF-1_TA1.pdf <span class="ms-2 text-fite-primary">Pratinjau</span> · <span class="text-fite-primary">Unduh</span></td>
            <td><x-ui.badge-status status="disetujui" /></td>
            <td>—</td>
        </tr>
    </x-ui.table>
    <p class="mt-2 text-xs text-fite-text-secondary">Formulir diunggah mahasiswa dari Kelompok TA › Dokumen.</p>

    <hr class="my-8 border-fite-border">

    <h2 class="text-[17px] font-semibold text-fite-text">Turnitin &amp; GenAI</h2>
    <p class="mt-2 mb-4 text-xs text-fite-text-secondary">Proposal TA · batas Turnitin ≤ 20% · GenAI ≤ 10%</p>
    <x-ui.card class="p-5">
        <div class="flex items-center justify-between">
            <h3 class="text-[17px] font-semibold text-fite-text">Hasil pemeriksaan</h3>
            <x-ui.badge-status status="lolos" />
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach ([['Turnitin (similarity)', '12%', 'Turnitin_Proposal_TAIF-1_v3.pdf'], ['Deteksi GenAI', '6%', 'GenAI_Proposal_TAIF-1_v3.pdf']] as [$label, $nilai, $file])
                <div class="rounded-lg bg-fite-subtle p-4">
                    <p class="text-xs text-fite-text-secondary">{{ $label }}</p>
                    <p class="text-xl font-semibold text-fite-text">{{ $nilai }}</p>
                    <x-ui.badge-status status="dalam_batas" />
                    <p class="mt-3 text-sm">{{ $file }}</p>
                    <p class="mt-1 text-sm text-fite-primary">Pratinjau · Unduh</p>
                </div>
            @endforeach
        </div>
        <p class="mt-4 text-xs text-fite-success">Lolos · divalidasi Koordinator TA S1IF · 26 Nov 2026 · 10.20 WIB</p>
        <p class="mt-2 text-xs text-fite-text-secondary">Riwayat validasi (2)</p>
    </x-ui.card>
</x-layouts::app>
