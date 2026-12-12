{{-- Koordinator TA · Validasi Dokumen › Dokumen asesmen: dokumen bertanda "divalidasi Koordinator TA"; menunggu validasi, lalu riwayat. --}}
{{-- 12 Des 2026: tata letak disamakan dengan tab MoM mingguan (kartu berjudul, tanpa kolom Status yang selalu sama). --}}
@php use App\Shared\Support\TanggalWib; @endphp
<div class="space-y-6">
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif
    @if ($problem)<x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>@endif

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-menunggu-lamom">
        <div class="px-5 py-4">
            <h2 id="judul-menunggu-lamom" class="text-base font-semibold text-fite-heading">Menunggu validasi ({{ $menunggu->count() }})</h2>
            <p class="mt-0.5 text-[13px] text-fite-text-secondary">Dokumen yang ditandai divalidasi Koordinator TA, setelah disetujui pembimbing.</p>
        </div>
        @if ($menunggu->isEmpty())
            <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Tidak ada dokumen yang menunggu validasi.</p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel dokumen menunggu validasi">
                <table class="w-full min-w-[680px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">Dokumen</th><th class="px-5 py-3">Disetujui</th><th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($menunggu as $r)
                            <tr wire:key="qd-{{ $r['id'] }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-4"><a class="font-medium text-fite-text hover:underline" href="{{ route('m1.groups.documents', ['group' => $r['group']->id]) }}" wire:navigate>{{ $r['group']->name }}</a></td>
                                <td class="px-5 py-4">{{ $r['name'] }}@if ($r['stage'])<div class="mt-0.5 text-[13px] text-fite-text-secondary">{{ $r['stage'] }}</div>@endif
                                    @if ($r['file_id'])<div class="-ms-1.5 mt-1"><livewire:modul1-files::file-link :file-id="$r['file_id']" variant="tautan" :preview="true" :key="'qd-file-'.$r['id'].'-'.$r['file_id']" /></div>@endif
                                </td>
                                <td class="px-5 py-4">{{ $r['pbb'] }}<div class="mt-0.5 text-[13px] text-fite-text-secondary">{{ $r['pbb_at'] ? TanggalWib::singkat($r['pbb_at']) : '' }}</div></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button size="sm" variant="secondary" wire:click="buka({{ $r['id'] }})" wire:loading.attr="disabled" wire:target="buka">Kembalikan</x-ui.button>
                                        <x-ui.button size="sm" variant="success" wire:click="validasi({{ $r['id'] }})" wire:loading.attr="disabled" wire:target="validasi"
                                            wire:confirm="Validasi {{ $r['name'] }} {{ $r['group']->name }}? Dokumen akan terkunci.">Validasi</x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-riwayat-lamom">
        <div class="px-5 py-4">
            <h2 id="judul-riwayat-lamom" class="text-base font-semibold text-fite-heading">Riwayat validasi</h2>
        </div>
        @if ($riwayat->isEmpty())
            <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Belum ada riwayat.</p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel riwayat validasi dokumen">
                <table class="w-full min-w-[680px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">Dokumen</th><th class="px-5 py-3">Disetujui</th><th class="px-5 py-3">Hasil</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($riwayat as $r)
                            <tr wire:key="qdh-{{ $r['id'] }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-4 font-medium">{{ $r['group']->name }}</td>
                                <td class="px-5 py-4">{{ $r['name'] }}@if ($r['stage'])<div class="mt-0.5 text-[13px] text-fite-text-secondary">{{ $r['stage'] }}</div>@endif</td>
                                <td class="px-5 py-4">{{ $r['pbb'] }}</td>
                                <td class="px-5 py-4">
                                    @if ($r['koor']->decision === 'approved')
                                        <x-ui.badge-status status="x" tone="success">Tervalidasi</x-ui.badge-status>
                                    @else
                                        <x-ui.badge-status status="x" tone="danger">Dikembalikan</x-ui.badge-status>
                                    @endif
                                    <div class="mt-1 max-w-[240px] text-[13px] text-fite-text-secondary">{{ $r['koor']->decision !== 'approved' && $r['koor']->comment ? $r['koor']->comment : TanggalWib::singkat($r['koor']->reviewed_at) }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-ui.modal name="q-kembalikan-dok" title="Kembalikan dokumen">
        <flux:textarea wire:model="catatan" label="Catatan" description="Kelompok mengirim ulang, lalu dokumen kembali ke pembimbing." rows="3" />
        @error('catatan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-kembalikan-dok')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikan" wire:click="kembalikan">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
