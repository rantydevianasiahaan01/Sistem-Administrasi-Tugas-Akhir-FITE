{{-- /verifikasi-kelayakan/{registration} (FR-M02-03 AC1–AC4). --}}
<x-layouts::app :title="__('Verifikasi Kelayakan')">
    <div class="w-full">
        <livewire:modul1-registration::verification-show :registration-id="$registration->id" />
    </div>
</x-layouts::app>
