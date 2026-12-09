{{-- Ruang kelompok · tab Kesiapan (HTML v6 TabKesiapan; FR-M05-08). Data dari ReadinessService, sama dengan yang dibaca gerbang Modul 2. --}}
@php use App\Shared\Support\TanggalWib; @endphp
<x-layouts::app :title="'Kesiapan maju · '.$group->name">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="kesiapan">
        @if (! $group->supervisorsPublished)
            <x-ui.empty-state icon="lock-closed" title="Kesiapan maju belum aktif" description="Aktif setelah pembimbing dipublikasikan (tahap c)." />
        @else
            <p class="text-[13px] text-fite-text-secondary">Status ini dihitung ulang setiap kali dibuka dan dipakai pemeriksaan otomatis saat mengajukan seminar/sidang.</p>
            {{-- Template resmi Surat Pernyataan Siap Maju Seminar Proposal (diisi & ditandatangani Dosen Pembimbing). --}}
            <x-modul1.unduh-template class="mt-3" jenis="spm_sempro" :group-id="$group->id" catatan="Diisi dan ditandatangani Dosen Pembimbing setelah syarat Seminar Proposal terpenuhi, lalu dilampirkan saat pengajuan seminar." />
            @forelse ($results as $x)
                @php($r = $x['r'])
                <section class="mt-5 rounded-xl border border-fite-border bg-white shadow-fite-card" wire:key="ready-{{ $x['stage']->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 p-5 pb-0">
                        <h2 class="text-lg font-semibold text-fite-text">{{ $x['stage']->name }} <span class="text-sm font-normal text-fite-text-secondary">· {{ $x['stage']->phase === 'ta_2' ? 'TA-II' : 'TA-I' }}</span></h2>
                        <x-ui.badge-status status="x" :tone="$r->ready ? 'success' : 'danger'">{{ $r->ready ? 'Siap maju' : 'Belum siap' }}</x-ui.badge-status>
                    </div>
                    <div class="mt-4 overflow-x-auto" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
                        <table class="w-full min-w-[760px] text-sm">
                            <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary">
                                <tr>
                                    <th class="p-4 font-medium">Mahasiswa</th>
                                    @foreach (($r->members[0]->checks ?? []) as $c)<th class="p-4 font-medium">{{ $c->label }}</th>@endforeach
                                    <th class="p-4 font-medium">Status siap maju</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($r->members as $m)
                                    <tr class="border-t border-fite-border align-top">
                                        <td class="p-4 font-medium text-fite-text">{{ $m->name }}</td>
                                        @foreach ($m->checks as $c)
                                            <td class="p-4">
                                                <span @class(['font-medium', 'text-[#166534]' => $c->passed, 'text-fite-danger' => ! $c->passed])>{{ $c->passed ? '✓' : '✕' }}</span>
                                                {{ $c->detail ?? ($c->passed ? 'Terpenuhi' : 'Belum') }}
                                            </td>
                                        @endforeach
                                        <td class="p-4"><x-ui.badge-status status="x" :tone="$m->ready ? 'success' : 'danger'">{{ $m->ready ? 'Siap maju' : 'Belum siap' }}</x-ui.badge-status></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($r->reasons !== [])
                        <ul class="space-y-1 border-t border-fite-border p-5 text-[13px] text-fite-text">
                            @foreach ($r->reasons as $reason)<li>• {{ $reason->message }}</li>@endforeach
                        </ul>
                    @endif
                    <p class="px-5 pb-4 text-xs text-fite-text-secondary">Dihitung {{ TanggalWib::singkat($r->evaluatedAt) }}</p>
                </section>
            @empty
                <div class="mt-4"><x-ui.empty-state title="Belum ada tahap" description="Tahap kelompok belum dikonfigurasi Koordinator TA." /></div>
            @endforelse
        @endif
    </x-modul1.ruang-kelompok>
</x-layouts::app>
