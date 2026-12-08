{{--
    Koordinator TA · Pemantauan Kelompok (prototipe HTML v6 #/koor/monitoring, Figma K08; FR-M04-08, FR-M04-15 AC2).
    Revisi 8 Des 2026: kotak penjelasan "Aturan aktif / Cara sistem menangani kelompok tidak aktif" dihapus; kartu
    ringkasan sekaligus filter; kolom ringkas (MoM & LA dalam "x minggu lalu"), tenggat LA tampil di bawah.
--}}
@php
    use App\Shared\Support\TanggalWib;
    use Carbon\CarbonImmutable;

    $lalu = function (?CarbonImmutable $t): string {
        if ($t === null) {
            return 'Belum ada';
        }
        $mgg = intdiv(max(0, (int) $t->startOfDay()->diffInDays(CarbonImmutable::now('Asia/Jakarta')->startOfDay(), false)), 7);

        return $mgg === 0 ? 'Minggu ini' : $mgg.' mgg lalu';
    };
    $kartu = [
        'tidak_aktif' => ['Tidak aktif', 'bg-fite-danger', 'text-fite-danger', 'ring-fite-danger/40', 'Tanpa MoM disetujui atau LA ≥ '.$threshold.' minggu'],
        'peringatan' => ['Peringatan', 'bg-[#F59E0B]', 'text-[#B45309]', 'ring-[#F59E0B]/50', 'Tanpa aktivitas 1 minggu'],
        'aktif' => ['Aktif', 'bg-fite-success', 'text-[#15803D]', 'ring-fite-success/40', 'Ada MoM disetujui atau LA minggu ini'],
    ];
    $hari = ['mon' => 'Senin', 'tue' => 'Selasa', 'wed' => 'Rabu', 'thu' => 'Kamis', 'fri' => 'Jumat', 'sat' => 'Sabtu', 'sun' => 'Minggu'];
@endphp
<div class="space-y-6">
    <x-ui.page-header title="Pemantauan Kelompok"
        :description="$total.' kelompok dalam tahap bimbingan (pembimbing sudah dipublikasikan). Pilih kartu untuk menyaring.'" />
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif

    {{-- Ringkasan = filter status --}}
    <div class="grid gap-3 sm:grid-cols-3" role="group" aria-label="Saring menurut status">
        @foreach ($kartu as $kunci => [$label, $titik, $warna, $cincin, $ket])
            <button type="button" wire:click="saring('{{ $kunci }}')" aria-pressed="{{ $status === $kunci ? 'true' : 'false' }}"
                @class([
                    'group flex items-center gap-4 rounded-xl border bg-white p-4 text-start shadow-fite-card transition hover:-translate-y-px hover:shadow-md focus-visible:outline-2 focus-visible:outline-fite-primary',
                    'border-transparent ring-2 '.$cincin => $status === $kunci,
                    'border-fite-border' => $status !== $kunci,
                    'opacity-60' => $status !== '' && $status !== $kunci,
                ])>
                <span class="relative flex size-11 shrink-0 items-center justify-center rounded-full bg-fite-subtle">
                    <span class="size-3 rounded-full {{ $titik }}"></span>
                </span>
                <span class="min-w-0">
                    <span class="flex items-baseline gap-2">
                        <span class="text-2xl font-semibold tabular-nums {{ $warna }}">{{ $counts[$kunci] ?? 0 }}</span>
                        <span class="text-sm font-semibold text-fite-text">{{ $label }}</span>
                    </span>
                    <span class="block text-xs text-fite-text-secondary">{{ $ket }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Filter lain --}}
    <div class="flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-72">
            <flux:select wire:model.live="pembimbing" label="Pembimbing Utama">
                <flux:select.option value="">Semua pembimbing</flux:select.option>
                @foreach ($supervisors as $l)<flux:select.option value="{{ $l->lecturerId }}">{{ $l->name }}</flux:select.option>@endforeach
            </flux:select>
        </div>
        @if ($status !== '' || $pembimbing !== '')
            <x-ui.button variant="ghost" size="sm" wire:click="resetFilter" icon="x-mark">Hapus filter</x-ui.button>
        @endif
        <span class="ms-auto text-xs text-fite-text-secondary">Menampilkan {{ count($rows) }} dari {{ $total }} kelompok · urut dari yang paling lama tanpa aktivitas</span>
    </div>

    @if ($rows === [])
        <x-ui.empty-state icon="users"
            :title="$total === 0 ? 'Belum ada kelompok tahap bimbingan' : 'Tidak ada kelompok yang cocok'"
            :description="$total === 0 ? 'Kelompok muncul di sini setelah pembimbingnya dipublikasikan.' : 'Ubah atau hapus filter untuk melihat kelompok lain.'" />
    @else
        <div class="overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel pemantauan kelompok, dapat digeser ke samping">
            <table class="w-full min-w-[900px] text-sm" data-no-number>
                <thead class="bg-fite-subtle text-left text-xs font-semibold text-fite-text-secondary">
                    <tr>
                        <th class="px-4 py-3">Kelompok</th>
                        <th class="px-4 py-3">Pembimbing Utama</th>
                        <th class="px-4 py-3">MoM disetujui</th>
                        <th class="px-4 py-3">LA mingguan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-fite-divider">
                    @foreach ($rows as $r)
                        @php
                            $kurang = count($r['missing']);
                        @endphp
                        <tr wire:key="mon-{{ $r['group']->id }}" @class(['align-top', 'bg-[#FEF2F2]/50' => $r['status'] === 'tidak_aktif'])>
                            <td class="max-w-72 px-4 py-3.5">
                                <p class="font-semibold text-fite-text">{{ $r['group']->name }}</p>
                                <p class="line-clamp-1 text-xs text-fite-text-secondary" title="{{ $r['group']->currentTitle }}">{{ $r['group']->currentTitle ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-fite-text">{{ $r['p1']?->name ?? '—' }}</td>
                            <td class="px-4 py-3.5">
                                <p class="text-fite-text" @if ($r['last_mom']) title="{{ TanggalWib::pendek($r['last_mom']) }}" @endif>{{ $lalu($r['last_mom']) }}</p>
                                <p class="whitespace-nowrap text-xs text-fite-text-secondary">{{ $r['valid_min'] }} bimbingan valid</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="text-fite-text" @if ($r['last_la']) title="{{ TanggalWib::pendek($r['last_la']) }}" @endif>{{ $lalu($r['last_la']) }}</p>
                                @if ($kurang > 0)
                                    <p class="whitespace-nowrap text-xs font-medium text-fite-danger" title="Minggu {{ implode(', ', $r['missing']) }}">{{ $kurang }} minggu belum masuk</p>
                                @else
                                    <p class="text-xs text-fite-text-secondary">Lengkap</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($r['status'] === 'aktif')
                                    <x-ui.badge-status status="aktif" dot />
                                @else
                                    <x-ui.badge-status status="x" dot :tone="$r['status'] === 'tidak_aktif' ? 'danger' : 'warning'">{{ $r['status'] === 'tidak_aktif' ? 'Tidak aktif' : 'Peringatan' }} · {{ $r['weeks'] }} mgg</x-ui.badge-status>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                @unless ($r['status'] === 'aktif')
                                    <x-ui.button size="sm" variant="secondary" icon="bell-alert" wire:loading.attr="disabled" wire:target="ingatkan({{ $r['group']->id }})" wire:click="ingatkan({{ $r['group']->id }})">Kirim pengingat</x-ui.button>
                                @endunless
                                <x-ui.button size="sm" variant="link" :href="route('m1.groups.sessions', ['group' => $r['group']->id])">Buka ruang</x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Tenggat LA (prototipe: "Tenggat & pengingat LA"); diubah di Konfigurasi Prodi agar satu sumber. --}}
    <section class="flex flex-wrap items-center gap-4 rounded-xl border border-fite-border bg-white px-5 py-4 shadow-fite-card">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-fite-tint text-fite-primary"><flux:icon.calendar-days class="size-5" /></span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[15px] font-semibold text-fite-text">Tenggat LA mingguan</h2>
            <p class="text-[13px] text-fite-text-secondary">
                @if ($deadline)
                    Setiap <strong class="text-fite-text">{{ $hari[$deadline['day']] }}, {{ $deadline['time'] }} WIB</strong> · berlaku untuk seluruh kelompok prodi.
                @else
                    Berlaku untuk seluruh kelompok prodi.
                @endif
            </p>
        </div>
        <x-ui.button size="sm" variant="secondary" icon="adjustments-horizontal" :href="route('m1.konfigurasi.index')">Ubah di Konfigurasi Prodi</x-ui.button>
    </section>
</div>
