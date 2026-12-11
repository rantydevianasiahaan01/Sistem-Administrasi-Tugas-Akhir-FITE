{{--
    Koordinator TA · Validasi MoM & LA (prototipe v6 K-20; langkah demo 9 & 11).
    1. Ringkasan empat angka.
    2. Tab MoM mingguan / LA mingguan / LA MoM per kegiatan: antrean "Menunggu validasi" lalu "Riwayat validasi".
       Setiap antrean adalah komponen fitur pemiliknya, sehingga Validasi/Kembalikan/Feedback dilakukan langsung di sini.
--}}
<div class="space-y-6" x-data="{ tab: $wire.entangle('tab').live }">
    <x-ui.page-header
        title="Validasi MoM & LA"
        description="MoM, LA mingguan, dan LA MoM per kegiatan yang sudah disetujui pembimbing menunggu validasi Anda. Bimbingan valid dihitung dari MoM yang sudah divalidasi."
    />

    <section aria-label="Ringkasan" class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card">
        <dl class="grid grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['MoM menunggu validasi', $total['moms_waiting'], 'disetujui Pembimbing 1'],
                ['LA menunggu validasi', $total['la_waiting'], 'disetujui Pembimbing 1'],
                ['LA MoM menunggu validasi', $total['lamom_waiting'], 'dokumen per kegiatan'],
                ['LA belum diberi feedback', $total['without_feedback'], 'feedback dari halaman LA kelompok'],
            ] as $i => [$label, $nilai, $keterangan])
                <div @class(['px-6 py-5', 'border-l border-fite-border' => $i % 2 === 1, 'lg:border-l' => $i > 0, 'border-t border-fite-border lg:border-t-0' => $i > 1])>
                    <dt class="text-[13px] text-fite-text-secondary">{{ $label }}</dt>
                    <dd @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-fite-primary' => $nilai > 0 && $i < 3, 'text-fite-heading' => ! ($nilai > 0 && $i < 3)])>{{ $nilai }}</dd>
                    <p class="mt-1 text-xs text-fite-text-secondary">{{ $keterangan }}</p>
                </div>
            @endforeach
        </dl>
    </section>

    <x-ui.tabs
        :tabs="[
            'mom' => 'MoM mingguan ('.$total['moms_waiting'].')',
            'la' => 'LA mingguan ('.$total['la_waiting'].')',
            'lamom' => 'LA MoM per kegiatan ('.$total['lamom_waiting'].')',
        ]"
        model="tab"
    />

    @if ($tab === 'la')
        <livewire:modul1-weekly-reports::la-validation-queue key="q-la" />
    @elseif ($tab === 'lamom')
        <livewire:modul1-documents::la-mom-validation-queue key="q-lamom" />
    @else
        <livewire:modul1-guidance::mom-validation-queue key="q-mom" />
    @endif
</div>
