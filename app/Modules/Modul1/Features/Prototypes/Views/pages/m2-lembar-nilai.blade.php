{{--
    PROTOTIPE Modul 2 · M08 Lembar nilai penilai (m2.sessions.scores, /jadwal-sidang/{id}/nilai). Data contoh.
    Nilai 0–100 per komponen rubrik; setelah dikirim lembar dikunci dengan hash SHA-256 (F08.8).
--}}
@php
    $rubrik = [
        ['Penguasaan masalah dan latar belakang', 20, 85],
        ['Metodologi dan rancangan solusi', 30, 80],
        ['Kualitas tulisan dan sitasi', 20, 78],
        ['Presentasi dan tanya jawab', 30, 88],
    ];
    $mhs = ['11322001 · Nadia Siregar', '11322015 · Yosua Hutapea', '11322027 · Grace Simanjuntak'];
    $total = collect($rubrik)->sum(fn ($r) => $r[1] * $r[2] / 100);
@endphp
<x-layouts::app title="Lembar Nilai">
    <x-ui.prototype-note />
    <x-ui.page-header title="Lembar Nilai · Seminar Proposal TAIF-1" description="Rab, 16 Des 2026 · 09.00–10.30 WIB · GD 711 · Anda sebagai Penguji 1.">
        <x-ui.button variant="outline" icon="folder-open">Berkas kelompok</x-ui.button>
    </x-ui.page-header>

    <div x-data="{ tab: 0 }">
        <x-ui.tabs :tabs="$mhs" />
        <div class="grid gap-6 lg:grid-cols-[1fr_300px]">
            <x-ui.table :headers="['Komponen', 'Bobot', 'Nilai (0–100)', 'Terbobot']">
                @foreach ($rubrik as [$k, $b, $n])
                    <tr>
                        <td>{{ $k }}</td>
                        <td>{{ $b }}%</td>
                        <td><input type="number" min="0" max="100" value="{{ $n }}" class="h-9 w-24 rounded-lg border border-fite-input px-3 text-sm focus:border-fite-primary focus:outline-none"></td>
                        <td class="font-medium">{{ number_format($b * $n / 100, 1, ',', '.') }}</td>
                    </tr>
                @endforeach
            </x-ui.table>

            <div class="space-y-4">
                <x-ui.info-box label="Nilai akhir lembar ini" :value="number_format($total, 2, ',', '.')" />
                <x-ui.card class="p-5">
                    <h2 class="text-sm font-semibold text-fite-text">Poin revisi</h2>
                    <x-ui.field type="textarea" placeholder="Satu poin per baris" class="mt-3" />
                    <label class="mt-3 flex items-center gap-2 text-xs text-fite-text-secondary"><input type="checkbox" checked class="accent-fite-primary"> Revisi wajib</label>
                </x-ui.card>
                <div class="flex flex-col gap-2">
                    <x-ui.button variant="outline">Simpan draf</x-ui.button>
                    <x-ui.button>Kirim &amp; kunci nilai</x-ui.button>
                </div>
                <p class="text-xs text-fite-text-secondary">Nilai yang sudah dikirim hanya bisa dibuka kembali oleh Koordinator TA dengan alasan tertulis.</p>
            </div>
        </div>
    </div>
</x-layouts::app>
