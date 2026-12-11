{{-- Ruang kelompok · tab Bimbingan & MoM (HTML v6 PageRoom tab "bimbingan": Stack Jadwal bimbingan + MoM; FR-M04-01..05). --}}
@php
    use App\Shared\Support\TanggalWib;
    $isMhs = $actor->isStudent();
    $isP1 = $actor->isPrimary();
    $isKoor = $actor->isCoordinator();
    $sekarang = now();
    $label = fn ($id) => $nama[$id] ?? '—';
    $peran = fn ($id) => optional($pembimbing->firstWhere('lecturerId', $id))->role?->value === 'primary_supervisor' ? 'Pembimbing 1' : 'Pembimbing 2';
@endphp
<div>
    <x-modul1.ruang-kelompok :group="$group" :actor="$actor" active="bimbingan" :counts="$counts">
        @if ($notice !== '')
            <x-ui.alert variant="success" class="mb-4">{{ $notice }}</x-ui.alert>
        @endif
        @error('aksi')
            <x-ui.alert variant="danger" class="mb-4">{{ $message }}</x-ui.alert>
        @enderror

        @if (! $group->supervisorsPublished)
            <x-ui.empty-state icon="lock-closed" title="Bimbingan belum aktif" description="Aktif setelah Koordinator TA memublikasikan pembimbing kelompok (tahap c)." />
        @else
            {{-- Progres bimbingan valid tampil di tab Ringkasan (HTML v6). --}}
            {{-- ===== Jadwal bimbingan (FR-M04-01) ===== --}}
            <section>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Jadwal bimbingan</h2>
                        <p class="text-[13px] text-fite-text-secondary">Ajukan jadwal ke pembimbing. MoM hanya dapat dibuat untuk sesi yang sudah dikonfirmasi (BR-18).</p>
                    </div>
                    @if ($isMhs)
                        <x-ui.button x-on:click="$dispatch('buka-modal', 'ajukan-jadwal')" icon="plus">Ajukan jadwal</x-ui.button>
                    @endif
                </div>
                @if ($actor->isSupervisor())
                    {{-- HTML v6 TabJadwal (dosen): permintaan masuk dan jadwal terkonfirmasi mendatang di atas tabel semua jadwal. --}}
                    @php
                        $masuk = collect($jadwal)->filter(fn ($s) => $s->status === 'pending' && $s->lecturer_id === $actor->userId);
                        $mendatang = collect($jadwal)->filter(fn ($s) => $s->status === 'confirmed' && $s->scheduled_at->gte($sekarang))->sortBy('scheduled_at');
                    @endphp
                    <div class="mt-4 rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
                        <h3 class="text-[17px] font-semibold leading-[21px] text-fite-heading">Permintaan bimbingan masuk</h3>
                        <p class="mt-1 text-xs text-fite-text-secondary">Jadwal bimbingan dari kelompok yang menunggu konfirmasi Anda sebagai {{ $actor->isPrimary() ? 'Pembimbing 1' : 'Pembimbing 2' }}.</p>
                        <div class="mt-4 space-y-3">
                            @forelse ($masuk as $s)
                                <div class="rounded-lg border border-[#FDE68A] bg-[#FFFBEB] p-5" wire:key="masuk-{{ $s->id }}">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="rounded-md bg-[#EEF5FD] px-2 py-0.5 font-semibold text-fite-primary">{{ $group->name }}</span>
                                        @include('modul1-guidance::partials.status', ['s' => 'sched_pending'])
                                        <span class="text-fite-text-secondary">ditujukan kepada Anda sebagai {{ $actor->isPrimary() ? 'Pembimbing 1' : 'Pembimbing 2' }}</span>
                                    </div>
                                    <p class="mt-3 font-semibold text-fite-text">{{ $s->agenda }}</p>
                                    @if ($group->currentTitle)<p class="mt-0.5 text-xs text-fite-text-secondary">{{ $group->currentTitle }}</p>@endif
                                    <dl class="mt-4 grid gap-x-6 gap-y-3 text-[13px] md:grid-cols-2">
                                        <div><dt class="text-xs text-fite-text-secondary">Waktu</dt><dd class="mt-0.5 text-fite-text">{{ TanggalWib::singkat($s->scheduled_at) }}</dd></div>
                                        <div><dt class="text-xs text-fite-text-secondary">Mode &amp; tempat</dt><dd class="mt-0.5 break-all text-fite-text">{{ $s->mode === 'online' ? 'Daring' : 'Luring' }} · {{ $s->location_or_link }}</dd></div>
                                        <div><dt class="text-xs text-fite-text-secondary">Diajukan oleh</dt><dd class="mt-0.5 text-fite-text">{{ $label($s->requested_by) }}</dd></div>
                                        <div><dt class="text-xs text-fite-text-secondary">Anggota kelompok</dt><dd class="mt-0.5 text-fite-text">{{ collect($group->members)->pluck('name')->join(', ') }}</dd></div>
                                    </dl>
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        <x-ui.button size="sm" icon="check" wire:loading.attr="disabled" wire:target="konfirmasi" wire:click="konfirmasi({{ $s->id }})">Konfirmasi</x-ui.button>
                                        <x-ui.button size="sm" variant="secondary" icon="clock" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $s->id }}, 'usul-jadwal')">Usulkan waktu lain</x-ui.button>
                                        <x-ui.button size="sm" variant="ghost-danger" icon="x-mark" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $s->id }}, 'tolak-jadwal')">Tolak</x-ui.button>
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-lg border border-dashed border-fite-border p-4 text-center text-[13px] text-fite-text-secondary">Tidak ada permintaan bimbingan yang menunggu konfirmasi.</p>
                            @endforelse
                        </div>

                        @if ($mendatang->isNotEmpty())
                            <h4 class="mt-6 text-sm font-semibold text-fite-text">Jadwal terkonfirmasi mendatang</h4>
                            <div class="mt-3 space-y-2">
                                @foreach ($mendatang as $s)
                                    <div class="rounded-lg border border-fite-border px-4 py-3 text-[13px]" wire:key="mendatang-{{ $s->id }}">
                                        <p class="font-semibold text-fite-text">{{ TanggalWib::singkat($s->scheduled_at) }} · {{ $s->agenda }}</p>
                                        <p class="mt-0.5 break-all text-xs text-fite-text-secondary">{{ $s->mode === 'online' ? 'Daring' : 'Luring' }} · {{ $s->location_or_link }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <h3 class="mt-8 text-sm font-semibold text-fite-text">Semua jadwal bimbingan</h3>
                @endif
                <div class="mt-4 overflow-x-auto rounded-xl border border-fite-border bg-white shadow-fite-card" tabindex="0" role="region" aria-label="Tabel data, dapat digeser ke samping">
                    <table class="w-full min-w-[860px] text-sm">
                        <thead class="bg-[#F8FAFC] text-left text-xs text-fite-text-secondary">
                            <tr>@foreach (['Waktu', 'Mode & tempat', 'Agenda', 'Pembimbing tujuan', 'Status', 'Aksi'] as $h)<th class="p-4 font-medium">{{ $h }}</th>@endforeach</tr>
                        </thead>
                        <tbody>
                            @forelse ($jadwal as $s)
                                @php($punyaMom = collect($mom)->contains('guidance_schedule_id', $s->id))
                                <tr class="border-t border-fite-border align-top" wire:key="jadwal-{{ $s->id }}">
                                    <td class="p-4 whitespace-nowrap">{{ TanggalWib::singkat($s->scheduled_at) }}</td>
                                    <td class="p-4">{{ $s->mode === 'online' ? 'Daring' : 'Luring' }}<div class="break-all text-xs text-fite-text-secondary">{{ $s->location_or_link }}</div></td>
                                    <td class="p-4">{{ $s->agenda }}<div class="text-xs text-fite-text-secondary">diajukan {{ $label($s->requested_by) }}</div></td>
                                    <td class="p-4">{{ $label($s->lecturer_id) }}<div class="text-xs text-fite-text-secondary">{{ $peran($s->lecturer_id) }}</div></td>
                                    <td class="p-4">
                                        @include('modul1-guidance::partials.status', ['s' => $s->status === 'pending' ? 'sched_pending' : $s->status])
                                        @if ($s->status === 'confirmed')
                                            <div class="mt-1 max-w-[220px] text-xs text-fite-text-secondary">oleh {{ $label($s->lecturer_id) }}@if ($s->confirmed_at)<br>{{ TanggalWib::singkat($s->confirmed_at) }}@endif @if ($punyaMom)<br>MoM sudah diunggah @endif</div>
                                        @endif
                                        @if ($s->reject_reason)<div class="mt-1 text-xs text-fite-text-secondary">Alasan: {{ $s->reject_reason }}</div>@endif
                                        @if ($s->status === 'rescheduled' && $s->proposed_at)<div class="mt-1 text-xs text-fite-text-secondary">Usulan: {{ TanggalWib::singkat($s->proposed_at) }}</div>@endif
                                    </td>
                                    <td class="p-4 whitespace-nowrap">
                                        @if ($isMhs && $s->status === 'pending' && $s->requested_by === $actor->userId)
                                            <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="batalJadwal" wire:click="batalJadwal({{ $s->id }})" wire:confirm="Batalkan pengajuan jadwal ini?">Batalkan</x-ui.button>
                                        @elseif ($actor->isSupervisor() && $s->status === 'pending' && $s->lecturer_id === $actor->userId)
                                            <x-ui.button size="sm" wire:loading.attr="disabled" wire:target="konfirmasi" wire:click="konfirmasi({{ $s->id }})">Konfirmasi</x-ui.button>
                                            <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $s->id }}, 'usul-jadwal')">Usulkan waktu lain</x-ui.button>
                                            <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $s->id }}, 'tolak-jadwal')">Tolak</x-ui.button>
                                        @elseif ($isMhs && $s->status === 'rescheduled')
                                            <x-ui.button size="sm" wire:loading.attr="disabled" wire:target="terimaUsulan" wire:click="terimaUsulan({{ $s->id }})">Terima {{ TanggalWib::singkat($s->proposed_at) }}</x-ui.button>
                                        @elseif ($isMhs && $s->status === 'confirmed' && ! $punyaMom && $s->scheduled_at->lte($sekarang->copy()->addDay()))
                                            <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="bukaMom" wire:click="bukaMom({{ $s->id }})">Unggah MoM</x-ui.button>
                                        @else
                                            <span class="text-xs text-fite-text-secondary">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-8 text-center text-fite-text-secondary">Belum ada jadwal bimbingan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($actor->ctx === 'p2')
                    <p class="mt-3 text-xs text-fite-text-secondary">Jadwal yang ditujukan kepada Pembimbing 1 hanya dapat dikonfirmasi Pembimbing 1.</p>
                @endif
            </section>

            {{-- ===== MoM (FR-M04-02..04) ===== --}}
            <section class="mt-10 border-t border-fite-border pt-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">MoM (notulen sesi)</h2>
                        @if ($isMhs)
                            <p class="text-[13px] text-fite-text-secondary">MoM disetujui Pembimbing 1, lalu divalidasi Koordinator TA. Bimbingan valid bertambah setelah divalidasi.</p>
                        @elseif ($isKoor)
                            <p class="text-[13px] text-fite-text-secondary">Validasi MoM yang sudah disetujui Pembimbing 1 dan beri feedback bila perlu. Antrean seluruh kelompok ada di <a class="text-fite-primary underline" href="{{ route('m1.validasi-mom.index') }}" wire:navigate>Validasi MoM &amp; LA</a>.</p>
                        @elseif ($actor->isSupervisor())
                            <p class="text-[13px] text-fite-text-secondary">MoM yang disetujui Pembimbing 1 diteruskan ke Koordinator TA untuk divalidasi.</p>
                        @endif
                    </div>
                    @if ($isMhs)
                        <x-ui.button wire:loading.attr="disabled" wire:target="bukaMom" wire:click="bukaMom" icon="arrow-up-tray" :disabled="count($sesiTanpaMom) === 0"
                            title="{{ count($sesiTanpaMom) === 0 ? 'Belum ada sesi terkonfirmasi tanpa MoM' : '' }}">Unggah MoM</x-ui.button>
                    @endif
                </div>

                @if ($isMhs && $openActions->isNotEmpty())
                    <div class="mt-4 rounded-xl border border-fite-border bg-white p-5 shadow-fite-card">
                        <p class="font-semibold text-fite-text">Action item terbuka (Rencana Tindak Lanjut)</p>
                        <ul class="mt-2 space-y-1">
                            @foreach ($openActions as $a)
                                <li class="flex items-center gap-2 text-sm" wire:key="ai-{{ $a['item']->id }}">
                                    <input type="checkbox" class="size-5 accent-fite-primary" wire:click="tandaiTindak({{ $a['item']->id }}, true)" aria-label="Tandai selesai: {{ $a['item']->description }}">
                                    {{ $a['item']->description }} <span class="text-xs text-fite-text-secondary">· MoM {{ $a['mom']->code() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-4 space-y-4">
                    @forelse ($mom as $m)
                        @php($hadir = $m->attendances->where('participant_type', 'member'))
                        @php($narasumber = $m->attendances->where('participant_type', 'lecturer'))
                        <article wire:key="mom-{{ $m->id }}" @class(['rounded-xl border bg-white p-5 shadow-fite-card', 'border-[#FDA4AF]' => $isMhs && $m->status === 'returned', 'border-fite-border' => ! ($isMhs && $m->status === 'returned')])>
                            <div class="flex flex-wrap justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-fite-text">MoM {{ $m->code() }} <span class="text-xs font-normal text-fite-text-secondary">· minggu ke-{{ $m->week_number }}, bimbingan ke-{{ $m->sequence_number }}</span></p>
                                    <p class="mt-0.5 text-xs text-fite-text-secondary">{{ TanggalWib::pendek($m->meeting_date) }} · {{ str_replace(':', '.', substr((string) $m->start_time, 0, 5)) }}–{{ str_replace(':', '.', substr((string) $m->end_time, 0, 5)) }} · {{ ['offline' => 'Luring', 'online' => 'Daring'][$m->place_mode] ?? $m->place_mode }} · diunggah {{ $label($m->submitted_by) }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    @include('modul1-guidance::partials.status', ['s' => $m->status === 'approved' ? 'validated' : $m->status])
                                    @if ($m->status === 'approved')<x-ui.badge-status status="x" tone="muted">Terkunci</x-ui.badge-status>@endif
                                </div>
                            </div>
                            @if ($m->status !== 'cancelled')
                                <x-modul1.alur-validasi :status="$m->status" pembimbing="Persetujuan Pembimbing 1"
                                    :disetujui="$m->approved_at ? TanggalWib::singkat($m->approved_at) : null"
                                    :divalidasi="$m->validated_at ? TanggalWib::singkat($m->validated_at) : null" />
                            @endif
                            <div class="mt-3 grid gap-3 text-[13px] md:grid-cols-3">
                                <div>
                                    <p class="text-xs text-fite-text-secondary">Kehadiran anggota</p>
                                    @foreach ($hadir as $h)
                                        <div>{{ $label($h->user_id) }}: <b>{{ ['present' => 'Hadir', 'excused' => 'Izin', 'absent' => 'Tidak hadir'][$h->attendance_status] }}</b></div>
                                    @endforeach
                                </div>
                                <div>
                                    <p class="text-xs text-fite-text-secondary">Dosen narasumber</p>
                                    @foreach ($narasumber as $h)<div>{{ $label($h->user_id) }}</div>@endforeach
                                </div>
                                <div>
                                    <p class="text-xs text-fite-text-secondary">Form MoM</p>
                                    <livewire:modul1-files::file-link :file-id="$m->file_id" variant="tautan" :preview="true" :key="'mom-file-'.$m->id.'-'.$m->file_id" />
                                </div>
                            </div>
                            @if ($m->actionItems->isNotEmpty())
                                <p class="mt-3 text-[13px]"><span class="text-xs text-fite-text-secondary">Rencana tindak lanjut:</span>
                                    {{ $m->actionItems->map(fn ($a) => ($a->status === 'done' ? '✓ ' : '○ ').$a->description)->join(' · ') }}</p>
                            @endif
                            @if (in_array($m->status, ['pending_coordinator', 'approved'], true) && $m->approved_at)
                                <p class="mt-3 text-xs text-[#166534]">Disetujui {{ $label($m->approved_by) }} · {{ TanggalWib::singkat($m->approved_at) }} (pengganti tanda tangan “Menyetujui”)</p>
                            @endif
                            @foreach ($m->feedbacks as $fb)
                                <div class="mt-3 rounded-lg bg-[#ECFEFF] px-3 py-2 text-[13px]" wire:key="mom-fb-{{ $fb->id }}">
                                    <span class="mr-2 rounded-md bg-white px-2 py-0.5 text-xs font-semibold text-[#155E75]">Feedback · {{ \App\Modules\Modul1\Features\Guidance\Models\MomFeedback::TYPES[$fb->type] ?? $fb->type }}</span>{{ $fb->content }}
                                    <p class="mt-1 text-xs text-fite-text-secondary">Koordinator TA · {{ TanggalWib::singkat($fb->created_at) }}</p>
                                </div>
                            @endforeach
                            @if ($m->return_note)
                                <div class="mt-3 rounded-lg bg-[#FFF1F2] px-3 py-2 text-[13px] text-[#9F1239]"><b>Catatan {{ $m->returned_by_coordinator ? 'Koordinator TA' : 'Pembimbing Utama' }}:</b> {{ $m->return_note }}</div>
                            @endif
                            @if ($m->cancel_reason)
                                <div class="mt-3 rounded-lg bg-[#F1F5F9] px-3 py-2 text-[13px]"><b>Dibatalkan Koordinator:</b> {{ $m->cancel_reason }} – tidak dihitung bimbingan valid.</div>
                            @endif
                            @if (($isP1 && $m->status === 'pending') || ($isKoor && in_array($m->status, ['pending_coordinator', 'approved'], true)) || ($isMhs && $m->status === 'returned'))
                                <div class="mt-4 flex flex-wrap gap-3">
                                    @if ($isP1 && $m->status === 'pending')
                                        <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'setujui-mom')">Setujui</x-ui.button>
                                        <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'kembalikan-mom')">Kembalikan</x-ui.button>
                                    @endif
                                    @if ($isKoor && $m->status === 'pending_coordinator')
                                        <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'validasi-mom')">Validasi</x-ui.button>
                                        <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'kembalikan-mom-koor')">Kembalikan</x-ui.button>
                                    @endif
                                    @if ($isKoor && $m->status === 'approved')
                                        <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'feedback-mom')">Beri feedback</x-ui.button>
                                        <x-ui.button variant="ghost-danger" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'batal-mom')">Batalkan MoM</x-ui.button>
                                    @endif
                                    @if ($isMhs && $m->status === 'returned')
                                        <x-ui.button wire:loading.attr="disabled" wire:target="bukaMom" wire:click="bukaMom(null, {{ $m->id }})">Unggah ulang MoM</x-ui.button>
                                    @endif
                                </div>
                            @endif
                            @if ($actor->ctx === 'p2' && $m->status === 'pending')
                                <p class="mt-3 text-xs text-fite-text-secondary">Menunggu persetujuan Pembimbing 1. Anda hanya melihat.</p>
                            @elseif (! $isKoor && $m->status === 'pending_coordinator')
                                <p class="mt-3 text-xs text-fite-text-secondary">Menunggu validasi Koordinator TA.</p>
                            @endif
                        </article>
                    @empty
                        <x-ui.empty-state title="Belum ada MoM" description="MoM diunggah setelah sesi bimbingan dikonfirmasi pembimbing." />
                    @endforelse
                </div>
            </section>
        @endif
    </x-modul1.ruang-kelompok>

    {{-- ===== Modal ===== --}}
    <x-ui.modal name="ajukan-jadwal" title="Ajukan jadwal bimbingan">
        <div class="space-y-3">
            <flux:input type="datetime-local" wire:model="jadwalWaktu" label="Tanggal & jam" />
            <flux:select wire:model="jadwalDosen" label="Pembimbing tujuan">
                <flux:select.option value="">Pilih pembimbing</flux:select.option>
                @foreach ($pembimbing as $l)
                    <flux:select.option value="{{ $l->lecturerId }}">{{ $l->name }} ({{ $l->role->value === 'primary_supervisor' ? 'Pembimbing 1' : 'Pembimbing 2' }})</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="jadwalMode" label="Mode">
                <flux:select.option value="offline">Luring</flux:select.option>
                <flux:select.option value="online">Daring</flux:select.option>
            </flux:select>
            <flux:input wire:model="jadwalTempat" label="Tempat / tautan" placeholder="mis. Ruang dosen GD 5 atau tautan Meet" />
            <flux:textarea wire:model="jadwalAgenda" label="Agenda" rows="2" />
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'ajukan-jadwal')">Batal</x-ui.button>
            <x-ui.button wire:click="ajukanJadwal" wire:loading.attr="disabled">Ajukan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="usul-jadwal" title="Usulkan waktu lain">
        <flux:input type="datetime-local" wire:model="usulanWaktu" label="Waktu usulan" />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'usul-jadwal')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="usulkan" wire:click="usulkan">Kirim usulan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="tolak-jadwal" title="Tolak jadwal?">
        <p class="mb-3 text-fite-text-secondary">Kelompok menerima alasan penolakan.</p>
        <flux:textarea wire:model="alasan" label="Alasan" rows="3" />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'tolak-jadwal')">Batal</x-ui.button>
            <x-ui.button variant="danger" wire:loading.attr="disabled" wire:target="tolak" wire:click="tolak">Tolak</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="setujui-mom" title="Setujui MoM?">
        <p>Nama dan waktu Anda tercatat sebagai pengganti tanda tangan. MoM diteruskan ke Koordinator TA untuk divalidasi; anggota yang hadir mendapat +1 bimbingan valid setelah divalidasi.</p>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'setujui-mom')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="setujuiMom" wire:click="setujuiMom">Setujui &amp; teruskan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="validasi-mom" title="Validasi MoM">
        <p class="text-fite-text-secondary">MoM sudah disetujui Pembimbing 1. Setelah divalidasi, MoM terkunci dan anggota yang hadir mendapat +1 bimbingan valid.</p>
        @include('modul1-guidance::partials.feedback-fields', ['wajib' => false])
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'validasi-mom')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="validasiMom" wire:click="validasiMom">Validasi</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="kembalikan-mom-koor" title="Kembalikan MoM">
        <p class="mb-3 text-fite-text-secondary">Kelompok memperbaiki dan mengunggah ulang; MoM kembali disetujui Pembimbing 1 sebelum divalidasi.</p>
        <flux:textarea wire:model="alasan" label="Catatan" rows="3" />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'kembalikan-mom-koor')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikanMomKoor" wire:click="kembalikanMomKoor">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="feedback-mom" title="Beri feedback MoM">
        @include('modul1-guidance::partials.feedback-fields', ['wajib' => true])
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'feedback-mom')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kirimFeedbackMom" wire:click="kirimFeedbackMom">Kirim feedback</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="kembalikan-mom" title="Kembalikan MoM">
        <p class="mb-3 text-fite-text-secondary">Kelompok memperbaiki dan mengunggah ulang.</p>
        <flux:textarea wire:model="alasan" label="Catatan" rows="3" />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'kembalikan-mom')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikanMom" wire:click="kembalikanMom">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="batal-mom" title="Batalkan MoM yang sudah divalidasi?">
        <p class="mb-3 text-fite-text-secondary">MoM berstatus Dibatalkan dan tidak dihitung bimbingan valid. Anggota dan pembimbing diberi notifikasi.</p>
        <flux:textarea wire:model="alasan" label="Alasan" rows="3" />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'batal-mom')">Batal</x-ui.button>
            <x-ui.button variant="danger" wire:loading.attr="disabled" wire:target="batalkanMom" wire:click="batalkanMom">Batalkan MoM</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="unggah-mom" :title="$momUlang ? 'Unggah ulang MoM' : 'Unggah MoM (Form MoM)'" width="max-w-[640px]">
        <div class="max-h-[65vh] space-y-3 overflow-y-auto pe-1">
            <flux:select wire:model.live="momJadwal" label="Sesi terkonfirmasi" :disabled="(bool) $momUlang">
                <flux:select.option value="">Pilih sesi</flux:select.option>
                @foreach ($sesiTanpaMom as $s)
                    <flux:select.option value="{{ $s->id }}">{{ TanggalWib::singkat($s->scheduled_at) }} · {{ $s->agenda }}</flux:select.option>
                @endforeach
                @if ($momUlang)
                    <flux:select.option value="{{ $momJadwal }}">Sesi MoM yang dikembalikan</flux:select.option>
                @endif
            </flux:select>
            <p class="rounded-lg bg-[#F8FAFC] px-3 py-2 text-[13px]">#sekuens dihitung sistem; minggu ke- mengikuti tanggal sesi. Tanggal paling lama 7 hari lalu.</p>
            <div class="grid grid-cols-3 gap-2">
                <flux:input type="date" wire:model="momTanggal" label="Tanggal" />
                <flux:input type="time" wire:model="momMulai" label="Mulai" />
                <flux:input type="time" wire:model="momSelesai" label="Selesai" />
            </div>
            <flux:input wire:model="momTempat" label="Tempat / mode" />
            <div>
                <p class="mb-1 text-sm font-medium text-fite-text">Kehadiran anggota</p>
                @foreach ($group->members as $m)
                    <div class="flex items-center justify-between gap-2 py-1">
                        <span>{{ $m->name }}</span>
                        <select wire:model="momHadir.{{ $m->studentId }}" class="h-9 w-40 rounded-lg border border-fite-input px-2 text-sm" aria-label="Kehadiran {{ $m->name }}">
                            <option value="present">Hadir</option><option value="excused">Izin</option><option value="absent">Tidak hadir</option>
                        </select>
                    </div>
                @endforeach
                @error('momHadir')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <p class="mb-1 text-sm font-medium text-fite-text">Dosen narasumber</p>
                @foreach ($pembimbing as $l)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-5 accent-fite-primary" wire:model="momDosen" value="{{ $l->lecturerId }}"> {{ $l->name }}</label>
                @endforeach
                @error('momDosen')<p class="text-xs text-fite-danger">{{ $message }}</p>@enderror
            </div>
            <flux:textarea wire:model="momTindak" label="Rencana tindak lanjut (opsional, maks. 3 – satu per baris)" rows="2" />
            <div>
                <x-modul1.unduh-template jenis="mom" :group-id="$group->id" class="mb-2" />
                <x-ui.unggah-berkas model="momFile" id="mom-file" accept=".pdf,.docx" :maks-mb="10" label="File Form MoM terisi"
                    :wajib="! $momUlang" :bantuan="$momUlang ? 'kosongkan untuk memakai file sebelumnya' : null" />
            </div>
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'unggah-mom')">Batal</x-ui.button>
            <x-ui.button wire:click="kirimMom" wire:loading.attr="disabled" wire:target="kirimMom,momFile" x-bind:disabled="! $wire.$get('momFile') && ! $wire.$get('momUlang')">Kirim MoM</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
