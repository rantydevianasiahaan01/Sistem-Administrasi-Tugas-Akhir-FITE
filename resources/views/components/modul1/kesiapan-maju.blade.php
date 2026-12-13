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
    // Hanya empat tahap utama (Seminar Proposal, Sidang TA-I, Seminar Hasil, Sidang TA-II); sub-tahap bukan kegiatan asesmen.
    if (app()->bound(\App\Modules\Modul1\Contracts\Configuration\StageDirectory::class)) {
        $dir = app(\App\Modules\Modul1\Contracts\Configuration\StageDirectory::class);
        $tahap = array_values(array_filter($tahap, fn ($s) => $dir->find($s->id)?->parentId === null));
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

    // 12 Des 2026: judul kolom ringkas + keterangan kecil; isi sel ringkas, rincian (mis. "sejak …") di baris kedua.
    $judulKolom = function ($c): array {
        preg_match('/minimal (\d+)/', $c->label, $m);
        return match ($c->code) {
            'guidance_minimum' => ['MoM disetujui', isset($m[1]) ? 'min. '.$m[1] : null],
            'la_minimum' => ['LA mingguan', isset($m[1]) && (int) $m[1] > 1 ? 'tervalidasi · min. '.$m[1] : 'tanpa minimum'],
            'documents_approved' => ['Dokumen tahap', 'disetujui pembimbing'],
            'similarity_validated' => ['Turnitin & GenAI', 'divalidasi Koordinator'],
            default => [$c->label, null],
        };
    };
    $isiSel = function ($c): array {
        $teks = (string) ($c->detail ?? ($c->passed ? 'Terpenuhi' : 'Belum'));
        $teks = str_replace(' · tidak ada minimum', '', $teks);
        // LA mingguan minimal 1 (12 Des 2026): "0 dari 1" → "Belum divalidasi", "N dari 1" → "N tervalidasi".
        if ($c->code === 'la_minimum' && preg_match('/^(\d+) dari 1\b(.*)$/u', $teks, $la)) {
            $teks = ((int) $la[1] === 0 ? 'Belum divalidasi' : $la[1].' tervalidasi').$la[2];
        }
        if (preg_match('/^(.*?) (sejak .+)$/u', $teks, $m)) {
            return [$m[1], $m[2]];
        }

        return [$teks, null];
    };
@endphp

{{-- 12 Des 2026: satu kartu (judul, tab bergaris bawah, tabel bernomor); kalimat "Fase aktif … Syarat …" dihapus karena sama dengan judul kolom. --}}
<section {{ $attributes->class('overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card') }} aria-labelledby="judul-kesiapan">
    <div class="px-5 pt-4">
        <h2 id="judul-kesiapan" class="text-[17px] font-semibold text-fite-heading">Kesiapan maju</h2>
        <p class="mt-0.5 text-[13px] text-fite-text-secondary">
            Syarat pengajuan seminar dan sidang, diperiksa otomatis.@if ($hasil !== [] && $hasil[$aktif]['r']) Diperbarui {{ TanggalWib::singkat($hasil[$aktif]['r']->evaluatedAt) }}.@endif
        </p>
    </div>

    @if ($hasil === [])
        <p class="mt-4 border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Kegiatan asesmen belum dikonfigurasi Koordinator TA.</p>
    @else
        <div x-data="{ k: {{ $aktif }} }">
            {{-- 12 Des 2026: tab kapsul; tab terbuka menampilkan syarat terpenuhi/total (kuning bila belum lengkap,
                 hijau bila lengkap). Syarat terpenuhi bila semua anggota lulus syarat itu. Tab berikutnya tergembok. --}}
            <div class="px-5 pt-3 pb-4">
                <nav class="inline-flex max-w-full gap-1 overflow-x-auto rounded-xl border border-fite-border bg-white p-1" role="tablist" aria-label="Kegiatan asesmen">
                    @foreach ($hasil as $i => $x)
                        @if ($gembok($i))
                            {{-- Fase berurutan: kegiatan berikutnya terbuka setelah kegiatan sebelumnya dinyatakan lulus. --}}
                            <span role="tab" aria-selected="false" aria-disabled="true"
                                  title="{{ $x['r'] === null && $i < $aktif ? $x['stage']->name.' belum dikonfigurasi Koordinator TA' : $x['stage']->name.' terbuka setelah '.($hasil[$i - 1]['stage']->name ?? 'kegiatan sebelumnya').' dinyatakan lulus' }}"
                                  class="inline-flex shrink-0 cursor-not-allowed items-center gap-1.5 whitespace-nowrap rounded-lg px-4 py-2 text-sm text-fite-muted">
                                <flux:icon.lock-closed variant="micro" class="size-4" aria-hidden="true" />{{ $x['stage']->name }}
                            </span>
                        @else
                            @php
                                $cek = $x['r']->members[0]->checks ?? [];
                                $totalSyarat = count($cek);
                                $syaratOk = collect(array_keys($cek))->filter(fn ($j) => collect($x['r']->members)->every(fn ($mm) => $mm->checks[$j]->passed ?? false))->count();
                                $lengkap = $totalSyarat > 0 && $syaratOk === $totalSyarat;
                            @endphp
                            <button type="button" role="tab" x-on:click="k = {{ $i }}" x-bind:aria-selected="k === {{ $i }}"
                                    class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-4 py-2 text-sm transition-colors"
                                    x-bind:class="k === {{ $i }} ? 'bg-[#E6F0FB] font-semibold text-fite-primary-dark' : 'text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text'">
                                {{ $x['stage']->name }}{{ $i === $aktif ? ' · aktif' : '' }}
                                @if ($totalSyarat > 0)
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums',
                                        'bg-[#DCFCE7] text-[#166534]' => $lengkap,
                                        'bg-[#FEF3C7] text-[#92400E]' => ! $lengkap,
                                    ]) title="{{ $syaratOk }} dari {{ $totalSyarat }} syarat terpenuhi">{{ $syaratOk }}/{{ $totalSyarat }}</span>
                                @endif
                            </button>
                        @endif
                    @endforeach
                </nav>
            </div>

            @foreach ($hasil as $i => $x)
                @continue($gembok($i))
                @php
                    $r = $x['r'];
                    $kolom = $r->members[0]->checks ?? [];
                @endphp
                <div x-show="k === {{ $i }}" @if ($i !== $aktif) x-cloak @endif wire:key="kesiapan-{{ $x['stage']->id }}"
                     class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Kesiapan maju {{ $x['stage']->name }}">
                    <table class="w-full min-w-[820px] text-sm">
                        <thead>
                            <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left align-top text-[13.5px] leading-snug text-fite-text">
                                <th class="w-48 px-5 py-3 font-semibold">Mahasiswa</th>
                                @foreach ($kolom as $c)
                                    @php([$judul, $ket] = $judulKolom($c))
                                    <th class="w-[19%] px-4 py-3">
                                        <span class="block font-semibold">{{ $judul }}</span>
                                        @if ($ket)<span class="mt-0.5 block text-[12.5px] font-normal text-fite-text-secondary">{{ $ket }}</span>@endif
                                    </th>
                                @endforeach
                                <th class="w-32 px-4 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-fite-divider">
                            @foreach ($r->members as $m)
                                <tr class="align-middle">
                                    <td class="px-5 py-3.5">
                                        <span class="block text-[14px] font-semibold text-fite-text">{{ $m->name }}</span>
                                        <span class="mt-0.5 block text-[12.5px] tabular-nums text-fite-text-secondary">{{ $nim[$m->studentId] ?? '' }}</span>
                                    </td>
                                    @foreach ($m->checks as $c)
                                        @php([$utama, $rinci] = $isiSel($c))
                                        <td class="px-4 py-3.5">
                                            <span class="flex items-start gap-1.5">
                                                @if ($c->passed)
                                                    <flux:icon.check-circle variant="mini" class="mt-0.5 size-4 shrink-0 text-fite-success" aria-hidden="true" />
                                                @else
                                                    <flux:icon.x-circle variant="mini" class="mt-0.5 size-4 shrink-0 text-fite-danger" aria-hidden="true" />
                                                @endif
                                                <span class="min-w-0">
                                                    <span @class(['block text-[14px]', 'text-fite-text' => $c->passed, 'font-medium text-fite-danger' => ! $c->passed])>{{ $utama }}</span>
                                                    @if ($rinci)<span class="mt-0.5 block text-[12.5px] text-fite-text-secondary">{{ $rinci }}</span>@endif
                                                </span>
                                            </span>
                                        </td>
                                    @endforeach
                                    <td class="px-4 py-3.5"><x-ui.badge-status status="x" dot :tone="$m->ready ? 'success' : 'danger'">{{ $m->ready ? 'Siap maju' : 'Belum siap' }}</x-ui.badge-status></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    @endif
</section>
