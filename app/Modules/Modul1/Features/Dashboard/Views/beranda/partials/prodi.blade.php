{{-- Ringkasan lintas prodi (BAAF). --}}
<section class="space-y-3">
    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Ringkasan prodi</h2>
    <x-ui.table :headers="['Prodi', 'Periode aktif', 'Kelompok TA']">
        @foreach ($programs as $p)
            <tr>
                <td class="font-medium">{{ $p['name'] }} <span class="text-fite-text-secondary">({{ $p['code'] }})</span></td>
                <td>{{ $p['active_period'] ?? 'Belum ada' }}</td>
                <td>{{ $p['group_count'] }}</td>
            </tr>
        @endforeach
    </x-ui.table>
</section>
