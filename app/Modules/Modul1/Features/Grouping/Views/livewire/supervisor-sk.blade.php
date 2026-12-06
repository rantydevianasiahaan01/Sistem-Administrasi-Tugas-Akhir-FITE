{{-- Data SK Pembimbing (Figma B10; FR-M03-07). --}}
<div>
    <x-ui.page-header title="Data SK Pembimbing" description="Ekspor data, tanda tangani di luar sistem, lalu unggah PDF SK sebagai lampiran pengumuman." />
    @if ($notice !== '')<x-ui.alert variant="success" class="mb-4">{{ $notice }}</x-ui.alert>@endif

    <div class="mb-4 flex flex-wrap gap-3">
        @if ($programs !== [])
            <flux:select wire:model.live="prodi" label="Program studi" class="max-w-[260px]">
                @foreach ($programs as $p)<flux:select.option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</flux:select.option>@endforeach
            </flux:select>
        @endif
        <flux:select wire:model.live="periode" label="Periode" class="max-w-[220px]">
            @foreach ($periods as $p)<flux:select.option value="{{ $p->id }}">{{ $p->name }}</flux:select.option>@endforeach
        </flux:select>
    </div>
    <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
        <div class="w-full max-w-[320px]"><flux:input wire:model.live.debounce.300ms="cari" placeholder="Cari NIM, nama, atau judul" icon="magnifying-glass" /></div>
        @if ($prodi)
            <x-ui.button icon="arrow-down-tray" :href="route('m1.exports.supervisor-sk', ['study_program_id' => $prodi, 'period_id' => $periode])">Ekspor Excel</x-ui.button>
        @endif
    </div>
    <p class="mb-4 text-xs text-fite-text-secondary">{{ $total }} mahasiswa siap diekspor.@if ($skipped > 0) {{ $skipped }} kelompok belum dipublikasikan pembimbingnya atau judulnya belum disetujui sehingga tidak ikut diekspor.@endif</p>

    <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card">
        <table class="w-full min-w-[860px] text-sm">
            <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary">
                <tr>@foreach (['NIM', 'Mahasiswa', 'Kelompok', 'Judul', 'Pembimbing'] as $h)<th class="p-4 font-medium">{{ $h }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr class="border-t border-fite-border align-top" wire:key="sk-{{ $r['nim'] }}">
                        <td class="p-4">{{ $r['nim'] }}</td>
                        <td class="p-4 font-medium">{{ $r['name'] }}</td>
                        <td class="p-4">{{ $r['code'] }}</td>
                        <td class="max-w-[320px] p-4">{{ $r['title'] }}</td>
                        <td class="p-4 text-xs"><p>{{ $r['p1'] }}</p>@if ($r['p2'] !== '')<p class="text-fite-text-secondary">{{ $r['p2'] }}</p>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-fite-text-secondary">Belum ada kelompok dengan pembimbing dipublikasikan dan judul disetujui.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 rounded-xl border border-fite-border bg-white p-5 shadow-fite-card">
        <h2 class="text-[17px] font-semibold text-fite-text">Unggah SK Pembimbing (PDF bertanda tangan)</h2>
        <p class="mt-1 text-xs text-fite-text-secondary">Diterbitkan sebagai pengumuman tersemat untuk prodi terpilih, dengan PDF sebagai lampiran.</p>
        <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
            <flux:input wire:model="judul" label="Judul pengumuman (opsional)" placeholder="SK Pembimbing Tugas Akhir …" />
            <input type="file" wire:model="berkas" accept=".pdf" class="block text-sm" aria-label="PDF SK">
        </div>
        @error('berkas')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <div class="mt-3 flex items-center gap-3">
            <x-ui.button icon="arrow-up-tray" wire:click="terbitkan" wire:loading.attr="disabled" wire:target="terbitkan,berkas">Unggah &amp; publikasikan SK</x-ui.button>
            <span class="text-xs text-fite-text-secondary">PDF · maks. 10 MB</span>
        </div>
    </div>
</div>
