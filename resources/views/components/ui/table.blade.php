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
--}}
@props([
    'headers' => [],
    'empty' => false,
    'emptyTitle' => 'Belum ada data',
    'emptyDescription' => null,
])

<div {{ $attributes->class('overflow-hidden rounded-xl border border-fite-border bg-white') }}>
    @if ($empty)
        <x-ui.empty-state :title="$emptyTitle" :description="$emptyDescription" class="border-0" />
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-fite-border text-sm">
                <thead class="bg-fite-bg">
                    <tr>
                        @foreach ($headers as $header)
                            <th scope="col" class="px-4 py-3 text-start font-medium text-fite-text-secondary">
                                {{ $header }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-fite-border [&_td]:px-4 [&_td]:py-3">
                    {{ $slot }}
                </tbody>
            </table>
        </div>
    @endif
</div>
