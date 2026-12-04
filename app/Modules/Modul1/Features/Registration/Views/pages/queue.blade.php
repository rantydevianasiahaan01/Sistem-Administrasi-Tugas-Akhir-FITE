<x-layouts::app :title="auth()->user()->isBaaf() ? 'Pendaftaran & Bukti Syarat' : 'Verifikasi Pendaftaran'">
    <livewire:modul1-registration::verification-queue />
</x-layouts::app>
