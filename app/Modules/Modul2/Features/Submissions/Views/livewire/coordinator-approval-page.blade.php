@php
    use App\Modules\Modul2\Features\Submissions\Services\CoordinatorApprovalService as Koor;
    use App\Shared\Support\TanggalWib;

    $cardClass = 'rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6';
    $thClass = 'px-4 py-3 text-xs font-medium text-fite-text-secondary';
@endphp

<div class="space-y-5 sm:space-y-6">
    <x-ui.page-header
        title="Approval Pengajuan"
        description="Approval akhir pengajuan seminar/sidang kelompok TA S1IF, dipisah per kegiatan asesmen."
    />

    {{-- Tab kegiatan asesmen (underline) --}}
    @if ($detailGroupId === null)
        <div class="border-b border-fite-border">
            <div class="-mb-px flex gap-1 overflow-x-auto" role="tablist" aria-label="Kegiatan asesmen">
                @foreach ($tabs as $key => $name)
                    @php
                        $isSelected = $tab === $key;
                        $count = $countsByTab[$key] ?? 0;
                    @endphp
                    <button
                        type="button"
                        role="tab"
                        wire:key="koor-tab-{{ $key }}"
                        wire:click="pilihTab('{{ $key }}')"
                        aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                        @class([
                            'inline-flex min-h-11 shrink-0 items-center gap-1.5 border-b-2 px-3.5 text-sm whitespace-nowrap transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                            'border-fite-primary font-semibold text-fite-primary' => $isSelected,
                            'border-transparent font-medium text-fite-text-secondary hover:text-fite-text' => ! $isSelected,
                        ])
                    >
                        <span>{{ $name }}</span>
                        @if ($count > 0)
                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-fite-danger px-1.5 text-[11px] font-semibold leading-none text-white" aria-label="{{ $count }} menunggu approval">
                                {{ $count }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @if ($pesanSukses)
        <x-ui.alert variant="success" heading="Keputusan tersimpan">
            {{ $pesanSukses }}
        </x-ui.alert>
    @endif

    @if ($pesanGalat)
        <x-ui.alert variant="danger" heading="Keputusan tidak dapat disimpan">
            {{ $pesanGalat }}
        </x-ui.alert>
    @endif

    {{-- =====================================================================
         MODE DAFTAR: Menunggu approval & Riwayat approval
         ===================================================================== --}}
    @if ($detailGroupId === null)
        <section class="{{ $cardClass }}">
            <h2 class="text-base font-semibold leading-6 text-fite-text">Menunggu approval · {{ $tabName }}</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">
                Pengajuan yang sudah disetujui pembimbing dan lolos verifikasi BAAF.
            </p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th class="{{ $thClass }}">Kelompok</th>
                            <th class="{{ $thClass }}">Judul &amp; anggota</th>
                            <th class="{{ $thClass }}">Kegiatan</th>
                            <th class="{{ $thClass }}">Lolos Pembimbing</th>
                            <th class="{{ $thClass }}"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($queueItems as $row)
                            <tr wire:key="koor-queue-{{ $row->detail->groupId }}-{{ $row->detail->stageId }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $row->detail->groupCode }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    <p class="leading-5">{{ $row->detail->title }}</p>
                                    <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ implode(', ', $row->detail->memberNames) }}</p>
                                </td>
                                <td class="px-4 py-4 text-sm text-fite-text">{{ $row->detail->stageName }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">
                                    {{ $row->supervisorApprovedAt ? TanggalWib::tanggal($row->supervisorApprovedAt) : '—' }}
                                </td>
                                <td class="px-4 py-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        wire:click="bukaDetail({{ $row->detail->groupId }}, {{ $row->detail->stageId }})"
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
                                    Tidak ada pengajuan yang menunggu approval.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="{{ $cardClass }}">
            <h2 class="text-base font-semibold leading-6 text-fite-text">Riwayat approval · {{ $tabName }}</h2>
            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">
                Pengajuan kegiatan ini yang sudah Anda proses. Klik Tinjau untuk melihat kembali.
            </p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left">
                    <thead>
                        <tr class="bg-[#F8FAFC]">
                            <th class="{{ $thClass }}">Kelompok</th>
                            <th class="{{ $thClass }}">Judul</th>
                            <th class="{{ $thClass }}">Kegiatan</th>
                            <th class="{{ $thClass }}">Waktu</th>
                            <th class="{{ $thClass }}">Hasil</th>
                            <th class="{{ $thClass }}"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($historyItems as $hx)
                            <tr wire:key="koor-hx-{{ $hx->id }}" class="border-t border-fite-border align-top">
                                <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">{{ $hx->groupCode }}</td>
                                <td class="px-4 py-4 text-sm leading-5 text-fite-text">{{ $hx->title }}</td>
                                <td class="px-4 py-4 text-sm text-fite-text">{{ $hx->stageName }}</td>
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

    {{-- =====================================================================
         MODE DETAIL: pemeriksaan berkas pengajuan
         ===================================================================== --}}
    @else
        <div>
            <button
                type="button"
                wire:click="kembaliKeDaftar"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-sm font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
            >
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 18l-6-6 6-6" />
                </svg>
                <span>Kembali ke daftar</span>
            </button>
        </div>

        @if ($detailItem === null)
            <x-ui.empty-state
                icon="check"
                title="Sudah diproses"
                description="Pengajuan ini tidak lagi menunggu approval Anda. Lihat di bagian Riwayat approval."
            >
                <x-ui.button variant="secondary" wire:click="kembaliKeDaftar">Kembali ke daftar</x-ui.button>
            </x-ui.empty-state>
        @else
            @php
                $item = $detailItem->detail;
                $totalFiles = count($item->files);
                $markedCount = 0;
                foreach ($item->files as $f) {
                    if (isset($tandaBerkas[$f->key])) {
                        $markedCount++;
                    }
                }
                $incompleteCount = count($incompleteLabels);
                $allMarked = $totalFiles > 0 && $markedCount === $totalFiles;
                $canApprove = $allMarked && $incompleteCount === 0;
            @endphp

            {{-- Card info kelompok --}}
            <section class="{{ $cardClass }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center rounded-full bg-[#EFF6FF] px-2.5 py-1 text-xs font-medium leading-4 text-[#004C99]">{{ $item->groupCode }}</span>
                            <span class="inline-flex items-center rounded-full bg-[#F1F5F9] px-2.5 py-1 text-xs font-medium leading-4 text-[#334155]">{{ $item->studyProgramCode }}</span>
                        </div>
                        <h2 class="mt-2 text-lg font-semibold leading-7 text-fite-text sm:text-[19px]">{{ $item->title }}</h2>
                        <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Bidang {{ $item->field }}</p>
                    </div>
                    <span class="inline-flex shrink-0 items-center rounded-full bg-[#FFFBEB] px-2.5 py-1 text-xs font-medium leading-4 text-[#92400E]">
                        Menunggu Approval Koordinator
                    </span>
                </div>

                <div class="mt-5">
                    <p class="text-xs font-semibold leading-4 text-fite-text">Anggota kelompok</p>
                    <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($item->members as $member)
                            <div wire:key="koor-member-{{ $member['id'] }}" class="flex items-center gap-3 rounded-[10px] border border-fite-border bg-white p-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#E6F0FB] text-[13px] font-semibold text-fite-primary">{{ $member['initials'] }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium leading-5 text-fite-text">{{ $member['name'] }}</p>
                                    <p class="truncate text-xs leading-4 text-fite-text-secondary">{{ $member['nim'] }} · {{ $member['classLabel'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <dl class="mt-5 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Pembimbing 1</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $item->primarySupervisor }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Pembimbing 2</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $item->secondarySupervisor ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Kegiatan</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">{{ $item->stageName }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs leading-4 text-fite-text-secondary">Lolos verifikasi BAAF</dt>
                        <dd class="mt-0.5 text-sm font-medium leading-5 text-fite-text">
                            {{ $detailItem->baafVerifiedAt ? TanggalWib::tanggal($detailItem->baafVerifiedAt) : '—' }}
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Card berkas pengajuan --}}
            <section class="{{ $cardClass }}">
                <h3 class="text-base font-semibold leading-6 text-fite-text">Berkas pengajuan</h3>
                <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">Buka setiap berkas, lalu tandai Lengkap atau Tidak lengkap.</p>

                <div class="mt-4 space-y-2.5">
                    @foreach ($item->files as $file)
                        @php
                            $mark = $tandaBerkas[$file->key] ?? null;
                            $isComplete = $mark === Koor::MARK_COMPLETE;
                            $isIncomplete = $mark === Koor::MARK_INCOMPLETE;
                        @endphp
                        <div wire:key="koor-file-{{ $file->key }}" class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3 sm:flex-nowrap">
                            <span @class([
                                'flex size-9 shrink-0 items-center justify-center rounded-[10px]',
                                'bg-[#F0FDF4] text-[#166534]' => $isComplete,
                                'bg-[#FFF1F2] text-[#BE123C]' => $isIncomplete,
                                'bg-[#F1F5F9] text-[#6B7280]' => $mark === null,
                            ])>
                                @if ($isComplete)
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7" /></svg>
                                @elseif ($isIncomplete)
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                                @else
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z" />
                                        <path d="M14 3v5h5M8 13h8M8 17h6" />
                                    </svg>
                                @endif
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium leading-5 text-fite-text">{{ $file->label }}</p>
                                <p class="break-all text-xs leading-4 text-fite-text-secondary sm:truncate">{{ $file->fileName }} · {{ $file->sizeLabel }}</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="bukaPratinjauBerkas('{{ $file->key }}')"
                                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                >
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    <span>Lihat</span>
                                </button>

                                <div class="inline-flex rounded-lg border border-fite-border bg-white p-[3px]" role="group" aria-label="Kelengkapan berkas {{ $file->label }}">
                                    <button
                                        type="button"
                                        wire:click="tandaiBerkas('{{ $file->key }}', '{{ Koor::MARK_COMPLETE }}')"
                                        aria-pressed="{{ $isComplete ? 'true' : 'false' }}"
                                        @class([
                                            'min-h-[34px] rounded-md px-3 text-xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                                            'bg-[#F0FDF4] font-semibold text-[#166534]' => $isComplete,
                                            'font-medium text-fite-text-secondary hover:bg-[#F8FAFC]' => ! $isComplete,
                                        ])
                                    >Lengkap</button>
                                    <button
                                        type="button"
                                        wire:click="tandaiBerkas('{{ $file->key }}', '{{ Koor::MARK_INCOMPLETE }}')"
                                        aria-pressed="{{ $isIncomplete ? 'true' : 'false' }}"
                                        @class([
                                            'min-h-[34px] rounded-md px-3 text-xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary',
                                            'bg-[#FFF1F2] font-semibold text-[#BE123C]' => $isIncomplete,
                                            'font-medium text-fite-text-secondary hover:bg-[#F8FAFC]' => ! $isIncomplete,
                                        ])
                                    >Tidak lengkap</button>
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
                        <span>Setujui pengajuan</span>
                    </button>

                    <button
                        type="button"
                        wire:click="bukaModalTolak"
                        @disabled($incompleteCount === 0)
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-fite-primary bg-white px-5 py-2.5 text-sm font-semibold leading-5 text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary disabled:cursor-not-allowed disabled:border-transparent disabled:bg-fite-disabled disabled:text-fite-text-secondary disabled:hover:bg-fite-disabled"
                    >
                        <span>Tolak pengajuan</span>
                    </button>

                    <button
                        type="button"
                        wire:click="tandaiSemuaLengkap"
                        class="inline-flex h-9 items-center justify-center rounded-lg px-3 text-sm font-semibold text-fite-primary transition-colors hover:bg-[#E6F0FB] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                    >
                        Tandai semua lengkap
                    </button>
                </div>

                <p class="mt-2 text-xs leading-4 text-fite-text-secondary" aria-live="polite">
                    @if ($incompleteCount > 0)
                        {{ $incompleteCount }} berkas ditandai tidak lengkap. Catatan wajib diisi saat mengembalikan.
                    @elseif ($allMarked)
                        Semua berkas sudah diperiksa.
                    @else
                        Buka dan tandai setiap berkas ({{ $markedCount }}/{{ $totalFiles }}).
                    @endif
                </p>
            </section>

            {{-- Modal: Setujui pengajuan? --}}
            @if ($modalKeputusan === 'setujui')
                <div
                    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
                    x-data
                    x-on:keydown.escape.window="$wire.tutupModalKeputusan()"
                    wire:click.self="tutupModalKeputusan"
                >
                    <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-koor-setujui" class="w-full max-w-[500px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                        <h3 id="judul-modal-koor-setujui" class="text-lg font-semibold leading-7 text-fite-text">Setujui pengajuan?</h3>
                        <div class="mt-2.5 text-sm leading-5 text-fite-text-secondary">
                            <p><strong class="font-semibold text-fite-text">{{ $item->groupCode }}</strong> · {{ $item->title }}</p>
                            <p class="mt-0.5">Semua berkas ditandai lengkap.</p>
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

            {{-- Modal: Tolak pengajuan? (catatan wajib) --}}
            @if ($modalKeputusan === 'tolak')
                <div
                    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
                    x-data
                    x-on:keydown.escape.window="$wire.tutupModalKeputusan()"
                    wire:click.self="tutupModalKeputusan"
                >
                    <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-koor-tolak" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                        <h3 id="judul-modal-koor-tolak" class="text-lg font-semibold leading-7 text-fite-text">Tolak pengajuan?</h3>
                        <p class="mt-2 text-sm leading-5 text-fite-text-secondary">
                            Berkas ditandai tidak lengkap: <strong class="font-semibold text-fite-text">{{ implode(', ', $incompleteLabels) }}</strong>
                        </p>

                        <div class="mt-4">
                            <label for="catatanPenolakanKoor" class="block text-sm font-medium leading-5 text-fite-text">
                                Catatan untuk mahasiswa <span class="text-fite-danger">*</span>
                            </label>
                            <textarea
                                id="catatanPenolakanKoor"
                                rows="3"
                                wire:model="catatanPenolakan"
                                placeholder="Tuliskan berkas yang perlu dilengkapi mahasiswa sebelum mengajukan ulang..."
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

    {{-- Modal: Tinjau riwayat approval --}}
    @if ($tinjauDecision)
        <div
            class="fixed inset-0 z-[60] flex items-center justify-center bg-black/40 p-4"
            x-data
            x-on:keydown.escape.window="$wire.tutupTinjauRiwayat()"
            wire:click.self="tutupTinjauRiwayat"
        >
            <div role="dialog" aria-modal="true" aria-labelledby="judul-modal-koor-tinjau" class="max-h-[90vh] w-full max-w-[740px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                <h3 id="judul-modal-koor-tinjau" class="text-lg font-semibold leading-7 text-fite-text">
                    Tinjau · {{ $tinjauDecision->groupCode }} · {{ $tinjauDecision->stageName }}
                </h3>

                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-fite-text-secondary">Kelompok</dt>
                        <dd class="mt-0.5 text-sm font-medium text-fite-text"><strong class="font-semibold">{{ $tinjauDecision->groupCode }}</strong> · {{ $tinjauDecision->title }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-fite-text-secondary">Anggota</dt>
                        <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ implode(', ', $tinjauDecision->memberNames) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-fite-text-secondary">Hasil</dt>
                        <dd class="mt-0.5">
                            @if ($tinjauDecision->approved)
                                <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-1 text-xs font-medium leading-4 text-[#166534]">Disetujui</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-1 text-xs font-medium leading-4 text-[#BE123C]">Dikembalikan</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-fite-text-secondary">Waktu</dt>
                        <dd class="mt-0.5 text-sm font-medium text-fite-text">{{ TanggalWib::tanggalWaktu($tinjauDecision->decidedAt) }}</dd>
                    </div>
                </dl>

                @if ($tinjauDecision->files !== [])
                    <p class="mt-5 text-sm font-medium text-fite-text">Berkas yang diperiksa</p>
                    <div class="mt-2.5 space-y-2">
                        {{-- Formulir bimbingan tidak dipakai lagi (13 Des 2026): baris lamanya tidak ditampilkan di riwayat. --}}
                        @foreach (collect($tinjauDecision->files)->reject(fn ($f) => $f->key === 'formulir_bimbingan') as $file)
                            @php
                                $wasComplete = ($tinjauDecision->fileMarks[$file->key] ?? Koor::MARK_COMPLETE) !== Koor::MARK_INCOMPLETE;
                            @endphp
                            <div wire:key="koor-tinjau-file-{{ $file->key }}" class="flex flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-2.5 sm:flex-nowrap">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-fite-text">{{ $file->label }}</p>
                                    <p class="break-all text-xs text-fite-text-secondary sm:truncate">{{ $file->fileName }} · {{ $file->sizeLabel }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="bukaPratinjauBerkas('{{ $file->key }}')" class="inline-flex h-8 items-center justify-center gap-1 rounded-lg px-2.5 text-xs font-semibold text-fite-primary hover:bg-[#E6F0FB]">Lihat</button>
                                    @if ($wasComplete)
                                        <span class="inline-flex items-center rounded-full bg-[#F0FDF4] px-2.5 py-0.5 text-xs font-medium text-[#166534]">Lengkap</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-[#FFF1F2] px-2.5 py-0.5 text-xs font-medium text-[#BE123C]">Tidak lengkap</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($tinjauDecision->note)
                    <div class="mt-4 rounded-lg border border-[#FECDD3] bg-[#FFF1F2] px-3.5 py-3 text-[13px] leading-5 text-[#9F1239]">
                        <span class="font-semibold">Catatan untuk mahasiswa:</span> {{ $tinjauDecision->note }}
                    </div>
                @endif

                <div class="mt-5 flex justify-end border-t border-fite-border pt-4">
                    <x-ui.button variant="secondary" wire:click="tutupTinjauRiwayat">Tutup</x-ui.button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: pratinjau berkas ("Lihat") --}}
    @if ($pratinjauFile)
        <div
            class="fixed inset-0 z-[70] flex items-center justify-center bg-black/40 p-4"
            x-data
            x-on:keydown.escape.window="$wire.tutupPratinjauBerkas()"
            wire:click.self="tutupPratinjauBerkas"
        >
            <div role="dialog" aria-modal="true" aria-labelledby="judul-pratinjau-berkas-koor" class="max-h-[90vh] w-full max-w-[640px] overflow-y-auto rounded-xl bg-white p-6 shadow-[0_10px_30px_rgba(0,0,0,0.18)]">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 id="judul-pratinjau-berkas-koor" class="text-lg font-semibold leading-7 text-fite-text">{{ $pratinjauFile->label }}</h3>
                        <p class="mt-0.5 break-all text-xs text-fite-text-secondary">{{ $pratinjauFile->fileName }} · {{ $pratinjauFile->sizeLabel }}</p>
                    </div>
                    <x-ui.badge-status status="diproses">Pratinjau Dokumen</x-ui.badge-status>
                </div>

                <div class="mt-4 rounded-lg bg-[#F1F4F8] p-4 sm:p-5">
                    <div class="mx-auto max-w-[520px] rounded bg-white p-6 shadow-[0_4px_18px_rgba(16,24,40,0.10)]">
                        <p class="border-b border-fite-border pb-2.5 text-center text-xs font-semibold tracking-wide text-fite-text">
                            INSTITUT TEKNOLOGI DEL · FAKULTAS INFORMATIKA DAN TEKNIK ELEKTRO
                        </p>
                        <p class="mt-4 text-center text-sm font-semibold text-fite-text">{{ strtoupper($pratinjauFile->label) }}</p>
                        <p class="mt-1 text-center text-xs text-fite-text-secondary">{{ $pratinjauContext?->groupCode }} · {{ $pratinjauContext?->title }}</p>
                        @foreach ([92, 100, 86, 100, 70, 96, 100, 60] as $lebar)
                            <div class="mt-2.5 h-2 rounded bg-[#E5E9F0]" style="width: {{ $lebar }}%"></div>
                        @endforeach
                        <p class="mt-4 text-center text-xs text-fite-text-secondary">Halaman 1</p>
                    </div>
                </div>

                <div class="mt-5 flex justify-end border-t border-fite-border pt-4">
                    <x-ui.button variant="secondary" wire:click="tutupPratinjauBerkas">Tutup</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
