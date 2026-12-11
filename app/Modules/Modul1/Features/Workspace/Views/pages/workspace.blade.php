{{--
    /kelompok/{group} · tab Ringkasan (FR-M03-11; HTML v6 RTabRingkasan). Kepala kelompok dan tab memakai
    x-modul1.ruang-kelompok seperti semua halaman ruang kelompok. Data dari WorkspaceBuilder (sama dengan
    GET /api/v1/groups/{group}/workspace), progres bimbingan dan sesi berikutnya dari kontrak Guidance.
    - Tahap C: progres bimbingan valid · sesi berikutnya · kesiapan maju fase aktif · dosen penguji (bila dipublikasikan).
    - Tahap A/B: tahap ruang · langkah berikutnya (mahasiswa) · anggota.
--}}
@php
    use App\Shared\Support\TanggalWib;

    $penguji = array_values(array_filter($ws['lecturers'], fn ($l) => in_array($l['role'], ['examiner_1', 'examiner_2'], true)));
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
                {{-- Sebelum pembimbing dipublikasikan: Tahap A → B → C (huruf besar, 12 Des 2026). --}}
                <section class="rounded-xl border border-fite-border bg-white p-5 shadow-fite-card sm:p-6">
                    <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Tahap ruang kelompok</h2>
                    <ol class="mt-4 grid gap-3 sm:grid-cols-3" aria-label="Tahap ruang kelompok">
                        @foreach ($ws['room_stage']['steps'] as $step)
                            @php
                                $huruf = strtoupper($step['code']);
                                $selesai = $step['reached'] && ! $step['current'];
                            @endphp
                            <li @class([
                                'flex items-start gap-3 rounded-lg border p-4',
                                'border-fite-primary bg-fite-nav-active' => $step['current'],
                                'border-fite-border' => ! $step['current'],
                            ]) @if ($step['current']) aria-current="step" @endif>
                                <span @class([
                                    'flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                                    'bg-fite-primary text-white' => $step['current'],
                                    'bg-[#DCFCE7] text-[#166534]' => $selesai,
                                    'border border-fite-border bg-fite-bg text-fite-text-secondary' => ! $step['reached'],
                                ]) aria-hidden="true">
                                    @if ($selesai)
                                        <flux:icon.check variant="micro" class="size-4" />
                                    @else
                                        {{ $huruf }}
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <p @class(['text-xs font-medium', 'text-fite-primary-dark' => $step['current'], 'text-fite-text-secondary' => ! $step['current']])>
                                        Tahap {{ $huruf }}@if ($step['current']) · Saat ini @elseif ($selesai) · Selesai @endif
                                    </p>
                                    <p @class(['mt-0.5 text-sm font-semibold', 'text-fite-text' => $step['reached'], 'text-fite-text-secondary' => ! $step['reached']])>{{ $step['label'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>

                {{-- Usulan judul: status yang mudah dibaca + langkah berikutnya (12 Des 2026). --}}
                @php
                    $usulan = $ws['title_proposal'];
                    $statusUsulan = $usulan['status'] ?? null;
                    $dosen = $usulan['selected_by'] ?? null;
                    [$nadaUsulan, $isiUsulan] = match ($statusUsulan) {
                        null => [null, 'Pilih topik dosen atau usulkan judul sendiri.'],
                        'pending_lecturer' => ['warning', 'Usulan sudah dikirim dan menunggu tanggapan dosen.'],
                        'selected' => ['info', 'Disetujui '.($dosen ?? 'dosen').'. Menunggu validasi Koordinator TA.'],
                        'approved' => ['success', 'Calon Pembimbing Utama: '.($dosen ?? '—').'. Menunggu publikasi Koordinator TA.'],
                        'rejected' => ['danger', 'Usulan ditolak. Ajukan usulan judul baru.'],
                        default => ['neutral', ''],
                    };
                    $ajukan = $statusUsulan === null || $statusUsulan === 'rejected';
                @endphp
                @if ($usulan || $actor->isStudent())
                <section class="flex flex-col justify-between gap-4 rounded-xl border border-fite-border bg-white p-5 shadow-fite-card sm:p-6 md:flex-row md:items-center">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-[15px] font-semibold text-fite-heading">{{ $usulan ? 'Usulan judul' : 'Ajukan usulan judul' }}</h2>
                            @if ($nadaUsulan)
                                <x-ui.badge-status status="x" :tone="$nadaUsulan">{{ $usulan['status_label'] }}</x-ui.badge-status>
                            @endif
                        </div>
                        @if ($usulan && $statusUsulan !== 'rejected')
                            <p class="mt-1.5 truncate text-sm font-medium text-fite-text">{{ $usulan['title'] }}</p>
                        @endif
                        <p class="mt-1 text-[13px] text-fite-text-secondary">{{ $isiUsulan }}</p>
                    </div>
                    @if ($actor->isStudent())
                        <x-ui.button :variant="$ajukan ? 'primary' : 'secondary'" class="w-full shrink-0 sm:w-auto" :href="route('m1.groups.title', ['group' => $group->id])" wire:navigate>
                            {{ $ajukan ? 'Ajukan usulan judul' : 'Lihat usulan' }}
                        </x-ui.button>
                    @endif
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
