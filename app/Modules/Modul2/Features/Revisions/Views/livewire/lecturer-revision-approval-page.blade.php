{{-- F09.3: persetujuan revisi oleh penguji dan pembimbing. Belum ada frame Figma; mengikuti pola halaman Persetujuan Pembimbing 1 dan gaya halaman Revisi mahasiswa. --}}
@php
    $waktu = fn ($nilai) => str_replace(', ', ' · ', \App\Shared\Support\TanggalWib::tanggalWaktu($nilai));
    $ikon = fn (string $nama) => asset("images/modul2/revisi/{$nama}.svg");

    $nada = [
        'kuning' => 'bg-[#FFFBEB] text-[#92400E]',
        'hijau' => 'bg-[#F0FDF4] text-[#166534]',
        'netral' => 'bg-[#F1F5F9] text-[#334155]',
        'merah' => 'bg-[#FEF2F2] text-[#991B1B]',
    ];
    $chip = 'inline-flex h-6 shrink-0 items-center whitespace-nowrap rounded-xl px-3 text-xs font-medium';
    $kartu = 'rounded-xl border border-fite-border bg-white shadow-[0_2px_4px_rgba(16,24,40,0.06)]';
    $judulKartu = 'text-lg font-semibold leading-7 text-fite-text';
    $tautan = 'inline-flex items-center gap-2 rounded text-[13px] font-semibold text-[#0066CC] hover:underline';
    $peran = [
        'examiner_1' => 'Penguji 1 · Ketua Penguji', 'examiner_2' => 'Penguji 2 · Anggota Penguji',
        'supervisor_1' => 'Pembimbing 1 · Ketua Sidang', 'supervisor_2' => 'Pembimbing 2',
    ];
    $terlambat = fn ($revisi) => $revisi->due_date !== null && $revisi->status->value !== 'completed'
        && $revisi->due_date->startOfDay()->lt(now('Asia/Jakarta')->startOfDay());
    $statusRevisi = fn ($status) => match ($status->value) {
        'completed' => ['Selesai', 'hijau'],
        'returned' => ['Dikembalikan', 'merah'],
        default => ['Sedang berjalan', 'kuning'],
    };
@endphp

<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-4">
    <div>
        <h1 class="text-2xl font-semibold text-fite-text">Persetujuan Revisi</h1>
        <p class="mt-1 text-sm text-fite-text-secondary">Periksa berkas revisi dan tanggapan mahasiswa atas lembar masukan, lalu setujui atau kembalikan untuk diperbaiki.</p>
    </div>

    @if ($berhasil)
        <x-ui.alert variant="success" heading="Keputusan tersimpan">{{ $berhasil }}</x-ui.alert>
    @endif

    @if ($detail === null)
        <div class="flex w-fit max-w-full gap-1 overflow-x-auto rounded-lg border border-fite-border bg-white p-[3px]" role="tablist">
            @foreach (['menunggu' => 'Menunggu keputusan ('.$menunggu->count().')', 'riwayat' => 'Semua revisi'] as $kode => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $kode ? 'true' : 'false' }}" wire:click="pilihTab('{{ $kode }}')" @class([
                    'flex h-9 items-center whitespace-nowrap rounded-md px-3 text-sm',
                    'bg-[#E6F0FB] font-semibold text-[#0066CC]' => $tab === $kode,
                    'font-medium text-fite-text-secondary hover:text-fite-text' => $tab !== $kode,
                ])>{{ $label }}</button>
            @endforeach
        </div>

        @php

            $daftar = $tab === 'menunggu' ? $menunggu : $riwayat;

        @endphp
        @if ($daftar->isEmpty())
            <x-ui.empty-state
                icon="document-text"
                :title="$tab === 'menunggu' ? 'Tidak ada revisi yang menunggu keputusan' : 'Belum ada revisi'"
                :description="$tab === 'menunggu' ? 'Revisi muncul di sini setelah mahasiswa mengirim berkas revisi.' : 'Revisi pada kelompok yang Anda nilai akan tercantum di sini setelah dibuka.'"
            />
        @else
            <section class="{{ $kartu }} overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-xs text-fite-text-secondary">
                        <tr class="h-10">
                            <th scope="col" class="px-4 font-medium">Kelompok</th>
                            <th scope="col" class="px-4 font-medium">Peran Anda</th>
                            <th scope="col" class="px-4 font-medium">Kiriman terakhir</th>
                            <th scope="col" class="px-4 font-medium">Tenggat</th>
                            <th scope="col" class="px-4 font-medium">Status revisi</th>
                            <th scope="col" class="px-4"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $baris)
                            @php
                                [$labelStatus, $nadaStatus] = $statusRevisi($baris['revision']->status);
                            @endphp
                            <tr wire:key="revisi-{{ $baris['revision']->id }}" class="border-t border-fite-border align-top text-fite-text">
                                <td class="px-4 py-3">
                                    <p class="font-medium">{{ $baris['group']->name }}</p>
                                    <p class="text-xs text-fite-text-secondary">{{ $baris['group']->currentTitle ?? 'Judul belum ditetapkan' }}</p>
                                </td>
                                <td class="px-4 py-3">{{ $peran[$baris['role']] ?? $baris['role'] }}</td>
                                <td class="px-4 py-3">
                                    @if ($baris['latest'])
                                        Kiriman ke-{{ $baris['latest']->version }}
                                        <span class="block text-xs text-fite-text-secondary">{{ $waktu($baris['latest']->submittedAt) }}</span>
                                    @else
                                        <span class="text-fite-text-secondary">Belum ada kiriman</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($baris['revision']->due_date)
                                        {{ $baris['revision']->due_date->locale('id')->translatedFormat('j F Y') }}
                                        @if ($terlambat($baris['revision']))
                                            <span class="{{ $chip }} {{ $nada['merah'] }} ml-1">Lewat tenggat</span>
                                        @endif
                                    @else
                                        <span class="{{ $chip }} {{ $nada['kuning'] }}">Belum ditetapkan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3"><span class="{{ $chip }} {{ $nada[$nadaStatus] }}">{{ $labelStatus }}</span></td>
                                <td class="px-4 py-3 text-end">
                                    <button type="button" wire:click="bukaDetail({{ $baris['revision']->id }})" class="{{ $tautan }} px-3 py-1.5">Tinjau</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif
    @else
        @php
            $revisi = $detail['revision'];
            $kiriman = $detail['submissions'] === [] ? null : $detail['submissions'][count($detail['submissions']) - 1];
            [$labelStatus, $nadaStatus] = $statusRevisi($revisi->status);
            $tanggapan = collect($kiriman['record']->responses ?? [])->keyBy('lecturerId');
        @endphp

        <div>
            <button type="button" wire:click="tutupDetail" class="{{ $tautan }} py-1">← Kembali ke daftar</button>
        </div>

        <section class="{{ $kartu }} p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="{{ $judulKartu }}">{{ $detail['group']->name }}</h2>
                    <p class="mt-0.5 text-xs text-fite-text-secondary">{{ $detail['group']->currentTitle ?? 'Judul belum ditetapkan' }}</p>
                    <p class="mt-0.5 text-xs text-fite-text-secondary">
                        Anggota: {{ collect($detail['group']->members)->pluck('name')->implode(', ') }}
                        @if ($revisi->due_date) · Tenggat {{ $revisi->due_date->locale('id')->translatedFormat('j F Y') }} @endif
                    </p>
                </div>
                <span class="{{ $chip }} {{ $nada[$nadaStatus] }}">{{ $labelStatus }}</span>
            </div>

            @if ($kiriman)
                <div class="mt-4 flex min-h-[62px] items-center gap-3 rounded-lg border border-fite-border px-3.5 py-2">
                    <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-fite-text">{{ $kiriman['fileName'] }}</p>
                        <p class="text-xs text-fite-text-secondary">Kiriman ke-{{ $kiriman['record']->version }} · {{ $waktu($kiriman['record']->submittedAt) }}</p>
                    </div>
                </div>
                @if ($kiriman['record']->note)
                    <div class="mt-2.5 rounded-lg border border-fite-border bg-[#F8FAFC] px-3.5 py-3 text-[13px] text-fite-text">
                        <span class="font-semibold">Catatan umum:</span> {{ $kiriman['record']->note }}
                    </div>
                @endif
            @else
                <p class="mt-4 text-sm text-fite-text-secondary">Mahasiswa belum mengirim berkas revisi.</p>
            @endif
        </section>

        <section class="{{ $kartu }} p-6">
            <h2 class="{{ $judulKartu }}">Tenggat revisi</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">Ditetapkan Ketua Sidang (Pembimbing 1); mahasiswa diberi tahu saat tenggat ditetapkan atau diubah.</p>
            <p class="mt-3 text-sm text-fite-text">
                @if ($revisi->due_date)
                    <span class="font-semibold">{{ $revisi->due_date->locale('id')->translatedFormat('l, j F Y') }}</span>
                    · ditetapkan {{ $waktu($revisi->due_set_at) }}
                    @if ($terlambat($revisi))
                        <span class="{{ $chip }} {{ $nada['merah'] }} ml-1">Lewat tenggat</span>
                    @endif
                @else
                    <span class="{{ $chip }} {{ $nada['kuning'] }}">Belum ditetapkan</span>
                @endif
            </p>

            @if ($berhasilTenggat)
                <p role="status" class="mt-3 rounded-lg bg-[#F0FDF4] px-3.5 py-2.5 text-[13px] text-[#166534]">{{ $berhasilTenggat }}</p>
            @endif

            @if ($detail['role'] === 'supervisor_1' && $revisi->status !== \App\Modules\Modul2\Features\Revisions\Data\RevisionStatus::Completed)
                <form wire:submit="simpanTenggat" class="mt-4 grid gap-3 md:grid-cols-[220px_1fr_auto] md:items-start">
                    <div>
                        <label for="tenggat" class="block text-sm font-medium text-fite-text">{{ $revisi->due_date ? 'Ubah tenggat' : 'Tetapkan tenggat' }}</label>
                        <input id="tenggat" type="date" wire:model="tenggat" class="mt-1.5 block h-11 w-full rounded-lg border border-[#9AA3AF] bg-white px-3 text-sm text-fite-text focus:border-fite-primary focus:outline-none focus:ring-1 focus:ring-fite-primary">
                        @error('tenggat')
                            <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="catatan-tenggat" class="block text-sm font-medium text-fite-text">Catatan (opsional)</label>
                        <input id="catatan-tenggat" type="text" wire:model="catatanTenggat" class="mt-1.5 block h-11 w-full rounded-lg border border-[#9AA3AF] bg-white px-3 text-sm text-fite-text focus:border-fite-primary focus:outline-none focus:ring-1 focus:ring-fite-primary">
                        @error('catatanTenggat')
                            <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-ui.button type="submit" class="md:mt-[26px]">Simpan tenggat</x-ui.button>
                </form>
            @endif

            @if ($galat && $dialog === null)
                <p role="alert" class="mt-2 text-xs text-[#B02A37]">{{ $galat }}</p>
            @endif
        </section>

        @if ($detail['notifications'] !== [])
            <section class="{{ $kartu }} p-6">
                <h2 class="{{ $judulKartu }}">Pengingat dan eskalasi tenggat</h2>
                <p class="mt-0.5 text-xs text-fite-text-secondary">Diperiksa otomatis setiap hari. Pengingat dikirim ke mahasiswa saat tenggat mendekat; revisi yang lewat tenggat dieskalasi ke Ketua Sidang. Pengiriman yang gagal dicoba lagi pada pemeriksaan berikutnya.</p>
                <ul class="mt-3 divide-y divide-fite-border text-sm text-fite-text">
                    @foreach ($detail['notifications'] as $catatan)
                        <li wire:key="notif-{{ $catatan['id'] }}" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <span>{{ $catatan['type'] }} · {{ $catatan['recipient'] }}</span>
                            <span class="flex items-center gap-2 text-xs text-fite-text-secondary">
                                {{ $waktu($catatan['sentAt']) }}
                                <span class="{{ $chip }} {{ $catatan['sent'] ? $nada['hijau'] : $nada['merah'] }}">{{ $catatan['sent'] ? 'Terkirim' : 'Gagal, dicoba lagi' }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="{{ $kartu }} p-6">
            <h2 class="{{ $judulKartu }}">Lembar masukan dan tanggapan mahasiswa</h2>
            <div class="mt-4 overflow-x-auto rounded-[10px] border border-fite-border">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-xs text-fite-text-secondary">
                        <tr class="h-10">
                            <th scope="col" class="w-[220px] px-3 font-medium">Dosen</th>
                            <th scope="col" class="px-3 font-medium">Masukan</th>
                            <th scope="col" class="px-3 font-medium">Tanggapan mahasiswa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detail['lecturers'] as $dosen)
                            <tr class="border-t border-fite-border align-top text-fite-text">
                                <td class="px-3 py-3">
                                    <p class="font-medium">{{ $dosen['title'] }}</p>
                                    <p class="text-xs text-fite-text-secondary">{{ $dosen['name'] }}@if ($dosen['role'] === $detail['role']) · Anda @endif</p>
                                </td>
                                <td class="px-3 py-3">
                                    <p>{{ $dosen['sheet']->content }}</p>
                                    <p class="mt-1 break-all text-xs text-fite-text-secondary">{{ $dosen['file'] }}</p>
                                </td>
                                <td class="whitespace-pre-line px-3 py-3">{{ $tanggapan[$dosen['id']]->response ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="{{ $kartu }} p-6">
            <h2 class="{{ $judulKartu }}">Persetujuan dosen</h2>
            <p class="mt-0.5 text-xs text-fite-text-secondary">Revisi selesai setelah keempat dosen menyetujui.</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-xs text-fite-text-secondary">
                        <tr class="h-10">
                            <th scope="col" class="px-3 font-medium">Dosen</th>
                            <th scope="col" class="px-3 font-medium">Peran</th>
                            <th scope="col" class="px-3 font-medium">Status</th>
                            <th scope="col" class="px-3 font-medium">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detail['lecturers'] as $dosen)
                            @php
                                $keputusan = $detail['decisions'][$dosen['id']] ?? null;
                                [$labelKeputusan, $nadaKeputusan] = match ($keputusan['decision'] ?? null) {
                                    'approved' => ['Disetujui', 'hijau'],
                                    'returned' => ['Dikembalikan', 'merah'],
                                    default => $kiriman ? ['Menunggu', 'kuning'] : ['Belum dikirim', 'netral'],
                                };
                            @endphp
                            <tr class="border-t border-fite-border align-top text-fite-text">
                                <td class="px-3 py-3">{{ $dosen['name'] }}</td>
                                <td class="px-3 py-3">{{ $dosen['tableRole'] }}</td>
                                <td class="px-3 py-3"><span class="{{ $chip }} {{ $nada[$nadaKeputusan] }}">{{ $labelKeputusan }}</span></td>
                                <td class="px-3 py-3">{{ $keputusan['note'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if ($detail['menunggu'])
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button wire:click="bukaDialog('setujui')">Setujui revisi</x-ui.button>
                <x-ui.button variant="secondary" wire:click="bukaDialog('kembalikan')">Kembalikan untuk perbaikan</x-ui.button>
            </div>
        @else
            <p class="text-xs text-fite-text-secondary">
                {{ $revisi->status === \App\Modules\Modul2\Features\Revisions\Data\RevisionStatus::InProgress && $kiriman ? 'Anda sudah memutuskan pada kiriman ini.' : 'Tidak ada keputusan yang perlu Anda ambil saat ini.' }}
            </p>
        @endif
    @endif

    @if ($dialog !== null)
        <div class="fixed inset-0 z-[60] flex items-start justify-center bg-black/40 p-4 pt-24" wire:keydown.escape.window="tutupDialog">
            <div role="dialog" aria-modal="true" aria-labelledby="judul-keputusan" class="w-full max-w-[520px] rounded-xl bg-white p-6 shadow-xl">
                <h2 id="judul-keputusan" class="{{ $judulKartu }}">{{ $dialog === 'setujui' ? 'Setujui revisi?' : 'Kembalikan revisi?' }}</h2>
                <p class="mt-2 text-sm text-fite-text-secondary">
                    {{ $dialog === 'setujui' ? 'Anda menyatakan revisi mahasiswa sudah sesuai dengan masukan Anda.' : 'Mahasiswa akan diminta memperbaiki dan mengirim versi baru. Catatan wajib diisi.' }}
                </p>
                <label for="catatan-keputusan" class="mt-4 block text-sm font-medium text-fite-text">Catatan{{ $dialog === 'setujui' ? ' (opsional)' : '' }}</label>
                <textarea id="catatan-keputusan" wire:model="catatan" class="mt-1.5 block h-24 w-full resize-none rounded-lg border border-[#9AA3AF] bg-white px-3.5 py-2.5 text-sm text-fite-text focus:border-fite-primary focus:outline-none focus:ring-1 focus:ring-fite-primary"></textarea>
                @error('catatan')
                    <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $message }}</p>
                @enderror
                @if ($galat)
                    <p role="alert" class="mt-1.5 text-xs text-[#B02A37]">{{ $galat }}</p>
                @endif
                <div class="mt-5 flex justify-end gap-3">
                    <x-ui.button variant="secondary" wire:click="tutupDialog">Batal</x-ui.button>
                    <x-ui.button wire:click="putuskan" wire:loading.attr="disabled" wire:target="putuskan">{{ $dialog === 'setujui' ? 'Setujui revisi' : 'Kembalikan revisi' }}</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
