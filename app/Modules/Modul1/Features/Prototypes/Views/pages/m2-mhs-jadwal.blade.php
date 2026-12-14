{{-- PROTOTIPE Modul 2 · Jadwal Seminar/Sidang mahasiswa (HTML v6 #/m2/mhs-jadwal), m2.schedules.index untuk Mahasiswa. --}}
<x-layouts::app title="Jadwal Seminar/Sidang">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Jadwal Seminar/Sidang" description="Hari dan sesi ditetapkan Koordinator TA; ruang dan tautan Zoom dari BAAF. Undangan dikirim saat jadwal terbit." />
    <x-ui.card class="p-6">
        <div class="flex flex-wrap gap-6">
            <div class="flex w-20 shrink-0 flex-col items-center justify-center rounded-xl bg-fite-tint py-3 text-fite-primary">
                <span class="text-[11px] font-semibold">SELASA</span><span class="text-2xl font-bold leading-7">12</span><span class="text-xs">Jan 2027</span>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2"><h2 class="text-[17px] font-semibold text-fite-text">Seminar Proposal</h2><x-ui.badge-status tone="cyan">Terjadwal · dipublikasikan</x-ui.badge-status></div>
                <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    @foreach ([['Waktu', 'Sesi 1 · 08.00–10.00 WIB'], ['Ruang', 'GD421 · Gedung 4 Lt. 2'], ['Tautan Zoom', '—'], ['Penguji 1 (Ketua Penguji)', 'Samuel Pardede, S.T., M.Kom.'], ['Penguji 2 (Anggota Penguji)', 'Jaya Santoso, S.Si., M.Si.'], ['Pembimbing', 'Dr. Rosni Panjaitan, M.T. · Dr. Tiur Gultom, M.Sc.']] as [$k, $v])
                        <div><dt class="text-xs text-fite-text-secondary">{{ $k }}</dt><dd class="mt-0.5 font-medium text-fite-text">{{ $v }}</dd></div>
                    @endforeach
                </dl>
            </div>
        </div>
    </x-ui.card>
</x-layouts::app>
