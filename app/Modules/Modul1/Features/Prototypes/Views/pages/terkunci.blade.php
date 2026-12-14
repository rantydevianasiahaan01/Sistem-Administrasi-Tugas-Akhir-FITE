{{-- HTML v6 "Menu terkunci": fitur kelompok mahasiswa sebelum Layak + dipetakan ke kelompok (EnsureStudentGrouped). --}}
<x-layouts::app title="Menu terkunci">
    <div class="mx-auto mt-10 max-w-[560px] rounded-xl border border-fite-border bg-white p-10 text-center shadow-fite-card">
        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-fite-subtle text-fite-text-secondary">
            <flux:icon.lock-closed variant="outline" class="size-6" />
        </span>
        <h1 class="mt-4 text-lg font-semibold text-fite-text">Menu terkunci</h1>
        <p class="mt-2 text-sm text-fite-text-secondary">Tersedia setelah status Layak dan dipetakan ke kelompok oleh Koordinator TA.</p>
        <div class="mt-6 flex justify-center gap-3">
            <x-ui.button variant="secondary" :href="route('m1.dashboard')" wire:navigate>Kembali ke Beranda</x-ui.button>
            @if (Route::has('m1.registration.form'))
                <x-ui.button :href="route('m1.registration.form')" wire:navigate>Lihat Pendaftaran TA</x-ui.button>
            @endif
        </div>
    </div>
</x-layouts::app>
