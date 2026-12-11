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
    <x-ui.empty-state icon="lock-closed" title="Formulir bimbingan belum aktif" description="Aktif setelah pembimbing dipublikasikan (tahap c)." />
@else
    <p class="text-[13px] text-fite-text-secondary">Formulir/rekap bimbingan diunggah Pembimbing 1 lalu divalidasi Koordinator TA. Mahasiswa tidak mengunggah formulir ini.</p>
    <div class="mt-4 rounded-xl border border-fite-border bg-white p-5 shadow-fite-card">
        <p class="font-semibold text-fite-text">MoM tervalidasi (rujukan)</p>
        <p class="mt-1 text-[13px]">{{ $approvedMom->isNotEmpty() ? $approvedMom->map(fn ($m) => $m->code().' ('.TanggalWib::pendek($m->meeting_date).')')->join(' · ') : 'Belum ada MoM tervalidasi.' }}</p>
    </div>
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        @foreach ($phases as $ph)
            {{-- Formulir kelompok (diunggah Pembimbing 1); baris lama per mahasiswa ditampilkan di bawahnya bila ada. --}}
            @php
                $f = $forms->first(fn ($x) => $x->phase === $ph && $x->student_id === null);
                $lama = $forms->filter(fn ($x) => $x->phase === $ph && $x->student_id !== null);
            @endphp
            <article class="rounded-xl border border-fite-border bg-white p-5 shadow-fite-card" wire:key="form-{{ $ph }}">
                <div class="flex justify-between gap-2">
                    <p class="font-semibold text-fite-text">Formulir bimbingan {{ GuidanceForm::phaseLabel($ph) }}</p>
                    @include('modul1-guidance::partials.status', ['s' => $f ? ($f->status === 'pending' ? 'form_pending' : $f->status) : 'not_uploaded'])
                </div>
                @if ($f)
                    <div class="mt-3 rounded-lg border border-fite-border px-3 py-2">
                        <livewire:modul1-files::file-link :file-id="$f->file_id" variant="tautan" :preview="true" :key="'gf-'.$f->id.'-'.$f->file_id" />
                        <p class="text-xs text-fite-text-secondary">{{ $pembimbingUtama ? $pembimbingUtama.' · ' : '' }}{{ TanggalWib::singkat($f->updated_at) }}</p>
                    </div>
                    @if ($f->status === 'approved')<p class="mt-2 text-xs text-[#166534]">Disetujui Koordinator TA · {{ TanggalWib::singkat($f->validated_at) }}</p>@endif
                    @if ($f->revision_note)<div class="mt-3 rounded-lg bg-[#FFF1F2] px-3 py-2 text-[13px] text-[#9F1239]"><b>Catatan Koordinator:</b> {{ $f->revision_note }}</div>@endif
                @endif
                @foreach ($lama as $x)
                    <div class="mt-3 rounded-lg border border-dashed border-fite-border px-3 py-2 text-xs" wire:key="gf-lama-{{ $x->id }}">
                        <p class="text-fite-text-secondary">Formulir per mahasiswa · {{ optional(collect($group->members)->firstWhere('studentId', $x->student_id))->name ?? '—' }}</p>
                        <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                            <livewire:modul1-files::file-link :file-id="$x->file_id" variant="tautan" :preview="true" :key="'gfl-'.$x->id.'-'.$x->file_id" />
                            @include('modul1-guidance::partials.status', ['s' => $x->status === 'pending' ? 'form_pending' : $x->status])
                        </div>
                        @if ($actor->isCoordinator() && $x->status === 'pending')
                            <div class="mt-2 flex gap-2">
                                <x-ui.button size="sm" variant="success" wire:loading.attr="disabled" wire:target="setujui" wire:click="setujui({{ $x->id }})" wire:confirm="Setujui formulir? Nama dan waktu Anda tercatat (bukan tanda tangan digital).">Setujui</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:loading.attr="disabled" wire:target="bukaRevisi" wire:click="bukaRevisi({{ $x->id }})">Minta revisi</x-ui.button>
                            </div>
                        @endif
                    </div>
                @endforeach
                @if ($actor->isPrimary() && (! $f || $f->status === 'revision_requested'))
                    <x-ui.button class="mt-4" wire:loading.attr="disabled" wire:target="bukaUnggah" wire:click="bukaUnggah('{{ $ph }}')">{{ $f ? 'Unggah ulang' : 'Unggah formulir' }}</x-ui.button>
                @elseif ($actor->ctx === 'p2' && ! $f)
                    <p class="mt-3 text-xs text-fite-text-secondary">Diunggah Pembimbing 1.</p>
                @elseif ($actor->isStudent() && ! $f)
                    <p class="mt-3 text-xs text-fite-text-secondary">Menunggu Pembimbing 1 mengunggah formulir.</p>
                @endif
                @if ($actor->isCoordinator() && $f?->status === 'pending')
                    <div class="mt-4 flex gap-3">
                        <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="setujui" wire:click="setujui({{ $f->id }})" wire:confirm="Setujui formulir? Nama dan waktu Anda tercatat (bukan tanda tangan digital).">Setujui</x-ui.button>
                        <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="bukaRevisi" wire:click="bukaRevisi({{ $f->id }})">Minta revisi</x-ui.button>
                    </div>
                @endif
            </article>
        @endforeach
    </div>
@endif
