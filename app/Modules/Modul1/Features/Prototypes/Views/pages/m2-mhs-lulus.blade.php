{{-- PROTOTIPE Modul 2 · Kelulusan & Surat mahasiswa (HTML v6 #/m2/mhs-lulus), usulan m2.graduation.mine (/kelulusan-saya). --}}
<x-layouts::app title="Kelulusan & Surat">
    <x-ui.prototype-note />
    <x-ui.page-header class="border-b-0! pb-0!" title="Kelulusan & Surat" description="STMS diterbitkan BAAF dengan tanda tangan digital. SKL diterbitkan Prodi dengan tanda tangan basah atau resmi; BAAF mengunggah pindaian suratnya." />
    <x-ui.alert variant="info" heading="Belum siap yudisium">SKL terbit bila artefak diterima BAAF, nilai final, dan nilai tiap fase minimal BC (BR-14).</x-ui.alert>
    <div class="mt-5 space-y-4">
        @foreach ([['Surat Tanda Telah Menyelesaikan Sidang', 'Untuk hasil Sidang TA-II minimal Lulus Dengan Perbaikan (BR-13).'], ['Surat Keterangan Lulus Tugas Akhir', 'Diterbitkan Prodi · tanda tangan basah atau resmi · tanpa angka nilai (BR-14).']] as [$t, $isi])
            <x-ui.card class="flex items-start gap-4 p-6">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-fite-subtle text-fite-text-secondary"><flux:icon.clock variant="outline" class="size-5" /></span>
                <div class="flex-1">
                    <div class="flex flex-wrap items-center gap-2"><h2 class="text-[15px] font-semibold text-fite-text">{{ $t }}</h2><x-ui.badge-status tone="muted">Belum terbit</x-ui.badge-status></div>
                    <p class="mt-1 text-sm text-fite-text-secondary">{{ $isi }}</p>
                </div>
            </x-ui.card>
        @endforeach
    </div>
    <x-ui.card class="mt-5 p-6">
        <h2 class="text-[15px] font-semibold text-fite-text">Arsip &amp; repositori</h2>
        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-fite-text-secondary">Arsip digital</dt><dd class="font-medium">Belum diarsipkan</dd></div>
            <div><dt class="text-xs text-fite-text-secondary">Repositori judul &amp; abstrak</dt><dd class="font-medium">Setelah arsip</dd></div>
        </dl>
    </x-ui.card>
</x-layouts::app>
