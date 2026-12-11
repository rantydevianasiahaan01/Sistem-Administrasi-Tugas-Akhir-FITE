{{--
    /kelompok/{group} · tab Ringkasan (FR-M03-11; HTML v6 RTabRingkasan). Kepala kelompok dan tab memakai
    x-modul1.ruang-kelompok seperti semua halaman ruang kelompok. Data dari WorkspaceBuilder (sama dengan
    GET /api/v1/groups/{group}/workspace), progres bimbingan dan sesi berikutnya dari kontrak Guidance.
    - Tahap c: progres bimbingan valid · sesi berikutnya · kesiapan maju fase aktif · dosen penguji (bila dipublikasikan).
    - Tahap a/b: tahap ruang · langkah berikutnya (mahasiswa) · anggota.
--}}
@php
    use App\Shared\Support\TanggalWib;

    $penguji = array_values(array_filter($ws['lecturers'], fn ($l) => in_array($l['role'], ['examiner_1', 'examiner_2'], true)));
    $langkah = [
        'a' => 'Ajukan usulan judul',
        'b' => 'Menunggu dosen & Koordinator TA',
        'c' => 'Fitur bimbingan terbuka',
    ];
@endphp
<x-layouts::app :title="$ws['group']['name']">
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="ringkasan">
        <div class="space-y-6">
            @if ($ws['title_proposal'] && $ws['title_proposal']['status'] === 'rejected')
                @php
                    $p = $ws['title_proposal'];
                @endphp
                <x-ui.alert variant="warning" heading="Usulan judul ditolak">
                    "{{ $p['title'] }}"{{ $p['note'] ? ' · Alasan: '.$p['note'] : '' }}. Ajukan usulan baru di tab Usulan Judul.
                </x-ui.alert>
            @endif

            @if ($progres !== [])
                <div class="grid gap-6 lg:grid-cols-3">
                    {{-- Progres bimbingan valid (FR-M04-05) --}}
                    <section class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card lg:col-span-2">
                        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Progres bimbingan valid</h2>
                        <p class="mt-1 text-xs text-fite-text-secondary">Valid = MoM disetujui Pembimbing Utama dan divalidasi Koordinator TA + anggota hadir</p>
                        <ul class="mt-5 space-y-5">
                            @foreach ($progres as $m)
                                <li>
                                    <p class="text-sm font-medium text-fite-text">{{ $m['name'] }}</p>
                                    @foreach ([['Fase TA-I (syarat maju)', $m['minimum']], [$m['semester_label'] ?? 'Semester berjalan', $m['semester_minimum'] ?? null]] as [$lbl, $mx])
                                        @continue($mx === null)
                                        @php
                                            $cukup = $m['valid_count'] >= $mx;
                                        @endphp
                                        <div class="mt-1.5 flex justify-between gap-3 text-[13px]">
                                            <span class="text-fite-text-secondary">{{ $lbl }}</span>
                                            <span @class(['tabular-nums', 'font-medium text-[#166534]' => $cukup, 'text-fite-text' => ! $cukup])>{{ $m['valid_count'] }} dari {{ $mx }}</span>
                                        </div>
                                        <div class="mt-1.5 h-2 rounded-full bg-[#F1F5F9]" role="progressbar" aria-label="Bimbingan valid {{ $m['name'] }} · {{ $lbl }}"
                                             aria-valuenow="{{ $m['valid_count'] }}" aria-valuemin="0" aria-valuemax="{{ $mx }}">
                                            <div @class(['h-2 rounded-full', 'bg-[#16A34A]' => $cukup, 'bg-fite-primary' => ! $cukup])
                                                 style="width: {{ min(100, $mx > 0 ? $m['valid_count'] / $mx * 100 : 100) }}%"></div>
                                        </div>
                                    @endforeach
                                </li>
                            @endforeach
                        </ul>
                    </section>

                    {{-- Sesi berikutnya + hal yang perlu tindakan --}}
                    <section class="flex flex-col rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
                        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Sesi berikutnya</h2>
                        @if ($sesiBerikutnya)
                            <p class="mt-3 text-sm font-semibold text-fite-text">{{ TanggalWib::singkat($sesiBerikutnya['scheduled_at']) }}</p>
                            <p class="mt-0.5 break-all text-xs text-fite-text-secondary">{{ $sesiBerikutnya['mode'] }}{{ $sesiBerikutnya['location'] !== '' ? ' · '.$sesiBerikutnya['location'] : '' }}</p>
                            <p class="mt-3 text-sm text-fite-text">{{ $sesiBerikutnya['agenda'] }}</p>
                        @else
                            <p class="mt-3 text-sm text-fite-text-secondary">Belum ada sesi terkonfirmasi.</p>
                        @endif

                        @if ($perluTindakan > 0)
                            <p class="mt-4 rounded-lg bg-[#FEF2F2] px-3 py-2.5 text-[13px] text-[#991B1B]">
                                <span class="font-semibold">{{ $perluTindakan }} hal perlu tindakan Anda</span> · lihat tab bertanda merah.
                            </p>
                        @endif

                        <div class="mt-5">
                            <x-ui.button variant="secondary" icon="arrow-down-tray" class="w-full justify-center" :href="route('m1.groups.templates', ['group' => $group->id])" wire:navigate>
                                Unduh template form
                            </x-ui.button>
                        </div>
                    </section>
                </div>

                <section>
                    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Kesiapan maju · fase aktif</h2>
                    <x-modul1.kesiapan-maju class="mt-3" :group="$group" />
                </section>

                @if ($penguji !== [])
                    <section class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
                        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Dosen penguji</h2>
                        <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ($penguji as $l)
                                <div>
                                    <dt class="text-xs text-fite-text-secondary">{{ $l['role_label'] }}</dt>
                                    <dd class="mt-0.5 font-medium text-fite-text">{{ $l['name'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif
            @else
                {{-- Sebelum pembimbing dipublikasikan: tahap ruang a → b → c. --}}
                <ol class="grid grid-cols-1 gap-2 sm:grid-cols-3" aria-label="Tahap ruang kelompok">
                    @foreach ($ws['room_stage']['steps'] as $step)
                        <li @class([
                            'rounded-xl border p-4 text-[13px]',
                            'border-fite-primary bg-fite-nav-active' => $step['current'],
                            'border-fite-border bg-white' => ! $step['current'],
                        ]) @if ($step['current']) aria-current="step" @endif>
                            <p @class(['font-semibold', 'text-fite-primary-dark' => $step['current'], 'text-fite-text' => ! $step['current']])>
                                Tahap {{ $step['code'] }} · {{ $step['label'] }}
                                @if ($step['reached'] && ! $step['current'])<span class="text-[#166534]" aria-label="sudah tercapai"> ✓</span>@endif
                            </p>
                            <p class="mt-0.5 text-xs text-fite-text-secondary">{{ $langkah[$step['code']] ?? '' }}</p>
                        </li>
                    @endforeach
                </ol>
                <p class="text-sm text-fite-text-secondary">{{ $ws['room_stage']['description'] }}</p>

                @if ($actor->isStudent())
                    <section class="flex flex-col justify-between gap-3 rounded-xl border border-fite-border bg-white p-5 shadow-fite-card md:flex-row md:items-center">
                        <div>
                            <p class="font-semibold text-fite-text">{{ $ws['title_proposal'] ? 'Status usulan judul' : 'Langkah berikutnya: ajukan usulan judul' }}</p>
                            @if ($ws['title_proposal'])
                                <p class="mt-1 text-[13px] text-fite-text-secondary">
                                    {{ $ws['title_proposal']['status_label'] }}{{ $ws['title_proposal']['selected_by'] ? ' · diambil '.$ws['title_proposal']['selected_by'] : '' }}
                                </p>
                            @endif
                        </div>
                        <x-ui.button :variant="$ws['title_proposal'] ? 'secondary' : 'primary'" class="shrink-0" :href="route('m1.groups.title', ['group' => $group->id])" wire:navigate>
                            {{ $ws['title_proposal'] ? 'Lihat usulan' : 'Ajukan usulan judul' }}
                        </x-ui.button>
                    </section>
                @endif

                <section class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
                    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Anggota ({{ count($ws['members']) }})</h2>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-3">
                        @foreach ($ws['members'] as $m)
                            <li class="flex items-center gap-3 rounded-lg border border-fite-border p-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-fite-nav-active text-[13px] font-semibold text-fite-primary" aria-hidden="true">
                                    {{ collect(explode(' ', $m['name']))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('') }}
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-medium text-fite-text">{{ $m['name'] }}</span>
                                    <span class="block text-xs text-fite-text-secondary">{{ $m['username'] }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </x-modul1.ruang-kelompok>
</x-layouts::app>
