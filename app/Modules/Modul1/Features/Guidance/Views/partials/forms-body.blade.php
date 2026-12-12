{{-- 12 Des 2026: satu kartu berjudul (sejajar Dokumen dan Turnitin & GenAI); tabel per fase; kalimat diringkas. --}}
@php
    use App\Modules\Modul1\Features\Guidance\Models\GuidanceForm;
    use App\Shared\Support\TanggalWib;
@endphp
@if ($notice !== '')
    <x-ui.alert variant="success" class="mb-4">{{ $notice }}</x-ui.alert>
@endif
@error('aksi')
    <x-ui.alert variant="danger" class="mb-4">{{ $message }}</x-ui.alert>
@enderror
@if (! $group->supervisorsPublished)
    <x-ui.empty-state icon="lock-closed" title="Formulir bimbingan belum aktif" description="Aktif setelah Koordinator TA memublikasikan pembimbing." />
@else
    <section class="overflow-hidden rounded-xl border border-fite-border bg-white shadow-fite-card" aria-labelledby="judul-formulir">
        <div class="px-5 py-4">
            <h2 id="judul-formulir" class="text-base font-semibold text-fite-heading">Formulir bimbingan</h2>
            <p class="mt-0.5 text-[13px] text-fite-text-secondary">Diunggah Pembimbing Utama, lalu divalidasi Koordinator TA.</p>
            <p class="mt-2 text-[13px] text-fite-text">
                <span class="text-fite-text-secondary">MoM tervalidasi:</span>
                {{ $approvedMom->isNotEmpty() ? $approvedMom->map(fn ($m) => $m->code().' ('.TanggalWib::pendek($m->meeting_date).')')->join(' · ') : 'belum ada' }}
            </p>
        </div>
        <div class="overflow-x-auto border-t border-fite-divider">
            <table class="w-full min-w-[720px] text-sm">
                <thead>
                    <tr class="border-b border-fite-divider bg-[#F8FAFC] text-left text-[13px] font-semibold text-fite-text">
                        <th class="px-5 py-3">Formulir</th>
                        <th class="px-5 py-3">Berkas</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-fite-divider">
                    @foreach ($phases as $ph)
                        {{-- Formulir kelompok; baris lama per mahasiswa (bila ada) tampil di kolom Berkas. --}}
                        @php
                            $f = $forms->first(fn ($x) => $x->phase === $ph && $x->student_id === null);
                            $lama = $forms->filter(fn ($x) => $x->phase === $ph && $x->student_id !== null);
                        @endphp
                        <tr wire:key="form-{{ $ph }}" class="align-top">
                            <td class="px-5 py-4 font-medium text-fite-text">Formulir bimbingan {{ GuidanceForm::phaseLabel($ph) }}</td>
                            <td class="px-5 py-4 text-[13px]">
                                @if ($f)
                                    <livewire:modul1-files::file-link :file-id="$f->file_id" variant="tautan" :preview="true" :key="'gf-'.$f->id.'-'.$f->file_id" />
                                    <p class="text-xs text-fite-text-secondary">{{ $pembimbingUtama ? $pembimbingUtama.' · ' : '' }}{{ TanggalWib::singkat($f->updated_at) }}</p>
                                    @if ($f->revision_note)
                                        <p class="mt-2 rounded-lg bg-[#FFF1F2] px-3 py-2 text-[#9F1239]"><b>Catatan Koordinator TA:</b> {{ $f->revision_note }}</p>
                                    @endif
                                @else
                                    <span class="text-fite-text-secondary">—</span>
                                @endif
                                @foreach ($lama as $x)
                                    <div class="mt-2 rounded-lg border border-dashed border-fite-border px-3 py-2 text-xs" wire:key="gf-lama-{{ $x->id }}">
                                        <p class="text-fite-text-secondary">Per mahasiswa · {{ optional(collect($group->members)->firstWhere('studentId', $x->student_id))->name ?? '—' }}</p>
                                        <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                                            <livewire:modul1-files::file-link :file-id="$x->file_id" variant="tautan" :preview="true" :key="'gfl-'.$x->id.'-'.$x->file_id" />
                                            @include('modul1-guidance::partials.status', ['s' => $x->status === 'pending' ? 'form_pending' : $x->status])
                                        </div>
                                        @if ($actor->isCoordinator() && $x->status === 'pending')
                                            <div class="mt-2 flex gap-2">
                                                <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="bukaRevisi" wire:click="bukaRevisi({{ $x->id }})">Minta revisi</x-ui.button>
                                                <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="setujui" wire:click="setujui({{ $x->id }})" wire:confirm="Setujui formulir? Nama dan waktu Anda tercatat.">Setujui</x-ui.button>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            <td class="px-5 py-4">
                                @include('modul1-guidance::partials.status', ['s' => $f ? ($f->status === 'pending' ? 'form_pending' : $f->status) : 'not_uploaded'])
                                @if ($f?->status === 'approved')
                                    <p class="mt-1 text-xs text-fite-text-secondary">{{ TanggalWib::singkat($f->validated_at) }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-end">
                                @if ($actor->isPrimary() && (! $f || $f->status === 'revision_requested'))
                                    <x-ui.button size="sm" wire:loading.attr="disabled" wire:target="bukaUnggah" wire:click="bukaUnggah('{{ $ph }}')">{{ $f ? 'Unggah ulang' : 'Unggah' }}</x-ui.button>
                                @elseif ($actor->isCoordinator() && $f?->status === 'pending')
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="bukaRevisi" wire:click="bukaRevisi({{ $f->id }})">Minta revisi</x-ui.button>
                                        <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="setujui" wire:click="setujui({{ $f->id }})" wire:confirm="Setujui formulir? Nama dan waktu Anda tercatat.">Setujui</x-ui.button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
