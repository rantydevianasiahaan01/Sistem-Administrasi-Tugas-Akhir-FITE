<div class="space-y-6">
    {{-- 13 Des 2026: jejak navigasi "Dokumen › <nama>" (sebelumnya "Kembali ke dokumen", ambigu karena tab Dokumen sedang aktif). --}}
    <div>
        <nav class="flex items-center gap-1.5 text-[13px]" aria-label="Jejak navigasi">
            <a href="{{ route('m1.groups.documents', $groupId) }}" wire:navigate class="font-medium text-fite-primary hover:underline">Daftar dokumen</a>
            <flux:icon.chevron-right variant="micro" class="size-4 text-fite-text-secondary" aria-hidden="true" />
            <span class="text-fite-text-secondary" aria-current="page">{{ $d['name'] }}</span>
        </nav>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <h2 class="text-[17px] font-semibold leading-[21px] text-fite-heading">{{ $d['name'] }}</h2>
            <x-ui.badge-status status="x" dot :tone="['approved' => 'success', 'revision_needed' => 'danger', 'pending_review' => 'warning', 'pending_coordinator' => 'warning'][$d['status']] ?? 'neutral'">{{ $d['status_label'] }}</x-ui.badge-status>
        </div>
        @if ($d['student'])<p class="mt-1 text-[13px] text-fite-text-secondary">{{ $d['student']['name'] }}</p>@endif
    </div>

    @if ($notice)
        <x-ui.alert variant="success">{{ $notice }}</x-ui.alert>
    @endif
    @if ($problem)
        <x-ui.alert variant="danger">{{ $problem }}</x-ui.alert>
    @endif

    <section class="flex flex-wrap items-center gap-3 rounded-xl border border-fite-border bg-white p-5">
        <flux:icon.document-text variant="outline" class="size-6 text-fite-primary" />
        <div class="min-w-0 flex-1 text-sm">
            <p class="truncate font-medium text-fite-text">{{ $d['file']['original_name'] ?? 'Belum ada berkas' }}</p>
            @if ($d['file'] && $d['file']['size'])
                <p class="text-xs text-fite-text-secondary">{{ \App\Shared\Support\UkuranBerkas::format($d['file']['size']) }} · diperbarui {{ \App\Shared\Support\TanggalWib::tanggalWaktu($d['updated_at']) }}</p>
            @endif
        </div>
        @if ($d['file'])
            <livewire:modul1-files::file-link :file-id="$d['file']['id']" label="Pratinjau" :preview="true" wire:key="sp-{{ $d['file']['id'] }}" />
            <livewire:modul1-files::file-link :file-id="$d['file']['id']" label="Unduh" wire:key="sd-{{ $d['file']['id'] }}" />
        @endif
    </section>

    @if ($canReview)
        <section class="space-y-4 rounded-xl border border-fite-border bg-white p-5">
            <h2 class="text-base font-semibold text-fite-text">Review pembimbing</h2>
            <flux:radio.group wire:model.live="decision">
                <flux:radio value="approved" label="Setujui" />
                <flux:radio value="revision_needed" label="Perlu revisi" />
            </flux:radio.group>
            <flux:textarea wire:model="comment" :label="$decision === 'revision_needed' ? 'Komentar (wajib)' : 'Komentar (opsional)'" rows="3" />
            @error('comment') <p class="text-sm text-fite-danger">{{ $message }}</p> @enderror
            <x-ui.button wire:loading.attr="disabled" wire:target="review" wire:click="review">Simpan review</x-ui.button>
        </section>
    @endif

    @if ($canSeeReviews)
        <section class="rounded-xl border border-fite-border bg-white p-5">
            <h2 class="text-base font-semibold text-fite-text">Riwayat review</h2>
            @if (empty($d['reviews']))
                <p class="mt-2 text-sm text-fite-text-secondary">Belum ada review.</p>
            @else
                <ol class="mt-3 space-y-3 border-s border-fite-border ps-4">
                    @foreach (array_reverse($d['reviews']) as $r)
                        <li class="text-sm">
                            <p class="font-medium">{{ $r['decision_label'] }} · {{ $r['reviewer']['name'] ?? '' }}</p>
                            <p class="text-xs text-fite-text-secondary">{{ \App\Shared\Support\TanggalWib::tanggalWaktu($r['reviewed_at']) }}</p>
                            @if ($r['comment']) <p class="mt-1">{{ $r['comment'] }}</p> @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    @endif
</div>
