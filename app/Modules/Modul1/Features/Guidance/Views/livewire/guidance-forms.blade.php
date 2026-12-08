{{-- Formulir bimbingan per fase (HTML v6 TabFormulir; FR-M04-07): rujukan MoM tervalidasi, kartu TA-I/TA-II per mahasiswa. --}}
@php
    use App\Modules\Modul1\Features\Guidance\Models\GuidanceForm;
    use App\Shared\Support\TanggalWib;
@endphp
<div>
    @if ($standalone)
        <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="dokumen">
            @include('modul1-guidance::partials.forms-body')
        </x-modul1.ruang-kelompok>
    @else
        @include('modul1-guidance::partials.forms-body')
    @endif

    <x-ui.modal name="unggah-formulir" :title="'Unggah formulir bimbingan '.GuidanceForm::phaseLabel($fase)">
        <label class="mb-1 block text-sm font-medium text-fite-text" for="formulir-file">File formulir/rekap bimbingan</label>
        <input id="formulir-file" type="file" wire:model="berkas" accept=".pdf,.docx" class="block w-full text-sm">
        <p class="mt-1 text-xs text-fite-text-secondary">PDF/DOCX · maks 10 MB</p>
        @error('berkas')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'unggah-formulir')">Batal</x-ui.button>
            <x-ui.button wire:click="unggah" wire:loading.attr="disabled" wire:target="unggah,berkas">Kirim ke Koordinator</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="revisi-formulir" title="Minta revisi formulir">
        <flux:textarea wire:model="catatan" label="Catatan" rows="3" />
        @error('catatan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'revisi-formulir')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="mintaRevisi" wire:click="mintaRevisi">Kirim</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
