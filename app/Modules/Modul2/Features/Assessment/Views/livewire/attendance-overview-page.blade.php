{{-- F08.10: Daftar Hadir BAAF dan pelaksanaan daring. Figma: M08 › 121:2260. Bagian "Pelaksanaan daring" (tautan Zoom tampil, rekaman dikelola) belum ada frame Figma. --}}
@php
    $ikon = fn (string $nama) => asset("images/modul2/ruang-ujian/{$nama}.svg");
    $waktu = fn ($nilai) => str_replace(', ', ' · ', \App\Shared\Support\TanggalWib::tanggalWaktu($nilai));
    $masukan = 'mt-1.5 block h-11 w-full rounded-lg border border-fite-input bg-white px-3 text-sm text-fite-text placeholder:text-fite-text-secondary focus:outline-2 focus:outline-offset-1 focus:outline-fite-primary';
@endphp

<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold text-fite-text">Daftar Hadir</h1>
        <p class="mt-1 text-sm text-fite-text-secondary">Daftar hadir diisi Ketua Sidang (Pembimbing 1) dari template, lalu diunggah ke sistem.</p>
    </div>

    @if ($berhasil)
        <x-ui.alert variant="success">{{ $berhasil }}</x-ui.alert>
    @endif
    @if ($galat)
        <x-ui.alert variant="danger">{{ $galat }}</x-ui.alert>
    @endif

    @if ($schedules === [])
        <x-ui.empty-state icon="document-text" title="Belum ada jadwal terbit" description="Jadwal seminar dan sidang yang sudah dipublikasikan akan tercantum di sini beserta daftar hadirnya." />
    @endif

    @foreach ($schedules as $jadwal)
        <x-ui.card class="p-6" wire:key="jadwal-{{ $jadwal['scheduleId'] }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold leading-7 text-fite-text">{{ $jadwal['stageName'] }} · {{ $jadwal['groupCode'] }}</h2>
                    <p class="mt-0.5 text-xs text-fite-text-secondary">{{ $jadwal['when'] }}{{ $jadwal['room'] ? ' · '.$jadwal['room'] : '' }}</p>
                </div>
            </div>

            @if ($jadwal['attendance'])
                <div class="mt-4 flex min-h-[62px] flex-wrap items-center gap-3 rounded-lg border border-fite-border bg-white px-3.5 py-3">
                    <img src="{{ $ikon('berkas') }}" alt="" class="size-5 shrink-0">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-fite-text">{{ $jadwal['attendance']['fileName'] }}</p>
                        <p class="text-xs text-fite-text-secondary">Kiriman ke-{{ $jadwal['attendance']['version'] }} · {{ $waktu($jadwal['attendance']['uploadedAt']) }}</p>
                    </div>
                    <button type="button" wire:click="pratinjau({{ $jadwal['attendance']['fileId'] }})"
                        class="inline-flex items-center gap-2 rounded text-[13px] font-semibold text-fite-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary">
                        <img src="{{ $ikon('lihat') }}" alt="" class="size-5">Pratinjau<span class="sr-only"> daftar hadir {{ $jadwal['stageName'] }} {{ $jadwal['groupCode'] }}</span>
                    </button>
                </div>
            @else
                <p class="mt-4 rounded-lg border border-dashed border-fite-border px-3.5 py-3 text-sm text-fite-text-secondary">Daftar hadir belum diunggah Ketua Sidang.</p>
            @endif

            @if ($jadwal['isOnline'])
                <section class="mt-5 border-t border-fite-border pt-4" aria-labelledby="daring-{{ $jadwal['scheduleId'] }}">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 id="daring-{{ $jadwal['scheduleId'] }}" class="text-sm font-semibold text-fite-text">Pelaksanaan daring</h3>
                            <p class="mt-0.5 text-xs text-fite-text-secondary">Tautan Zoom diatur pada menu Ruang &amp; Tautan Zoom. Di sini BAAF menyimpan tautan rekaman setelah sidang.</p>
                        </div>
                        @if ($sasaran !== $jadwal['scheduleId'])
                            <x-ui.button size="sm" variant="outline" wire:click="ubahRekaman({{ $jadwal['scheduleId'] }})">{{ $jadwal['recordingUrl'] ? 'Ubah rekaman' : 'Isi tautan rekaman' }}<span class="sr-only"> {{ $jadwal['stageName'] }} {{ $jadwal['groupCode'] }}</span></x-ui.button>
                        @endif
                    </div>

                    <div class="mt-3">
                        @include('modul2-assessment::livewire.partials.tautan-daring', ['daring' => $jadwal])
                    </div>

                    @if ($sasaran === $jadwal['scheduleId'])
                        <form wire:submit="simpanRekaman" class="mt-4 grid gap-3 rounded-lg bg-fite-subtle p-4" novalidate>
                            <div>
                                <label for="tautan-rekaman" class="block text-sm font-medium text-fite-text">Tautan rekaman</label>
                                <input id="tautan-rekaman" type="url" inputmode="url" maxlength="500" placeholder="https://" wire:model="tautanRekaman"
                                    aria-describedby="petunjuk-tautan-rekaman @error('tautanRekaman') galat-tautan-rekaman @enderror" @error('tautanRekaman') aria-invalid="true" @enderror class="{{ $masukan }}">
                                <p id="petunjuk-tautan-rekaman" class="mt-1.5 text-xs text-fite-text-secondary">Wajib diawali https://. Diisi setelah sidang dilaksanakan; kosongkan untuk menghapus rekaman.</p>
                                @error('tautanRekaman')
                                    <p id="galat-tautan-rekaman" role="alert" class="mt-1 text-xs text-fite-danger-dark">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="simpanRekaman">Simpan rekaman</x-ui.button>
                                <x-ui.button variant="secondary" wire:click="batal">Batal</x-ui.button>
                            </div>
                        </form>
                    @endif
                </section>
            @endif
        </x-ui.card>
    @endforeach

    @if (count($schedules) >= $batas)
        <p class="text-xs text-fite-text-secondary">Menampilkan {{ $batas }} jadwal terbaru.</p>
    @endif
</div>
