{{--
    Figma K03_01 "Modal · Buat kelompok" / K03_03 "Ubah kelompok" (HTML v6 groupForm):
    Nomor kelompok (TAIF- + angka) · kode resmi otomatis · anggota (n/maks dipilih, cari, daftar centang).
    $modal = true → tampil sebagai jendela di halaman Pemetaan Kelompok; false → kartu di /kelompok/buat.
--}}
@php
    $dipilih = count($memberIds);
    $judul = $groupId ? 'Ubah kelompok '.$name : 'Buat kelompok';
@endphp
<div>
    @unless ($modal)
        <x-ui.page-header title="Buat kelompok" description="Pilih mahasiswa berstatus Layak yang belum punya kelompok. Nama kelompok mengikuti format prodi (mis. TAIF-4).">
            <x-ui.button variant="secondary" href="{{ route('m1.groups.index') }}" wire:navigate>Kembali ke Pemetaan Kelompok</x-ui.button>
        </x-ui.page-header>
        @if ($notice)
            <x-ui.alert variant="success" class="mb-5">{{ $notice }}</x-ui.alert>
        @endif
    @endunless

    @if (! $modal || $open)
        <div @if ($modal) class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-form-kelompok" x-data x-on:keydown.escape.window="$wire.tutup()" @endif>
            @if ($modal)<div class="absolute inset-0 bg-[#0F172A]/45" wire:click="tutup"></div>@endif
            <form wire:submit="save" @class([
                'relative flex w-full flex-col overflow-hidden bg-white dark:bg-[#111C2E]',
                'max-h-[92vh] max-w-[512px] rounded-xl shadow-2xl' => $modal,
                'rounded-xl border border-fite-border shadow-fite-card' => ! $modal,
            ])>
                <div class="flex items-center justify-between gap-3 border-b border-fite-divider px-6 py-5">
                    <h2 id="judul-form-kelompok" class="text-lg font-semibold text-fite-text">{{ $judul }}</h2>
                    @if ($modal)
                        <button type="button" wire:click="tutup" class="rounded p-1 text-fite-text-secondary hover:bg-fite-subtle hover:text-fite-text" aria-label="Tutup">
                            <flux:icon.x-mark class="size-5" />
                        </button>
                    @endif
                </div>

                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-5">
                    @if ($problems)
                        <x-ui.alert variant="danger">
                            <ul class="list-disc ps-4">
                                @foreach ($problems as $p)
                                    <li>{{ $p }}</li>
                                @endforeach
                            </ul>
                        </x-ui.alert>
                    @endif

                    @if ($periodProblem)
                        <x-ui.alert variant="warning">{{ $periodProblem }}</x-ui.alert>
                    @else
                        <div>
                            <label for="nomor-kelompok" class="text-sm font-medium text-fite-text">Nomor kelompok <span class="text-fite-danger">*</span></label>
                            <div class="mt-2 flex max-w-[240px] items-stretch">
                                <span class="inline-flex items-center rounded-l-lg border border-r-0 border-fite-input bg-fite-subtle px-3 text-xs text-fite-text">{{ $prefix }}</span>
                                <input id="nomor-kelompok" type="number" min="1" inputmode="numeric" wire:model.live.debounce.300ms="nomor"
                                    class="h-10 w-full rounded-r-lg border border-fite-input bg-white px-3 text-sm text-fite-text focus:border-fite-primary focus:outline-none dark:bg-transparent">
                            </div>
                            @error('name') <p class="mt-1.5 text-xs text-fite-danger">{{ $message }}</p> @enderror
                            <p class="mt-1.5 text-xs text-fite-text-secondary">Kode resmi otomatis: <b class="text-fite-text">{{ $kodeResmi ?? '—' }}</b></p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-medium text-fite-text">Anggota <span class="text-fite-danger">*</span></span>
                                <span @class(['text-xs', 'text-fite-danger' => $max > 0 && $dipilih > $max, 'text-fite-text-secondary' => ! ($max > 0 && $dipilih > $max)])>{{ $dipilih }}{{ $max > 0 ? '/'.$max : '' }} dipilih</span>
                            </div>
                            <div class="relative mt-2">
                                <flux:icon.magnifying-glass variant="micro" class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-fite-placeholder" />
                                <input type="search" wire:model.live.debounce.250ms="search" placeholder="Cari nama, NIM, atau kelas" aria-label="Cari anggota"
                                    class="h-10 w-full rounded-lg border border-fite-input bg-white ps-9 pe-3 text-sm text-fite-text placeholder:text-fite-placeholder focus:border-fite-primary focus:outline-none dark:bg-transparent">
                            </div>
                            @error('memberIds') <p class="mt-1.5 text-xs text-fite-danger">{{ $message }}</p> @enderror

                            @if ($students === [])
                                <p class="mt-3 rounded-lg border border-fite-border p-4 text-center text-sm text-fite-text-secondary">
                                    {{ trim($search) !== '' ? 'Tidak ada mahasiswa yang cocok.' : 'Tidak ada peserta Layak yang tersedia.' }}
                                </p>
                            @else
                                <ul class="mt-2 max-h-[260px] divide-y divide-fite-divider overflow-y-auto rounded-lg border border-fite-border">
                                    @foreach ($students as $s)
                                        @php($pilih = in_array((string) $s['student_id'], array_map('strval', $memberIds), true))
                                        <li wire:key="calon-{{ $s['student_id'] }}">
                                            <label @class(['flex cursor-pointer items-center gap-3 px-3 py-2.5 text-sm hover:bg-fite-subtle', 'bg-fite-tint/50' => $pilih])>
                                                <input type="checkbox" wire:model.live="memberIds" value="{{ $s['student_id'] }}" class="size-5 rounded accent-fite-primary"
                                                    @disabled(! $pilih && $max > 0 && $dipilih >= $max)>
                                                <span class="min-w-0 flex-1 truncate text-fite-text">{{ $s['name'] }}</span>
                                                <span class="shrink-0 text-xs text-fite-text-secondary">{{ $s['username'] }}{{ $s['class'] ? ' · '.$s['class'] : '' }}</span>
                                            </label>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            <p class="mt-1.5 text-xs text-fite-text-secondary">{{ $available }} peserta Layak belum berkelompok.</p>
                        </div>
                    @endif
                </div>

                <div class="flex justify-end gap-3 border-t border-fite-divider px-6 py-3">
                    @if ($modal)
                        <x-ui.button type="button" variant="secondary" wire:loading.attr="disabled" wire:target="tutup" wire:click="tutup">Batal</x-ui.button>
                    @endif
                    <x-ui.button type="submit" :disabled="$periodProblem !== null" wire:loading.attr="disabled">{{ $groupId ? 'Simpan perubahan' : 'Simpan kelompok' }}</x-ui.button>
                </div>
            </form>
        </div>
    @endif
</div>
