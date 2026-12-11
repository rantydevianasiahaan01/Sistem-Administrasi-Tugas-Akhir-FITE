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
    use App\Contracts\Modul2\Assessment\AssessmentPhase;
    use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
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

    // HTML v6: selalu 4 kegiatan asesmen FITE (sama dengan tab Pengajuan Seminar/Sidang). Kegiatan yang belum
    // dikonfigurasi tetap tampil sebagai tab tergembok; kegiatan di luar daftar ini ditaruh sesudahnya.
    $kanon = ['Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II'];
    if ($hasil !== []) {
        $nama = array_map(fn ($x) => $x['stage']->name, $hasil);
        foreach ($kanon as $n) {
            if (! in_array($n, $nama, true)) {
                $hasil[] = ['stage' => (object) ['id' => null, 'name' => $n], 'r' => null];
            }
        }
        $urut = fn ($x) => ($k = array_search($x['stage']->name, $kanon, true)) === false ? 100 : $k;
        usort($hasil, fn ($a, $b) => $urut($a) <=> $urut($b)); // usort stabil: tahap lain tetap urut konfigurasi
    }

    // Fase berurutan (12 Des 2026): kegiatan berikutnya baru terbuka setelah kegiatan sebelumnya SELESAI di Modul 2
    // (kontrak AssessmentStatusProvider, fase Completed = lulus dan revisi tuntas), bukan sekadar siap maju.
    // Kegiatan aktif = kegiatan terkonfigurasi pertama yang belum selesai (semua selesai: yang terakhir).
    try {
        $selesai = collect(app(AssessmentStatusProvider::class)->forGroup($group->id))
            ->filter(fn ($s) => $s->phase === AssessmentPhase::Completed)->pluck('stageId')->all();
    } catch (\Throwable) {
        $selesai = [];
    }
    $aktif = 0;
    foreach ($hasil as $i => $x) {
        if ($x['r'] === null) {
            continue;
        }
        $aktif = $i;
        if (! in_array($x['stage']->id, $selesai, true)) {
            break;
        }
    }
    // Tergembok (tidak dapat dipilih): sesudah kegiatan aktif, atau belum dikonfigurasi.
    $gembok = fn (int $i) => $i > $aktif || $hasil[$i]['r'] === null;
@endphp

@if ($hasil === [])
    <x-ui.empty-state icon="check-badge" title="Belum ada kegiatan asesmen" description="Kegiatan asesmen kelompok ini belum dikonfigurasi Koordinator TA." />
@else
    <div x-data="{ k: {{ $aktif }} }" {{ $attributes }}>
        <div class="inline-flex max-w-full gap-1 overflow-x-auto rounded-xl border border-fite-border bg-white p-1" role="tablist" aria-label="Kegiatan asesmen">
            @foreach ($hasil as $i => $x)
                @if ($gembok($i))
                    {{-- Fase berurutan: kegiatan berikutnya terbuka setelah kegiatan sebelumnya dinyatakan lulus. --}}
                    <span role="tab" aria-selected="false" aria-disabled="true"
                          title="{{ $x['r'] === null && $i < $aktif ? $x['stage']->name.' belum dikonfigurasi Koordinator TA' : $x['stage']->name.' terbuka setelah '.($hasil[$i - 1]['stage']->name ?? 'kegiatan sebelumnya').' dinyatakan lulus' }}"
                          class="inline-flex shrink-0 cursor-not-allowed items-center gap-1.5 whitespace-nowrap rounded-lg px-4 py-2 text-sm text-fite-muted">
                        <flux:icon.lock-closed variant="micro" class="size-4" aria-hidden="true" />{{ $x['stage']->name }}
                    </span>
                @else
                    <button type="button" role="tab" x-on:click="k = {{ $i }}" x-bind:aria-selected="k === {{ $i }}"
                            class="inline-flex shrink-0 items-center whitespace-nowrap rounded-lg px-4 py-2 text-sm transition-colors"
                            x-bind:class="k === {{ $i }} ? 'bg-fite-nav-active font-semibold text-fite-primary-dark' : 'text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text'">
                        {{ $x['stage']->name }}{{ $i === $aktif ? ' · aktif' : '' }}
                    </button>
                @endif
            @endforeach
        </div>

        @foreach ($hasil as $i => $x)
            @continue($gembok($i))
            @php
                $r = $x['r'];
                $kolom = $r->members[0]->checks ?? [];
            @endphp
            <div x-show="k === {{ $i }}" @if ($i !== $aktif) x-cloak @endif wire:key="kesiapan-{{ $x['stage']->id }}">
                <p class="mt-3 text-[13px] text-fite-text-secondary">
                    Fase {{ $i === $aktif ? 'aktif' : 'dipilih' }}: <span class="font-semibold text-fite-text">{{ $x['stage']->name }}</span>{{ $kolom !== [] ? '. Syarat: '.collect($kolom)->pluck('label')->join(', ').'.' : '.' }}
                </p>
                <div class="mt-3 overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel kesiapan maju, dapat digeser ke samping">
                    <table class="w-full min-w-[760px] text-sm" data-no-number>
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
                                        <span class="whitespace-nowrap font-medium text-fite-text">{{ $m->name }}</span>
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
