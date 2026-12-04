{{-- PROTOTIPE · Figma K21 · Koordinator TA · Template Form Resmi. Data contoh. --}}
@php
    $templates = [
        ['Template MoM TA', 'Dipakai mahasiswa untuk Form MoM tiap sesi bimbingan (M04).', 'Template_MoM_TA_2026-2027.doc', '48 KB'],
        ['Template LA TAIF', 'Laporan Aktivitas mingguan per kelompok (M04).', 'Template_LA_TAIF_2026-2027.doc', '52 KB'],
        ['Surat Pernyataan Siap Maju SEMPRO', 'Dipakai Modul 2 untuk kesiapan seminar proposal.', null, null],
    ];
@endphp
<x-layouts::app title="Template Form Resmi">
    <x-ui.prototype-note />
    <x-ui.page-header title="Template Form Resmi" description="Berkas form resmi BAA yang diunduh mahasiswa dan dosen." />

    <div class="space-y-4">
        @foreach ($templates as [$judul, $desk, $file, $ukuran])
            <x-ui.card class="p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-[17px] font-semibold text-fite-text">{{ $judul }}</h2>
                        <p class="mt-1 text-sm text-fite-text-secondary">{{ $desk }}</p>
                    </div>
                    @if ($file) <x-ui.badge-status status="aktif" /> @else <x-ui.badge-status status="x" tone="muted">Belum ada template</x-ui.badge-status> @endif
                </div>
                @if ($file)
                    <div class="mt-4 flex flex-wrap items-center gap-3 rounded-lg border border-fite-border px-4 py-3">
                        <flux:icon.document-text variant="outline" class="size-4 text-fite-primary" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-fite-text">{{ $file }}</p>
                            <p class="text-xs text-fite-text-secondary">{{ $ukuran }} · diunggah 16 Nov 2026 · 08.00 WIB oleh Seeder sistem</p>
                        </div>
                        <span class="text-sm text-fite-primary">Pratinjau</span>
                        <span class="text-sm text-fite-primary">Unduh</span>
                    </div>
                @else
                    <p class="mt-4 text-sm text-fite-text-secondary">Belum ada template.</p>
                @endif
                <div class="mt-4 flex items-center gap-3">
                    <x-ui.button variant="secondary" icon="arrow-up-tray">{{ $file ? 'Ganti template' : 'Unggah template' }}</x-ui.button>
                    <span class="text-xs text-fite-text-secondary">DOC/DOCX · maksimal 5 MB</span>
                </div>
            </x-ui.card>
        @endforeach
    </div>
</x-layouts::app>
