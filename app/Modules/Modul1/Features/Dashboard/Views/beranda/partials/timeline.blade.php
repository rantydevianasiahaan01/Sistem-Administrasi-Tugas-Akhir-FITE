{{--
    Timeline periode aktif: kegiatan berlangsung dan akan datang (maks. 4).
    Figma M01 > "Timeline Periode Aktif": langkah berbentuk lingkaran 28 px
    (hijau ✓ = selesai, biru angka = sedang berjalan, abu = akan datang) dengan garis penghubung.
--}}
@php
    $aktif = collect($data['timeline'])->firstWhere('status', 'ongoing');
    $statusLabel = ['done' => 'Selesai', 'ongoing' => 'Sedang berjalan', 'upcoming' => 'Akan datang'];
@endphp

<section class="space-y-3 pt-4">
    <div>
        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-text">Timeline Periode Aktif</h2>
        <p class="mt-2 text-[12.5px] leading-[18px] text-fite-text">
            @if ($data['period']['name'])
                TA {{ $data['period']['name'] }} · Semester {{ $data['period']['semester_label'] }}<br>
            @else
                {{ $data['period']['status_label'] }}<br>
            @endif
            Tahap aktif: {{ $aktif['name'] ?? '—' }}@if (\Illuminate\Support\Facades\Route::has('m1.timeline.index')) · <a href="{{ route('m1.timeline.index') }}" wire:navigate class="text-fite-primary underline">Lihat timeline lengkap</a>@endif
        </p>
    </div>

    @if ($data['timeline'] === [])
        <x-ui.empty-state icon="calendar" title="Belum ada kegiatan" description="Timeline prodi diisi Koordinator TA." />
    @else
        <x-ui.card class="p-6">
            <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($data['timeline'] as $i => $t)
                    <li>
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
                        <p class="mt-3.5 text-sm font-medium leading-[17px] text-fite-text">{{ $t['name'] }}</p>
                        <p class="mt-2 text-[12.5px] leading-4 text-fite-text-secondary">{{ $t['date_label'] }}</p>
                        <p @class([
                            'mt-1.5 text-[12.5px] leading-4',
                            'text-fite-primary' => $t['status'] === 'ongoing',
                            'text-fite-text-secondary' => $t['status'] !== 'ongoing',
                        ])>{{ $statusLabel[$t['status']] ?? '' }}</p>
                    </li>
                @endforeach
            </ol>
        </x-ui.card>
    @endif
</section>
