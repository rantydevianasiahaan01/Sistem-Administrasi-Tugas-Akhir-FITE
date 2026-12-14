{{-- PROTOTIPE Modul 2 · Dashboard Mahasiswa (HTML v6 #/m2/mhs-dash), m2.overview untuk Mahasiswa. Data contoh TAIF-1. --}}
@php
    $u = auth()->user();
    $anggota = [['NS', $u->name.' (Anda)', $u->username.' · 13IF1'], ['YH', 'Yosua Hutapea', '11322015 · 13IF1'], ['GS', 'Grace Simanjuntak', '11322027 · 13IF2']];
    $pembimbing = [['RP', 'Dr. Rosni Panjaitan, M.T.', 'Pembimbing 1 (Utama)'], ['TG', 'Dr. Tiur Gultom, M.Sc.', 'Pembimbing 2 (Pendamping)']];
    $tahap = [['Seminar Proposal', 'TA-I', 'Siap diajukan', 'muted'], ['Sidang TA-I', 'TA-I', 'Belum dibuka', 'muted'], ['Seminar Hasil', 'TA-II', 'Belum dibuka', 'muted'], ['Sidang TA-II', 'TA-II', 'Belum dibuka', 'muted']];
    $timeline = [['Seminar Proposal', '4 – 22 Jan 2027', 'Sedang berjalan'], ['Sidang TA-I', '8 – 26 Feb 2027', 'Akan datang'], ['Seminar Hasil', '19 Apr – 7 Mei 2027', 'Akan datang'], ['Sidang TA-II', '31 Mei – 2 Jul 2027', 'Akan datang']];
@endphp
<x-layouts::app title="Dashboard Mahasiswa">
    <x-ui.prototype-note />
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-ui.page-header class="flex-1 border-b-0! pb-0!" title="Dashboard Mahasiswa" :description="'Halo, '.$u->name.'. Pantau pengajuan, jadwal, revisi, nilai, dan kelulusan Tugas Akhir Anda.'" />
        <p class="pt-1 text-[12.5px] text-fite-text-secondary">Hari ini: <span class="font-semibold text-fite-text">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</span></p>
    </div>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-[#BBF7D0] bg-[#F0FDF4] px-6 py-5">
        <div>
            <p class="text-xs font-semibold text-[#166534]">Langkah berikutnya</p>
            <p class="mt-1 font-semibold text-fite-text">Sudah memenuhi syarat Seminar Proposal.</p>
            <p class="mt-1 text-sm text-fite-text-secondary">Dosen penguji sudah ditetapkan Koordinator TA (Penguji 1: Samuel Pardede, S.T., M.Kom. · Penguji 2: Jaya Santoso, S.Si., M.Si.). Silakan ajukan Seminar Proposal.</p>
        </div>
        <x-ui.button icon="paper-airplane" :href="Route::has('m2.submissions.index') ? route('m2.submissions.index') : null" wire:navigate>Ajukan Seminar Proposal</x-ui.button>
    </div>

    <x-ui.card class="p-6">
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge-status tone="success">Kelompok aktif</x-ui.badge-status>
            <x-ui.badge-status tone="muted">TAIF-1</x-ui.badge-status>
            <span class="ms-auto text-xs text-fite-text-secondary">Information Retrieval · 2026/2027</span>
        </div>
        <h2 class="mt-3 text-[17px] font-semibold text-fite-text">Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE</h2>
        @foreach ([['Anggota', $anggota, 3], ['Pembimbing', $pembimbing, 2]] as [$judul, $orang, $kolom])
            <p class="mt-4 text-xs font-medium text-fite-text-secondary">{{ $judul }}</p>
            <div @class(['mt-2 grid gap-3', 'sm:grid-cols-3' => $kolom === 3, 'sm:grid-cols-2' => $kolom === 2])>
                @foreach ($orang as [$ini, $nama, $ket])
                    <div @class(['flex items-center gap-3 rounded-lg border px-3 py-2.5', 'border-fite-primary bg-fite-tint' => $loop->first && $judul === 'Anggota', 'border-fite-border' => ! ($loop->first && $judul === 'Anggota')])>
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-fite-tint text-xs font-semibold text-fite-primary">{{ $ini }}</span>
                        <span class="min-w-0"><span class="block truncate text-sm font-medium text-fite-text">{{ $nama }}</span><span class="block text-xs text-fite-text-secondary">{{ $ket }}</span></span>
                    </div>
                @endforeach
            </div>
        @endforeach
    </x-ui.card>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
        <x-ui.panel-table title="Status tiap tahap asesmen" :headers="['Tahap', 'Fase', 'Status']">
            @foreach ($tahap as [$t, $f, $s, $tone])
                <tr><td class="font-medium">{{ $t }}</td><td>{{ $f }}</td><td><x-ui.badge-status :tone="$tone">{{ $s }}</x-ui.badge-status></td></tr>
            @endforeach
        </x-ui.panel-table>
        <x-ui.card class="p-6">
            <h2 class="text-[15px] font-semibold text-fite-text">Notifikasi terbaru</h2>
            <p class="mt-3 text-sm text-fite-text-secondary">Belum ada notifikasi.</p>
        </x-ui.card>
    </div>

    <x-ui.card class="mt-6 p-6">
        <h2 class="text-[15px] font-semibold text-fite-text">Timeline pribadi</h2>
        <p class="mt-1 text-xs text-fite-text-secondary">TA 2026/2027 · S1 Informatika</p>
        <ol class="mt-5 grid gap-5 sm:grid-cols-4">
            @foreach ($timeline as $i => [$t, $tgl, $st])
                <li>
                    <div class="flex items-center gap-3">
                        <span @class(['flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold', 'bg-fite-primary text-white' => $i === 0, 'bg-fite-subtle text-fite-text-secondary' => $i > 0])>{{ $i + 1 }}</span>
                        @unless ($loop->last)<span class="h-px flex-1 bg-fite-divider"></span>@endunless
                    </div>
                    <p class="mt-3 text-sm font-medium text-fite-text">{{ $t }}</p>
                    <p class="text-xs text-fite-text-secondary">{{ $tgl }}</p>
                    <p @class(['text-xs', 'text-fite-primary' => $i === 0, 'text-fite-text-secondary' => $i > 0])>{{ $st }}</p>
                </li>
            @endforeach
        </ol>
    </x-ui.card>
</x-layouts::app>
