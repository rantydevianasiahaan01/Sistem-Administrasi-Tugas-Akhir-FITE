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
    <div class="rounded-xl border border-fite-border bg-white p-5 shadow-fite-card">
        <p class="font-semibold text-fite-text">MoM tervalidasi (rujukan)</p>
        <p class="mt-1 text-[13px]">{{ $approvedMom->isNotEmpty() ? $approvedMom->map(fn ($m) => $m->code().' ('.TanggalWib::pendek($m->meeting_date).')')->join(' · ') : 'Belum ada MoM disetujui.' }}</p>
    </div>
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        @foreach ($phases as $ph)
            @foreach ($students as $st)
                @php($f = $forms->first(fn ($x) => $x->phase === $ph && $x->student_id === $st->studentId))
                <article class="rounded-xl border border-fite-border bg-white p-5 shadow-fite-card" wire:key="form-{{ $ph }}-{{ $st->studentId }}">
                    <div class="flex justify-between gap-2">
                        <div>
                            <p class="font-semibold text-fite-text">Formulir bimbingan {{ GuidanceForm::phaseLabel($ph) }}</p>
                            <p class="text-xs text-fite-text-secondary">{{ $st->name }} · {{ $st->username }}</p>
                        </div>
                        @include('modul1-guidance::partials.status', ['s' => $f ? ($f->status === 'pending' ? 'form_pending' : $f->status) : 'not_uploaded'])
                    </div>
                    @if ($f)
                        <div class="mt-3 rounded-lg border border-fite-border px-3 py-2">
                            <livewire:modul1-files::file-link :file-id="$f->file_id" variant="tautan" :preview="true" :key="'gf-'.$f->id.'-'.$f->file_id" />
                            <p class="text-xs text-fite-text-secondary">{{ TanggalWib::singkat($f->updated_at) }}</p>
                        </div>
                        @if ($f->status === 'approved')<p class="mt-2 text-xs text-[#166534]">Disetujui Koordinator TA · {{ TanggalWib::singkat($f->validated_at) }}</p>@endif
                        @if ($f->revision_note)<div class="mt-3 rounded-lg bg-[#FFF1F2] px-3 py-2 text-[13px] text-[#9F1239]"><b>Catatan Koordinator:</b> {{ $f->revision_note }}</div>@endif
                    @endif
                    @if ($actor->isStudent() && (! $f || $f->status === 'revision_requested'))
                        <x-ui.button class="mt-4" wire:loading.attr="disabled" wire:target="bukaUnggah" wire:click="bukaUnggah('{{ $ph }}')">{{ $f ? 'Unggah ulang' : 'Unggah formulir' }}</x-ui.button>
                    @endif
                    @if ($actor->isCoordinator() && $f?->status === 'pending')
                        <div class="mt-4 flex gap-3">
                            <x-ui.button variant="success" wire:loading.attr="disabled" wire:target="setujui" wire:click="setujui({{ $f->id }})" wire:confirm="Setujui formulir? Nama dan waktu Anda tercatat (bukan tanda tangan digital).">Setujui</x-ui.button>
                            <x-ui.button variant="secondary" wire:loading.attr="disabled" wire:target="bukaRevisi" wire:click="bukaRevisi({{ $f->id }})">Minta revisi</x-ui.button>
                        </div>
                    @endif
                </article>
            @endforeach
        @endforeach
    </div>
@endif
