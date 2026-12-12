{{-- Formulir bimbingan per fase (HTML v6 TabFormulir; FR-M04-07): rujukan MoM tervalidasi, kartu TA-I/TA-II per kelompok, diunggah Pembimbing Utama. --}}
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
        <x-modul1.unduh-template jenis="lembar_bimbingan" :group-id="$groupId" class="mb-3" />
        <x-ui.unggah-berkas model="berkas" id="formulir-file" accept=".pdf,.docx" :maks-mb="10" label="Formulir bimbingan" wajib />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'unggah-formulir')">Batal</x-ui.button>
            <x-ui.button wire:click="unggah" wire:loading.attr="disabled" wire:target="unggah,berkas" x-bind:disabled="! $wire.$get('berkas')">Kirim ke Koordinator TA</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="revisi-formulir" title="Minta revisi formulir">
        <flux:textarea wire:model="catatan" label="Catatan revisi" description="Dikirim ke Pembimbing Utama." rows="3" />
        @error('catatan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'revisi-formulir')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="mintaRevisi" wire:click="mintaRevisi">Kirim</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
