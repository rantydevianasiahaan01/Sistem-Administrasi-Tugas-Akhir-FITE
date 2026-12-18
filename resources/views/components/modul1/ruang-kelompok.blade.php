{{--
    Kepala + tab Ruang Kelompok (HTML v6 PageRoom R-01..R-09): kode kelompok, tahap, peran, judul, anggota, pembimbing,
    lalu tab Ringkasan · Usulan Judul · Bimbingan & MoM · LA Mingguan · Dokumen · Pengajuan Perubahan (v6: Kesiapan maju
    tampil di Ringkasan dan Dokumen; tab LA Mingguan dikembalikan 12 Des 2026). Dipakai SEMUA halaman ruang
    kelompok agar kepala dan tab sama di mana pun (11 Des 2026). active="" bila halaman tidak punya tab sendiri.
    Tab yang route-nya belum terdaftar tidak ditampilkan; tab tahap c terkunci sebelum pembimbing dipublikasikan.

    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="bimbingan" :counts="['bimbingan' => 2]">isi</x-modul1.ruang-kelompok>
--}}
@props(['group', 'actor', 'active' => 'ringkasan', 'counts' => []])

@php
    use Illuminate\Support\Facades\Route;

    $pub = $group->supervisorsPublished;
    $lect = collect($group->lecturers);
    $p1 = $lect->first(fn ($l) => $l->role->value === 'primary_supervisor');
    $p2 = $lect->first(fn ($l) => $l->role->value === 'secondary_supervisor');
    $stage = $pub ? 'c' : ($group->currentTitle || $group->roomStage === 'b' ? 'b' : 'a');
    $stageLabel = ['a' => 'Tahap A · Kelompok dibentuk', 'b' => 'Tahap B · Judul disetujui', 'c' => 'Tahap C · Pembimbing aktif'][$stage];
    // DEF-M03-003: alasan tab terkunci sama dengan locked_reason WorkspaceBuilder (berbeda di Tahap A dan B).
    $alasanKunci = \App\Modules\Modul1\Features\Workspace\Data\RoomStage::from($stage)->lockedReason()['message'];
    $canTitle = in_array($actor->ctx, ['student', 'coordinator', 'p1', 'p2'], true); // pembimbing memutuskan ganti judul (M03-08)
    $tabs = array_filter([
        'ringkasan' => ['Ringkasan', 'm1.groups.workspace', false, true],
        'usulan' => ['Usulan Judul', 'm1.groups.title', false, $canTitle],
        'bimbingan' => ['Bimbingan & MoM', 'm1.groups.sessions', true, true],
        'la' => ['LA Mingguan', 'm1.groups.weekly-reports', true, true],
        'dokumen' => ['Dokumen', 'm1.groups.documents', true, true],
        'pengajuan' => ['Pengajuan Perubahan', 'm1.groups.changes', true, true],
    ], fn ($t) => $t[3] && Route::has($t[1]));

    // Penguji (baca saja) dan BAAF hanya diberi tab yang memang boleh mereka buka.
    if (! $actor->canView()) {
        $tabs = array_intersect_key($tabs, array_flip($actor->ctx === 'examiner' ? ['ringkasan', 'dokumen'] : ['dokumen']));
    }

    // Lencana merah "perlu tindakan" tampil di semua halaman ruang kelompok, bukan hanya di tab yang sedang dibuka.
    // Nilai yang dikirim halaman (mis. dari komponen Livewire) didahulukan.
    if ($pub && $actor->ctx !== null) {
        // 13 Des 2026: juga LA mingguan dan Dokumen (pembimbing: menunggu review; Koordinator: menunggu validasi;
        // mahasiswa: perlu revisi).
        $statusDok = match (true) { $actor->isSupervisor() => 'pending_review', $actor->isCoordinator() => 'pending_coordinator', $actor->isStudent() => 'revision_needed', default => null };
        $counts += array_filter([
            'bimbingan' => app()->bound(\App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader::class)
                ? app(\App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader::class)->pendingFor($actor) : 0,
            'la' => app()->bound(\App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader::class)
                ? app(\App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader::class)->pendingFor($actor) : 0,
            'dokumen' => $statusDok === null ? 0 : \Illuminate\Support\Facades\DB::table('document_submissions')->where('ta_group_id', $group->id)->where('status', $statusDok)->count(),
        ]);
    }
@endphp

@php
    // HTML v6 (mahasiswa): di desktop tab sudah ada di submenu sidebar "Kelompok TA", jadi tab halaman disembunyikan dan
    // nama tab aktif ditulis di judul ("Kelompok TA · TAIF-1 · Ringkasan"). Sidebar diciutkan / layar kecil → tab tampil lagi.
    $lewatSidebar = $actor->ctx === 'student' && isset($tabs[$active]);
@endphp
<div class="space-y-5">
    @if ($lewatSidebar)
        <x-ui.page-header :title="'Kelompok TA · '.$group->name">
            <x-slot:subjudul><span class="hidden font-normal text-fite-text-secondary lg:inline" x-bind:class="ciut && 'lg:hidden!'"> · {{ $tabs[$active][0] }}</span></x-slot:subjudul>
        </x-ui.page-header>
    @else
        <x-ui.page-header :title="'Kelompok TA · '.$group->name" />
    @endif

    <section class="flex flex-col justify-between gap-4 rounded-xl border border-fite-border bg-white p-5 shadow-fite-card md:flex-row md:items-start">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-fite-text">{{ $group->officialCode }}</span>
                <button type="button" class="rounded px-1.5 text-xs font-medium text-fite-primary hover:underline"
                        x-data="{ disalin: false }" x-on:click="navigator.clipboard?.writeText(@js($group->officialCode)); disalin = true; setTimeout(() => disalin = false, 1500)"
                        x-text="disalin ? 'Tersalin' : 'Salin kode'">Salin kode</button>
                <x-ui.badge-status status="x" dot :tone="$stage === 'c' ? 'success' : 'info'">{{ $stageLabel }}</x-ui.badge-status>
                @if ($actor->label() !== '')
                    <x-ui.badge-status status="x" tone="neutral">{{ $actor->label() }}</x-ui.badge-status>
                @endif
            </div>
            <p @class(['mt-1.5 text-[15px]', 'font-medium text-fite-text' => $group->currentTitle, 'text-fite-text-secondary' => ! $group->currentTitle])>
                {{ $group->currentTitle ?? 'Judul belum disetujui' }}
            </p>
            <p class="mt-1.5 text-xs text-fite-text-secondary">Anggota: {{ collect($group->members)->pluck('name')->join(', ') }}</p>
        </div>
        <div class="shrink-0 text-[13px] md:text-right">
            <p class="text-xs text-fite-text-secondary">Pembimbing Utama</p>
            @if ($pub && $p1)
                <p class="font-medium text-fite-text">{{ $p1->name }}</p>
            @else
                <p class="text-fite-muted">Belum dipublikasikan</p>
            @endif
            @if ($pub && $p2)
                <p class="mt-2 text-xs text-fite-text-secondary">Pembimbing Pendamping</p>
                <p class="font-medium text-fite-text">{{ $p2->name }}</p>
            @endif
        </div>
    </section>

    <nav @class(['flex gap-1 overflow-x-auto border-b border-fite-border', 'lg:hidden' => $lewatSidebar]) @if ($lewatSidebar) x-bind:class="ciut && 'lg:flex!'" @endif
         role="tablist" aria-label="Ruang kelompok">
        @foreach ($tabs as $key => [$label, $route, $stageC])
            @if ($stageC && ! $pub)
                <span class="-mb-px flex cursor-not-allowed items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent px-4 py-3 text-sm text-fite-muted"
                      title="{{ $alasanKunci }}" aria-disabled="true">
                    {{ $label }} <flux:icon.lock-closed variant="micro" class="size-3.5" />
                </span>
            @else
                <a href="{{ route($route, ['group' => $group->id]) }}" wire:navigate role="tab" @if ($key === $active) aria-selected="true" aria-current="page" @endif
                   @class(['-mb-px flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm',
                       'border-fite-primary font-semibold text-fite-primary' => $key === $active,
                       'border-transparent text-fite-text-secondary hover:text-fite-text' => $key !== $active])>
                    {{ $label }}
                    @if (($counts[$key] ?? 0) > 0)
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#DC2626] px-1.5 text-[11px] font-semibold leading-none text-white" aria-label="{{ $counts[$key] }} perlu tindakan">{{ $counts[$key] }}</span>
                    @endif
                </a>
            @endif
        @endforeach
    </nav>

    @if (! $pub)
        <p class="text-xs text-fite-text-secondary">Tab Bimbingan &amp; MoM, LA Mingguan, Dokumen, dan Pengajuan Perubahan: {{ $alasanKunci }}</p>
    @endif

    <div>{{ $slot }}</div>
</div>
