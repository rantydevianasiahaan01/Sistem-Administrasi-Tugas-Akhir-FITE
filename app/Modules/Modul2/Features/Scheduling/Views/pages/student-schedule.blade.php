{{-- Jadwal Seminar/Sidang mahasiswa (M07, HTML v6 #/m2/mhs-jadwal), route m2.schedules.index untuk Mahasiswa. --}}
<x-layouts::app title="Jadwal Seminar/Sidang">
    <div class="mx-auto w-full max-w-[1120px] space-y-6">
        <x-ui.page-header
            class="border-b-0! pb-0!"
            title="Jadwal Seminar/Sidang"
            description="Hari dan jam ditetapkan Koordinator TA; ruang dan tautan Zoom dari BAAF. Undangan dikirim saat jadwal terbit."
        />

        @if ($cards === [])
            <x-ui.empty-state
                icon="calendar-days"
                title="Belum ada jadwal yang terbit"
                description="Jadwal seminar/sidang muncul di sini setelah Koordinator TA menetapkan hari & jam dan BAAF menetapkan ruang serta tautan Zoom. Anda akan menerima undangan saat jadwal terbit."
            />
        @else
            <div class="space-y-4">
                @foreach ($cards as $card)
                    <section
                        wire:key="jadwal-{{ $loop->index }}"
                        aria-label="Jadwal {{ $card->stageName }}"
                        class="rounded-xl border border-fite-border bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6"
                    >
                        <div class="flex flex-col gap-4 sm:flex-row sm:gap-6">
                            {{-- Kotak tanggal --}}
                            <div class="flex w-24 shrink-0 flex-col items-center justify-center self-start rounded-xl bg-[#E6F0FB] px-2 py-3 text-center text-fite-primary">
                                <span class="text-[11px] font-semibold tracking-wide">{{ $card->dayLabel() }}</span>
                                <span class="text-[26px] font-bold leading-8">{{ $card->dayNumber() }}</span>
                                <span class="text-xs">{{ $card->monthYear() }}</span>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-2">
                                    <h2 class="text-[19px] font-semibold leading-7 text-fite-text">{{ $card->stageName }}</h2>
                                    @if ($card->isDone())
                                        <x-ui.badge-status tone="success">Selesai</x-ui.badge-status>
                                    @else
                                        <x-ui.badge-status tone="cyan">Terjadwal · dipublikasikan</x-ui.badge-status>
                                    @endif
                                </div>

                                <dl class="mt-1 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                                    <div class="space-y-3">
                                        <div>
                                            <dt class="text-xs text-fite-text-secondary">Waktu</dt>
                                            <dd class="mt-0.5 font-medium text-fite-text">{{ $card->timeLabel }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-fite-text-secondary">Tautan Zoom</dt>
                                            <dd class="mt-0.5 break-all font-medium">
                                                @if ($card->meetingUrl)
                                                    <a href="{{ $card->meetingUrl }}" target="_blank" rel="noopener noreferrer" class="text-fite-primary hover:underline">{{ $card->meetingUrl }}</a>
                                                @else
                                                    <span class="text-fite-text">—</span>
                                                @endif
                                            </dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-fite-text-secondary">Penguji 2 (Anggota Penguji)</dt>
                                            <dd class="mt-0.5 font-medium text-fite-text">{{ $card->examiner2 ?? '—' }}</dd>
                                        </div>
                                    </div>
                                    <div class="space-y-3">
                                        <div>
                                            <dt class="text-xs text-fite-text-secondary">Ruang</dt>
                                            <dd class="mt-0.5 font-medium text-fite-text">{{ $card->room ?? 'Daring (Zoom)' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-fite-text-secondary">Penguji 1 (Ketua Penguji)</dt>
                                            <dd class="mt-0.5 font-medium text-fite-text">{{ $card->examiner1 ?? '—' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-fite-text-secondary">Pembimbing</dt>
                                            <dd class="mt-0.5 font-medium text-fite-text">
                                                @forelse ($card->supervisors as $supervisor)
                                                    <span class="block">{{ $supervisor }}</span>
                                                @empty
                                                    —
                                                @endforelse
                                            </dd>
                                        </div>
                                    </div>
                                </dl>
                            </div>
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts::app>
