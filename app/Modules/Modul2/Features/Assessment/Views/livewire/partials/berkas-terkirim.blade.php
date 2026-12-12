{{-- Baris kiriman daftar hadir terbaru (Figma 106:668). Memakai $attendance, $ikon, $waktu, $chip, $tautan dari halaman induk. --}}
<div class="mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-2.5">
    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-[#F0FDF4]">
        <img src="{{ $ikon('centang') }}" alt="" class="size-5">
    </span>
    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-fite-text">{{ $attendance['fileName'] }}</p>
        <p class="text-xs text-fite-text-secondary">Kiriman ke-{{ $attendance['record']->version }} · {{ $attendance['uploaderName'] }} · {{ $waktu($attendance['record']->uploadedAt) }}</p>
    </div>
    <span class="{{ $chip }} bg-[#F0FDF4] text-[#166534]">Terbaru</span>
    {{-- Pratinjau di jendela dalam halaman agar dosen tetap di Ruang Ujian (temuan demo 18). --}}
    <livewire:modul1-files::file-link :file-id="$attendance['record']->fileId" variant="tautan" label-pratinjau="Tinjau ulang" :wire:key="'pratinjau-hadir-'.$attendance['record']->fileId" />
</div>
