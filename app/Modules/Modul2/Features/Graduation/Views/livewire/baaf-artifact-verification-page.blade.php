{{--
    Kelulusan › Verifikasi Artefak (BAAF). Tab kegiatan asesmen, dua kartu KPI, antrean "Menunggu verifikasi artefak",
    riwayat verifikasi, tampilan Pratinjau (Terima | Tidak diterima per berkas), modal Terima dan Kembalikan,
    serta modal Tinjau riwayat (read-only). Variabel dari BaafArtifactVerificationPage.
--}}
@php
    use App\Modules\Modul2\Features\Graduation\Services\BaafArtifactVerification;

    $waktuWib = fn ($nilai) => \Carbon\Carbon::parse($nilai)->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y · H.i').' WIB';
    $cardClass = 'rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6';
    $terima = BaafArtifactVerification::MARK_ACCEPT;
    $tolak = BaafArtifactVerification::MARK_REJECT;
@endphp

<div class="space-y-5 sm:space-y-6">
    <div class="space-y-1.5">
        <h1 class="text-[22px] font-semibold leading-[27px] tracking-[-0.22px] text-fite-text sm:text-2xl">Verifikasi Artefak Akhir</h1>
        <p class="text-[13px] leading-5 text-fite-text-secondary sm:text-sm">Verifikasi artefak akhir kelompok setelah disetujui pembimbing, dipantau per kegiatan asesmen.</p>
    </div>

    @if ($detailGroupId === null)
        {{-- Tab kegiatan asesmen --}}
        <div class="border-b border-fite-border">
            <div class="-mb-px flex gap-1 overflow-x-auto" role="tablist" aria-label="Kegiatan asesmen">
                @foreach ($tabs as $key => $label)
                    @php
                        $aktif = $tab === $key;
                        $jumlah = $tabCounts[$key] ?? 0;
                    @endphp
                    <button
                        type="button"
                        role="tab"
                        wire:key="tab-{{ $key }}"
                        wire:click="pilihTab('{{ $key }}')"
                        aria-selected="{{ $aktif ? 'true' : 'false' }}"
                        @class([
                            'inline-flex min-h-11 shrink-0 items-center gap-1.5 border-b-2 px-3.5 text-sm whitespace-nowrap transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                            'border-fite-primary font-semibold text-fite-primary' => $aktif,
                            'border-transparent font-medium text-fite-text-secondary hover:text-fite-text' => ! $aktif,
                        ])
                    >
                        <span>{{ $label }}</span>
                        @if ($jumlah > 0)
                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white">{{ $jumlah }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        @if ($pesanSukses)
            <x-ui.alert variant="success" heading="Verifikasi Tersimpan">{{ $pesanSukses }}</x-ui.alert>
        @endif

        {{-- KPI --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="{{ $cardClass }}">
                <p class="text-xs leading-4 text-fite-text-secondary">Menunggu verifikasi artefak · {{ $tabLabel }}</p>
                <p class="mt-2 text-[28px] font-semibold leading-8 text-fite-text">{{ count($queue) }}</p>
            </div>
            <div class="{{ $cardClass }}">
                <p class="text-xs leading-4 text-fite-text-secondary">Riwayat verifikasi artefak · {{ $tabLabel }}</p>
                <p class="mt-2 text-[28px] font-semibold leading-8 text-fite-text">{{ count($history) }}</p>
            </div>
        </div>

        {{-- Card 1: antrean --}}
        <section class="{{ $cardClass }}">
            <h2 class="text-base font-semibold leading-6 text-fite-text">Menunggu verifikasi artefak · {{ $tabLabel }}</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Kelompok yang artefaknya sudah disetujui pembimbing dan menunggu verifikasi BAAF.</p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kelompok</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Judul &amp; anggota</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kegiatan</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Disetujui pembimbing</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-fite-text-secondary"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($queue as $row)
                            <tr wire:key="antrean-{{ $row->groupId }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $row->groupCode }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    <p class="leading-5">{{ $row->title }}</p>
                                    <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ implode(', ', $row->memberNames) }}</p>
                                </td>
                                <td class="px-4 py-4 text-sm text-fite-text">Artefak akhir</td>
                                <td class="px-4 py-4 text-sm text-fite-text">{{ $waktuWib($row->approvedAt) }}</td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <button type="button" wire:click="bukaDetail({{ $row->groupId }})"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-fite-primary bg-white px-3.5 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" /><circle cx="12" cy="12" r="3" /></svg>
                                        <span>Pratinjau<span class="sr-only"> {{ $row->groupCode }}</span></span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-fite-border">
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-fite-text-secondary">Tidak ada artefak yang menunggu verifikasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Card 2: riwayat --}}
        <section class="{{ $cardClass }}">
            <h2 class="text-base font-semibold leading-6 text-fite-text">Riwayat verifikasi artefak · {{ $tabLabel }}</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Kelompok yang artefaknya sudah Anda verifikasi. Klik Tinjau untuk melihat kembali.</p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kelompok</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Judul</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kegiatan</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Waktu</th>
                            <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Hasil</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-fite-text-secondary"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $hx)
                            <tr wire:key="riwayat-{{ $hx->id }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $hx->groupCode }}</td>
                                <td class="px-4 py-4 text-sm leading-5 text-fite-text">{{ $hx->title }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">Artefak akhir</td>
                                <td class="px-4 py-4 text-sm text-fite-text">{{ $waktuWib($hx->decidedAt) }}</td>
                                <td class="px-4 py-4 text-sm whitespace-nowrap">
                                    @if ($hx->approved)
                                        <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium leading-4 text-[#166534]">Diterima</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-1 text-xs font-medium leading-4 text-[#BE123C]">Dikembalikan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <button type="button" wire:click="bukaTinjau('{{ $hx->id }}')"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" /><circle cx="12" cy="12" r="3" /></svg>
                                        <span>Tinjau</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-fite-border">
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-fite-text-secondary">Belum ada riwayat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @else
        <div>
            <button type="button" wire:click="kembaliKeDaftar"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-sm font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6" /></svg>
                <span>Kembali ke daftar</span>
            </button>
        </div>

        @if ($pesanGalat)
            <x-ui.alert variant="danger" heading="Verifikasi Tidak Dapat Disimpan">{{ $pesanGalat }}</x-ui.alert>
        @endif

        @if ($detail === null)
            <x-ui.empty-state icon="check" title="Sudah diverifikasi" description="Artefak akhir kelompok ini tidak lagi menunggu verifikasi BAAF. Lihat di bagian Riwayat.">
                <x-ui.button variant="secondary" wire:click="kembaliKeDaftar">Kembali ke daftar</x-ui.button>
            </x-ui.empty-state>
        @else
            @php
                $total = count($detail->files);
                $ditandai = 0;
                $diterima = 0;
                $ditolak = [];
                foreach ($detail->files as $f) {
                    $m = $tandaBerkas[$f->key] ?? null;
                    $ditandai += $m !== null ? 1 : 0;
                    $diterima += $m === $terima ? 1 : 0;
                    if ($m === $tolak) {
                        $ditolak[] = $f->label;
                    }
                }
                $bisaTerima = $total > 0 && $diterima === $total;
                $bisaKembalikan = $ditolak !== [];
            @endphp

            {{-- Card informasi kelompok --}}
            <section class="{{ $cardClass }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center rounded-full bg-[#EFF6FF] px-2.5 py-1 text-xs font-medium leading-4 text-[#004C99]">{{ $detail->groupCode }}</span>
                            @if ($detail->studyProgramCode !== '')
                                <span class="inline-flex items-center rounded-full bg-[#F1F5F9] px-2.5 py-1 text-xs font-medium leading-4 text-[#334155]">{{ $detail->studyProgramCode }}</span>
                            @endif
                        </div>
                        <h2 class="mt-2 text-lg font-semibold leading-7 text-fite-text sm:text-[19px]">{{ $detail->title }}</h2>
                        <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Bidang {{ $detail->field }}</p>
                    </div>
                    <span class="inline-flex shrink-0 items-center rounded-full bg-[#FFFBEB] px-2.5 py-1 text-xs font-medium leading-4 text-[#92400E]">Menunggu verifikasi</span>
                </div>

                <div class="mt-5">
                    <p class="text-xs font-semibold leading-4 text-fite-text">Anggota kelompok</p>
                    <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($detail->members as $member)
                            <div wire:key="anggota-{{ $member['id'] }}" class="flex items-center gap-3 rounded-[10px] border border-fite-border bg-white p-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#E6F0FB] text-[13px] font-semibold text-fite-primary">{{ $member['initials'] }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium leading-5 text-fite-text">{{ $member['name'] }}</p>
                                    <p class="truncate text-xs leading-4 text-fite-text-secondary">{{ $member['nim'] }} · {{ $member['classLabel'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Pembimbing 1</p>
                        <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->primarySupervisor }}</p>
                    </div>
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Pembimbing 2</p>
                        <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->secondarySupervisor ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Kegiatan</p>
                        <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">Artefak akhir</p>
                    </div>
                    <div>
                        <p class="text-xs leading-4 text-fite-text-secondary">Disetujui pembimbing</p>
                        <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $detail->approvedByName }}</p>
                        <p class="text-xs leading-4 text-fite-text-secondary">{{ $waktuWib($detail->approvedAt) }}</p>
                    </div>
                </div>
            </section>

            {{-- Card berkas artefak akhir --}}
            <section class="{{ $cardClass }}">
                <h3 class="text-base font-semibold leading-6 text-fite-text">Berkas artefak akhir</h3>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Buka setiap berkas, lalu tandai Terima atau Tidak diterima.</p>

                <div class="mt-4 space-y-2.5">
                    @foreach ($detail->files as $file)
                        @php
                            $mark = $tandaBerkas[$file->key] ?? null;
                            $url = $viewUrls[$file->key] ?? null;
                        @endphp
                        <div wire:key="berkas-{{ $file->key }}" class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3 sm:flex-nowrap">
                            <span @class([
                                'flex size-9 shrink-0 items-center justify-center rounded-[10px]',
                                'bg-[#F0FDF4] text-[#166534]' => $mark === $terima,
                                'bg-[#FFF1F2] text-[#BE123C]' => $mark === $tolak,
                                'bg-[#F1F5F9] text-[#6B7280]' => $mark === null,
                            ])>
                                @if ($mark === $terima)
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Ditandai terima"><path d="M5 12l5 5L20 7" /></svg>
                                @elseif ($mark === $tolak)
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Ditandai tidak diterima"><path d="M6 6l12 12M18 6L6 18" /></svg>
                                @else
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z" /><path d="M14 3v5h5M8 13h8M8 17h6" /></svg>
                                @endif
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium leading-5 text-fite-text">{{ $file->label }}</p>
                                <p class="break-all text-xs leading-4 text-fite-text-secondary sm:truncate">{{ $file->detail() }}</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" /><circle cx="12" cy="12" r="3" /></svg>
                                        <span>Lihat<span class="sr-only"> {{ $file->label }}</span></span>
                                    </a>
                                @else
                                    <span class="inline-flex h-9 cursor-not-allowed items-center gap-1.5 px-3 text-sm font-semibold text-fite-text-secondary" title="Berkas tidak dapat dibuka">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" /><circle cx="12" cy="12" r="3" /></svg>
                                        <span>Lihat</span>
                                    </span>
                                @endif

                                <div class="inline-flex rounded-lg border border-fite-border bg-white p-[3px]" role="group" aria-label="Keputusan berkas {{ $file->label }}">
                                    <button type="button" wire:click="tandaiBerkas('{{ $file->key }}', '{{ $terima }}')" aria-pressed="{{ $mark === $terima ? 'true' : 'false' }}"
                                        @class([
                                            'min-h-[34px] rounded-md px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                                            'bg-[#F0FDF4] font-semibold text-[#166534]' => $mark === $terima,
                                            'font-medium text-fite-text-secondary hover:bg-[#F8FAFC]' => $mark !== $terima,
                                        ])>Terima</button>
                                    <button type="button" wire:click="tandaiBerkas('{{ $file->key }}', '{{ $tolak }}')" aria-pressed="{{ $mark === $tolak ? 'true' : 'false' }}"
                                        @class([
                                            'min-h-[34px] rounded-md px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                                            'bg-[#FFF1F2] font-semibold text-[#BE123C]' => $mark === $tolak,
                                            'font-medium text-fite-text-secondary hover:bg-[#F8FAFC]' => $mark !== $tolak,
                                        ])>Tidak diterima</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button type="button" wire:click="bukaModalTerima" @disabled(! $bisaTerima)
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#28A745] px-5 py-2.5 text-sm font-semibold leading-5 text-white transition-colors hover:bg-[#1F8A38] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:bg-fite-disabled disabled:text-fite-text-secondary disabled:hover:bg-fite-disabled">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7" /></svg>
                        <span>Terima artefak akhir</span>
                    </button>

                    <button type="button" wire:click="bukaModalKembalikan" @disabled(! $bisaKembalikan)
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-fite-danger bg-white px-5 py-2.5 text-sm font-semibold leading-5 text-fite-danger transition-colors hover:bg-[#FFF1F2] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:border-transparent disabled:bg-fite-disabled disabled:text-fite-text-secondary disabled:hover:bg-fite-disabled">
                        <span>Kembalikan artefak</span>
                    </button>

                    <button type="button" wire:click="tandaiSemuaTerima"
                        class="inline-flex h-9 items-center justify-center rounded-lg px-3 text-sm font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">Tandai semua terima</button>
                </div>

                <p class="mt-2 text-xs leading-4 text-fite-text-secondary" aria-live="polite">
                    @if ($ditolak !== [])
                        {{ count($ditolak) }} berkas ditandai tidak diterima. Catatan wajib diisi saat mengembalikan.
                    @elseif ($bisaTerima)
                        Semua berkas sudah diperiksa.
                    @else
                        Buka dan tandai setiap berkas ({{ $ditandai }}/{{ $total }}).
                    @endif
                </p>
            </section>

            {{-- Modal: Terima artefak akhir? --}}
            @if ($modalKeputusan === 'terima')
                <div class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-4 pt-[12vh]" x-data
                    x-on:keydown.escape.window="$wire.tutupModal()" wire:click.self="tutupModal">
                    <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-terima" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                        <h3 id="judul-modal-terima" class="text-lg font-semibold leading-7 text-fite-text">Terima artefak akhir?</h3>
                        <div class="mt-2.5 text-sm leading-5 text-fite-text-secondary">
                            <p><strong class="font-semibold text-fite-text">{{ $detail->groupCode }}</strong> · {{ $detail->title }}</p>
                            <p class="mt-0.5">Semua berkas ditandai diterima.</p>
                        </div>
                        <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                            <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="tutupModal">Batal</x-ui.button>
                            <button type="button" wire:click="konfirmasiTerima" wire:loading.attr="disabled" wire:target="konfirmasiTerima"
                                class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-[#28A745] px-5 text-sm font-semibold leading-5 text-white transition-colors hover:bg-[#1F8A38] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto">
                                <span wire:loading.remove wire:target="konfirmasiTerima">Ya, kirim</span>
                                <span wire:loading wire:target="konfirmasiTerima">Menyimpan...</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Modal: Kembalikan artefak? --}}
            @if ($modalKeputusan === 'kembalikan')
                <div class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-4 pt-[12vh]" x-data
                    x-on:keydown.escape.window="$wire.tutupModal()" wire:click.self="tutupModal">
                    <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-kembalikan" class="w-full max-w-[560px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                        <h3 id="judul-modal-kembalikan" class="text-lg font-semibold leading-7 text-fite-text">Kembalikan artefak?</h3>
                        <p class="mt-2 text-sm leading-5 text-fite-text-secondary">
                            <strong class="font-semibold text-fite-text">{{ $detail->groupCode }}</strong> · berkas ditandai tidak diterima:
                        </p>
                        <ul class="mt-1.5 list-disc space-y-0.5 pl-5 text-sm leading-5 text-fite-text">
                            @foreach ($ditolak as $label)
                                <li>{{ $label }}</li>
                            @endforeach
                        </ul>

                        <div class="mt-4">
                            <label for="catatanPengembalian" class="block text-sm font-medium leading-5 text-fite-text">
                                Catatan untuk mahasiswa <span class="text-fite-danger">*</span>
                            </label>
                            <textarea id="catatanPengembalian" rows="3" required wire:model="catatanPengembalian"
                                placeholder="Tuliskan berkas yang perlu diperbaiki dan alasannya..."
                                @class([
                                    'mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm leading-5 text-fite-text placeholder:text-[#9CA3AF] focus:outline-hidden',
                                    'border-fite-danger ring-2 ring-fite-danger/15' => $errors->has('catatanPengembalian'),
                                    'border-[#9AA3AF] focus:border-2 focus:border-fite-primary' => ! $errors->has('catatanPengembalian'),
                                ])></textarea>
                            @error('catatanPengembalian')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $message }}</p>
                            @enderror
                            <p class="mt-1.5 text-xs leading-4 text-fite-text-secondary">Mahasiswa mengunggah ulang berkas yang dikembalikan; berkas lain langsung diterima.</p>
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                            <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="tutupModal">Batal</x-ui.button>
                            <x-ui.button variant="danger" class="w-full sm:w-auto" wire:click="konfirmasiKembalikan" wire:loading.attr="disabled" wire:target="konfirmasiKembalikan">
                                <span wire:loading.remove wire:target="konfirmasiKembalikan">Kembalikan</span>
                                <span wire:loading wire:target="konfirmasiKembalikan">Mengirim...</span>
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    @endif

    {{-- Modal Tinjau riwayat (read-only) --}}
    @if ($tinjau)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4" x-data
            x-on:keydown.escape.window="$wire.tutupTinjau()" wire:click.self="tutupTinjau">
            <div role="dialog" aria-modal="true" aria-labelledby="judul-tinjau" class="max-h-[90vh] w-full max-w-[740px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                <h3 id="judul-tinjau" class="text-lg font-semibold leading-7 text-fite-text">Tinjau · {{ $tinjau->groupCode }} · Artefak akhir</h3>

                <div class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <p class="text-xs text-fite-text-secondary">Kelompok</p>
                        <p class="mt-0.5 text-sm font-medium text-fite-text"><strong class="font-semibold">{{ $tinjau->groupCode }}</strong> · {{ $tinjau->title }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs text-fite-text-secondary">Anggota</p>
                        <p class="mt-0.5 text-sm font-medium text-fite-text">{{ implode(', ', $tinjau->memberNames) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-fite-text-secondary">Hasil</p>
                        <div class="mt-0.5">
                            @if ($tinjau->approved)
                                <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium leading-4 text-[#166534]">Diterima</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-1 text-xs font-medium leading-4 text-[#BE123C]">Dikembalikan</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <p class="text-xs text-fite-text-secondary">Waktu</p>
                        <p class="mt-0.5 text-sm font-medium text-fite-text">{{ $waktuWib($tinjau->decidedAt) }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs text-fite-text-secondary">Diverifikasi oleh</p>
                        <p class="mt-0.5 text-sm font-medium text-fite-text">{{ $tinjau->decidedByName }}</p>
                    </div>
                </div>

                <p class="mt-5 text-sm font-medium text-fite-text">Berkas yang diperiksa</p>
                <div class="mt-2.5 space-y-2">
                    @foreach ($tinjau->files as $file)
                        @php
                            $wasAccepted = ($tinjau->fileMarks[$file->key] ?? $terima) !== $tolak;
                            $url = $viewUrls[$file->key] ?? null;
                        @endphp
                        <div wire:key="tinjau-{{ $file->key }}" class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-2.5 sm:flex-nowrap">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-fite-text">{{ $file->label }}</p>
                                <p class="break-all text-xs text-fite-text-secondary sm:truncate">{{ $file->detail() }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-semibold text-fite-primary hover:bg-[#E6F0FB]">Lihat</a>
                                @endif
                                @if ($wasAccepted)
                                    <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-0.5 text-xs font-medium text-[#166534]">Terima</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-0.5 text-xs font-medium text-[#BE123C]">Tidak diterima</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($tinjau->note)
                    <div class="mt-4 rounded-lg border border-[#FECDD3] bg-[#FFF1F2] px-3.5 py-3 text-[13px] leading-5 text-[#9F1239]">
                        <span class="font-semibold">Catatan:</span> {{ $tinjau->note }}
                    </div>
                @endif

                <div class="mt-5 flex justify-end border-t border-fite-border pt-4">
                    <x-ui.button variant="secondary" wire:click="tutupTinjau">Tutup</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
