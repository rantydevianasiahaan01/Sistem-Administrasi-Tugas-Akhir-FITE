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
        {{-- 13 Des 2026: keputusan berupa dua kartu berikon; catatan dan tombol menyesuaikan keputusan. --}}
        @php($revisi = $decision === 'revision_needed')
        <section class="overflow-hidden rounded-xl border border-fite-border bg-white" aria-labelledby="judul-review">
            <div class="border-b border-fite-divider px-5 py-4">
                <h2 id="judul-review" class="text-base font-semibold text-fite-heading">Keputusan pembimbing</h2>
                <p class="mt-0.5 text-[13px] text-fite-text-secondary">Periksa berkas di atas, lalu pilih keputusan.</p>
            </div>
            <div class="space-y-4 p-5">
                <div class="grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Keputusan review">
                    @foreach ([
                        'approved' => ['check-circle', 'Setujui', 'Dokumen sesuai dan dilanjutkan ke tahap berikutnya.', 'border-[#16A34A] bg-[#F0FDF4] ring-1 ring-[#16A34A]', 'text-[#16A34A]'],
                        'revision_needed' => ['arrow-uturn-left', 'Perlu revisi', 'Dikembalikan ke kelompok dengan catatan perbaikan.', 'border-[#D97706] bg-[#FFFBEB] ring-1 ring-[#D97706]', 'text-[#D97706]'],
                    ] as $nilai => [$ikon, $judul, $ket, $aktif, $warnaIkon])
                        <label wire:key="keputusan-{{ $nilai }}" @class(['flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition', $aktif => $decision === $nilai, 'border-fite-border hover:border-fite-primary/40 hover:bg-fite-subtle' => $decision !== $nilai])>
                            <input type="radio" wire:model.live="decision" value="{{ $nilai }}" class="sr-only">
                            <span @class(['flex size-9 shrink-0 items-center justify-center rounded-full bg-white shadow-sm', $warnaIkon => $decision === $nilai, 'text-fite-text-secondary' => $decision !== $nilai])>
                                <flux:icon :icon="$ikon" variant="mini" class="size-5" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-fite-text">{{ $judul }}</span>
                                <span class="mt-0.5 block text-[13px] text-fite-text-secondary">{{ $ket }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <div>
                    <flux:textarea wire:model="comment" :label="$revisi ? 'Catatan perbaikan (wajib)' : 'Catatan untuk kelompok (opsional)'" rows="3"
                        :placeholder="$revisi ? 'Contoh: Lengkapi Bab 3 dengan rancangan pengujian.' : 'Contoh: Sudah baik, lanjutkan ke tahap berikutnya.'" />
                    @error('comment') <p class="mt-1 text-sm text-fite-danger">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-fite-divider pt-4">
                    <p class="text-xs text-fite-text-secondary">Keputusan dan catatan terlihat oleh kelompok.</p>
                    <x-ui.button :variant="$revisi ? 'secondary' : 'success'" :icon="$revisi ? 'arrow-uturn-left' : 'check'" wire:loading.attr="disabled" wire:target="review" wire:click="review">
                        {{ $revisi ? 'Kembalikan untuk revisi' : 'Setujui dokumen' }}
                    </x-ui.button>
                </div>
            </div>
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
