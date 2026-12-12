<div class="space-y-6">
    {{-- Kepala kelompok dan tab ada di x-modul1.ruang-kelompok (pages/group-templates). --}}
    <div>
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Template form</h2>
        <p class="mt-1 max-w-3xl text-[13px] text-fite-text-secondary">Unduh template, isi di komputer Anda (Word/LibreOffice), simpan sebagai PDF atau DOCX, lalu unggah kembali di menu terkait: MoM di Bimbingan & MoM, LA di LA Mingguan, lembar bimbingan di Dokumen/Formulir bimbingan, SPM saat pengajuan seminar.</p>
    </div>

    <div class="space-y-3">
        @foreach ($catalog as $item)
            <div wire:key="gt-{{ $item['type'] }}" class="flex flex-wrap items-center gap-3 rounded-xl border border-fite-border bg-white p-4">
                <flux:icon.document-text variant="outline" class="size-6 shrink-0 text-fite-primary" />
                <div class="min-w-0 flex-1">
                    <p class="font-medium text-fite-text">{{ $item['type_label'] }}</p>
                    @if ($item['available'] && $item['template']['file'])
                        <p class="truncate text-xs text-fite-text-secondary">
                            {{ $item['template']['file']['original_name'] }} · {{ \App\Shared\Support\UkuranBerkas::format($item['template']['file']['size']) }}
                        </p>
                    @else
                        <p class="text-xs text-fite-text-secondary">Template bawaan sistem (Koordinator TA belum mengunggah versi khusus prodi).</p>
                    @endif
                </div>
                <x-ui.button size="sm" variant="secondary" icon="arrow-down-tray" download data-reload
                    :href="route('m1.form-templates.unduh', ['jenis' => $item['type'], 'kelompok' => $group->id])">Unduh</x-ui.button>
            </div>
        @endforeach
    </div>
</div>
