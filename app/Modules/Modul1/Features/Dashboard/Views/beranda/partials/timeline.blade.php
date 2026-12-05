{{-- Timeline periode aktif: kegiatan berlangsung dan akan datang (maks. 4). --}}
<section class="space-y-3">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-fite-text">Timeline Periode Aktif</h2>
            @if ($data['period']['name'])
                <p class="mt-1 text-xs text-fite-text-secondary">TA {{ $data['period']['name'] }} · Semester {{ $data['period']['semester_label'] }}</p>
            @endif
        </div>
        <span class="rounded-full bg-fite-tint px-2.5 py-1 text-xs font-medium text-fite-primary">{{ $data['period']['status_label'] }}</span>
    </div>

    @if ($data['timeline'] === [])
        <x-ui.empty-state title="Belum ada kegiatan" description="Timeline prodi diisi Koordinator TA." />
    @else
        <ol class="grid gap-5 rounded-xl border border-fite-border bg-white p-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($data['timeline'] as $i => $t)
                <li class="space-y-2">
                    <div class="flex items-center gap-2">
                        <span @class([
                            'flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-medium',
                            'bg-fite-primary text-white' => $t['status'] === 'ongoing',
                            'bg-[#EEF0F3] text-fite-text-secondary' => $t['status'] !== 'ongoing',
                        ])>{{ $i + 1 }}</span>
                        @unless ($loop->last)
                            <span class="hidden h-px flex-1 bg-fite-border lg:block"></span>
                        @endunless
                    </div>
                    <p class="text-sm font-medium text-fite-text">{{ $t['name'] }}</p>
                    <p class="text-xs text-fite-text-secondary">{{ $t['date_label'] }}@if ($t['status'] === 'ongoing') · berlangsung @endif</p>
                </li>
            @endforeach
        </ol>
    @endif
</section>
