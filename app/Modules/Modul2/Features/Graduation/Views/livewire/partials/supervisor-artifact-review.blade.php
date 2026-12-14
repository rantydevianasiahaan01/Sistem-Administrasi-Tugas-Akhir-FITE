{{--
    Sub-tab Artefak Akhir halaman Persetujuan Pembimbing 1 (F11.2, Figma M11 "Persetujuan · Sidang TA-II › Artefak Akhir").
    Di-include oleh modul2-submissions::livewire.supervisor-approval-page; variabel berasal dari SupervisorApprovalPage.
--}}
@php
    use App\Shared\Support\TanggalWib;

    $cardClass = 'rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6';
@endphp

@if ($detailGroupId === null)
    {{-- Card 1: Menunggu persetujuan artefak akhir --}}
    <section class="{{ $cardClass }}">
        <div>
            <h2 class="text-base font-semibold leading-6 text-fite-text">
                Menunggu persetujuan · {{ $selectedStage->name }}
            </h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Kelompok bimbingan yang mengajukan persetujuan artefak akhir.</p>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[680px] border-collapse text-left">
                <thead>
                    <tr class="bg-[#F8FAFC]">
                        <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kelompok</th>
                        <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Judul &amp; anggota</th>
                        <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kegiatan</th>
                        <th class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Dikirim</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-fite-text-secondary"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($artifactQueue as $row)
                        <tr wire:key="art-queue-{{ $row->groupId }}" class="border-t border-fite-border align-top">
                            <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $row->groupCode }}</td>
                            <td class="px-4 py-4 text-sm text-fite-text">
                                <p class="leading-5 text-fite-text">{{ $row->title }}</p>
                                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ implode(', ', $row->memberNames) }}</p>
                            </td>
                            <td class="px-4 py-4 text-sm text-fite-text">Artefak akhir</td>
                            <td class="px-4 py-4 text-sm text-fite-text">{{ TanggalWib::tanggalWaktu($row->submittedAt) }}</td>
                            <td class="px-4 py-4 text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    wire:click="bukaDetailArtefak({{ $row->groupId }})"
                                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-fite-primary bg-white px-3.5 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                >
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    <span>Pratinjau</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-fite-border">
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-fite-text-secondary">
                                Tidak ada artefak akhir yang menunggu persetujuan Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Card 2: Riwayat keputusan artefak akhir --}}
    <section class="{{ $cardClass }}">
        <div>
            <h2 class="text-base font-semibold leading-6 text-fite-text">Riwayat · {{ $selectedStage->name }}</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">
                Kelompok yang sudah Anda proses pada kegiatan ini. Klik Tinjau untuk melihat kembali.
            </p>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[700px] border-collapse text-left">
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
                    @forelse ($artifactHistory as $hx)
                        <tr wire:key="art-hx-{{ $hx->id }}" class="border-t border-fite-border align-top">
                            <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $hx->groupCode }}</td>
                            <td class="px-4 py-4 text-sm leading-5 text-fite-text">{{ $hx->title }}</td>
                            <td class="px-4 py-4 text-sm text-fite-text">Artefak akhir</td>
                            <td class="px-4 py-4 text-sm text-fite-text">{{ TanggalWib::tanggalWaktu($hx->decidedAt) }}</td>
                            <td class="px-4 py-4 text-sm whitespace-nowrap">
                                @if ($hx->approved)
                                    <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium leading-4 text-[#166534]">Disetujui</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-1 text-xs font-medium leading-4 text-[#BE123C]">Dikembalikan</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    wire:click="bukaTinjauRiwayat('{{ $hx->id }}')"
                                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                >
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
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
        <button
            type="button"
            wire:click="kembaliKeDaftar"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
        >
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M15 18l-6-6 6-6" />
            </svg>
            <span>Kembali ke daftar</span>
        </button>
    </div>

    @if ($artifactDetail === null)
        <x-ui.empty-state
            icon="check"
            title="Sudah diproses"
            description="Artefak akhir kelompok ini tidak lagi menunggu Anda. Lihat di bagian Riwayat."
        >
            <x-ui.button variant="secondary" wire:click="kembaliKeDaftar">Kembali ke daftar</x-ui.button>
        </x-ui.empty-state>
    @else
        @php
            $totalFiles = count($artifactDetail->files);
            $markedCount = 0;
            $approvedCount = 0;
            $rejectedLabels = [];

            foreach ($artifactDetail->files as $f) {
                $mark = $tandaBerkas[$f->key] ?? null;
                $markedCount += $mark !== null ? 1 : 0;
                $approvedCount += $mark === 'setujui' ? 1 : 0;
                if ($mark === 'tolak') {
                    $rejectedLabels[] = $f->label;
                }
            }

            $rejectedCount = count($rejectedLabels);
            $canApprove = $totalFiles > 0 && $approvedCount === $totalFiles;
            $canReturn = $rejectedCount > 0;
        @endphp

        {{-- Card 1: Informasi kelompok --}}
        <section class="{{ $cardClass }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center rounded-full bg-[#EFF6FF] px-2.5 py-1 text-xs font-medium leading-4 text-[#004C99]">{{ $artifactDetail->groupCode }}</span>
                        @if ($artifactDetail->studyProgramCode !== '')
                            <span class="inline-flex items-center rounded-full bg-[#F1F5F9] px-2.5 py-1 text-xs font-medium leading-4 text-[#334155]">{{ $artifactDetail->studyProgramCode }}</span>
                        @endif
                    </div>
                    <h2 class="mt-2 text-lg font-semibold leading-7 text-fite-text sm:text-[19px]">{{ $artifactDetail->title }}</h2>
                    <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Bidang {{ $artifactDetail->field }}</p>
                </div>

                <span class="inline-flex shrink-0 items-center rounded-full bg-[#FFFBEB] px-2.5 py-1 text-xs font-medium leading-4 text-[#92400E]">Menunggu Anda</span>
            </div>

            <div class="mt-5">
                <p class="text-xs font-semibold leading-4 text-fite-text">Anggota kelompok</p>
                <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($artifactDetail->members as $member)
                        <div wire:key="art-member-{{ $member['id'] }}" class="flex items-center gap-3 rounded-[10px] border border-fite-border bg-white p-3">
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
                    <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $artifactDetail->primarySupervisor }}</p>
                </div>
                <div>
                    <p class="text-xs leading-4 text-fite-text-secondary">Pembimbing 2</p>
                    <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $artifactDetail->secondarySupervisor ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs leading-4 text-fite-text-secondary">Kegiatan</p>
                    <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">Artefak akhir</p>
                </div>
                <div>
                    <p class="text-xs leading-4 text-fite-text-secondary">Dikirim</p>
                    <p class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ TanggalWib::tanggalWaktu($artifactDetail->submittedAt) }}</p>
                </div>
            </div>
        </section>

        {{-- Card 2: Berkas artefak akhir --}}
        <section class="{{ $cardClass }}">
            <div>
                <h3 class="text-base font-semibold leading-6 text-fite-text">Berkas artefak akhir</h3>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Buka setiap berkas, lalu tandai Setuju atau Tidak setuju.</p>
            </div>

            <div class="mt-4 space-y-2.5">
                @foreach ($artifactDetail->files as $file)
                    @php
                        $mark = $tandaBerkas[$file->key] ?? null;
                        $viewUrl = $artifactViewUrls[$file->key] ?? null;
                    @endphp
                    <div wire:key="art-file-{{ $file->key }}" class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3 sm:flex-nowrap">
                        <span @class([
                            'flex size-9 shrink-0 items-center justify-center rounded-[10px]',
                            'bg-[#F0FDF4] text-[#166534]' => $mark === 'setujui',
                            'bg-[#FFF1F2] text-[#BE123C]' => $mark === 'tolak',
                            'bg-[#F1F5F9] text-[#6B7280]' => $mark === null,
                        ])>
                            @if ($mark === 'setujui')
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Ditandai setuju"><path d="M5 12l5 5L20 7" /></svg>
                            @elseif ($mark === 'tolak')
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Ditandai tidak setuju"><path d="M6 6l12 12M18 6L6 18" /></svg>
                            @else
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z" />
                                    <path d="M14 3v5h5M8 13h8M8 17h6" />
                                </svg>
                            @endif
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium leading-5 text-fite-text">{{ $file->label }}</p>
                            <p class="break-all text-xs leading-4 text-fite-text-secondary sm:truncate">{{ $file->detail() }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($viewUrl)
                                <a
                                    href="{{ $viewUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                >
                            @else
                                <span class="inline-flex h-9 cursor-not-allowed items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-fite-text-secondary" title="Berkas tidak dapat dibuka">
                            @endif
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    <span>Lihat<span class="sr-only"> {{ $file->label }}</span></span>
                            @if ($viewUrl)
                                </a>
                            @else
                                </span>
                            @endif

                            <div class="inline-flex rounded-lg border border-fite-border bg-white p-[3px]" role="group" aria-label="Keputusan berkas {{ $file->label }}">
                                <button
                                    type="button"
                                    wire:click="tandaiBerkas('{{ $file->key }}', 'setujui')"
                                    aria-pressed="{{ $mark === 'setujui' ? 'true' : 'false' }}"
                                    @class([
                                        'min-h-[34px] rounded-md px-3 text-xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                                        'bg-[#F0FDF4] font-semibold text-[#166534]' => $mark === 'setujui',
                                        'font-medium text-fite-text-secondary hover:bg-[#F8FAFC]' => $mark !== 'setujui',
                                    ])
                                >Setuju</button>
                                <button
                                    type="button"
                                    wire:click="tandaiBerkas('{{ $file->key }}', 'tolak')"
                                    aria-pressed="{{ $mark === 'tolak' ? 'true' : 'false' }}"
                                    @class([
                                        'min-h-[34px] rounded-md px-3 text-xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                                        'bg-[#FFF1F2] font-semibold text-[#BE123C]' => $mark === 'tolak',
                                        'font-medium text-fite-text-secondary hover:bg-[#F8FAFC]' => $mark !== 'tolak',
                                    ])
                                >Tidak setuju</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    wire:click="bukaModalSetujui"
                    @disabled(! $canApprove)
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#28A745] px-5 py-2.5 text-sm font-semibold leading-5 text-white transition-colors hover:bg-[#1F8A38] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:bg-fite-disabled disabled:text-fite-text-secondary disabled:hover:bg-fite-disabled"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7" /></svg>
                    <span>Setujui artefak</span>
                </button>

                <button
                    type="button"
                    wire:click="bukaModalTolak"
                    @disabled(! $canReturn)
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-fite-primary bg-white px-5 py-2.5 text-sm font-semibold leading-5 text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:border-transparent disabled:bg-fite-disabled disabled:text-fite-text-secondary disabled:hover:bg-fite-disabled"
                >
                    <span>Kembalikan artefak</span>
                </button>

                <button
                    type="button"
                    wire:click="tandaiSemuaSetujui"
                    class="inline-flex h-9 items-center justify-center rounded-lg px-3 text-sm font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                >Tandai semua setuju</button>
            </div>

            <p class="mt-2 text-xs leading-4 text-fite-text-secondary" aria-live="polite">
                @if ($rejectedCount > 0)
                    {{ $rejectedCount }} berkas ditandai tidak setuju. Catatan wajib diisi saat mengembalikan.
                @elseif ($canApprove)
                    Semua berkas sudah diperiksa.
                @else
                    Buka dan tandai setiap berkas ({{ $markedCount }}/{{ $totalFiles }}).
                @endif
            </p>
        </section>

        {{-- Modal: Setujui artefak akhir? --}}
        @if ($modalKeputusan === 'setujui')
            <div
                class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-4 pt-[12vh]"
                x-data
                x-on:keydown.escape.window="$wire.tutupModalKeputusan()"
                wire:click.self="tutupModalKeputusan"
            >
                <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-setujui-artefak" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                    <h3 id="judul-modal-setujui-artefak" class="text-lg font-semibold leading-7 text-fite-text">Setujui artefak akhir?</h3>

                    <div class="mt-2.5 text-sm leading-5 text-fite-text-secondary">
                        <p><strong class="font-semibold text-fite-text">{{ $artifactDetail->groupCode }}</strong> · {{ $artifactDetail->title }}</p>
                        <p class="mt-0.5">Semua berkas ditandai setuju.</p>
                    </div>

                    <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                        <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="tutupModalKeputusan">Batal</x-ui.button>
                        <button
                            type="button"
                            wire:click="konfirmasiSetujui"
                            wire:loading.attr="disabled"
                            wire:target="konfirmasiSetujui"
                            class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-[#28A745] px-5 text-sm font-semibold leading-5 text-white transition-colors hover:bg-[#1F8A38] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto"
                        >
                            <span wire:loading.remove wire:target="konfirmasiSetujui">Ya, kirim</span>
                            <span wire:loading wire:target="konfirmasiSetujui">Menyimpan...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Modal: Kembalikan artefak? (catatan wajib) --}}
        @if ($modalKeputusan === 'tolak')
            <div
                class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-black/40 p-4 pt-[12vh]"
                x-data
                x-on:keydown.escape.window="$wire.tutupModalKeputusan()"
                wire:click.self="tutupModalKeputusan"
            >
                <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-kembalikan-artefak" class="w-full max-w-[560px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                    <h3 id="judul-modal-kembalikan-artefak" class="text-lg font-semibold leading-7 text-fite-text">Kembalikan artefak?</h3>

                    <p class="mt-2 text-sm leading-5 text-fite-text-secondary">
                        Berkas ditandai tidak setuju: <strong class="font-semibold text-fite-text-secondary">{{ implode(', ', $rejectedLabels) }}</strong>
                    </p>

                    <div class="mt-4">
                        <label for="catatanPenolakanArtefak" class="block text-sm font-medium leading-5 text-fite-text">
                            Catatan untuk mahasiswa <span class="text-fite-danger">*</span>
                        </label>
                        <textarea
                            id="catatanPenolakanArtefak"
                            rows="3"
                            required
                            wire:model="catatanPenolakan"
                            placeholder="Tuliskan bagian artefak yang perlu diperbaiki mahasiswa..."
                            @class([
                                'mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm leading-5 text-fite-text placeholder:text-[#9CA3AF] focus:outline-hidden',
                                'border-fite-danger ring-2 ring-fite-danger/15' => $errors->has('catatanPenolakan'),
                                'border-[#9AA3AF] focus:border-2 focus:border-fite-primary' => ! $errors->has('catatanPenolakan'),
                            ])
                        ></textarea>
                        @error('catatanPenolakan')
                            <p role="alert" class="mt-1.5 text-xs font-medium text-fite-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mt-5 flex flex-col-reverse gap-2.5 border-t border-fite-border pt-4 sm:flex-row sm:justify-end sm:gap-3">
                        <x-ui.button variant="secondary" class="w-full sm:w-auto" wire:click="tutupModalKeputusan">Batal</x-ui.button>
                        <x-ui.button
                            variant="danger"
                            class="w-full sm:w-auto"
                            wire:click="konfirmasiTolak"
                            wire:loading.attr="disabled"
                            wire:target="konfirmasiTolak"
                        >
                            <span wire:loading.remove wire:target="konfirmasiTolak">Kembalikan</span>
                            <span wire:loading wire:target="konfirmasiTolak">Mengirim...</span>
                        </x-ui.button>
                    </div>
                </div>
            </div>
        @endif
    @endif
@endif

{{-- Modal Tinjau riwayat artefak akhir (read-only) --}}
@if ($artifactTinjau)
    <div
        class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
        x-data
        x-on:keydown.escape.window="$wire.tutupTinjauRiwayat()"
        wire:click.self="tutupTinjauRiwayat"
    >
        <div role="dialog" aria-modal="true" aria-labelledby="judul-tinjau-artefak" class="max-h-[90vh] w-full max-w-[740px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
            <h3 id="judul-tinjau-artefak" class="text-lg font-semibold leading-7 text-fite-text">
                Tinjau · {{ $artifactTinjau->groupCode }} · Artefak akhir
            </h3>

            <div class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <p class="text-xs text-fite-text-secondary">Kelompok</p>
                    <p class="mt-0.5 text-sm font-medium text-fite-text"><strong class="font-semibold">{{ $artifactTinjau->groupCode }}</strong> · {{ $artifactTinjau->title }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs text-fite-text-secondary">Anggota</p>
                    <p class="mt-0.5 text-sm font-medium text-fite-text">{{ implode(', ', $artifactTinjau->memberNames) }}</p>
                </div>
                <div>
                    <p class="text-xs text-fite-text-secondary">Hasil</p>
                    <div class="mt-0.5">
                        @if ($artifactTinjau->approved)
                            <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium leading-4 text-[#166534]">Disetujui</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-1 text-xs font-medium leading-4 text-[#BE123C]">Dikembalikan</span>
                        @endif
                    </div>
                </div>
                <div>
                    <p class="text-xs text-fite-text-secondary">Waktu</p>
                    <p class="mt-0.5 text-sm font-medium text-fite-text">{{ TanggalWib::tanggalWaktu($artifactTinjau->decidedAt) }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs text-fite-text-secondary">Diproses oleh</p>
                    <p class="mt-0.5 text-sm font-medium text-fite-text">{{ $artifactTinjau->decidedByName }}</p>
                </div>
            </div>

            <p class="mt-5 text-sm font-medium text-fite-text">Berkas yang diperiksa</p>
            <div class="mt-2.5 space-y-2">
                @foreach ($artifactTinjau->files as $file)
                    @php
                        $wasApproved = ($artifactTinjau->fileMarks[$file->key] ?? 'setujui') !== 'tolak';
                        $viewUrl = $artifactViewUrls[$file->key] ?? null;
                    @endphp
                    <div wire:key="art-tinjau-{{ $file->key }}" class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-2.5 sm:flex-nowrap">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-fite-text">{{ $file->label }}</p>
                            <p class="break-all text-xs text-fite-text-secondary sm:truncate">{{ $file->detail() }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($viewUrl)
                                <a href="{{ $viewUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-semibold text-fite-primary hover:bg-[#E6F0FB]">Lihat</a>
                            @endif
                            @if ($wasApproved)
                                <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-0.5 text-xs font-medium text-[#166534]">Setuju</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-0.5 text-xs font-medium text-[#BE123C]">Tidak setuju</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($artifactTinjau->note)
                <div class="mt-4 rounded-lg border border-[#FECDD3] bg-[#FFF1F2] px-3.5 py-3 text-[13px] leading-5 text-[#9F1239]">
                    <span class="font-semibold">Catatan:</span> {{ $artifactTinjau->note }}
                </div>
            @endif

            <div class="mt-5 flex justify-end border-t border-fite-border pt-4">
                <x-ui.button variant="secondary" wire:click="tutupTinjauRiwayat">Tutup</x-ui.button>
            </div>
        </div>
    </div>
@endif
