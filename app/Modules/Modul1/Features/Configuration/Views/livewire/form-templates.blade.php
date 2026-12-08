<div class="space-y-6">
    <x-ui.page-header title="Template Form" description="Template resmi yang diunduh mahasiswa untuk diisi di komputer masing-masing lalu diunggah kembali: MoM bimbingan, LA mingguan, lembar bimbingan, dan SPM Seminar Proposal. Format DOC/DOCX, maks. 5 MB. Unggahan baru menggantikan versi aktif; selama belum diunggah, mahasiswa mendapat template bawaan sistem." />

    <p class="text-sm text-fite-text-secondary">{{ $programName }} · Periode {{ $periodName }}</p>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($catalog as $item)
            <section wire:key="tpl-{{ $item['type'] }}" class="flex flex-col gap-3 rounded-xl border border-fite-border bg-white p-5">
                <h2 class="text-base font-semibold text-fite-text">{{ $item['type_label'] }}</h2>

                @if ($item['available'] && $item['template']['file'])
                    <div class="rounded-lg bg-fite-bg p-3 text-xs">
                        <p class="truncate font-medium text-fite-primary">{{ $item['template']['file']['original_name'] }}</p>
                        <p class="text-fite-text-secondary">
                            {{ \App\Shared\Support\UkuranBerkas::format($item['template']['file']['size']) }} ·
                            {{ \App\Shared\Support\TanggalWib::tanggalWaktu($item['template']['uploaded_at']) }}
                        </p>
                    </div>
                    <livewire:modul1-files::file-link :file-id="$item['template']['file']['id']" label="Unduh versi aktif" wire:key="dl-{{ $item['template']['id'] }}" />
                @else
                    <p class="text-sm text-fite-text-secondary">Belum ada template khusus prodi. Mahasiswa mengunduh template bawaan sistem:</p>
                    <x-modul1.unduh-template :jenis="$item['type']" bawaan />
                @endif

                @if ($canEdit)
                    <div class="mt-auto space-y-2 border-t border-fite-border pt-3">
                        <x-ui.unggah-berkas model="uploads.{{ $item['type'] }}" :id="'up-'.$item['type']" accept=".doc,.docx" ringkas
                            :maks-mb="\App\Modules\Modul1\Features\Configuration\Services\FormTemplateService::MAX_SIZE_MB"
                            :label="$item['available'] ? 'Ganti dengan versi baru' : 'Unggah template prodi'" />
                        <x-ui.button size="sm" wire:click="unggah('{{ $item['type'] }}')" wire:loading.attr="disabled" wire:target="unggah('{{ $item['type'] }}'),uploads.{{ $item['type'] }}"
                            x-bind:disabled="! $wire.$get('uploads.{{ $item['type'] }}')">Unggah</x-ui.button>
                    </div>
                @endif

                @php($versions = $history->get($item['type'], collect()))
                @if ($versions->count() > 1)
                    <details class="text-xs text-fite-text-secondary">
                        <summary class="cursor-pointer">Riwayat versi ({{ $versions->count() }})</summary>
                        <ul class="mt-2 space-y-1">
                            @foreach ($versions as $v)
                                <li>{{ $v['file']['original_name'] ?? '—' }} · {{ \App\Shared\Support\TanggalWib::tanggal($v['uploaded_at']) }}{{ $v['is_active'] ? ' (aktif)' : '' }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </section>
        @endforeach
    </div>
</div>
