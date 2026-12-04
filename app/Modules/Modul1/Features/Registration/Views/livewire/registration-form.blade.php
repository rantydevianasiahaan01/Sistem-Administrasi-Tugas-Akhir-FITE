<div class="space-y-6">
    <x-ui.page-header title="Pendaftaran TA" description="Isi nilai setiap syarat kelayakan dan unggah buktinya, lalu ajukan untuk diverifikasi Koordinator TA.">
        @if ($registration && Route::has('m1.registration.history'))
            <x-ui.button variant="secondary" icon="clock" href="{{ route('m1.registration.history') }}">Riwayat</x-ui.button>
        @endif
    </x-ui.page-header>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    @if ($period === null)
        <x-ui.empty-state title="Pendaftaran belum dibuka" description="Prodi Anda belum punya periode aktif." />
    @else
        <section class="rounded-xl border border-fite-border bg-white p-5 text-sm">
            <p class="font-medium text-fite-text">Periode {{ $period->name }}</p>
            @if ($window && $window['configured'])
                @foreach ($window['activities'] as $w)
                    <p class="text-fite-text-secondary">
                        {{ $w['name'] }}: {{ \App\Shared\Support\TanggalWib::tanggalWaktu($w['normal_open_at']) }} – {{ \App\Shared\Support\TanggalWib::tanggalWaktu($w['normal_close_at']) }}
                        @if ($w['extra_open_at'])
                            · Tambahan {{ \App\Shared\Support\TanggalWib::tanggalWaktu($w['extra_open_at']) }} – {{ \App\Shared\Support\TanggalWib::tanggalWaktu($w['extra_close_at']) }}
                        @endif
                    </p>
                @endforeach
                <p class="mt-1 font-medium {{ $window['open'] ? 'text-[#1E7B34]' : 'text-fite-danger' }}">
                    {{ $window['open'] ? 'Jendela pendaftaran sedang dibuka'.($window['phase'] === 'extra' ? ' (Tambahan)' : '') : 'Jendela pendaftaran sedang ditutup' }}
                </p>
            @endif
        </section>

        @if ($registration === null)
            <section class="space-y-3 rounded-xl border border-fite-border bg-white p-5">
                <h2 class="text-base font-semibold text-fite-text">Syarat kelayakan</h2>
                @if ($requirements->isEmpty())
                    <p class="text-sm text-fite-text-secondary">Koordinator TA belum menetapkan syarat kelayakan.</p>
                @else
                    <ul class="list-disc space-y-1 ps-5 text-sm">
                        @foreach ($requirements as $q)
                            <li>{{ $q->name }}@if ($q->min_value) (minimal {{ $q->min_value }})@endif{{ $q->requires_proof ? ' · wajib bukti' : '' }}</li>
                        @endforeach
                    </ul>
                @endif
                <x-ui.button wire:click="createDraft" :disabled="! ($window['open'] ?? true)">Mulai pendaftaran</x-ui.button>
            </section>
        @else
            <section class="flex flex-wrap items-center gap-3 rounded-xl border border-fite-border bg-white p-5">
                <span class="text-sm text-fite-text-secondary">Status</span>
                <x-ui.badge-status :status="['draft' => 'draf', 'pending' => 'menunggu', 'eligible' => 'layak', 'needs_fix' => 'perlu_perbaikan', 'ineligible' => 'tidak_layak'][$registration['status']] ?? 'draf'">{{ $registration['status_label'] }}</x-ui.badge-status>
                @if ($registration['decision_reason'])
                    <p class="w-full text-sm text-fite-text"><span class="font-medium">Alasan Koordinator:</span> {{ $registration['decision_reason'] }}</p>
                @endif
                @if ($registration['status'] === 'needs_fix')
                    <p class="w-full text-sm text-fite-text-secondary">Perbaiki item bertanda merah, lalu ajukan ulang.</p>
                @endif
            </section>

            <div class="space-y-3">
                @foreach ($registration['items'] as $item)
                    @php($rid = $item['eligibility_requirement_id'])
                    @php($editable = $registration['can_edit'] && ($registration['status'] === 'draft' || $item['needs_fix']))
                    <section wire:key="item-{{ $item['id'] }}" @class([
                        'rounded-xl border bg-white p-5',
                        'border-fite-danger' => $item['needs_fix'],
                        'border-fite-border' => ! $item['needs_fix'],
                    ])>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-semibold text-fite-text">{{ $item['name'] }}</h3>
                            @if ($item['min_value'])
                                <span class="text-xs text-fite-text-secondary">minimal {{ $item['min_value'] }}</span>
                            @endif
                            @if ($item['needs_fix'])
                                <x-ui.badge-status status="perlu_perbaikan">Perlu diganti</x-ui.badge-status>
                            @endif
                            @if ($item['check_result'])
                                <x-ui.badge-status :status="$item['check_result'] === 'met' ? 'layak' : 'tidak_layak'">{{ $item['check_result'] === 'met' ? 'Terpenuhi' : 'Tidak terpenuhi' }}</x-ui.badge-status>
                            @endif
                        </div>

                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            @if (! empty($item['alternatives']))
                                <flux:select wire:model="alternatives.{{ $rid }}" label="Jenis" :disabled="! $editable">
                                    <flux:select.option value="">Pilih</flux:select.option>
                                    @foreach ($item['alternatives'] as $alt)
                                        <flux:select.option value="{{ $alt['name'] }}">{{ $alt['name'] }}{{ $alt['min_value'] ? ' (min. '.$alt['min_value'].')' : '' }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                            @endif
                            @if ($item['value_type'] !== 'file_only')
                                <flux:input wire:model="values.{{ $rid }}" :label="$item['value_type'] === 'letter' ? 'Nilai huruf' : 'Nilai'" maxlength="50" :disabled="! $editable" />
                            @endif
                            <div class="sm:col-span-3">
                                <p class="text-sm font-medium text-fite-text">Bukti{{ $item['requires_proof'] ? '' : ' (opsional)' }}</p>
                                @if ($item['proof'])
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                        <span class="truncate text-fite-primary">{{ $item['proof']['original_name'] ?? 'Berkas bukti' }}</span>
                                        <livewire:modul1-files::file-link :file-id="$item['proof']['file_id']" label="Lihat" :preview="true" wire:key="proof-{{ $item['proof']['file_id'] }}" />
                                        @if ($editable)
                                            <button type="button" class="text-fite-danger hover:underline" wire:click="removeEvidence({{ $item['id'] }})" wire:confirm="Hapus bukti ini?">Hapus</button>
                                        @endif
                                    </div>
                                @endif
                                @if ($editable)
                                    <input type="file" wire:model="uploads.{{ $rid }}" accept=".pdf,.jpg,.jpeg,.png" aria-label="Unggah bukti {{ $item['name'] }}"
                                        class="mt-1 block w-full text-sm file:me-3 file:rounded-lg file:border file:border-fite-primary file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-fite-primary" />
                                    <p class="mt-1 text-xs text-fite-text-secondary">PDF/JPG/PNG, maks. {{ $maxMb }} MB{{ $item['proof'] ? '; berkas baru menggantikan yang lama' : '' }}.</p>
                                @endif
                            </div>
                        </div>
                    </section>
                @endforeach
            </div>

            @if ($registration['can_edit'])
                <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="secondary" wire:click="save" wire:loading.attr="disabled">Simpan draf</x-ui.button>
                    <x-ui.button wire:click="submit" wire:loading.attr="disabled"
                        wire:confirm="{{ $registration['status'] === 'needs_fix' ? 'Ajukan ulang pendaftaran?' : 'Ajukan pendaftaran? Isian tidak dapat diubah sampai diputuskan.' }}">
                        {{ $registration['status'] === 'needs_fix' ? 'Ajukan ulang' : 'Ajukan' }}
                    </x-ui.button>
                </div>
            @endif
        @endif
    @endif
</div>
