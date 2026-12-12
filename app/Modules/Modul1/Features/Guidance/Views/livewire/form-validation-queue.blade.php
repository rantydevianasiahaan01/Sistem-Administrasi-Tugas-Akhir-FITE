{{-- Koordinator TA · Validasi Turnitin & Formulir › Formulir bimbingan (12 Des 2026): putuskan langsung, lalu riwayat. --}}
@php
    use App\Modules\Modul1\Features\Guidance\Models\GuidanceForm;
    use App\Shared\Support\TanggalWib;
    $pemilik = fn ($f) => $f->student_id === null ? 'Per kelompok' : 'Per mahasiswa · '.(optional(collect($groups[$f->ta_group_id]->members)->firstWhere('studentId', $f->student_id))->name ?? '—');
@endphp
<div class="space-y-6">
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif
    @error('aksi')<x-ui.alert variant="danger">{{ $message }}</x-ui.alert>@enderror

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-menunggu-formulir">
        <div class="px-5 py-4">
            <h2 id="judul-menunggu-formulir" class="text-base font-semibold text-fite-heading">Menunggu validasi ({{ $menunggu->count() }})</h2>
            <p class="mt-0.5 text-[13px] text-fite-text-secondary">Formulir diunggah Pembimbing Utama.</p>
        </div>
        @if ($menunggu->isEmpty())
            <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Tidak ada formulir yang menunggu validasi.</p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel formulir menunggu validasi">
                <table class="w-full min-w-[680px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">Formulir</th><th class="px-5 py-3">Diunggah</th><th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($menunggu as $f)
                            <tr wire:key="qf-{{ $f->id }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-4"><a class="font-medium text-fite-text hover:underline" href="{{ route('m1.groups.documents', ['group' => $f->ta_group_id]) }}" wire:navigate>{{ $groups[$f->ta_group_id]->name }}</a></td>
                                <td class="px-5 py-4">Formulir bimbingan {{ GuidanceForm::phaseLabel($f->phase) }}<div class="mt-0.5 text-[13px] text-fite-text-secondary">{{ $pemilik($f) }}</div>
                                    <div class="-ms-1.5 mt-1"><livewire:modul1-files::file-link :file-id="$f->file_id" variant="tautan" :preview="true" :key="'qf-file-'.$f->id.'-'.$f->file_id" /></div>
                                </td>
                                <td class="px-5 py-4 text-[13px] text-fite-text-secondary">{{ TanggalWib::singkat($f->updated_at) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="bukaRevisi" wire:click="bukaRevisi({{ $f->id }})">Minta revisi</x-ui.button>
                                        <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="setujui" wire:click="setujui({{ $f->id }})" wire:confirm="Setujui formulir {{ $groups[$f->ta_group_id]->name }}? Nama dan waktu Anda tercatat.">Setujui</x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-riwayat-formulir">
        <div class="px-5 py-4">
            <h2 id="judul-riwayat-formulir" class="text-base font-semibold text-fite-heading">Riwayat validasi</h2>
        </div>
        @if ($riwayat->isEmpty())
            <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Belum ada riwayat.</p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel riwayat validasi formulir">
                <table class="w-full min-w-[680px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">Formulir</th><th class="px-5 py-3">Hasil</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($riwayat as $f)
                            <tr wire:key="qfh-{{ $f->id }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-4"><a class="font-medium text-fite-text hover:underline" href="{{ route('m1.groups.documents', ['group' => $f->ta_group_id]) }}" wire:navigate>{{ $groups[$f->ta_group_id]->name }}</a></td>
                                <td class="px-5 py-4">Formulir bimbingan {{ GuidanceForm::phaseLabel($f->phase) }}<div class="mt-0.5 text-[13px] text-fite-text-secondary">{{ $pemilik($f) }}</div></td>
                                <td class="px-5 py-4">@include('modul1-guidance::partials.status', ['s' => $f->status])
                                    <div class="mt-1 max-w-[260px] text-[13px] text-fite-text-secondary">{{ $f->revision_note ?: ($nama[$f->validated_by] ?? '').($f->validated_at ? ' · '.TanggalWib::singkat($f->validated_at) : '') }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-ui.modal name="q-revisi-formulir" title="Minta revisi formulir">
        <flux:textarea wire:model="catatan" label="Catatan revisi" description="Dikirim ke Pembimbing Utama." rows="3" />
        @error('catatan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-revisi-formulir')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="mintaRevisi" wire:click="mintaRevisi">Kirim</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
