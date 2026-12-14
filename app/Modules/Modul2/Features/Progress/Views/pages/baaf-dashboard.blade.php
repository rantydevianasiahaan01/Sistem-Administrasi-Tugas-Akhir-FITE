{{-- Dashboard BAAF / Ringkasan Asesmen (Figma "PERUBAHAN · HTML v6" B04), route m2.overview untuk BAAF. --}}
@php
    $cards = [
        ['label' => 'Kelompok siap dijadwalkan', 'value' => $kpis['readyToSchedule'], 'route' => 'm2.schedules.index'],
        ['label' => 'Artefak menunggu verifikasi', 'value' => $kpis['artifactsPending'], 'route' => 'm2.graduation.index'],
        ['label' => 'Surat siap diterbitkan', 'value' => $kpis['lettersReady'], 'route' => 'm2.graduation.letters'],
    ];
@endphp

<x-layouts::app title="Ringkasan Asesmen">
    <div class="mx-auto w-full max-w-[1120px] space-y-6">
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-6">
            <x-ui.page-header
                class="flex-1 border-b-0! pb-0!"
                title="Dashboard BAAF"
                description="Ruang & tautan Zoom, verifikasi artefak, dan penerbitan surat seluruh prodi FITE. Berkas pengajuan seminar/sidang tidak diverifikasi BAAF."
            />
            <p class="shrink-0 pt-1 text-[12.5px] text-fite-text-secondary">
                {{ $simulated ? 'Hari ini (simulasi):' : 'Hari ini:' }}
                <span class="font-semibold text-fite-text">{{ $todayLabel }}</span>
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ($cards as $card)
                @php($href = Route::has($card['route']) ? route($card['route']) : null)
                <a
                    @if ($href) href="{{ $href }}" wire:navigate @endif
                    class="block rounded-xl border border-fite-border bg-white px-5 py-5 shadow-fite-card transition-colors hover:border-fite-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                >
                    <p class="text-[12.5px] text-fite-text-secondary">{{ $card['label'] }}</p>
                    <p class="mt-2 text-2xl font-semibold text-fite-text">{{ $card['value'] }}</p>
                </a>
            @endforeach
        </div>

        <x-ui.panel-table
            title="Jadwal seminar/sidang terbit"
            :headers="['Waktu', 'Kegiatan']"
            :empty="$schedules === []"
            empty-text="Belum ada jadwal seminar/sidang yang terbit."
        >
            @foreach ($schedules as $row)
                <tr>
                    <td class="whitespace-nowrap">{{ $row['waktu'] }}</td>
                    <td>{{ $row['kegiatan'] }}</td>
                </tr>
            @endforeach
        </x-ui.panel-table>
    </div>
</x-layouts::app>
