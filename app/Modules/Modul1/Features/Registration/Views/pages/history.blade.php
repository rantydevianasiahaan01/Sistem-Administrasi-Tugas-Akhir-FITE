{{-- /pendaftaran/riwayat (FR-M02-04 AC2). --}}
<x-layouts::app :title="__('Riwayat Pendaftaran')">
    <div class="mx-auto w-full max-w-[880px] space-y-6">
        <a href="{{ route('m1.registration.form') }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-fite-primary hover:underline">
            <flux:icon.arrow-left variant="micro" class="size-4" /> Pendaftaran TA
        </a>
        <x-ui.page-header title="Riwayat Pendaftaran" description="Pengajuan dan keputusan Koordinator beserta alasannya." />
        @if ($registration === null || empty($registration->decision_history))
            <x-ui.empty-state title="Belum ada riwayat" description="Riwayat muncul setelah Anda membuat dan mengajukan pendaftaran." />
        @else
            @include('modul1-registration::partials.history', ['history' => $registration->decision_history])
        @endif
    </div>
</x-layouts::app>
