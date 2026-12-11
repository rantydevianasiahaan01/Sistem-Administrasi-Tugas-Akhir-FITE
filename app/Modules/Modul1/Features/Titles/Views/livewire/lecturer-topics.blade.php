{{--
    Dosen · Topik TA (FR-M03-01). Dirapikan 12 Des 2026: ringkasan jumlah per status, tabel baku (x-ui.table),
    alasan penolakan dalam kotak merah, aksi rata kanan, dan modal "Usulkan topik TA" dengan petunjuk pengisian.
--}}
@php
    $status = \App\Modules\Modul1\Features\Titles\Models\Topic::STATUS;
    $jumlah = collect($semua)->countBy('status');
    $saring = ['semua' => ['Semua', count($semua)]] + collect($status)->map(fn ($s, $k) => [$s[1], $jumlah[$k] ?? 0])->all();
@endphp
<div class="space-y-5">
    <x-ui.page-header title="Topik TA" description="Topik yang Anda usulkan tampil ke mahasiswa prodi setelah diverifikasi Koordinator TA.">
        <x-ui.button icon="plus" wire:loading.attr="disabled" wire:target="baru" wire:click="baru">Usulkan topik</x-ui.button>
    </x-ui.page-header>

    @if ($notice !== '')
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif

    @if (count($semua) > 0)
        {{-- Saringan status dengan jumlah (pola baku seperti Penetapan Penguji), 12 Des 2026. --}}
        <div class="flex flex-wrap gap-2" role="group" aria-label="Saring status topik">
            @foreach ($saring as $kunci => [$label, $n])
                <button type="button" wire:click="$set('filter', '{{ $kunci }}')" aria-pressed="{{ $filter === $kunci ? 'true' : 'false' }}"
                    @class([
                        'inline-flex min-h-10 items-center gap-2 rounded-full border px-4 text-sm transition focus-visible:outline-2 focus-visible:outline-fite-primary',
                        'border-fite-primary bg-fite-tint font-semibold text-fite-primary-dark' => $filter === $kunci,
                        'border-fite-border bg-white text-fite-text hover:bg-fite-subtle' => $filter !== $kunci,
                    ])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-xs tabular-nums', 'bg-white text-fite-primary' => $filter === $kunci, 'bg-fite-subtle text-fite-text-secondary' => $filter !== $kunci])>{{ $n }}</span>
                </button>
            @endforeach
        </div>
    @endif

    <x-ui.table :headers="['Topik', 'Bidang', 'Status', '']" :empty="count($topics) === 0"
        :empty-title="count($semua) === 0 ? 'Belum ada topik yang diusulkan' : 'Tidak ada topik dengan status ini'"
        :empty-description="count($semua) === 0 ? 'Klik Usulkan topik untuk menambahkan topik TA. Topik tampil ke mahasiswa setelah diverifikasi Koordinator TA.' : 'Pilih saringan lain untuk melihat topik Anda.'">
        @foreach ($topics as $t)
            <tr class="align-top" wire:key="tp-{{ $t->id }}">
                <td class="max-w-[420px]">
                    <p class="font-medium text-fite-text">{{ $t->title }}</p>
                    <p class="mt-1 text-xs leading-5 text-fite-text-secondary">{{ $t->description }}</p>
                    @if ($t->note)
                        <p class="mt-2 rounded-lg bg-[#FFF1F2] px-3 py-2 text-xs leading-5 text-[#BE123C]">
                            <span class="font-semibold">{{ $t->status === 'rejected' ? 'Alasan ditolak:' : 'Catatan Koordinator TA:' }}</span> {{ $t->note }}
                        </p>
                    @endif
                </td>
                <td class="whitespace-nowrap">{{ $t->field }}</td>
                <td><x-ui.badge-status :tone="$status[$t->status][0]" dot>{{ $status[$t->status][1] }}</x-ui.badge-status></td>
                <td class="whitespace-nowrap text-end">
                    @if ($t->status !== 'closed')
                        <div class="inline-flex items-center gap-1">
                            <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="ubah" wire:click="ubah({{ $t->id }})">Ubah</x-ui.button>
                            @if ($t->status !== 'rejected')
                                <x-ui.button size="sm" variant="ghost-danger" wire:loading.attr="disabled" wire:target="tutup" wire:click="tutup({{ $t->id }})"
                                    wire:confirm="Tutup topik ini? Topik tidak lagi tampil ke mahasiswa.">Tutup</x-ui.button>
                            @endif
                        </div>
                    @else
                        <span class="text-xs text-fite-text-secondary">Tidak tampil ke mahasiswa</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    <x-ui.modal name="topik" :title="$editId ? 'Ubah topik' : 'Usulkan topik TA'">
        <div class="grid gap-4">
            <p class="rounded-lg bg-fite-subtle px-3 py-2.5 text-[13px] leading-5 text-fite-text-secondary">
                {{ $editId ? 'Perubahan akan diverifikasi ulang oleh Koordinator TA sebelum tampil kembali ke mahasiswa.' : 'Topik diverifikasi Koordinator TA lebih dulu, lalu tampil ke mahasiswa prodi sebagai pilihan judul.' }}
            </p>
            <flux:input wire:model="title" label="Judul topik" placeholder="mis. Chatbot Layanan Perpustakaan Berbasis RAG" />
            <flux:input wire:model="field" label="Bidang" placeholder="mis. Kecerdasan Buatan" />
            <flux:textarea wire:model="description" label="Deskripsi" rows="4" placeholder="Ruang lingkup, data atau metode, dan kemampuan yang dibutuhkan mahasiswa." />
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" x-on:click="$dispatch('tutup-modal', 'topik')">Batal</x-ui.button>
            <x-ui.button wire:loading.attr="disabled" wire:target="simpan" wire:click="simpan">{{ $editId ? 'Simpan perubahan' : 'Usulkan topik' }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
