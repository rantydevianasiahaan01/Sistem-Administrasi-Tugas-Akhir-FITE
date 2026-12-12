{{-- Koordinator TA · Validasi MoM (prototipe v6 K-20): menunggu validasi, lalu riwayat. --}}
{{-- 12 Des 2026: tiap bagian satu kartu (judul di dalam), kolom Status yang selalu sama dihapus, keadaan kosong ringkas. --}}
@php
    use App\Shared\Support\TanggalWib;
    $hasil = fn ($m) => match (true) {
        $m->status === 'approved' => ['validated', null],
        $m->status === 'cancelled' => ['cancelled', null],
        default => ['returned', $m->return_note],
    };
@endphp
<div class="space-y-6">
    @if ($notice !== '')<x-ui.alert variant="success">{{ $notice }}</x-ui.alert>@endif
    @error('aksi')<x-ui.alert variant="danger">{{ $message }}</x-ui.alert>@enderror

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-menunggu-mom">
        <div class="px-5 py-4">
            <h2 id="judul-menunggu-mom" class="text-base font-semibold text-fite-heading">Menunggu validasi ({{ $menunggu->count() }})</h2>
            <p class="mt-0.5 text-[13px] text-fite-text-secondary">MoM tampil di sini setelah disetujui Pembimbing Utama.</p>
        </div>
        @if ($menunggu->isEmpty())
            <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Tidak ada MoM yang menunggu validasi.</p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel MoM menunggu validasi">
                <table class="w-full min-w-[680px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">MoM</th><th class="px-5 py-3">Disetujui</th><th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($menunggu as $m)
                            @php
                                $g = $groups[$m->ta_group_id];
                            @endphp
                            <tr wire:key="qm-{{ $m->id }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-4"><a class="font-medium text-fite-text hover:underline" href="{{ route('m1.groups.moms', ['group' => $g->id]) }}" wire:navigate>{{ $g->name }}</a></td>
                                <td class="px-5 py-4">MoM {{ $m->code() }}<div class="mt-0.5 text-[13px] text-fite-text-secondary">Sesi {{ TanggalWib::pendek($m->meeting_date) }}</div>
                                    <div class="-ms-1.5 mt-1"><livewire:modul1-files::file-link :file-id="$m->file_id" variant="tautan" :preview="true" :key="'qm-file-'.$m->id.'-'.$m->file_id" /></div>
                                </td>
                                <td class="px-5 py-4">{{ $nama[$m->approved_by] ?? '—' }}<div class="mt-0.5 text-[13px] text-fite-text-secondary">{{ $m->approved_at ? TanggalWib::singkat($m->approved_at) : '' }}</div></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $m->id }}, 'q-kembalikan-mom')">Kembalikan</x-ui.button>
                                        <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $m->id }}, 'q-validasi-mom')">Validasi</x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-riwayat-mom">
        <div class="px-5 py-4">
            <h2 id="judul-riwayat-mom" class="text-base font-semibold text-fite-heading">Riwayat validasi</h2>
        </div>
        @if ($riwayat->isEmpty())
            <p class="border-t border-fite-divider px-5 py-8 text-center text-sm text-fite-text-secondary">Belum ada riwayat.</p>
        @else
            <div class="overflow-x-auto border-t border-fite-divider" tabindex="0" role="region" aria-label="Tabel riwayat validasi MoM">
                <table class="w-full min-w-[760px] text-sm">
                    <thead>
                        <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                            <th class="px-5 py-3">Kelompok</th><th class="px-5 py-3">MoM</th><th class="px-5 py-3">Disetujui</th><th class="px-5 py-3">Hasil</th><th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-fite-divider">
                        @foreach ($riwayat as $m)
                            @php
                                [$st, $catatan] = $hasil($m);
                                $g = $groups[$m->ta_group_id];
                            @endphp
                            <tr wire:key="qmh-{{ $m->id }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-4"><a class="font-medium text-fite-text hover:underline" href="{{ route('m1.groups.moms', ['group' => $g->id]) }}" wire:navigate>{{ $g->name }}</a></td>
                                <td class="px-5 py-4">MoM {{ $m->code() }}<div class="mt-0.5 text-[13px] text-fite-text-secondary">Sesi {{ TanggalWib::pendek($m->meeting_date) }}@if ($m->feedbacks->isNotEmpty()) · {{ $m->feedbacks->count() }} feedback @endif</div></td>
                                <td class="px-5 py-4">{{ $nama[$m->approved_by] ?? '—' }}<div class="mt-0.5 text-[13px] text-fite-text-secondary">{{ $m->approved_at ? TanggalWib::singkat($m->approved_at) : '' }}</div></td>
                                <td class="px-5 py-4">@include('modul1-guidance::partials.status', ['s' => $st])
                                    <div class="mt-1 max-w-[240px] text-[13px] text-fite-text-secondary">{{ $catatan ?: TanggalWib::singkat($m->validated_at ?? $m->updated_at) }}</div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    @if ($m->status === 'approved')
                                        <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $m->id }}, 'q-feedback-mom')">Beri umpan balik</x-ui.button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @php
        $target = $targetId === null ? null : $menunggu->concat($riwayat)->firstWhere('id', $targetId);
        $ringkas = $target === null ? null : ['m' => $target, 'kelompok' => $groups[$target->ta_group_id]->name, 'penyetuju' => $nama[$target->approved_by] ?? '—'];
    @endphp
    <x-ui.modal name="q-validasi-mom" :title="$target ? 'Validasi MoM '.$target->code() : 'Validasi MoM'">
        @if ($ringkas)@include('modul1-guidance::partials.mom-ringkas', $ringkas)@endif
        <p class="mt-4 text-fite-text-secondary">Setelah divalidasi, MoM dikunci dan setiap anggota yang hadir memperoleh tambahan satu bimbingan valid.</p>
        @include('modul1-guidance::partials.feedback-fields', ['wajib' => false])
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-validasi-mom')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="validasi" wire:click="validasi">Validasi</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="q-kembalikan-mom" title="Kembalikan MoM">
        <flux:textarea wire:model="alasan" label="Catatan" description="Kelompok mengunggah ulang, lalu MoM kembali ke Pembimbing Utama." rows="3" />
        @error('alasan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-kembalikan-mom')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikan" wire:click="kembalikan">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="q-feedback-mom" :title="$target ? 'Beri umpan balik MoM '.$target->code() : 'Beri umpan balik MoM'">
        @if ($ringkas)<div class="mb-4">@include('modul1-guidance::partials.mom-ringkas', $ringkas)</div>@endif
        @include('modul1-guidance::partials.feedback-fields', ['wajib' => true])
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-feedback-mom')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="feedback" wire:click="feedback">Kirim</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
