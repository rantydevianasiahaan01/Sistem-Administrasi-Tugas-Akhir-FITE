{{-- PROTOTIPE Modul 2 · M11 Repositori TA (m2.repository, /repositori). Data contoh. --}}
@php
    $items = [
        ['Sistem Informasi Inventaris Laboratorium Berbasis QR Code', 'Informatika', 2026, ['Theresia Manurung', 'Daniel Sitorus'], 'Dr. Rosni Panjaitan, M.T.', ['Sistem informasi', 'QR code']],
        ['Analisis Sentimen Ulasan Wisata Danau Toba Menggunakan IndoBERT', 'Informatika', 2026, ['Joel Sihombing', 'Rina Pasaribu', 'Samuel Lubis'], 'Dr. Tiur Gultom, M.Sc.', ['NLP', 'IndoBERT']],
        ['Rancang Bangun Pemantauan Kualitas Air Keramba Berbasis IoT', 'Teknik Elektro', 2025, ['Hotma Simanjuntak', 'Lamria Sinaga'], 'Dr. Arnaldo Sinaga, M.T.', ['IoT', 'Sensor']],
        ['Penerapan Algoritma Genetika untuk Penjadwalan Kuliah FITE', 'Informatika', 2025, ['Fernando Hutagalung'], 'Samuel Pardede, M.Kom.', ['Optimasi', 'Penjadwalan']],
    ];
@endphp
<x-layouts::app title="Repositori TA">
    <x-ui.prototype-note />
    <x-ui.page-header title="Repositori TA" description="Tugas Akhir FITE yang sudah lulus. Cari sebelum mengusulkan judul agar topik tidak tumpang tindih." />

    <div class="mb-6 flex flex-wrap items-end gap-3">
        <x-ui.field label="Cari" placeholder="Judul, kata kunci, penulis, atau pembimbing" class="w-full max-w-[420px]" />
        <x-ui.field label="Prodi" :options="['Semua prodi', 'Informatika', 'Sistem Informasi', 'Teknik Elektro']" class="w-[200px]" />
        <x-ui.field label="Tahun" :options="['Semua', '2026', '2025', '2024']" class="w-[130px]" />
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($items as [$judul, $prodi, $tahun, $penulis, $pb, $tags])
            <x-ui.card class="flex flex-col gap-3 p-5">
                <div class="flex flex-wrap gap-2">
                    <x-ui.badge-status tone="info">{{ $prodi }}</x-ui.badge-status>
                    <x-ui.badge-status tone="muted">{{ $tahun }}</x-ui.badge-status>
                </div>
                <h2 class="text-[15px] font-semibold leading-5 text-fite-text">{{ $judul }}</h2>
                <p class="text-xs text-fite-text-secondary">{{ implode(', ', $penulis) }} · Pembimbing: {{ $pb }}</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($tags as $t)
                        <span class="rounded-md bg-fite-subtle px-2 py-0.5 text-[11px] text-fite-text-secondary">#{{ $t }}</span>
                    @endforeach
                </div>
                <div class="mt-auto flex gap-2 pt-2">
                    <x-ui.button size="sm" variant="outline" icon="document-text">Abstrak</x-ui.button>
                    <x-ui.button size="sm" variant="ghost" icon="arrow-down-tray">Naskah PDF</x-ui.button>
                </div>
            </x-ui.card>
        @endforeach
    </div>
</x-layouts::app>
