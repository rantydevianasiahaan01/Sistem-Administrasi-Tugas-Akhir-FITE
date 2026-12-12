{{-- Koordinator TA · Validasi Turnitin & Formulir › Turnitin & GenAI (12 Des 2026): putuskan langsung, lalu riwayat. --}}
@php
    use App\Shared\Support\TanggalWib;
    $persen = fn (array $c, string $k) => $c[$k.'_percent'].'%'.($c[$k.'_limit'] !== null ? ' · batas '.$c[$k.'_limit'].'%' : '');
@endphp
<div class="space-y-6">
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif
    @error('aksi')<x-ui.alert variant="danger">{{ $message }}</x-ui.alert>@enderror

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-menunggu-similarity">
        <div class="px-5 py-4">
            <h2 id="judul-menunggu-similarity" class="text-base font-semibold text-fite-heading">Menunggu validasi ({{ $menunggu->count() }})</h2>
            <p class="mt-0.5 text-[13px] text-fite-text-secondary">Periksa persentase dan bukti, lalu terima atau tolak.</p>
        </div>
        @if ($menunggu->isEmpty())
            <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Tidak ada hasil Turnitin &amp; GenAI yang menunggu validasi.</p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel Turnitin dan GenAI menunggu validasi">
                <table class="w-full min-w-[760px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">Dokumen</th><th class="px-5 py-3">Turnitin</th><th class="px-5 py-3">GenAI</th><th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($menunggu as $c)
                            <tr wire:key="qs-{{ $c['id'] }}" @class(['align-top', 'bg-[#FFF1F2]' => $c['exceeds_limit']])>
                                <td class="whitespace-nowrap px-5 py-4"><a class="font-medium text-fite-text hover:underline" href="{{ route('m1.groups.documents', ['group' => $c['group']->id]) }}" wire:navigate>{{ $c['group']->name }}</a></td>
                                <td class="px-5 py-4">{{ $c['document_name'] ?? 'Dokumen' }}<div class="mt-0.5 text-[13px] text-fite-text-secondary">Dikirim {{ TanggalWib::singkat($c['created_at']) }}</div></td>
                                @foreach (['turnitin', 'genai'] as $k)
                                    <td class="px-5 py-4">
                                        <span @class(['font-semibold tabular-nums', 'text-fite-danger' => $c[$k.'_passed'] === false])>{{ $persen($c, $k) }}</span>
                                        @if ($c[$k.'_proof'])
                                            <div class="-ms-1.5 mt-1"><livewire:modul1-files::file-link :file-id="$c[$k.'_proof']['id']" label="Bukti" variant="tautan" :preview="true" :key="'qs-'.$k.'-'.$c['id']" /></div>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="bukaTolak" wire:click="bukaTolak({{ $c['id'] }})">Tolak</x-ui.button>
                                        <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="terima" wire:click="terima({{ $c['id'] }})" wire:confirm="Terima hasil Turnitin & GenAI {{ $c['group']->name }}?">Terima</x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-riwayat-similarity">
        <div class="px-5 py-4">
            <h2 id="judul-riwayat-similarity" class="text-base font-semibold text-fite-heading">Riwayat validasi</h2>
        </div>
        @if ($riwayat->isEmpty())
            <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Belum ada riwayat.</p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel riwayat validasi Turnitin dan GenAI">
                <table class="w-full min-w-[760px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">Dokumen</th><th class="px-5 py-3">Turnitin</th><th class="px-5 py-3">GenAI</th><th class="px-5 py-3">Hasil</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($riwayat as $c)
                            <tr wire:key="qsh-{{ $c['id'] }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-4"><a class="font-medium text-fite-text hover:underline" href="{{ route('m1.groups.documents', ['group' => $c['group']->id]) }}" wire:navigate>{{ $c['group']->name }}</a></td>
                                <td class="px-5 py-4">{{ $c['document_name'] ?? 'Dokumen' }}</td>
                                <td class="px-5 py-4 tabular-nums">{{ $persen($c, 'turnitin') }}</td>
                                <td class="px-5 py-4 tabular-nums">{{ $persen($c, 'genai') }}</td>
                                <td class="px-5 py-4">
                                    <x-ui.badge-status :status="$c['status'] === 'passed' ? 'disetujui' : 'ditolak'">{{ $c['status_label'] }}</x-ui.badge-status>
                                    <div class="mt-1 max-w-[260px] text-[13px] text-fite-text-secondary">{{ $c['note'] ?: ($c['validated_at'] ? TanggalWib::singkat($c['validated_at']) : '') }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-ui.modal name="q-tolak-similarity" title="Tolak hasil Turnitin &amp; GenAI">
        <flux:textarea wire:model="catatan" label="Catatan" description="Dikirim ke kelompok. Kelompok dapat mengirim hasil baru." rows="3" />
        @error('catatan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-tolak-similarity')">Batal</x-ui.button>
            <x-ui.button variant="danger" wire:loading.attr="disabled" wire:target="tolak" wire:click="tolak">Tolak</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
