{{-- F08.9: Kunci Nilai (Koordinator TA). Figma: M08 › 121:1835 (daftar nilai terkunci), 121:2020 (buka kunci dengan alasan).
     Temuan demo 31: tampilan awal daftar kelompok TA; Pratinjau membuka nilai terkunci kelompok itu. Hash tidak ditampilkan
     karena tidak ada di ERD (keputusan: hash mengikuti PRD/ERD). --}}
@php
    $kartu = 'rounded-xl border border-fite-border bg-white shadow-[0_2px_4px_rgba(16,24,40,0.06)]';
    $chip = 'inline-flex h-6 shrink-0 items-center whitespace-nowrap rounded-xl px-2.5 text-xs font-medium';
    $waktu = fn ($nilai) => str_replace(', ', ' · ', \App\Shared\Support\TanggalWib::tanggalWaktu($nilai));
    $tombolGaris = 'inline-flex h-[34px] items-center gap-2 whitespace-nowrap rounded-lg border border-fite-primary bg-white px-3 text-[13px] font-semibold text-fite-primary hover:bg-fite-tint focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary';
@endphp

<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold text-fite-text">Kunci Nilai</h1>
        <p class="mt-1 text-sm text-fite-text-secondary">Nilai terkunci otomatis setelah dikirim penilai. Pembukaan kunci hanya oleh Koordinator dengan alasan.</p>
    </div>

    @if ($berhasil)
        <div role="status" class="rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-3 text-[13px] text-[#166534]">{{ $berhasil }}</div>
    @endif

    @if ($detail === null)
        {{-- Daftar kelompok TA --}}
        <section class="{{ $kartu }} p-6" aria-labelledby="judul-daftar-kunci">
            <h2 id="judul-daftar-kunci" class="text-lg font-semibold leading-7 text-fite-text">Daftar kelompok TA</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">Klik Pratinjau untuk melihat nilai terkunci setiap penilai dan membuka kunci bila perlu.</p>

            @if ($groups === [])
                <p class="mt-5 text-sm text-fite-text-secondary">Belum ada nilai yang dikirim penilai pada prodi ini.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[860px] table-fixed text-left">
                        <colgroup><col class="w-12"><col class="w-[88px]"><col><col class="w-[170px]"><col class="w-[170px]"><col class="w-[128px]"></colgroup>
                        <thead>
                            <tr class="bg-[#F8FAFC] text-xs font-medium text-fite-text-secondary">
                                <th scope="col" class="px-4 py-3 font-medium">Kelompok</th>
                                <th scope="col" class="px-4 py-3 font-medium">Judul &amp; anggota</th>
                                <th scope="col" class="px-4 py-3 font-medium">Tahap dinilai</th>
                                <th scope="col" class="px-4 py-3 font-medium">Status kunci</th>
                                <th scope="col" class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($groups as $g)
                                <tr wire:key="kelompok-kunci-{{ $g['groupId'] }}" class="border-t border-fite-border align-top text-sm text-fite-text">
                                    <td class="whitespace-nowrap px-4 py-4 font-medium">{{ $g['code'] }}</td>
                                    <td class="px-4 py-4">
                                        <p class="leading-5">{{ $g['title'] ?? 'Judul belum ditetapkan' }}</p>
                                        <p class="mt-1 text-xs text-fite-text-secondary">{{ implode(', ', $g['members']) ?: 'Belum ada anggota aktif' }}</p>
                                    </td>
                                    <td class="px-4 py-4">{{ implode(', ', $g['stages']) }}</td>
                                    <td class="px-4 py-4">
                                        <span class="{{ $chip }} bg-[#F1F5F9] text-[#334155]">{{ $g['locked'] }} terkunci</span>
                                        @if ($g['unlocked'] > 0)
                                            <span class="{{ $chip }} mt-1 bg-[#FFFBEB] text-[#92400E]">{{ $g['unlocked'] }} dibuka</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-end">
                                        <button type="button" wire:click="pratinjau({{ $g['groupId'] }})" class="{{ $tombolGaris }}">
                                            <img src="{{ asset('images/modul2/nilai-akhir/pratinjau.svg') }}" alt="" class="size-5">Pratinjau<span class="sr-only"> {{ $g['code'] }}</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @else
        {{-- Nilai terkunci satu kelompok --}}
        <div>
            <button type="button" wire:click="kembali" class="inline-flex items-center gap-1.5 rounded text-sm font-semibold text-fite-primary hover:underline">
                <flux:icon.chevron-left variant="micro" class="size-4" />Kembali ke daftar
            </button>
        </div>

        <section class="{{ $kartu }} p-6" aria-labelledby="judul-kelompok-kunci">
            <span class="{{ $chip }} bg-[#EFF6FF] text-[#004C99]">{{ $detail['code'] }}</span>
            <h2 id="judul-kelompok-kunci" class="mt-2 text-lg font-semibold leading-7 text-fite-text">{{ $detail['title'] ?? 'Judul belum ditetapkan' }}</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">{{ implode(', ', $detail['members']) }}</p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[760px] table-fixed text-left">
                    <colgroup><col class="w-12"><col class="w-[120px]"><col class="w-[170px]"><col><col class="w-[120px]"><col class="w-[190px]"><col class="w-[150px]"></colgroup>
                    <thead>
                        <tr class="bg-[#F8FAFC] text-xs font-medium text-fite-text-secondary">
                            <th scope="col" class="px-4 py-3 font-medium">Tahap</th>
                            <th scope="col" class="px-4 py-3 font-medium">Penilai</th>
                            <th scope="col" class="px-4 py-3 font-medium">Nama</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3 font-medium">Dikunci</th>
                            <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $baris)
                            <tr wire:key="kunci-{{ $baris['scheduleId'] }}-{{ $baris['assessorId'] }}" class="border-t border-fite-border align-top text-sm text-fite-text">
                                <td class="px-4 py-4">{{ $baris['stageName'] }}</td>
                                <td class="px-4 py-4">{{ $peran[$baris['role']] ?? $baris['role'] }}</td>
                                <td class="px-4 py-4">{{ $baris['assessorName'] }}</td>
                                <td class="px-4 py-4">
                                    <span @class([$chip, 'bg-[#F1F5F9] text-[#334155]' => $baris['status']->isLocked(), 'bg-[#FFFBEB] text-[#92400E]' => ! $baris['status']->isLocked()])>{{ $baris['status']->label() }}</span>
                                </td>
                                <td class="px-4 py-4">{{ $waktu($baris['lockedAt']) }}</td>
                                <td class="px-4 py-3 text-end">
                                    @if ($baris['status']->isLocked() && ! $baris['closed'])
                                        <button type="button" wire:click="bukaDialog({{ $baris['scheduleId'] }}, {{ $baris['assessorId'] }})"
                                            class="inline-flex h-11 items-center gap-2 rounded-lg border border-[#0066CC] bg-white px-5 text-sm font-semibold text-[#0066CC] hover:bg-fite-tint focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                                            <img src="{{ asset('images/modul2/kunci-nilai/buka-kunci.svg') }}" alt="" class="size-5">Buka kunci
                                        </button>
                                    @elseif ($baris['closed'])
                                        <span class="text-xs text-fite-text-secondary">Sidang ditutup</span>
                                    @else
                                        <span class="text-xs text-fite-text-secondary">Menunggu penilai mengirim ulang</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($target)
        <div class="fixed inset-x-0 bottom-0 top-16 z-30 flex items-start justify-center bg-black/40 p-4 pt-24 md:top-[72px] lg:left-[260px]" wire:keydown.escape.window="batal">
            <div role="dialog" aria-modal="true" aria-labelledby="judul-buka-kunci" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-xl">
                <h2 id="judul-buka-kunci" class="text-lg font-semibold leading-7 text-fite-text">Buka kunci nilai {{ $peran[$target['role']] ?? $target['role'] }}?</h2>
                <p class="mt-1 text-sm text-fite-text-secondary">Penilai dapat memperbaiki lalu mengirim ulang. Pembukaan kunci tercatat di audit trail.</p>

                <label for="alasan-buka-kunci" class="mt-4 block text-sm font-medium text-fite-text">Alasan membuka kunci <span class="text-[#DC3545]">*</span></label>
                <textarea id="alasan-buka-kunci" wire:model="alasan" rows="3" maxlength="500"
                    class="mt-1.5 w-full rounded-lg border border-[#9AA3AF] bg-white px-3.5 py-3 text-sm text-fite-text focus:border-[#0066CC] focus:outline-2 focus:outline-offset-1 focus:outline-fite-primary"></textarea>
                @error('alasan')
                    <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $message }}</p>
                @enderror
                @if ($galat)
                    <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $galat }}</p>
                @endif

                <div class="mt-4 flex justify-end gap-3">
                    <x-ui.button variant="secondary" wire:click="batal">Batal</x-ui.button>
                    <x-ui.button variant="danger" wire:click="bukaKunci" wire:loading.attr="disabled" wire:target="bukaKunci">Buka kunci</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
