{{-- PROTOTIPE Modul 2 · Pengajuan Seminar/Sidang mahasiswa (HTML v6 #/m2/mhs-ajuan), cadangan m2.submissions.index bila halaman asli F06.1 belum ada. --}}
@php
    $tahapList = ['sempro' => 'Seminar Proposal · aktif', 'ta1' => 'Sidang TA-I', 'semhas' => 'Seminar Hasil', 'ta2' => 'Sidang TA-II'];
    $tahap = array_key_exists((string) request('tahap'), $tahapList) ? (string) request('tahap') : 'sempro';
    $cek = ['Dokumen wajib Seminar Proposal', 'Similarity lolos batas', 'Bimbingan valid cukup', 'Formulir bimbingan TA-I', 'Dosen penguji ditetapkan'];
    $berkas = ['Proposal_TAIF-1_v3.pdf', 'Sempro_LA_MoM_Sempro_TAIF-1.pdf', 'Sempro_Surat_Pernyataan_Siap_Maju_TAIF-1.pdf', 'Sempro_Slide_Presentasi_TAIF-1.pdf', 'Turnitin_Proposal_TAIF-1_v3.pdf', 'GenAI_Proposal_TAIF-1_v3.pdf', 'Formulir_Bimbingan_TAIF-1_TA1.pdf'];
@endphp
<x-layouts::app title="Pengajuan Seminar/Sidang">
    <x-ui.prototype-note />
    <x-ui.page-header class="mb-4! border-b-0! pb-0!" title="Pengajuan Seminar/Sidang" description="Ajukan seminar/sidang untuk tahap yang aktif, lalu pantau statusnya." />
    @include('modul1-prototypes::partials.tahap-tabs', ['tahapList' => $tahapList, 'tahap' => $tahap])

    @if ($tahap !== 'sempro')
        <x-ui.card class="mt-5 p-6"><x-ui.empty-state icon="lock-closed" title="Tahap belum dibuka" description="Tahap ini terbuka setelah tahap sebelumnya selesai." class="border-0" /></x-ui.card>
    @else
        <x-ui.card class="mt-5 p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs text-fite-text-secondary">Tahap aktif · TA-I · Ganjil 2026/2027</p>
                    <h2 class="mt-1 text-[17px] font-semibold text-fite-text">Seminar Proposal</h2>
                    <p class="mt-3 text-xs text-fite-text-secondary">Jadwal pelaksanaan</p>
                    <p class="text-sm text-fite-text">Belum dijadwalkan</p>
                </div>
                <x-ui.badge-status tone="muted">Siap diajukan</x-ui.badge-status>
            </div>
        </x-ui.card>

        <x-ui.alert class="mt-5" variant="success" heading="Siap diajukan · Seminar Proposal">
            Dosen penguji telah ditetapkan Koordinator TA: Penguji 1 Samuel Pardede, S.T., M.Kom. · Penguji 2 Jaya Santoso, S.Si., M.Si. Berkas siap maju sudah lengkap dan seluruh syarat terpenuhi. Periksa berkas di bawah, lalu tekan Ajukan Seminar Proposal.
        </x-ui.alert>

        <x-ui.card class="mt-5 p-6">
            <div class="flex items-center justify-between"><h2 class="text-[15px] font-semibold text-fite-text">Pemeriksaan Otomatis Syarat Maju</h2><x-ui.badge-status tone="success">Lolos</x-ui.badge-status></div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($cek as $c)
                    <div class="flex items-center gap-2 rounded-lg border border-fite-border px-3 py-2.5 text-sm text-fite-text"><flux:icon.check variant="mini" class="size-4 text-fite-success" /> {{ $c }}</div>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card class="mt-5 p-6">
            <h2 class="text-[15px] font-semibold text-fite-text">Berkas yang ikut diajukan</h2>
            <ul class="mt-4 space-y-2">
                @foreach ($berkas as $b)
                    <li class="flex items-center gap-3 rounded-lg border border-fite-border px-4 py-2.5">
                        <flux:icon.document-text variant="outline" class="size-5 text-fite-primary" />
                        <span class="flex-1 truncate text-sm text-fite-text">{{ $b }}</span>
                        <span class="text-xs text-fite-text-secondary">1 KB</span>
                        <x-ui.button size="sm" variant="ghost" icon="eye">Lihat</x-ui.button>
                    </li>
                @endforeach
            </ul>
            <x-ui.button class="mt-5" icon="paper-airplane">Ajukan Seminar Proposal</x-ui.button>
        </x-ui.card>
    @endif
</x-layouts::app>
