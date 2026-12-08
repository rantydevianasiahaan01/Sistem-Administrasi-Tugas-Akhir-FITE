{{--
    Beranda Koordinator TA (Figma K01 / GABUNGAN K-00, revisi tata letak 8 Des 2026).
    Urutan: angka ringkas → Perlu tindakan (hanya yang > 0, terbanyak di atas; sisanya dilipat) + Kesehatan bimbingan
    → Alur mahasiswa + Beban pembimbing → pintasan Seminar & Sidang (Modul 2). Angka dari DashboardBuilder.
--}}
@php
    $ikon = [
        'Verifikasi kelayakan pendaftaran' => 'clipboard-document-check',
        'Validasi usulan judul & tetapkan pembimbing' => 'user-plus',
        'Publikasikan pemetaan kelompok–judul–pembimbing' => 'megaphone',
        'Bentuk kelompok' => 'user-group',
        'Validasi formulir bimbingan' => 'document-check',
        'Tetapkan dosen penguji' => 'academic-cap',
        'Validasi Turnitin & GenAI' => 'shield-check',
        'Validasi MoM, LA & LA MoM' => 'chat-bubble-left-right',
    ];
    $perlu = collect($actions)->filter(fn ($a) => $a['count'] > 0)->sortByDesc('count')->values();
    $beres = collect($actions)->filter(fn ($a) => $a['count'] === 0)->values();
    $h = $health['counts'];
    $perhatian = $h['peringatan'] + $h['tidak_aktif'];
    $puncak = max(1, ...array_column($funnel, 'count'));
    $bebanMaks = max(1, ...array_map(fn ($l) => $l['primary'] + $l['secondary'], $loads ?: [['primary' => 0, 'secondary' => 0]]));
    $tile = [
        ['Perlu tindakan', $perlu->sum('count'), $perlu->count().' jenis tugas menunggu', 'bolt', 'bg-[#FFF7ED] text-[#C2410C]'],
        ['Bimbingan berjalan', $health['total'], 'kelompok dengan pembimbing aktif', 'book-open', 'bg-fite-tint text-fite-primary'],
        ['Perlu perhatian', $perhatian, 'kelompok peringatan / tidak aktif', 'exclamation-triangle', $perhatian > 0 ? 'bg-[#FEF2F2] text-fite-danger' : 'bg-[#F0FDF4] text-[#15803D]'],
        ['Mahasiswa Layak', $funnel[1]['count'], $funnel[2]['count'].' sudah berkelompok', 'academic-cap', 'bg-[#F0FDF4] text-[#15803D]'],
    ];
@endphp

{{-- Angka ringkas --}}
<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach ($tile as [$label, $angka, $ket, $ik, $warna])
        <div class="flex items-center gap-3 rounded-xl border border-fite-border bg-white p-4 shadow-fite-card">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $warna }}"><flux:icon :name="$ik" class="size-5" /></span>
            <span class="min-w-0">
                <span class="block text-2xl font-semibold leading-7 tabular-nums text-fite-heading">{{ $angka }}</span>
                <span class="block truncate text-[13px] font-medium text-fite-text">{{ $label }}</span>
                <span class="block truncate text-[11.5px] text-fite-text-secondary">{{ $ket }}</span>
            </span>
        </div>
    @endforeach
</div>

<div class="grid gap-6 lg:grid-cols-3">
    {{-- Perlu tindakan Anda --}}
    <x-ui.card class="p-0 lg:col-span-2">
        <div class="flex items-center justify-between gap-3 border-b border-fite-divider px-6 py-4">
            <h2 class="text-[17px] font-semibold text-fite-text">Perlu tindakan Anda</h2>
            @if ($perlu->isNotEmpty())
                <span class="rounded-full bg-[#FFF7ED] px-2.5 py-0.5 text-xs font-semibold text-[#C2410C]">{{ $perlu->sum('count') }} menunggu</span>
            @endif
        </div>

        @if ($perlu->isEmpty())
            <div class="flex items-center gap-4 px-6 py-8">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#F0FDF4] text-[#15803D]"><flux:icon.check-badge class="size-6" /></span>
                <div>
                    <p class="font-semibold text-fite-text">Semua beres untuk saat ini</p>
                    <p class="text-[13px] text-fite-text-secondary">Tidak ada pendaftaran, usulan, atau validasi yang menunggu Anda.</p>
                </div>
            </div>
        @else
            <ul class="divide-y divide-fite-divider">
                @foreach ($perlu as $a)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-6 py-4 transition hover:bg-fite-subtle/60">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-fite-tint text-fite-primary">
                            <flux:icon :name="$ikon[$a['label']] ?? 'arrow-right-circle'" class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 text-sm font-semibold text-fite-text">
                                {{ $a['label'] }}
                                <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-[#FFF7ED] px-1.5 text-[11px] font-semibold text-[#C2410C]">{{ $a['count'] }}</span>
                            </p>
                            @if ($a['description'] !== '')
                                <p class="mt-0.5 line-clamp-2 text-xs text-fite-text-secondary">{{ $a['description'] }}</p>
                            @endif
                        </div>
                        @if ($a['url'])
                            <x-ui.button size="sm" :href="$a['url']" wire:navigate>{{ $a['button'] }}</x-ui.button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($beres->isNotEmpty())
            <details class="group border-t border-fite-divider">
                <summary class="flex cursor-pointer list-none items-center gap-2 px-6 py-3 text-[13px] text-fite-text-secondary hover:text-fite-text">
                    <flux:icon.check-circle class="size-4 text-fite-success" />
                    {{ $beres->count() }} tugas lain tidak ada yang menunggu
                    <flux:icon.chevron-down class="ms-auto size-4 transition group-open:rotate-180" />
                </summary>
                <div class="flex flex-wrap gap-2 px-6 pb-4">
                    @foreach ($beres as $a)
                        @if ($a['url'])
                            <a href="{{ $a['url'] }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-full border border-fite-border px-3 py-1.5 text-xs text-fite-text hover:border-fite-primary/40 hover:bg-fite-tint">
                                <flux:icon :name="$ikon[$a['label']] ?? 'arrow-right-circle'" class="size-3.5 text-fite-text-secondary" /> {{ $a['label'] }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </details>
        @endif
    </x-ui.card>

    {{-- Kesehatan bimbingan --}}
    <x-ui.card class="flex flex-col p-6">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-[17px] font-semibold text-fite-text">Kesehatan bimbingan</h2>
            <span class="text-xs text-fite-text-secondary">{{ $health['total'] }} kelompok</span>
        </div>

        @if ($health['total'] === 0)
            <p class="mt-4 text-[13px] text-fite-text-secondary">Belum ada kelompok dengan pembimbing yang dipublikasikan.</p>
        @else
            <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-fite-subtle" role="img"
                 aria-label="{{ $h['aktif'] }} aktif, {{ $h['peringatan'] }} peringatan, {{ $h['tidak_aktif'] }} tidak aktif">
                @foreach ([['aktif', 'bg-fite-success'], ['peringatan', 'bg-[#F59E0B]'], ['tidak_aktif', 'bg-fite-danger']] as [$k, $w])
                    @if ($h[$k] > 0)<span class="{{ $w }} h-full" style="width: {{ $h[$k] / $health['total'] * 100 }}%"></span>@endif
                @endforeach
            </div>
            <dl class="mt-3 grid grid-cols-3 gap-2 text-center">
                @foreach ([['aktif', 'Aktif', 'text-[#15803D]'], ['peringatan', 'Peringatan', 'text-[#B45309]'], ['tidak_aktif', 'Tidak aktif', 'text-fite-danger']] as [$k, $l, $w])
                    <div class="rounded-lg bg-fite-subtle py-2">
                        <dd class="text-lg font-semibold tabular-nums {{ $w }}">{{ $h[$k] }}</dd>
                        <dt class="text-[11px] text-fite-text-secondary">{{ $l }}</dt>
                    </div>
                @endforeach
            </dl>

            @if ($health['attention'] !== [])
                <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-fite-text-secondary">Paling lama tanpa aktivitas</p>
                <ul class="mt-2 space-y-1">
                    @foreach ($health['attention'] as $g)
                        <li>
                            <a @if ($g['url']) href="{{ $g['url'] }}" wire:navigate @endif class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-fite-subtle">
                                <span @class(['size-2 shrink-0 rounded-full', 'bg-fite-danger' => $g['status'] === 'tidak_aktif', 'bg-[#F59E0B]' => $g['status'] !== 'tidak_aktif'])></span>
                                <span class="font-medium text-fite-text">{{ $g['name'] }}</span>
                                <span class="min-w-0 flex-1 truncate text-xs text-fite-text-secondary">{{ $g['title'] }}</span>
                                <span class="shrink-0 text-xs font-medium text-fite-text-secondary">{{ $g['weeks'] }} mgg</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-5 flex items-center gap-2 text-[13px] text-[#15803D]"><flux:icon.check-circle class="size-4" /> Semua kelompok aktif minggu ini.</p>
            @endif
        @endif

        @if ($health['url'])
            <a href="{{ $health['url'] }}" wire:navigate class="mt-auto inline-flex items-center gap-1 pt-4 text-sm font-semibold text-fite-primary hover:underline">
                Buka Pemantauan <flux:icon.arrow-right class="size-4" />
            </a>
        @endif
    </x-ui.card>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    {{-- Alur mahasiswa --}}
    <x-ui.card class="p-6">
        <h2 class="text-[17px] font-semibold text-fite-text">Alur mahasiswa periode ini</h2>
        <p class="mt-0.5 text-[13px] text-fite-text-secondary">Di tahap mana mahasiswa paling banyak tertahan.</p>
        <ol class="mt-4 space-y-2.5">
            @foreach ($funnel as $i => $f)
                <li class="grid grid-cols-[120px_1fr_auto] items-center gap-3 text-sm">
                    <span class="text-fite-text-secondary">{{ $f['label'] }}</span>
                    <span class="h-2.5 overflow-hidden rounded-full bg-fite-subtle">
                        <span class="block h-full rounded-full bg-fite-primary" style="width: {{ max($f['count'] > 0 ? 3 : 0, $f['count'] / $puncak * 100) }}%; opacity: {{ 1 - $i * 0.13 }}"></span>
                    </span>
                    <span class="w-8 text-right font-semibold tabular-nums text-fite-text">{{ $f['count'] }}</span>
                </li>
            @endforeach
        </ol>
    </x-ui.card>

    {{-- Beban pembimbing --}}
    <x-ui.card class="p-6">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-[17px] font-semibold text-fite-text">Beban pembimbing</h2>
            <span class="flex items-center gap-3 text-[11px] text-fite-text-secondary">
                <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-fite-primary"></span>Utama</span>
                <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-fite-primary/35"></span>Pendamping</span>
            </span>
        </div>
        @if ($loads === [])
            <p class="mt-4 text-[13px] text-fite-text-secondary">Muncul setelah pembimbing kelompok dipublikasikan.</p>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($loads as $l)
                    <li class="text-sm">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="truncate text-fite-text">{{ $l['name'] }}</span>
                            <span class="shrink-0 text-xs text-fite-text-secondary">{{ $l['primary'] }} utama · {{ $l['secondary'] }} pendamping</span>
                        </div>
                        <span class="mt-1 flex h-2 overflow-hidden rounded-full bg-fite-subtle">
                            <span class="h-full bg-fite-primary" style="width: {{ $l['primary'] / $bebanMaks * 100 }}%"></span>
                            <span class="h-full bg-fite-primary/35" style="width: {{ $l['secondary'] / $bebanMaks * 100 }}%"></span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>

{{-- Seminar & Sidang (Modul 2): pintasan --}}
<section>
    <h2 class="mb-3 text-[15px] font-semibold text-fite-text">Seminar &amp; Sidang</h2>
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($m2Actions as $a)
            @if ($a['url'])
                <a href="{{ $a['url'] }}" wire:navigate class="group flex items-center justify-between gap-2 rounded-xl border border-fite-border bg-white px-4 py-3 text-sm text-fite-text shadow-fite-card transition hover:border-fite-primary/40 hover:bg-fite-tint">
                    <span class="min-w-0">{{ \Illuminate\Support\Str::before($a['label'], ' (') }}</span>
                    @if ($a['count'] > 0)<span class="rounded-full bg-[#FFF7ED] px-2 text-[11px] font-semibold text-[#C2410C]">{{ $a['count'] }}</span>@endif
                    <flux:icon.arrow-up-right class="size-4 shrink-0 text-fite-text-secondary transition group-hover:text-fite-primary" />
                </a>
            @endif
        @endforeach
    </div>
</section>
