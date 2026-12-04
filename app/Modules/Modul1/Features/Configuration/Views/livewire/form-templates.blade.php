<div class="space-y-6">
    <x-ui.page-header title="Template Form" description="Template resmi yang diunduh mahasiswa dan dosen: MoM bimbingan, LA mingguan, dan SPM Seminar Proposal. Format DOC/DOCX, maks. 5 MB. Unggahan baru menggantikan versi aktif." />

    <p class="text-sm text-fite-text-secondary">{{ $programName }} · Periode {{ $periodName }}</p>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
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
                    <p class="text-sm text-fite-text-secondary">Belum ada template.</p>
                @endif

                @if ($canEdit)
                    <div class="mt-auto space-y-2 border-t border-fite-border pt-3">
                        <label for="up-{{ $item['type'] }}" class="block text-sm font-medium text-fite-text">{{ $item['available'] ? 'Ganti dengan versi baru' : 'Unggah template' }}</label>
                        <input id="up-{{ $item['type'] }}" type="file" wire:model="uploads.{{ $item['type'] }}"
                            accept=".doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                            class="block w-full text-sm file:me-3 file:rounded-lg file:border file:border-fite-primary file:bg-white file:px-3 file:py-2 file:text-sm file:font-semibold file:text-fite-primary" />
                        @error('uploads.'.$item['type']) <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
                        <x-ui.button size="sm" wire:click="upload('{{ $item['type'] }}')" wire:loading.attr="disabled">Unggah</x-ui.button>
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
