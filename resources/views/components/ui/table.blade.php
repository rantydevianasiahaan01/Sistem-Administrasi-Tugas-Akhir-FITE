{{--
    Tabel baku (pola halaman Daftar).
    Pemakaian:
    <x-ui.table :headers="['Nama', 'NIM', 'Status', '']">
        <tr>
            <td>Budi</td><td>11S24001</td><td><x-ui.badge-status status="menunggu" /></td>
            <td class="text-end"><x-ui.button size="sm" variant="ghost">Lihat</x-ui.button></td>
        </tr>
    </x-ui.table>
    Bila tidak ada baris, kirim :empty="true" agar tampil state kosong.
    Kolom "No" ditambahkan otomatis (CSS .fite-konten di app.css); tabel berhalaman kirim :start="$p->firstItem()",
    tabel dengan nomor sendiri kirim :nomor="false".
--}}
@props([
    'headers' => [],
    'empty' => false,
    'emptyTitle' => 'Belum ada data',
    'emptyDescription' => null,
    'start' => 1, // nomor baris pertama (tabel berhalaman: $paginator->firstItem())
    'nomor' => true, // false: tanpa kolom "No" otomatis (tabel yang sudah punya nomor sendiri, mis. baris Excel)
])

{{-- Figma "figma-proyek" > tabel B02: kartu radius 12, kepala #F8FAFC 12/500 #4B5563, baris garis #E0E6ED --}}
<div {{ $attributes->class('overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card') }}>
    @if ($empty)
        <x-ui.empty-state :title="$emptyTitle" :description="$emptyDescription" class="border-0" />
    @else
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
            <table class="min-w-full text-sm text-fite-text" @if (! $nomor) data-no-number @endif>
                <thead class="bg-fite-subtle">
                    <tr>
                        @foreach ($headers as $header)
                            <th scope="col" class="h-[51px] px-4 text-start text-xs font-medium tracking-[0.12px] text-fite-text-secondary">
                                {{ $header }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="[&_td]:px-4 [&_td]:py-3 [&_tr]:border-t [&_tr]:border-fite-divider" style="--fite-no-awal: {{ max(0, (int) $start - 1) }}">
                    {{ $slot }}
                </tbody>
            </table>
        </div>
    @endif
</div>
