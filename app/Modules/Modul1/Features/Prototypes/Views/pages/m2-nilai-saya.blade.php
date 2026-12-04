{{--
    PROTOTIPE Modul 2 · M10/M11 Nilai & Kelulusan mahasiswa (m2.final-grades.mine, /nilai-saya). Data contoh.
--}}
<x-layouts::app title="Nilai & Kelulusan">
    <x-ui.prototype-note />
    <x-ui.page-header title="Nilai & Kelulusan" description="Nilai TA yang sudah ditetapkan Koordinator TA dan status kelulusan Anda." />

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.info-box label="Nilai TA-I" value="85,9 · A" />
        <x-ui.info-box label="Nilai TA-II" value="Belum ada" />
        <x-ui.info-box label="Revisi terakhir" value="Selesai, 20 Des 2026" />
        <x-ui.info-box label="Status kelulusan">
            <x-ui.badge-status status="menunggu">Menunggu artefak akhir</x-ui.badge-status>
        </x-ui.info-box>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
        <x-ui.table :headers="['Komponen TA-I', 'Bobot', 'Nilai', 'Terbobot']">
            @foreach ([['Bimbingan (Pembimbing 1 & 2)', 30, 86.4], ['Seminar Proposal', 20, 84.5], ['Sidang TA-I', 40, 83.8], ['Administrasi (LA, MoM, kehadiran)', 10, 90]] as [$k, $b, $n])
                <tr>
                    <td>{{ $k }}</td>
                    <td>{{ $b }}%</td>
                    <td>{{ number_format($n, 1, ',', '.') }}</td>
                    <td class="font-medium">{{ number_format($b * $n / 100, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </x-ui.table>

        <x-ui.card class="p-5">
            <h2 class="text-[17px] font-semibold text-fite-text">Syarat kelulusan</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @foreach ([['Nilai TA-I dan TA-II ditetapkan', false], ['Revisi semua tahap disetujui', true], ['Naskah final diunggah', false], ['Lembar pengesahan bertanda tangan', false], ['Unggah ke repositori FITE', false]] as [$s, $ok])
                    <li class="flex items-start gap-2">
                        <flux:icon :icon="$ok ? 'check-circle' : 'minus-circle'" variant="solid" @class(['mt-0.5 size-5 shrink-0', 'text-fite-success' => $ok, 'text-fite-input' => ! $ok]) />
                        <span @class(['text-fite-text' => $ok, 'text-fite-text-secondary' => ! $ok])>{{ $s }}</span>
                    </li>
                @endforeach
            </ul>
            <x-ui.button class="mt-5 w-full" variant="outline" icon="arrow-up-tray" disabled>Unggah artefak akhir</x-ui.button>
        </x-ui.card>
    </div>
</x-layouts::app>
