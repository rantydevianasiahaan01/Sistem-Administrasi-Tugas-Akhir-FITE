{{--
    Kartu berjudul berisi tabel (Figma BAAF Modul 2 B04–B08, B16–B21): judul 17/600, keterangan 12.5,
    kepala tabel #F8FAFC tetap tampil saat kosong, baris kosong "Tidak ada antrean saat ini." di tengah.
    <x-ui.panel-table title="Sudah dipublikasikan" description="…" :headers="['Kelompok', 'Judul']" empty-text="Belum ada jadwal." :empty="$rows === []">
        <tr>…</tr>
    </x-ui.panel-table>
--}}
@props([
    'title',
    'description' => null,
    'headers' => [],
    'empty' => false,
    'emptyText' => 'Tidak ada antrean saat ini.',
])

<section {{ $attributes->class('rounded-xl border border-fite-border bg-white p-6 shadow-fite-card') }}>
    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">{{ $title }}</h2>
    @if ($description)
        <p class="mt-1.5 text-[12.5px] text-fite-text-secondary">{{ $description }}</p>
    @endif

    <div class="mt-4 overflow-x-auto" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
        <table class="min-w-full text-sm text-fite-text">
            <thead class="bg-fite-subtle">
                <tr>
                    @foreach ($headers as $h)
                        <th scope="col" class="h-10 px-4 text-start text-xs font-medium text-fite-text-secondary">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="[&_td]:px-4 [&_td]:py-3.5 [&_td]:align-top [&_tr]:border-t [&_tr]:border-fite-divider">
                @if ($empty)
                    <tr><td colspan="{{ max(count($headers), 1) }}" class="py-7! text-center text-fite-text-secondary">{{ $emptyText }}</td></tr>
                @else
                    {{ $slot }}
                @endif
            </tbody>
        </table>
    </div>
</section>
