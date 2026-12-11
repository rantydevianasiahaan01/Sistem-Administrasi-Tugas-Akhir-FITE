{{--
    Timeline periode aktif: kegiatan berlangsung dan akan datang (maks. 4).
    Figma M01 > "Timeline Periode Aktif": langkah berbentuk lingkaran 28 px
    (hijau ✓ = selesai, biru angka = sedang berjalan, abu = akan datang) dengan garis penghubung.
--}}
@php
    $aktif = collect($data['timeline'])->firstWhere('status', 'ongoing');
    $statusLabel = ['done' => 'Selesai', 'ongoing' => 'Sedang berjalan', 'upcoming' => 'Akan datang'];
@endphp

{{-- 12 Des 2026: satu kartu berkepala seperti kartu Seminar & Sidang; di ponsel langkah tersusun rapat (lingkaran di kiri teks). --}}
<x-ui.card class="p-0">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-fite-border px-6 py-4">
        <div>
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Timeline Periode Aktif</h2>
            <p class="mt-1 text-[13px] text-fite-text-secondary">
                {{ $data['period']['name'] ? 'TA '.$data['period']['name'].' · Semester '.$data['period']['semester_label'] : $data['period']['status_label'] }}@if ($aktif) · Tahap aktif: <span class="font-medium text-fite-text">{{ $aktif['name'] }}</span>@endif
            </p>
        </div>
        @if (\Illuminate\Support\Facades\Route::has('m1.timeline.index'))
            <x-ui.button variant="secondary" size="sm" :href="route('m1.timeline.index')" wire:navigate>Lihat timeline lengkap</x-ui.button>
        @endif
    </div>

    @if ($data['timeline'] === [])
        <x-ui.empty-state icon="calendar" title="Belum ada kegiatan" description="Timeline prodi diisi Koordinator TA." class="border-0" />
    @else
        <ol class="grid gap-5 px-6 py-5 sm:grid-cols-2 sm:gap-6 lg:grid-cols-4">
            @foreach ($data['timeline'] as $i => $t)
                <li class="flex items-start gap-3 sm:block">
                    <div class="flex items-center gap-3">
                        <span @class([
                            'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                            'bg-fite-success text-white' => $t['status'] === 'done',
                            'bg-fite-primary text-white' => $t['status'] === 'ongoing',
                            'bg-fite-disabled text-fite-text-secondary' => $t['status'] === 'upcoming',
                        ])>
                            @if ($t['status'] === 'done') ✓ @else {{ $i + 1 }} @endif
                        </span>
                        @unless ($loop->last)
                            <span @class([
                                'hidden h-px flex-1 lg:block',
                                'bg-fite-success' => $t['status'] === 'done',
                                'bg-fite-border' => $t['status'] !== 'done',
                            ])></span>
                        @endunless
                    </div>
                    <div class="min-w-0 sm:mt-3.5">
                        <p class="text-sm font-medium leading-[17px] text-fite-text">{{ $t['name'] }}</p>
                        <p class="mt-1.5 text-[12.5px] leading-4 text-fite-text-secondary">{{ $t['date_label'] }}</p>
                        <p @class([
                            'mt-1 text-[12.5px] leading-4',
                            'font-medium text-fite-primary' => $t['status'] === 'ongoing',
                            'text-fite-text-secondary' => $t['status'] !== 'ongoing',
                        ])>{{ $statusLabel[$t['status']] ?? '' }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</x-ui.card>
