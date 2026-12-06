{{-- F08.7: data proses pembimbingan dari Modul 1 (hanya pembimbing). Figma: M08 › 109:543 (Pembimbing 1), 118:1319 (Pembimbing 2). Memakai variabel halaman induk. --}}
<section class="{{ $kartu }} p-6" aria-labelledby="judul-data-bimbingan">
    <h2 id="judul-data-bimbingan" class="text-lg font-semibold leading-7 text-fite-text">Data proses pembimbingan dari Modul 1</h2>
    <p class="mt-0.5 text-xs text-fite-text-secondary">Bimbingan valid dan LA MoM</p>

    <table class="mt-5 w-full text-left">
        <thead>
            <tr class="bg-[#F8FAFC] text-xs font-medium text-fite-text-secondary">
                <th scope="col" class="w-[48%] px-4 py-3 font-medium">Mahasiswa</th>
                <th scope="col" class="px-4 py-3 text-right font-medium">Kehadiran bimbingan valid</th>
                <th scope="col" class="px-4 py-3 text-right font-medium">LA MoM tervalidasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($dataBimbingan as $baris)
                <tr wire:key="bimbingan-{{ $baris['id'] }}" class="border-t border-fite-border text-sm text-fite-text">
                    <th scope="row" class="px-4 py-3.5 font-normal">{{ $baris['name'] }}</th>
                    <td class="px-4 py-3.5 text-right">{{ $baris['valid'] }}/{{ $baris['minimum'] }}</td>
                    <td class="px-4 py-3.5 text-right">{{ $baris['validated'] ? 'Ya' : 'Belum' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
