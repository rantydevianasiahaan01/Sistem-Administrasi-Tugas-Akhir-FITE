{{--
    /kelompok/{group} · tab Ringkasan (FR-M03-11; HTML v6 RTabRingkasan). Kepala kelompok dan tab memakai
    x-modul1.ruang-kelompok seperti semua halaman ruang kelompok. Data dari WorkspaceBuilder (sama dengan
    GET /api/v1/groups/{group}/workspace), progres bimbingan dan sesi berikutnya dari kontrak Guidance.
    - Tahap C: kesiapan maju fase aktif · dosen penguji (bila dipublikasikan).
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
                {{-- 13 Des 2026: kartu Progres bimbingan valid dipindah ke tab Bimbingan & MoM. --}}
                {{-- 13 Des 2026: kartu Sesi berikutnya dihapus; jadwal bimbingan ada di tab Bimbingan & MoM, tindakan ditandai lencana tab. --}}

                <x-modul1.kesiapan-maju :group="$group" />

                @if ($ws['assessments'] !== [])
                    {{-- DEF-M05-002: kemajuan Seminar/Sidang dari Modul 2 (AssessmentStatusProvider). --}}
                    @php
                        $fase = ['not_started' => ['Belum dimulai', 'bg-fite-subtle text-fite-text-secondary'], 'submitted' => ['Diajukan', 'bg-[#DBEAFE] text-[#1E40AF]'],
                            'scheduled' => ['Terjadwal', 'bg-[#DBEAFE] text-[#1E40AF]'], 'held' => ['Sudah dilaksanakan', 'bg-[#FEF3C7] text-[#92400E]'],
                            'revision' => ['Revisi', 'bg-[#FEF3C7] text-[#92400E]'], 'completed' => ['Selesai', 'bg-[#DCFCE7] text-[#166534]']];
                    @endphp
                    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-asesmen">
                        <div class="px-5 py-4">
                            <h2 id="judul-asesmen" class="text-base font-semibold text-fite-heading">Kemajuan asesmen</h2>
                        </div>
                        <ul class="divide-y divide-fite-divider border-t border-fite-divider">
                            @foreach ($ws['assessments'] as $a)
                                @php
                                    [$faseLabel, $faseWarna] = $fase[$a['phase']] ?? [$a['phase'], 'bg-fite-subtle text-fite-text-secondary'];
                                @endphp
                                <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-5 py-3.5 text-sm">
                                    <div class="min-w-0">
                                        <p class="font-medium text-fite-text">{{ $a['name'] }}</p>
                                        <p class="text-xs text-fite-text-secondary">
                                            Jadwal: {{ $a['scheduled_at'] ? TanggalWib::tanggalWaktu($a['scheduled_at']) : 'belum dijadwalkan' }}
                                            · Hasil: {{ $a['result_label'] ?? 'belum ada' }}
                                        </p>
                                    </div>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $faseWarna }}">{{ $faseLabel }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($penguji !== [])
                    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-penguji">
                        <div class="px-5 py-4">
                            <h2 id="judul-penguji" class="text-base font-semibold text-fite-heading">Dosen penguji</h2>
                        </div>
                        <dl class="grid gap-4 border-t border-fite-divider px-5 py-4 sm:grid-cols-2">
                            @foreach ($penguji as $l)
                                <div>
                                    <dt class="text-[13px] text-fite-text-secondary">{{ $l['role_label'] }}</dt>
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
                    <p class="mt-1 text-sm text-fite-text-secondary">{{ $ws['room_stage']['description'] }}</p>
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
