{{-- Halaman Pengajuan Seminar/Sidang Mahasiswa (F06.1 & F06.2 — PageMhsAjuan) --}}
<x-layouts::app :title="'Pengajuan Seminar/Sidang'">
    <div class="mx-auto w-full max-w-[1120px]">
        <livewire:modul2-submissions::student-submission-page :group-id="$groupId ?? null" />
    </div>
</x-layouts::app>
