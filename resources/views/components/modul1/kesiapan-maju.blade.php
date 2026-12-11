{{--
    Kesiapan maju per kegiatan asesmen (HTML v6 TabKesiapan; FR-M05-08). Dipakai tab Ringkasan dan Dokumen ruang kelompok
    serta halaman /kelompok/{group}/kesiapan. Data dari kontrak publik ReadinessService (sama dengan yang dibaca gerbang
    pengajuan seminar/sidang Modul 2), dihitung ulang setiap kali halaman dibuka.

    <x-modul1.kesiapan-maju :group="$group" />
--}}
@props(['group'])

@php
    use App\Contracts\Modul1\Configuration\ConfigurationReader;
    use App\Contracts\Modul1\Readiness\ReadinessService;
    use App\Shared\Support\TanggalWib;

    $hasil = [];
    try {
        $tahap = app(ConfigurationReader::class)->snapshotForGroup($group->id)->stages;
    } catch (\Throwable) {
        $tahap = [];
    }
    usort($tahap, fn ($a, $b) => $a->order <=> $b->order);
    foreach ($tahap as $s) {
        try {
            $hasil[] = ['stage' => $s, 'r' => app(ReadinessService::class)->evaluate($group->id, $s->id)];
        } catch (\Throwable) {
            // tahap tanpa data kesiapan: dilewati
        }
    }
    $nim = collect($group->members)->mapWithKeys(fn ($m) => [$m->studentId => $m->username])->all();
    // Kegiatan aktif = kegiatan pertama yang belum siap maju (semua siap: kegiatan terakhir).
    $aktif = 0;
    foreach ($hasil as $i => $x) {
        $aktif = $i;
        if (! $x['r']->ready) {
            break;
        }
    }
@endphp

@if ($hasil === [])
    <x-ui.empty-state icon="check-badge" title="Belum ada kegiatan asesmen" description="Kegiatan asesmen kelompok ini belum dikonfigurasi Koordinator TA." />
@else
    <div x-data="{ k: {{ $aktif }} }" {{ $attributes }}>
        <div class="inline-flex max-w-full flex-wrap gap-1 rounded-lg border border-fite-border bg-white p-1" role="tablist" aria-label="Kegiatan asesmen">
            @foreach ($hasil as $i => $x)
                <button type="button" role="tab" x-on:click="k = {{ $i }}" x-bind:aria-selected="k === {{ $i }}"
                        class="rounded-md px-3.5 py-2 text-sm transition-colors"
                        x-bind:class="k === {{ $i }} ? 'bg-fite-nav-active font-semibold text-fite-primary' : 'text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text'">
                    @if ($i > $aktif)<flux:icon.lock-closed variant="micro" class="me-1 inline size-3.5 align-[-2px]" aria-hidden="true" />@endif{{ $x['stage']->name }}{{ $i === $aktif ? ' · aktif' : '' }}
                </button>
            @endforeach
        </div>

        @foreach ($hasil as $i => $x)
            @php
                $r = $x['r'];
                $kolom = $r->members[0]->checks ?? [];
            @endphp
            <div x-show="k === {{ $i }}" @if ($i !== $aktif) x-cloak @endif wire:key="kesiapan-{{ $x['stage']->id }}">
                <p class="mt-3 text-[13px] text-fite-text-secondary">
                    <span class="font-semibold text-fite-text">{{ $x['stage']->name }}</span>{{ $kolom !== [] ? '. Syarat: '.collect($kolom)->pluck('label')->join(', ').'.' : '.' }}
                </p>
                <div class="mt-3 overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel kesiapan maju, dapat digeser ke samping">
                    <table class="w-full min-w-[760px] text-sm">
                        <thead class="bg-fite-subtle text-left text-xs text-fite-text-secondary">
                            <tr>
                                <th class="p-4 font-medium">Mahasiswa</th>
                                @foreach ($kolom as $c)<th class="p-4 font-medium">{{ $c->label }}</th>@endforeach
                                <th class="p-4 font-medium">Siap maju</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($r->members as $m)
                                <tr class="border-t border-fite-border align-top">
                                    <td class="p-4">
                                        <span class="font-medium text-fite-text">{{ $m->name }}</span>
                                        <span class="block text-xs text-fite-text-secondary">{{ $nim[$m->studentId] ?? '' }}</span>
                                    </td>
                                    @foreach ($m->checks as $c)
                                        <td class="p-4">
                                            <span @class(['font-medium', 'text-[#166534]' => $c->passed, 'text-fite-danger' => ! $c->passed]) aria-hidden="true">{{ $c->passed ? '✓' : '✕' }}</span>
                                            {{ $c->detail ?? ($c->passed ? 'Terpenuhi' : 'Belum') }}
                                        </td>
                                    @endforeach
                                    <td class="p-4"><x-ui.badge-status status="x" dot :tone="$m->ready ? 'success' : 'danger'">{{ $m->ready ? 'Siap maju' : 'Belum siap' }}</x-ui.badge-status></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-fite-text-secondary">Dihitung {{ TanggalWib::singkat($r->evaluatedAt) }} · dipakai pemeriksaan otomatis saat mengajukan seminar/sidang.</p>
            </div>
        @endforeach
    </div>
@endif
