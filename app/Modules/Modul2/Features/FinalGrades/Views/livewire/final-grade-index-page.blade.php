{{-- F10.1: Nilai Akhir · daftar kelompok dan kemajuan (Koordinator TA). Figma: M10 › 142:64. --}}
@php
    $statusNilai = [
        'blocked' => ['muted', 'Belum dapat diproses'],
        'ready' => ['warning', 'Siap input nilai'],
        'administration_filled' => ['info', 'Nilai administrasi terisi'],
        'recap_ready' => ['success', 'Siap difinalisasi'],
        'finalized' => ['info', 'Difinalisasi'],
        'published' => ['success', 'Dipublikasikan'],
    ];
    $titik = ['done' => 'bg-fite-success', 'current' => 'bg-fite-primary', 'todo' => 'bg-fite-danger'];
    $arti = ['done' => 'selesai', 'current' => 'sedang berjalan', 'todo' => 'belum'];
@endphp

<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold text-fite-text">Nilai Akhir · {{ $programCode }}</h1>
        <p class="mt-1 text-sm text-fite-text-secondary">Daftar kelompok TA beserta kemajuannya. Nilai administrasi, rekap, finalisasi, dan publikasi dibuka setelah kelompok menyelesaikan {{ $finalStage }}.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ([['Kelompok', count($groups)], ["Selesai {$finalStage}", $completedCount], ['Nilai dipublikasikan', $publishedCount]] as [$label, $jumlah])
            <x-ui.card class="p-5">
                <p class="text-xs text-fite-text-secondary">{{ $label }}</p>
                <p class="mt-1.5 text-[28px] font-semibold leading-9 text-fite-text">{{ $jumlah }}</p>
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.card class="p-6">
        <h2 class="text-lg font-semibold leading-7 text-fite-text">Daftar kelompok TA</h2>
        <p class="mt-0.5 text-xs text-fite-text-secondary">Klik Pratinjau untuk melihat kemajuan dan memproses nilai akhir.</p>

        @if ($groups === [])
            <p class="mt-5 text-sm text-fite-text-secondary">Belum ada kelompok TA pada periode aktif prodi ini.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                {{-- Temuan demo 34: lebar kolom tetap (kolom No disisipkan otomatis oleh CSS) agar Kemajuan asesmen satu baris
                     dan tombol Pratinjau tidak terpotong. --}}
                <table class="w-full min-w-[980px] table-fixed text-left">
                    <colgroup><col class="w-12"><col class="w-[88px]"><col><col class="w-[300px]"><col class="w-[104px]"><col class="w-[168px]"><col class="w-[128px]"></colgroup>
                    <thead>
                        <tr class="bg-fite-subtle text-xs text-fite-text-secondary">
                            <th scope="col" class="px-4 py-5 font-medium">Kelompok</th>
                            <th scope="col" class="px-4 py-5 font-medium">Judul &amp; anggota</th>
                            <th scope="col" class="px-4 py-5 font-medium">Kemajuan asesmen</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-5 font-medium">{{ $finalStage }}</th>
                            <th scope="col" class="px-4 py-5 font-medium">Status nilai</th>
                            <th scope="col" class="px-4 py-5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groups as $g)
                            @php
                                [$nada, $labelNilai] = $statusNilai[$g['gradeStatus']];
                            @endphp
                            <tr wire:key="kelompok-{{ $g['id'] }}" @class(['border-t border-fite-border align-top text-sm text-fite-text', 'bg-fite-tint' => $g['gradeStatus'] === 'ready'])>
                                <td class="whitespace-nowrap px-4 py-3.5 font-medium">{{ $g['code'] }}</td>
                                <td class="px-4 py-3.5">
                                    <p class="leading-5">{{ $g['title'] ?? 'Judul belum ditetapkan' }}</p>
                                    <p class="mt-1 text-xs text-fite-text-secondary">{{ collect($g['students'])->pluck('name')->implode(', ') ?: 'Belum ada anggota aktif' }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <ul class="flex flex-nowrap items-center gap-x-3 whitespace-nowrap text-xs text-fite-text-secondary">
                                        @foreach ($g['stages'] as $tahap)
                                            <li class="flex shrink-0 items-center gap-1">
                                                <span aria-hidden="true" class="flex size-4 shrink-0 items-center justify-center rounded-full text-[10px] font-bold text-white {{ $titik[$tahap['state']] }}">@if ($tahap['state'] === 'done')✓@endif</span>
                                                {{ $tahap['short'] }}<span class="sr-only">: {{ $arti[$tahap['state']] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <p class="mt-1 text-xs text-fite-text-secondary">{{ $g['position'] }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-ui.badge-status :tone="$g['completed'] ? 'success' : 'muted'">{{ $g['completed'] ? 'Selesai' : 'Belum' }}</x-ui.badge-status>
                                </td>
                                <td class="px-4 py-3.5"><x-ui.badge-status :tone="$nada">{{ $labelNilai }}</x-ui.badge-status></td>
                                <td class="px-4 py-3.5 text-end">
                                    <a href="{{ route('m2.final-grades.show', $g['code']) }}" wire:navigate
                                        class="inline-flex h-[34px] items-center gap-2 whitespace-nowrap rounded-lg border border-fite-primary bg-white px-3 text-[13px] font-semibold text-fite-primary hover:bg-fite-tint focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                        <img src="{{ asset('images/modul2/nilai-akhir/pratinjau.svg') }}" alt="" class="size-5">Pratinjau<span class="sr-only"> {{ $g['code'] }}</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>
