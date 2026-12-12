{{-- F09.1 + temuan demo 22: tab Revisi Ruang Ujian. Tenggat (Ketua Sidang) dan persetujuan revisi langsung di sini. Memakai variabel halaman induk. --}}
@if ($revisiInfo)
    <livewire:modul2-revisions::revision-room-panel :revision-id="$revisiInfo['id']" :wire:key="'panel-revisi-'.$revisiInfo['id']" />
@else
    <section class="{{ $kartu }} p-6" aria-labelledby="judul-revisi">
        <h2 id="judul-revisi" class="text-lg font-semibold leading-7 text-fite-text">Revisi</h2>
        <p class="mt-0.5 text-xs text-fite-text-secondary">Revisi dibuka otomatis setelah berita acara dikonfirmasi lengkap dengan hasil Lulus Dengan Perbaikan.</p>

        @if ($decision)
            <div class="mt-4 rounded-lg border border-fite-border bg-[#F8FAFC] px-3.5 py-3 text-sm text-fite-text">
                Hasil sidang <strong class="font-semibold">{{ $decision->outcome->label() }}</strong> tidak membuka tahap revisi.
            </div>
        @else
            <div class="mt-4 rounded-xl bg-[#E8F1FC] px-6 py-5 text-[#004C99]">
                <p class="text-base font-semibold">Menunggu keputusan sidang</p>
                <p class="mt-1 text-sm">Tahap revisi dibuka setelah Pembimbing 2 dan kedua penguji mengonfirmasi berita acara.</p>
            </div>
        @endif
    </section>
@endif
