{{-- PROTOTIPE Modul 2 · M09 Pemantauan revisi (m2.revisions.overdue, /pemantauan/revisi). Data contoh. --}}
@php
    $rows = [
        ['TAIF-3', 'Seminar Proposal', '6 poin', '4 / 6 disetujui', '20 Des 2026', 'berjalan'],
        ['TAIF-5', 'Seminar Proposal', '4 poin', '1 / 4 disetujui', '10 Des 2026', 'lewat'],
        ['TAIF-6', 'Sidang TA-I', '8 poin', '0 / 8 disetujui', '2 Des 2026', 'lewat'],
        ['TAIF-9', 'Seminar Proposal', '3 poin', '3 / 3 disetujui', '15 Des 2026', 'selesai'],
    ];
@endphp
<x-layouts::app title="Pemantauan Revisi">
    <x-ui.prototype-note />
    <x-ui.page-header title="Pemantauan Revisi" description="Revisi pascaseminar/sidang per kelompok. Kelompok yang lewat tenggat bisa diingatkan atau diberi perpanjangan.">
        <x-ui.button variant="outline" icon="bell-alert">Ingatkan semua yang terlambat</x-ui.button>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.info-box label="Sedang berjalan" value="1 kelompok" />
        <x-ui.info-box label="Lewat tenggat" value="2 kelompok" />
        <x-ui.info-box label="Selesai" value="1 kelompok" />
    </div>

    <x-ui.table :headers="['Kelompok', 'Tahap', 'Poin revisi', 'Persetujuan penguji', 'Tenggat', 'Status', '']">
        @foreach ($rows as [$kel, $tahap, $poin, $setuju, $tenggat, $status])
            <tr>
                <td class="font-medium">{{ $kel }}</td>
                <td>{{ $tahap }}</td>
                <td>{{ $poin }}</td>
                <td>{{ $setuju }}</td>
                <td class="whitespace-nowrap">{{ $tenggat }}</td>
                <td>
                    @if ($status === 'lewat')
                        <x-ui.badge-status tone="danger">Lewat tenggat</x-ui.badge-status>
                    @else
                        <x-ui.badge-status :status="$status" />
                    @endif
                </td>
                <td class="whitespace-nowrap text-right">
                    @if ($status === 'lewat')
                        <x-ui.button size="sm" variant="outline">Perpanjang</x-ui.button>
                    @endif
                    <x-ui.button size="sm" variant="ghost">Detail</x-ui.button>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</x-layouts::app>
