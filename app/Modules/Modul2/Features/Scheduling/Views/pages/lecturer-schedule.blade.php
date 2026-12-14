{{-- Jadwal Dosen (M07, HTML v6 #/m2/dsn-jadwal), route m2.schedules.index untuk Dosen. Modal Pratinjau dibuka dengan Alpine (tanpa muat ulang). --}}
<x-layouts::app title="Jadwal">
    <div class="mx-auto w-full max-w-[1120px] space-y-6">
        <x-ui.page-header
            class="border-b-0! pb-0!"
            title="Jadwal"
            description="Jadwal seminar/sidang yang ditetapkan Koordinator TA untuk kelompok yang Anda bimbing atau uji, pada keempat kegiatan asesmen."
        />

        <section aria-labelledby="judul-jadwal-saya" class="rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
            <h2 id="judul-jadwal-saya" class="text-[17px] font-semibold leading-[21px] text-fite-text">Jadwal saya</h2>
            <p class="mt-1.5 text-[12.5px] text-fite-text-secondary">Diurutkan berdasarkan tanggal. Klik Pratinjau untuk melihat informasi lengkap.</p>

            @if ($rows === [])
                <x-ui.empty-state
                    class="mt-4"
                    icon="calendar-days"
                    title="Belum ada jadwal seminar/sidang"
                    description="Jadwal kelompok yang Anda bimbing atau uji muncul di sini setelah Koordinator TA menetapkan hari & jam dan BAAF menerbitkan ruang serta tautan Zoom."
                />
            @else
                <div class="mt-4 overflow-x-auto" tabindex="0" role="region" aria-label="Tabel jadwal, dapat digeser ke samping">
                    <table data-no-number class="min-w-[880px] w-full text-sm text-fite-text">
                        <thead class="bg-fite-subtle">
                            <tr>
                                <th scope="col" class="h-12 w-[15%] px-4 text-start text-xs font-medium text-fite-text-secondary">Waktu</th>
                                <th scope="col" class="h-12 px-4 text-start text-xs font-medium text-fite-text-secondary">Kelompok</th>
                                <th scope="col" class="h-12 w-[21%] px-4 text-start text-xs font-medium text-fite-text-secondary">Peran</th>
                                <th scope="col" class="h-12 w-[13%] px-4 text-start text-xs font-medium text-fite-text-secondary">Tahapan asesmen</th>
                                <th scope="col" class="h-12 w-[1%] px-4"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr class="border-t border-fite-divider align-top">
                                    <td class="px-4 py-4">
                                        <p class="font-medium leading-5">{{ $row->longDate() }}</p>
                                        <p class="mt-0.5 text-xs text-fite-text-secondary">{{ $row->timeLabel }}</p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="font-semibold leading-5">{{ $row->groupCode }}</p>
                                        @if ($row->groupTitle)
                                            <p class="mt-0.5 text-xs leading-4 text-fite-text-secondary">{{ $row->groupTitle }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        <x-ui.badge-status :tone="$row->isExaminer() ? 'warning' : 'info'">{{ $row->roleLabel }}</x-ui.badge-status>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="leading-5">{{ $row->stageName }}</p>
                                        <div class="mt-1.5">
                                            @if ($row->isDone())
                                                <x-ui.badge-status tone="success">Selesai</x-ui.badge-status>
                                            @else
                                                <x-ui.badge-status tone="cyan">Terjadwal</x-ui.badge-status>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-end">
                                        <x-ui.button
                                            size="sm"
                                            variant="outline"
                                            icon="eye"
                                            x-on:click="$dispatch('buka-modal', 'jadwal-{{ $loop->index }}')"
                                            aria-label="Pratinjau {{ $row->modalTitle() }}"
                                        >Pratinjau</x-ui.button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    @foreach ($rows as $row)
        <x-ui.modal name="jadwal-{{ $loop->index }}" :title="$row->modalTitle()" width="max-w-[820px]">
            <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-fite-text-secondary">Kegiatan</dt>
                    <dd class="mt-0.5 font-medium">{{ $row->stageName }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-fite-text-secondary">Status</dt>
                    <dd class="mt-1">
                        @if ($row->isDone())
                            <x-ui.badge-status tone="success">Selesai</x-ui.badge-status>
                        @else
                            <x-ui.badge-status tone="cyan">Terjadwal</x-ui.badge-status>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-fite-text-secondary">Tanggal</dt>
                    <dd class="mt-0.5 font-medium">{{ $row->longDate() }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-fite-text-secondary">Jam</dt>
                    <dd class="mt-0.5 font-medium">{{ $row->timeLabel }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-fite-text-secondary">Ruang</dt>
                    <dd class="mt-0.5 font-medium">{{ $row->room ?? 'Daring (Zoom)' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-fite-text-secondary">Tautan Zoom</dt>
                    <dd class="mt-0.5 break-all font-medium">
                        @if ($row->meetingUrl)
                            <a href="{{ $row->meetingUrl }}" target="_blank" rel="noopener noreferrer" class="text-fite-primary hover:underline">{{ $row->meetingUrl }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-fite-text-secondary">Kelompok</dt>
                    <dd class="mt-0.5 font-medium">
                        <strong class="font-semibold">{{ $row->groupCode }}</strong>@if ($row->groupTitle) · {{ $row->groupTitle }}@endif
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-fite-text-secondary">Anggota</dt>
                    <dd class="mt-0.5">
                        @forelse ($row->members as $member)
                            <span class="block"><span class="font-medium">{{ $member['name'] }}</span> <span class="text-xs text-fite-text-secondary">{{ $member['nim'] }}</span></span>
                        @empty
                            —
                        @endforelse
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-fite-text-secondary">Pembimbing</dt>
                    <dd class="mt-0.5 font-medium">
                        @forelse ($row->supervisors as $supervisor)
                            <span class="block">{{ $supervisor }}</span>
                        @empty
                            —
                        @endforelse
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-fite-text-secondary">Penguji</dt>
                    <dd class="mt-0.5 font-medium">
                        <span class="block">{{ $row->examiner1 ? $row->examiner1.' (Ketua Penguji)' : '—' }}</span>
                        @if ($row->examiner2)
                            <span class="block">{{ $row->examiner2 }} (Anggota Penguji)</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-fite-text-secondary">Peran Anda</dt>
                    <dd class="mt-0.5 font-medium">{{ $row->roleLabel }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-fite-text-secondary">Berkas sidang</dt>
                    <dd class="mt-0.5 font-medium">{{ $row->fileCount }} berkas · dibuka di Ruang Ujian</dd>
                </div>
            </dl>

            <x-slot:footer>
                <x-ui.button variant="outline" x-on:click="$dispatch('tutup-modal', 'jadwal-{{ $loop->index }}')">Tutup</x-ui.button>
                <x-ui.button :href="$row->examRoomUrl()">Buka ruang ujian</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endforeach
</x-layouts::app>
