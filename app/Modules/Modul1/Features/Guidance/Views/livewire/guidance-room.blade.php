{{-- Ruang kelompok · tab Bimbingan & MoM (HTML v6 PageRoom tab "bimbingan": Stack Jadwal bimbingan + MoM; FR-M04-01..05). --}}
{{-- 12 Des 2026: kalimat diringkas, istilah Pembimbing Utama/Pendamping, permintaan masuk hanya tampil bila ada, tabel bernomor. --}}
@php
    use App\Shared\Support\TanggalWib;
    $isMhs = $actor->isStudent();
    $isP1 = $actor->isPrimary();
    $isKoor = $actor->isCoordinator();
    $label = fn ($id) => $nama[$id] ?? '—';
    $peran = fn ($id) => optional($pembimbing->firstWhere('lecturerId', $id))->role?->value === 'primary_supervisor' ? 'Pembimbing Utama' : 'Pembimbing Pendamping';
    $mode = fn ($m) => ['offline' => 'Luring', 'online' => 'Daring'][$m] ?? $m;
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
            <x-ui.empty-state icon="lock-closed" title="Bimbingan belum aktif" description="Aktif setelah Koordinator TA memublikasikan pembimbing." />
        @else
            <div class="space-y-6">
                {{-- 13 Des 2026: Progres bimbingan valid (FR-M04-05), dipindah dari Ringkasan. --}}
                @if ($progres !== [])
                    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-progres">
                        <div class="px-5 py-4">
                            <h2 id="judul-progres" class="text-base font-semibold text-fite-heading">Progres bimbingan valid</h2>
                            <p class="mt-0.5 text-[13px] text-fite-text-secondary">MoM tervalidasi yang dihadiri anggota.</p>
                        </div>
                        <ul class="grid border-t border-fite-divider sm:grid-cols-2 lg:grid-cols-3 sm:divide-x sm:divide-fite-divider">
                            @foreach ($progres as $m)
                                @php
                                    $cukup = $m['valid_count'] >= $m['minimum'];
                                @endphp
                                <li class="px-5 py-4">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <span class="truncate text-sm font-medium text-fite-text">{{ $m['name'] }}</span>
                                        <span @class(['inline-flex shrink-0 items-center gap-1 text-[13px] tabular-nums', 'font-semibold text-[#166534]' => $cukup, 'font-medium text-fite-text' => ! $cukup])>
                                            @if ($cukup)<flux:icon.check-circle variant="micro" class="size-4" aria-hidden="true" />@endif{{ $m['valid_count'] }} dari {{ $m['minimum'] }}
                                        </span>
                                    </div>
                                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-fite-subtle" aria-hidden="true">
                                        <div @class(['h-full rounded-full', 'bg-[#16A34A]' => $cukup, 'bg-fite-primary' => ! $cukup]) style="width: {{ $m['minimum'] > 0 ? min(100, round($m['valid_count'] / $m['minimum'] * 100)) : 100 }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                {{-- ===== Jadwal bimbingan (FR-M04-01): satu kartu. Permintaan untuk dosen ditandai di tabel (tidak ditampilkan dua kali). ===== --}}
                @php
                    $untukSaya = fn ($s) => $actor->isSupervisor() && $s->status === 'pending' && $s->lecturer_id === $actor->userId;
                    $jumlahMasuk = collect($jadwal)->filter($untukSaya)->count();
                @endphp
                <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-jadwal">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 id="judul-jadwal" class="text-base font-semibold text-fite-heading">Jadwal bimbingan</h2>
                                @if ($jumlahMasuk > 0)
                                    <span class="rounded-full bg-[#DC2626] px-2 py-0.5 text-xs font-semibold text-white">{{ $jumlahMasuk }} menunggu konfirmasi</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-[13px] text-fite-text-secondary">
                                @if ($isMhs)
                                    Ajukan jadwal ke pembimbing. MoM diunggah setelah sesi dikonfirmasi.
                                @elseif ($actor->isSupervisor())
                                    Konfirmasi jadwal yang diajukan kelompok.
                                @else
                                    Jadwal bimbingan kelompok dengan pembimbing.
                                @endif
                            </p>
                        </div>
                        @if ($isMhs)
                            <x-ui.button x-on:click="$dispatch('buka-modal', 'ajukan-jadwal')" icon="plus">Ajukan jadwal</x-ui.button>
                        @endif
                    </div>

                    <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel jadwal bimbingan">
                        <table class="w-full min-w-[720px] text-sm">
                            <thead>
                                <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                                    <th class="py-3 ps-5 pe-4">Waktu</th><th class="px-4 py-3">Agenda</th><th class="px-4 py-3">Pembimbing</th><th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-fite-divider">
                                @forelse ($jadwal as $s)
                                    @php
                                        $punyaMom = collect($mom)->contains('guidance_schedule_id', $s->id);
                                    @endphp
                                    <tr @class(['align-top', 'bg-[#FFFBEB]' => $untukSaya($s)]) wire:key="jadwal-{{ $s->id }}">
                                        <td class="py-4 ps-5 pe-4"><div class="whitespace-nowrap">{{ TanggalWib::singkat($s->scheduled_at) }}</div><div class="mt-0.5 max-w-[200px] truncate text-[13px] text-fite-text-secondary" title="{{ $s->location_or_link }}">{{ $mode($s->mode) }} · {{ $s->location_or_link }}</div></td>
                                        <td class="px-4 py-4">{{ $s->agenda }}<div class="mt-0.5 text-[13px] text-fite-text-secondary">Diajukan {{ $label($s->requested_by) }}</div></td>
                                        <td class="whitespace-nowrap px-4 py-4">{{ $label($s->lecturer_id) }}<div class="mt-0.5 text-[13px] text-fite-text-secondary">{{ $peran($s->lecturer_id) }}</div></td>
                                        <td class="px-5 py-4">
                                            @include('modul1-guidance::partials.status', ['s' => $s->status === 'pending' ? 'sched_pending' : $s->status])
                                            @if ($s->status === 'confirmed')<div class="mt-1 text-[13px] text-fite-text-secondary">{{ $punyaMom ? 'MoM diunggah' : 'Belum ada MoM' }}</div>@endif
                                            @if ($s->reject_reason)<div class="mt-1 max-w-[220px] text-[13px] text-fite-text-secondary">Alasan: {{ $s->reject_reason }}</div>@endif
                                            @if ($s->status === 'rescheduled' && $s->proposed_at)<div class="mt-1 text-[13px] text-fite-text-secondary">Usulan: {{ TanggalWib::singkat($s->proposed_at) }}</div>@endif
                                        </td>
                                        <td class="whitespace-nowrap py-4 ps-4 pe-5 text-right">
                                            @if ($isMhs && $s->status === 'pending' && $s->requested_by === $actor->userId)
                                                <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="batalJadwal" wire:click="batalJadwal({{ $s->id }})" wire:confirm="Batalkan pengajuan jadwal ini?">Batalkan</x-ui.button>
                                            @elseif ($untukSaya($s))
                                                <div class="flex items-center justify-end gap-1">
                                                    <x-ui.button size="sm" wire:loading.attr="disabled" wire:target="konfirmasi" wire:click="konfirmasi({{ $s->id }})">Konfirmasi</x-ui.button>
                                                    <flux:dropdown position="bottom" align="end">
                                                        <button type="button" class="flex size-8 items-center justify-center rounded-lg text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text" aria-label="Aksi lain">
                                                            <flux:icon.ellipsis-vertical class="size-5" />
                                                        </button>
                                                        <flux:menu>
                                                            <flux:menu.item icon="clock" wire:click="bukaTanggapan({{ $s->id }}, 'usul-jadwal')">Usulkan waktu lain</flux:menu.item>
                                                            <flux:menu.item icon="x-mark" variant="danger" wire:click="bukaTanggapan({{ $s->id }}, 'tolak-jadwal')">Tolak</flux:menu.item>
                                                        </flux:menu>
                                                    </flux:dropdown>
                                                </div>
                                            @elseif ($isMhs && $s->status === 'rescheduled')
                                                <x-ui.button size="sm" wire:loading.attr="disabled" wire:target="terimaUsulan" wire:click="terimaUsulan({{ $s->id }})">Terima usulan</x-ui.button>
                                            @else
                                                <span class="text-fite-text-secondary">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-5 py-8 text-center text-fite-text-secondary">Belum ada jadwal bimbingan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($actor->ctx === 'p2')
                        <p class="border-t border-fite-divider px-5 py-3 text-[13px] text-fite-text-secondary">Jadwal untuk Pembimbing Utama hanya dapat dikonfirmasi Pembimbing Utama.</p>
                    @endif
                </section>

                {{-- ===== MoM (FR-M04-02..04): satu kartu, tiap MoM satu baris bergaris. ===== --}}
                <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-mom">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div>
                            <h2 id="judul-mom" class="text-base font-semibold text-fite-heading">MoM</h2>
                            <p class="mt-0.5 text-[13px] text-fite-text-secondary">
                                @if ($isKoor)
                                    Validasi MoM yang telah disetujui Pembimbing Utama. Antrean semua kelompok ada di
                                    <a class="text-fite-primary underline" href="{{ route('m1.validasi-mom.index') }}" wire:navigate>Validasi MoM</a>.
                                @else
                                    Disetujui Pembimbing Utama, lalu divalidasi Koordinator TA.
                                @endif
                            </p>
                        </div>
                        @if ($isMhs)
                            <x-ui.button wire:loading.attr="disabled" wire:target="bukaMom" wire:click="bukaMom" icon="arrow-up-tray" :disabled="count($sesiTanpaMom) === 0"
                                title="{{ count($sesiTanpaMom) === 0 ? 'Belum ada sesi terkonfirmasi tanpa MoM' : '' }}">Unggah MoM</x-ui.button>
                        @endif
                    </div>

                    @if ($isMhs && $openActions->isNotEmpty())
                        <div class="border-t border-fite-divider bg-[#F8FAFC] px-5 py-4">
                            <p class="text-[13px] font-semibold text-fite-text">Rencana tindak lanjut</p>
                            <ul class="mt-2 space-y-1.5">
                                @foreach ($openActions as $a)
                                    <li class="flex items-center gap-2 text-sm" wire:key="ai-{{ $a['item']->id }}">
                                        <input type="checkbox" class="size-4 accent-fite-primary" wire:click="tandaiTindak({{ $a['item']->id }}, true)" aria-label="Tandai selesai: {{ $a['item']->description }}">
                                        {{ $a['item']->description }} <span class="text-[13px] text-fite-text-secondary">· MoM {{ $a['mom']->code() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div>
                        @forelse ($mom as $m)
                            @php
                                $hadir = $m->attendances->where('participant_type', 'member');
                                $narasumber = $m->attendances->where('participant_type', 'lecturer');
                            @endphp
                            <article wire:key="mom-{{ $m->id }}" @class(['border-t border-fite-divider px-5 py-5', 'border-l-4 border-l-[#F43F5E]' => $isMhs && $m->status === 'returned'])>
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-[15px] font-semibold text-fite-text">MoM {{ $m->code() }} <span class="text-[13px] font-normal text-fite-text-secondary">· Minggu ke-{{ $m->week_number }} · Bimbingan ke-{{ $m->sequence_number }}</span></p>
                                        <p class="mt-1 text-[13px] text-fite-text-secondary">{{ TanggalWib::pendek($m->meeting_date) }} · {{ str_replace(':', '.', substr((string) $m->start_time, 0, 5)) }}–{{ str_replace(':', '.', substr((string) $m->end_time, 0, 5)) }} · {{ $mode($m->place_mode) }} · Diunggah {{ $label($m->submitted_by) }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @include('modul1-guidance::partials.status', ['s' => $m->status === 'approved' ? 'validated' : $m->status])
                                        @if ($m->status === 'approved')<x-ui.badge-status status="x" tone="muted">Terkunci</x-ui.badge-status>@endif
                                    </div>
                                </div>
                                @if ($m->status !== 'cancelled')
                                    <x-modul1.alur-validasi :status="$m->status" pembimbing="Persetujuan Pembimbing Utama"
                                        :disetujui="$m->approved_at ? TanggalWib::singkat($m->approved_at) : null"
                                        :divalidasi="$m->validated_at ? TanggalWib::singkat($m->validated_at) : null" />
                                @endif
                                <dl class="mt-4 grid gap-4 border-t border-fite-divider pt-4 text-sm md:grid-cols-3">
                                    <div>
                                        <dt class="text-[13px] text-fite-text-secondary">Kehadiran anggota</dt>
                                        @foreach ($hadir as $h)
                                            <dd class="mt-0.5">{{ $label($h->user_id) }} · <span class="font-medium">{{ ['present' => 'Hadir', 'excused' => 'Izin', 'absent' => 'Tidak hadir'][$h->attendance_status] }}</span></dd>
                                        @endforeach
                                    </div>
                                    <div>
                                        <dt class="text-[13px] text-fite-text-secondary">Dosen narasumber</dt>
                                        @foreach ($narasumber as $h)<dd class="mt-0.5">{{ $label($h->user_id) }}</dd>@endforeach
                                    </div>
                                    <div>
                                        <dt class="text-[13px] text-fite-text-secondary">Form MoM</dt>
                                        <dd class="-ms-1.5 mt-0.5"><livewire:modul1-files::file-link :file-id="$m->file_id" variant="tautan" :preview="true" :key="'mom-file-'.$m->id.'-'.$m->file_id" /></dd>
                                    </div>
                                </dl>
                                @if ($m->actionItems->isNotEmpty())
                                    <div class="mt-4 text-sm">
                                        <p class="text-[13px] text-fite-text-secondary">Rencana tindak lanjut</p>
                                        <ul class="mt-0.5 space-y-0.5">
                                            @foreach ($m->actionItems as $a)
                                                <li @class(['text-fite-text-secondary line-through' => $a->status === 'done'])>{{ $a->description }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                                @foreach ($m->feedbacks as $fb)
                                    <div class="mt-4 rounded-lg bg-[#ECFEFF] px-4 py-3 text-sm" wire:key="mom-fb-{{ $fb->id }}">
                                        <p class="text-[13px] font-semibold text-[#155E75]">Feedback · {{ \App\Modules\Modul1\Features\Guidance\Models\MomFeedback::TYPES[$fb->type] ?? $fb->type }} <span class="font-normal text-fite-text-secondary">· {{ TanggalWib::singkat($fb->created_at) }}</span></p>
                                        <p class="mt-1 text-fite-text">{{ $fb->content }}</p>
                                    </div>
                                @endforeach
                                @if ($m->return_note)
                                    <div class="mt-4 rounded-lg bg-[#FFF1F2] px-4 py-3 text-sm text-[#9F1239]"><span class="font-semibold">Catatan {{ $m->returned_by_coordinator ? 'Koordinator TA' : 'Pembimbing Utama' }}:</span> {{ $m->return_note }}</div>
                                @endif
                                @if ($m->cancel_reason)
                                    <div class="mt-4 rounded-lg bg-[#F1F5F9] px-4 py-3 text-sm"><span class="font-semibold">Alasan pembatalan:</span> {{ $m->cancel_reason }}</div>
                                @endif
                                @if ($actor->ctx === 'p2' && $m->status === 'pending')
                                    <p class="mt-4 text-[13px] text-fite-text-secondary">Menunggu persetujuan Pembimbing Utama.</p>
                                @elseif (! $isKoor && $m->status === 'pending_coordinator')
                                    <p class="mt-4 text-[13px] text-fite-text-secondary">Menunggu validasi Koordinator TA.</p>
                                @endif
                                @if (($isP1 && $m->status === 'pending') || ($isKoor && in_array($m->status, ['pending_coordinator', 'approved'], true)) || ($isMhs && $m->status === 'returned'))
                                    <div class="mt-4 flex flex-wrap justify-end gap-2">
                                        @if ($isP1 && $m->status === 'pending')
                                            <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'kembalikan-mom')">Kembalikan</x-ui.button>
                                            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'setujui-mom')">Setujui</x-ui.button>
                                        @endif
                                        @if ($isKoor && $m->status === 'pending_coordinator')
                                            <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'kembalikan-mom-koor')">Kembalikan</x-ui.button>
                                            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'validasi-mom')">Validasi</x-ui.button>
                                        @endif
                                        @if ($isKoor && $m->status === 'approved')
                                            <x-ui.button variant="ghost-danger" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'batal-mom')">Batalkan MoM</x-ui.button>
                                            <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="bukaTanggapan" wire:click="bukaTanggapan({{ $m->id }}, 'feedback-mom')">Beri umpan balik</x-ui.button>
                                        @endif
                                        @if ($isMhs && $m->status === 'returned')
                                            <x-ui.button icon="arrow-up-tray" wire:loading.attr="disabled" wire:target="bukaMom" wire:click="bukaMom(null, {{ $m->id }})">Unggah ulang</x-ui.button>
                                        @endif
                                    </div>
                                @endif
                            </article>
                        @empty
                            <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Belum ada MoM.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif
    </x-modul1.ruang-kelompok>

    {{-- ===== Modal ===== --}}
    <x-ui.modal name="ajukan-jadwal" title="Ajukan jadwal bimbingan">
        <div class="space-y-4">
            <flux:select wire:model="jadwalDosen" label="Pembimbing">
                <flux:select.option value="">Pilih pembimbing</flux:select.option>
                @foreach ($pembimbing as $l)
                    <flux:select.option value="{{ $l->lecturerId }}">{{ $l->name }} · {{ $l->role->value === 'primary_supervisor' ? 'Pembimbing Utama' : 'Pembimbing Pendamping' }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="grid gap-4 sm:grid-cols-[1fr_140px]">
                <flux:input type="datetime-local" wire:model="jadwalWaktu" label="Tanggal & jam" />
                <flux:select wire:model="jadwalMode" label="Mode">
                    <flux:select.option value="offline">Luring</flux:select.option>
                    <flux:select.option value="online">Daring</flux:select.option>
                </flux:select>
            </div>
            <flux:input wire:model="jadwalTempat" label="Tempat / tautan" placeholder="Contoh: Ruang GD 5 atau tautan Meet" />
            <flux:textarea wire:model="jadwalAgenda" label="Agenda" rows="2" placeholder="Contoh: Pembahasan Bab 2" />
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

    <x-ui.modal name="tolak-jadwal" title="Tolak jadwal">
        <flux:textarea wire:model="alasan" label="Alasan" description="Dikirim ke kelompok." rows="3" />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'tolak-jadwal')">Batal</x-ui.button>
            <x-ui.button variant="danger" wire:loading.attr="disabled" wire:target="tolak" wire:click="tolak">Tolak</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="setujui-mom" title="Setujui MoM">
        <p class="text-fite-text-secondary">Persetujuan Anda tercatat sebagai tanda tangan, lalu MoM diteruskan ke Koordinator TA.</p>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'setujui-mom')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="setujuiMom" wire:click="setujuiMom">Setujui</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    @php
        $target = $targetId === null ? null : collect($mom)->firstWhere('id', $targetId);
        $ringkas = $target === null ? null : ['m' => $target, 'kelompok' => $group->name, 'penyetuju' => $label($target->approved_by)];
    @endphp
    <x-ui.modal name="validasi-mom" :title="$target ? 'Validasi MoM '.$target->code() : 'Validasi MoM'">
        @if ($ringkas)@include('modul1-guidance::partials.mom-ringkas', $ringkas)@endif
        <p class="mt-4 text-fite-text-secondary">Setelah divalidasi, MoM dikunci dan setiap anggota yang hadir memperoleh tambahan satu bimbingan valid.</p>
        @include('modul1-guidance::partials.feedback-fields', ['wajib' => false])
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'validasi-mom')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="validasiMom" wire:click="validasiMom">Validasi</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="kembalikan-mom-koor" title="Kembalikan MoM">
        <flux:textarea wire:model="alasan" label="Catatan" description="Kelompok mengunggah ulang, lalu MoM kembali ke Pembimbing Utama." rows="3" />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'kembalikan-mom-koor')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikanMomKoor" wire:click="kembalikanMomKoor">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="feedback-mom" :title="$target ? 'Beri umpan balik MoM '.$target->code() : 'Beri umpan balik MoM'">
        @if ($ringkas)<div class="mb-4">@include('modul1-guidance::partials.mom-ringkas', $ringkas)</div>@endif
        @include('modul1-guidance::partials.feedback-fields', ['wajib' => true])
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'feedback-mom')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kirimFeedbackMom" wire:click="kirimFeedbackMom">Kirim</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="kembalikan-mom" title="Kembalikan MoM">
        <flux:textarea wire:model="alasan" label="Catatan" description="Kelompok memperbaiki dan mengunggah ulang." rows="3" />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'kembalikan-mom')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikanMom" wire:click="kembalikanMom">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="batal-mom" title="Batalkan MoM">
        <flux:textarea wire:model="alasan" label="Alasan" description="MoM tidak lagi dihitung sebagai bimbingan valid." rows="3" />
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'batal-mom')">Batal</x-ui.button>
            <x-ui.button variant="danger" wire:loading.attr="disabled" wire:target="batalkanMom" wire:click="batalkanMom">Batalkan MoM</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal name="unggah-mom" :title="$momUlang ? 'Unggah ulang MoM' : 'Unggah MoM'" width="max-w-[600px]">
        {{-- 12 Des 2026: isian dikelompokkan (sesi, waktu, kehadiran, berkas); gaya pilihan kehadiran seragam dengan isian lain. --}}
        <div class="max-h-[65vh] space-y-5 overflow-y-auto pe-1">
            <flux:select wire:model.live="momJadwal" label="Sesi bimbingan" :disabled="(bool) $momUlang">
                <flux:select.option value="">Pilih sesi</flux:select.option>
                @foreach ($sesiTanpaMom as $s)
                    <flux:select.option value="{{ $s->id }}">{{ TanggalWib::singkat($s->scheduled_at) }} · {{ $s->agenda }}</flux:select.option>
                @endforeach
                @if ($momUlang)
                    <flux:select.option value="{{ $momJadwal }}">Sesi MoM yang dikembalikan</flux:select.option>
                @endif
            </flux:select>
            <div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <flux:input type="date" wire:model="momTanggal" label="Tanggal" />
                    <flux:input type="time" wire:model="momMulai" label="Mulai" />
                    <flux:input type="time" wire:model="momSelesai" label="Selesai" />
                </div>
                <p class="mt-1.5 text-xs text-fite-text-secondary">Tanggal paling lama 7 hari yang lalu.</p>
            </div>
            <flux:input wire:model="momTempat" label="Tempat / tautan" />
            <fieldset>
                <legend class="mb-2 text-sm font-medium text-fite-text">Kehadiran anggota</legend>
                <div class="divide-y divide-fite-divider rounded-lg border border-fite-border">
                    @foreach ($group->members as $m)
                        <div class="flex items-center justify-between gap-3 px-3 py-2">
                            <span class="text-sm text-fite-text">{{ $m->name }}</span>
                            <select wire:model="momHadir.{{ $m->studentId }}" class="h-9 w-36 rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text shadow-xs focus:outline-2 focus:outline-fite-primary" aria-label="Kehadiran {{ $m->name }}">
                                <option value="present">Hadir</option><option value="excused">Izin</option><option value="absent">Tidak hadir</option>
                            </select>
                        </div>
                    @endforeach
                </div>
                @error('momHadir')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
            </fieldset>
            <fieldset>
                <legend class="mb-2 text-sm font-medium text-fite-text">Dosen narasumber</legend>
                <div class="divide-y divide-fite-divider rounded-lg border border-fite-border">
                    @foreach ($pembimbing as $l)
                        <label class="flex cursor-pointer items-center gap-3 px-3 py-2.5 text-sm">
                            <input type="checkbox" class="size-4 accent-fite-primary" wire:model="momDosen" value="{{ $l->lecturerId }}">
                            <span class="text-fite-text">{{ $l->name }}</span>
                            <span class="ms-auto text-[13px] text-fite-text-secondary">{{ $l->role->value === 'primary_supervisor' ? 'Pembimbing Utama' : 'Pembimbing Pendamping' }}</span>
                        </label>
                    @endforeach
                </div>
                @error('momDosen')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
            </fieldset>
            <flux:textarea wire:model="momTindak" label="Rencana tindak lanjut (opsional)" rows="3" placeholder="Satu per baris, maks. 3" />
            <div class="space-y-2">
                <x-modul1.unduh-template jenis="mom" :group-id="$group->id" />
                <x-ui.unggah-berkas model="momFile" id="mom-file" accept=".pdf,.docx" :maks-mb="10" label="Form MoM"
                    :wajib="! $momUlang" :bantuan="$momUlang ? 'Kosongkan untuk memakai file sebelumnya.' : null" />
            </div>
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'unggah-mom')">Batal</x-ui.button>
            <x-ui.button wire:click="kirimMom" wire:loading.attr="disabled" wire:target="kirimMom,momFile" x-bind:disabled="! $wire.$get('momFile') && ! $wire.$get('momUlang')">Kirim MoM</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
