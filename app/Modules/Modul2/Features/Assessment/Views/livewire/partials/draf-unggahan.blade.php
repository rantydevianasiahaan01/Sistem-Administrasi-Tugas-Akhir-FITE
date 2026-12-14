{{-- Temuan demo 14/16/21: draf unggahan yang belum dikirim. Butuh $draf, $jenis; memakai $ikon, $waktu, $chip, $tautan dari halaman induk. --}}
<div class="mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-dashed border-[#F59E0B] bg-[#FFFBEB] px-3.5 py-2.5" data-draf="{{ $jenis }}">
    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-white">
        <img src="{{ $ikon('berkas') }}" alt="" class="size-5">
    </span>
    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-fite-text">{{ $draf['fileName'] }}</p>
        <p class="text-xs text-[#92400E]">Draf belum dikirim · disimpan {{ $waktu($draf['savedAt']) }}</p>
    </div>
    <span class="{{ $chip }} bg-white text-[#92400E] ring-1 ring-[#FDE68A]">Draf</span>
    <livewire:modul1-files::file-link :file-id="$draf['fileId']" variant="tautan-pratinjau" :wire:key="'pratinjau-draf-'.$jenis.'-'.$draf['fileId']" />
    <button type="button" wire:click="lanjutkanDraf('{{ $jenis }}')" class="{{ $tautan }}">Kirim</button>
    <button type="button" wire:click="hapusDraf('{{ $jenis }}')" wire:confirm="Hapus draf ini?" class="inline-flex items-center rounded text-[13px] font-semibold text-[#B02A37] hover:underline">Hapus draf</button>
</div>
