{{-- Koordinator TA · Validasi MoM & LA › MoM mingguan (prototipe v6 K-20): menunggu validasi, lalu riwayat. --}}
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

    <section>
        <h3 class="text-sm font-semibold text-fite-text">Menunggu validasi ({{ $menunggu->count() }})</h3>
        <x-ui.table class="mt-3" :headers="['Kelompok', 'Item', 'Disetujui pembimbing', 'Status', 'Aksi']" :empty="$menunggu->isEmpty()"
            empty-title="Tidak ada MoM yang menunggu validasi" empty-description="MoM muncul di sini setelah disetujui Pembimbing 1.">
            @foreach ($menunggu as $m)
                @php($g = $groups[$m->ta_group_id])
                <tr wire:key="qm-{{ $m->id }}" class="align-top">
                    <td class="whitespace-nowrap"><a class="font-semibold text-fite-text hover:underline" href="{{ route('m1.groups.moms', ['group' => $g->id]) }}" wire:navigate>{{ $g->name }}</a></td>
                    <td>MoM {{ $m->code() }} · {{ TanggalWib::pendek($m->meeting_date) }}
                        <div class="mt-1"><livewire:modul1-files::file-link :file-id="$m->file_id" variant="tautan" :preview="true" :key="'qm-file-'.$m->id.'-'.$m->file_id" /></div>
                    </td>
                    <td class="text-[13px]">{{ $nama[$m->approved_by] ?? '—' }}<div class="text-xs text-fite-text-secondary">{{ $m->approved_at ? TanggalWib::singkat($m->approved_at) : '' }}</div></td>
                    <td>@include('modul1-guidance::partials.status', ['s' => 'pending_coordinator'])</td>
                    <td class="whitespace-nowrap">
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $m->id }}, 'q-validasi-mom')">Validasi</x-ui.button>
                            <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $m->id }}, 'q-kembalikan-mom')">Kembalikan</x-ui.button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>

    <section>
        <h3 class="text-sm font-semibold text-fite-text">Riwayat validasi</h3>
        <x-ui.table class="mt-3" :headers="['Kelompok', 'Item', 'Disetujui pembimbing', 'Hasil validasi', 'Waktu', 'Aksi']" :empty="$riwayat->isEmpty()"
            empty-title="Belum ada riwayat" empty-description="MoM yang Anda validasi, kembalikan, atau batalkan tercatat di sini.">
            @foreach ($riwayat as $m)
                @php([$st, $catatan] = $hasil($m))
                @php($g = $groups[$m->ta_group_id])
                <tr wire:key="qmh-{{ $m->id }}" class="align-top">
                    <td class="whitespace-nowrap"><a class="font-semibold text-fite-text hover:underline" href="{{ route('m1.groups.moms', ['group' => $g->id]) }}" wire:navigate>{{ $g->name }}</a></td>
                    <td>MoM {{ $m->code() }} · {{ TanggalWib::pendek($m->meeting_date) }}
                        @if ($m->feedbacks->isNotEmpty())<div class="mt-1 text-xs text-fite-text-secondary">{{ $m->feedbacks->count() }} feedback</div>@endif
                    </td>
                    <td class="text-[13px]">{{ $nama[$m->approved_by] ?? '—' }}<div class="text-xs text-fite-text-secondary">{{ $m->approved_at ? TanggalWib::singkat($m->approved_at) : '' }}</div></td>
                    <td>@include('modul1-guidance::partials.status', ['s' => $st])
                        @if ($catatan)<div class="mt-1 max-w-[240px] text-xs text-fite-text-secondary">{{ $catatan }}</div>@endif
                    </td>
                    <td class="whitespace-nowrap text-[13px] text-fite-text-secondary">{{ TanggalWib::singkat($m->validated_at ?? $m->updated_at) }}</td>
                    <td class="whitespace-nowrap">
                        @if ($m->status === 'approved')
                            <x-ui.button size="sm" variant="ghost" wire:loading.attr="disabled" wire:target="buka" wire:click="buka({{ $m->id }}, 'q-feedback-mom')">Beri feedback</x-ui.button>
                        @else
                            <span class="text-xs text-fite-text-secondary">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </section>

    <x-ui.modal name="q-validasi-mom" title="Validasi MoM">
        <p class="text-fite-text-secondary">MoM sudah disetujui Pembimbing 1. Setelah divalidasi, MoM terkunci dan anggota yang hadir mendapat +1 bimbingan valid.</p>
        @include('modul1-guidance::partials.feedback-fields', ['wajib' => false])
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-validasi-mom')">Batal</x-ui.button>
            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="validasi" wire:click="validasi">Validasi</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="q-kembalikan-mom" title="Kembalikan MoM">
        <p class="mb-3 text-fite-text-secondary">Kelompok memperbaiki dan mengunggah ulang; MoM kembali disetujui Pembimbing 1 sebelum divalidasi.</p>
        <flux:textarea wire:model="alasan" label="Catatan" rows="3" />
        @error('alasan')<p class="mt-1 text-xs text-fite-danger">{{ $message }}</p>@enderror
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-kembalikan-mom')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="kembalikan" wire:click="kembalikan">Kembalikan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
    <x-ui.modal name="q-feedback-mom" title="Beri feedback MoM">
        @include('modul1-guidance::partials.feedback-fields', ['wajib' => true])
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'q-feedback-mom')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="feedback" wire:click="feedback">Kirim feedback</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
