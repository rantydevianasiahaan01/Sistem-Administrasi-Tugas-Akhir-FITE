{{--
    Figma K-01b "Detail Verifikasi — Pemeriksaan Checklist" + K-01c "Modal Perlu Perbaikan Wajib Alasan"
    (HTML v6 #/koor/pendaftaran?nim=…). BAAF dan keputusan yang sudah ditetapkan: hanya lihat.
--}}
@php
    $nama = $r['student']['name'] ?? '';
    $pending = $r['status'] === 'pending';
    $belum = count(array_filter($results, fn ($v) => $v === null));
    $semuaMet = $results !== [] && $belum === 0 && ! in_array('not_met', $results, true);
    $adaNot = $belum === 0 && in_array('not_met', $results, true);
    $itemNames = collect($r['items'])->mapWithKeys(fn ($i) => [$i['eligibility_requirement_id'] => $i['name']])->all();
@endphp
<div>
    <x-ui.page-header :title="($r['can_verify'] ? 'Verifikasi Pendaftaran · ' : 'Pendaftaran · ').$nama"
        :description="'NIM '.($r['student']['username'] ?? '').' · '.($r['student']['class'] ?? '-').' · diajukan '.\App\Shared\Support\TanggalWib::singkat($r['submitted_at'])">
        <x-ui.badge-status :status="$r['status']" dot class="self-start sm:self-start" />
    </x-ui.page-header>

    @if ($notice)
        <x-ui.alert variant="success" class="mb-5">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger" class="mb-5">{{ $problem }}</x-ui.alert>
    @endif

    @if ($r['can_verify'])
        <p class="mb-4 text-sm text-fite-text-secondary">Tandai setiap item berdampingan dengan bukti dan nilai minimumnya, lalu tetapkan hasil.</p>
        @include('modul1-registration::partials.checklist', ['items' => $r['items'], 'mode' => 'verify', 'results' => $results])

        <section class="mt-6 rounded-xl border border-fite-border bg-white p-6 shadow-fite-card">
            <h2 class="text-lg font-semibold text-fite-text">Tetapkan hasil</h2>
            <p class="mt-1 text-xs text-fite-text-secondary">
                @if ($belum > 0){{ $belum }} item belum diperiksa · @endif
                Semua Memenuhi → Terima · ada Tidak Memenuhi → Perlu Perbaikan
            </p>
            @error('items') <p class="mt-2 text-sm text-fite-danger">{{ $message }}</p> @enderror
            @error('decision') <p class="mt-2 text-sm text-fite-danger">{{ $message }}</p> @enderror
            <div class="mt-5 flex flex-col gap-3 md:flex-row">
                <x-ui.button variant="success" :disabled="! $semuaMet" x-on:click="$dispatch('buka-modal', 'terima')"
                    :title="$semuaMet ? '' : 'Semua item harus Memenuhi'">Terima</x-ui.button>
                <x-ui.button variant="secondary" :disabled="! $adaNot" x-on:click="$dispatch('buka-modal', 'kembalikan')"
                    :title="$adaNot ? '' : 'Tersedia bila ada item Tidak Memenuhi'">Perlu Perbaikan</x-ui.button>
            </div>
        </section>

        <x-ui.modal name="terima" title="Terima pendaftaran?">
            Status mahasiswa menjadi Layak, mahasiswa menerima notifikasi, dan dapat dipetakan ke kelompok.
            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'terima')">Batal</x-ui.button>
                <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="terima" wire:click="terima" x-on:click="$dispatch('tutup-modal', 'terima')">Terima</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        <x-ui.modal name="kembalikan" title="Kembalikan untuk perbaikan">
            <p>Item bertanda Tidak Memenuhi dikirim ke mahasiswa untuk diganti.</p>
            <label for="catatan-perbaikan" class="mt-5 block text-sm font-medium text-fite-text">Catatan perbaikan <span class="text-fite-danger">*</span></label>
            <textarea id="catatan-perbaikan" wire:model="reason" rows="3"
                class="mt-2 block w-full rounded-lg border border-fite-input bg-white px-3 py-2 text-sm text-fite-text focus:border-fite-primary focus:outline-none focus:ring-2 focus:ring-fite-primary/20 dark:bg-transparent"></textarea>
            @error('reason') <p class="mt-1.5 text-sm text-fite-danger">{{ $message }}</p> @enderror
            <x-slot:footer>
                <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'kembalikan')">Batal</x-ui.button>
                <x-ui.button wire:loading.attr="disabled" wire:target="kembalikan" wire:click="kembalikan">Kirim</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @else
        @if (! $notice)
            <x-ui.alert variant="info" heading="{{ $pending ? 'Hanya melihat' : 'Keputusan sudah ditetapkan' }}" class="mb-5">
                {{ $pending ? 'BAAF hanya melihat dan mengunduh bukti. Penetapan hasil dilakukan Koordinator TA.' : 'Pendaftaran ini tidak sedang menunggu verifikasi.' }}
            </x-ui.alert>
        @endif
        @include('modul1-registration::partials.checklist', ['items' => $r['items'], 'mode' => 'result'])
    @endif

    <h2 class="mt-8 mb-4 text-lg font-semibold text-fite-text">Riwayat</h2>
    @include('modul1-registration::partials.history', ['history' => $r['history'], 'studentName' => $nama, 'itemNames' => $itemNames])
</div>
