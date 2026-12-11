{{-- Koordinator TA · Validasi MoM & LA › LA MoM per kegiatan (prototipe v6 K-20): menunggu validasi, lalu riwayat. --}}
@php use App\Shared\Support\TanggalWib; @endphp
<div class="space-y-6">
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif
    @if ($problem)<x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>@endif

    <section>
        <h3 class="text-sm font-semibold text-fite-text">Menunggu validasi ({{ $menunggu->count() }})</h3>
        <x-ui.table class="mt-3" :headers="['Kelompok', 'Dokumen', 'Disetujui pembimbing', 'Status', 'Aksi']" :empty="$menunggu->isEmpty()"
            empty-title="Tidak ada LA MoM yang menunggu validasi" empty-description="Dokumen bertanda “divalidasi Koordinator” muncul di sini setelah disetujui pembimbing.">
            @foreach ($menunggu as $r)
                <tr wire:key="qd-{{ $r['id'] }}" class="align-top">
                    <td class="whitespace-nowrap"><a class="font-semibold text-fite-text hover:underline" href="{{ route('m1.groups.documents', ['group' => $r['group']->id]) }}" wire:navigate>{{ $r['group']->name }}</a></td>
                    <td>{{ $r['name'] }}@if ($r['stage'])<div class="text-xs text-fite-text-secondary">{{ $r['stage'] }}</div>@endif
                        @if ($r['file_id'])<div class="mt-1"><livewire:modul1-files::file-link :file-id="$r['file_id']" variant="tautan" :preview="true" :key="'qd-file-'.$r['id'].'-'.$r['file_id']" /></div>@endif
                    </td>
                    <td class="text-[13px]">{{ $r['pbb'] }}<div class="text-xs text-fite-text-secondary">{{ $r['pbb_at'] ? TanggalWib::singkat($r['pbb_at']) : '' }}</div></td>
                    <td><x-ui.badge-status status="x" tone="warning">Menunggu Validasi Koordinator</x-ui.badge-status></td>
                    <td class="whitespace-nowrap">
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button size="sm" variant="success" wire:click="validasi({{ $r['id'] }})" wire:loading.attr="disabled" wire:target="validasi"
                                wire:confirm="Validasi {{ $r['name'] }} {{ $r['group']->name }}? Dokumen dinyatakan valid dan terkunci.">Validasi</x-ui.button>
                            <x-ui.button size="sm" variant="secondary" wire:click="buka({{ $r['id'] }})" wire:loading.attr="disabled" wire:target="buka">Kembalikan</x-ui.button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>

    <section>
        <h3 class="text-sm font-semibold text-fite-text">Riwayat validasi</h3>
        <x-ui.table class="mt-3" :headers="['Kelompok', 'Dokumen', 'Disetujui pembimbing', 'Hasil validasi', 'Waktu']" :empty="$riwayat->isEmpty()"
            empty-title="Belum ada riwayat" empty-description="Dokumen yang Anda validasi atau kembalikan tercatat di sini.">
            @foreach ($riwayat as $r)
                <tr wire:key="qdh-{{ $r['id'] }}" class="align-top">
                    <td class="whitespace-nowrap font-semibold">{{ $r['group']->name }}</td>
                    <td>{{ $r['name'] }}@if ($r['stage'])<div class="text-xs text-fite-text-secondary">{{ $r['stage'] }}</div>@endif</td>
                    <td class="text-[13px]">{{ $r['pbb'] }}</td>
                    <td>
                        @if ($r['koor']->decision === 'approved')
                            <x-ui.badge-status status="x" tone="success">Tervalidasi</x-ui.badge-status>
                        @else
                            <x-ui.badge-status status="x" tone="danger">Dikembalikan</x-ui.badge-status>
                            @if ($r['koor']->comment)<div class="mt-1 max-w-[240px] text-xs text-fite-text-secondary">{{ $r['koor']->comment }}</div>@endif
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-[13px] text-fite-text-secondary">{{ TanggalWib::singkat($r['koor']->reviewed_at) }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>

    <x-ui.modal name="q-kembalikan-dok" title="Kembalikan dokumen">
        <p class="mb-3 text-fite-text-secondary">Kelompok memperbaiki lalu mengirim ulang; dokumen kembali direview pembimbing sebelum divalidasi.</p>
        <flux:textarea wire:model="catatan" label="Catatan" rows="3" />
        @error('catatan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-kembalikan-dok')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikan" wire:click="kembalikan">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
