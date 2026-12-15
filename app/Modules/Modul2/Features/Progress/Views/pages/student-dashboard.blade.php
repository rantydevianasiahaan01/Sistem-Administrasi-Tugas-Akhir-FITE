{{-- Dashboard Mahasiswa (F12.1, HTML v6 #/m2/mhs-dash), m2.overview untuk Mahasiswa. Timeline dari jendela kegiatan Modul 1. --}}
@php
    use App\Contracts\Modul1\Groups\GroupRole;
    use App\Shared\Navigation\Menu;

    $u = auth()->user();
    $anggota = [];
    $pembimbing = [];
    if ($group !== null) {
        foreach ($group->members as $m) {
            $anggota[] = [Menu::initials($m->name), $m->name.($m->studentId === (int) $u->id ? ' (Anda)' : ''), strtoupper($m->username)];
        }
        foreach ($group->supervisorsPublished ? $group->lecturers : [] as $l) {
            if ($l->role === GroupRole::PrimarySupervisor || $l->role === GroupRole::SecondarySupervisor) {
                $pembimbing[] = [Menu::initials($l->name), $l->name, $l->role === GroupRole::PrimarySupervisor ? 'Pembimbing 1 (Utama)' : 'Pembimbing 2 (Pendamping)'];
            }
        }
    }
    $positif = $nextStep !== null && in_array($nextStep['state'], ['ready', 'approved'], true);
@endphp
<x-layouts::app title="Dashboard Mahasiswa">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <x-ui.page-header class="flex-1 border-b-0! pb-0!" title="Dashboard Mahasiswa" :description="'Halo, '.$u->name.'. Pantau pengajuan, jadwal, revisi, nilai, dan kelulusan Tugas Akhir Anda.'" />
        <p class="pt-1 text-[12.5px] text-fite-text-secondary">Hari ini: <span class="font-semibold text-fite-text">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</span></p>
    </div>

    @if ($unavailable)
        <x-ui.alert variant="warning">Data kelompok dan tahap dari Modul 1 sedang tidak tersedia. Coba muat ulang beberapa saat lagi.</x-ui.alert>
    @elseif ($group === null)
        <x-ui.empty-state icon="user-group" title="Belum tergabung dalam kelompok TA" description="Ringkasan asesmen tersedia setelah kelompok TA dibentuk." />
    @else
        @if ($graduated)
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-[#BBF7D0] bg-[#F0FDF4] px-6 py-5">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-[#166534]">Langkah berikutnya</p>
                    <p class="mt-1 font-semibold text-[#166534]">Selamat, Anda dinyatakan lulus TA dan siap yudisium.</p>
                </div>
                <x-ui.button variant="primary" :href="route('m2.graduation.mine')" wire:navigate>Buka Kelulusan &amp; Surat</x-ui.button>
            </div>
        @elseif ($nextStep !== null)
            <div @class([
                'mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border px-6 py-5',
                'border-[#BBF7D0] bg-[#F0FDF4]' => $positif,
                'border-[#FDE68A] bg-[#FFFBEB]' => ! $positif,
            ])>
                <div class="min-w-0 flex-1">
                    <p @class(['text-xs font-semibold', 'text-[#166534]' => $positif, 'text-[#92400E]' => ! $positif])>Langkah berikutnya</p>
                    <p class="mt-1 font-semibold text-fite-text">{{ $nextStep['title'] }}</p>
                    <p class="mt-1 text-sm text-fite-text-secondary">{{ $nextStep['body'] }}</p>
                    @if ($nextStep['missing'] !== [])
                        <ul class="mt-2 list-disc space-y-1 ps-5 text-sm text-fite-text-secondary">
                            @foreach ($nextStep['missing'] as $kurang)
                                <li>{{ $kurang }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <x-ui.button :variant="$nextStep['state'] === 'ready' ? 'primary' : 'secondary'" icon="paper-airplane" :href="route('m2.submissions.index')" wire:navigate>{{ $nextStep['action'] }}</x-ui.button>
            </div>
        @endif

        <x-ui.card class="p-6">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge-status tone="success">Kelompok aktif</x-ui.badge-status>
                <x-ui.badge-status tone="muted">{{ $group->officialCode }}</x-ui.badge-status>
                @if ($period)
                    <span class="ms-auto text-xs text-fite-text-secondary">{{ $period }}</span>
                @endif
            </div>
            <h2 class="mt-3 text-[17px] font-semibold text-fite-text">{{ $group->currentTitle ?? 'Judul belum ditetapkan' }}</h2>
            @foreach ([['Anggota', $anggota, 3], ['Pembimbing', $pembimbing, 2]] as [$judul, $orang, $kolom])
                <p class="mt-4 text-xs font-medium text-fite-text-secondary">{{ $judul }}</p>
                <div @class(['mt-2 grid gap-3', 'sm:grid-cols-3' => $kolom === 3, 'sm:grid-cols-2' => $kolom === 2])>
                    @forelse ($orang as [$ini, $nama, $ket])
                        <div class="flex items-center gap-3 rounded-lg border border-fite-border px-3 py-2.5">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-fite-tint text-xs font-semibold text-fite-primary">{{ $ini }}</span>
                            <span class="min-w-0"><span class="block truncate text-sm font-medium text-fite-text">{{ $nama }}</span><span class="block text-xs text-fite-text-secondary">{{ $ket }}</span></span>
                        </div>
                    @empty
                        <p class="text-sm text-fite-text-secondary">Belum ditetapkan.</p>
                    @endforelse
                </div>
            @endforeach
        </x-ui.card>

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
            <x-ui.panel-table class="min-w-0" title="Status tiap tahap asesmen" :headers="['Tahap', 'Fase', 'Status']">
                @foreach ($stages as $tahap)
                    <tr><td class="font-medium">{{ $tahap['name'] }}</td><td>{{ $tahap['phase'] }}</td><td><x-ui.badge-status :tone="$tahap['tone']">{{ $tahap['status'] }}</x-ui.badge-status></td></tr>
                @endforeach
            </x-ui.panel-table>
            <x-ui.card class="min-w-0 p-6">
                <h2 class="text-[15px] font-semibold text-fite-text">Notifikasi terbaru</h2>
                @forelse ($notifications as $n)
                    <div class="mt-3 flex items-start gap-3 border-t border-fite-divider pt-3 first-of-type:border-t-0">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-fite-tint text-fite-primary"><flux:icon.bell variant="mini" class="size-4" /></span>
                        <span class="min-w-0"><span class="block text-sm font-medium text-fite-text">{{ $n['title'] }}</span><span class="block text-xs text-fite-text-secondary">{{ $n['body'] }}</span></span>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-fite-text-secondary">Belum ada notifikasi.</p>
                @endforelse
            </x-ui.card>
        </div>

        <x-ui.card class="mt-6 p-6">
            <h2 class="text-[15px] font-semibold text-fite-text">Timeline pribadi</h2>
            @if ($period)<p class="mt-1 text-xs text-fite-text-secondary">TA {{ $period }}</p>@endif
            <ol class="mt-5 grid gap-5 sm:grid-cols-4">
                @foreach ($timeline as $i => $t)
                    <li>
                        <div class="flex items-center gap-3">
                            <span @class(['flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                                'bg-fite-success text-white' => $t['state'] === 'done', 'bg-fite-primary text-white' => $t['state'] === 'active',
                                'bg-fite-subtle text-fite-text-secondary' => $t['state'] === 'upcoming'])>{{ $t['state'] === 'done' ? '✓' : $i + 1 }}</span>
                            @unless ($loop->last)<span @class(['h-px flex-1', 'bg-fite-success' => $t['state'] === 'done', 'bg-fite-divider' => $t['state'] !== 'done'])></span>@endunless
                        </div>
                        <p class="mt-3 text-sm font-medium text-fite-text">{{ $t['name'] }}</p>
                        <p class="text-xs text-fite-text-secondary">{{ $t['dates'] }}</p>
                        <p @class(['text-xs', 'text-fite-success' => $t['state'] === 'done', 'text-fite-primary' => $t['state'] === 'active', 'text-fite-text-secondary' => $t['state'] === 'upcoming'])>{{ $t['status'] }}</p>
                    </li>
                @endforeach
            </ol>
        </x-ui.card>
    @endif
</x-layouts::app>
