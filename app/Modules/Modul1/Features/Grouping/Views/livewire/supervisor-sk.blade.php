<div class="space-y-6">
    <x-ui.page-header title="Data SK Pembimbing" description="Unduh data pembimbing yang sudah dipublikasikan sebagai bahan SK Pembimbing (.xlsx). SK yang sudah ditandatangani Dekan diterbitkan lewat pengumuman berlampiran PDF.">
        @if ($downloadUrl && count($preview['rows']) > 0)
            <x-ui.button icon="arrow-down-tray" :href="$downloadUrl">Unduh .xlsx</x-ui.button>
        @endif
    </x-ui.page-header>

    <div class="flex flex-wrap items-end gap-4">
        @if ($isBaaf)
            <div class="w-64">
                <flux:select wire:model.live="studyProgramId" label="Prodi">
                    @foreach ($programs as $p)
                        <flux:select.option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
        <div class="w-64">
            <flux:select wire:model.live="periodId" label="Periode">
                @foreach ($periodOptions as $p)
                    <flux:select.option value="{{ $p->id }}">{{ $p->name }} ({{ $p->semester === 'odd' ? 'Ganjil' : 'Genap' }}){{ $p->isActive ? ' · aktif' : '' }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    @if ($period === null)
        <x-ui.empty-state title="Belum ada periode" description="Prodi ini belum punya periode akademik." />
    @else
        <p class="text-sm text-fite-text-secondary">
            {{ $preview['groups'] }} kelompok · {{ count($preview['rows']) }} mahasiswa siap diekspor
            @if (count($preview['skipped']) > 0) · {{ count($preview['skipped']) }} kelompok dilewati @endif
        </p>

        @if (count($preview['skipped']) > 0)
            <x-ui.alert variant="warning" heading="Kelompok yang tidak ikut diekspor">
                <ul class="list-inside list-disc">
                    @foreach ($preview['skipped'] as $s)
                        <li>{{ $s['code'] }} ({{ $s['name'] }}): {{ $s['reason_label'] }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <x-ui.table
            :headers="['Kelompok', 'NIM', 'Mahasiswa', 'Judul', 'Pembimbing 1', 'Pembimbing 2']"
            :empty="count($preview['rows']) === 0"
            empty-title="Belum ada data SK"
            empty-description="Belum ada kelompok yang pembimbingnya dipublikasikan pada periode ini."
        >
            @foreach ($preview['rows'] as $i => $r)
                <tr wire:key="sk-{{ $i }}">
                    <td class="font-medium">{{ $r['group_code'] }}</td>
                    <td>{{ $r['nim'] }}</td>
                    <td>{{ $r['student_name'] }}</td>
                    <td>{{ $r['title'] ?: '—' }}</td>
                    <td>{{ $r['supervisor_1_name'] }}</td>
                    <td>{{ $r['supervisor_2_name'] ?: '—' }}</td>
                </tr>
            @endforeach
        </x-ui.table>

        @if ($announcementsUrl && count($preview['rows']) > 0)
            <x-ui.alert variant="info" heading="Terbitkan SK">
                Setelah SK ditandatangani, terbitkan lewat
                <a href="{{ $announcementsUrl }}" class="font-semibold underline">Kelola Pengumuman</a>
                dengan lampiran PDF SK dan target prodi ini.
            </x-ui.alert>
        @endif
    @endif
</div>
