{{-- Daftar kelompok yang dibimbing/diuji dosen (sampai menu Anak Bimbingan M03-12 tersedia). --}}
<section class="space-y-3">
    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Kelompok Anda</h2>
    <x-ui.table :headers="['Kelompok', 'Judul', 'Peran', '']">
        @foreach ($groups as $g)
            <tr>
                <td class="font-medium">{{ $g['name'] }}</td>
                <td>{{ $g['title'] ?? '—' }}</td>
                <td>{{ $g['role_label'] }}</td>
                <td class="text-end">
                    @if ($g['url'])
                        <x-ui.button size="sm" variant="ghost" :href="$g['url']">Buka ruang</x-ui.button>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</section>
