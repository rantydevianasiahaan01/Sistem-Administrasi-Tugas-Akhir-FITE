{{-- Lonceng notifikasi (FR-M00-07 AC1). Polling 30 detik; berhenti saat tab tidak terlihat.
     12 Des 2026: ikon berwarna per jenis, judul dan isi maks. dua baris (tidak terpotong satu baris), satu keterangan
     waktu relatif (tanggal lengkap di title), jumlah belum dibaca di kepala, daftar dapat digulir. --}}
@php
    $ikon = function (string $tipe): array {
        return match (true) {
            str_contains($tipe, 'announcement') => ['megaphone', 'bg-[#EDE9FE] text-[#5B21B6]'],
            str_contains($tipe, 'returned') || str_contains($tipe, 'revision') || str_contains($tipe, 'reject') || str_contains($tipe, 'cancel') => ['arrow-uturn-left', 'bg-[#FEE2E2] text-[#B91C1C]'],
            str_contains($tipe, 'reminder') || str_contains($tipe, 'inactiv') => ['clock', 'bg-[#FEF3C7] text-[#92400E]'],
            str_contains($tipe, 'schedule') || str_contains($tipe, 'invitation') || str_contains($tipe, 'session') => ['calendar-days', 'bg-[#E6F0FB] text-fite-primary'],
            str_contains($tipe, 'approved') || str_contains($tipe, 'validated') || str_contains($tipe, 'passed') || str_contains($tipe, 'published') => ['check-circle', 'bg-[#DCFCE7] text-[#166534]'],
            str_starts_with($tipe, 'la_') || str_starts_with($tipe, 'mom_') || str_contains($tipe, 'document') || str_contains($tipe, 'feedback') => ['document-text', 'bg-[#E6F0FB] text-fite-primary'],
            default => ['bell', 'bg-fite-subtle text-fite-text-secondary'],
        };
    };
@endphp
<div wire:poll.30s.visible>
    <flux:dropdown position="bottom" align="end">
        {{-- Figma: tombol 32 px, ikon lonceng 24 px, badge merah 18 px di pojok kanan atas --}}
        <button type="button" class="relative flex size-8 items-center justify-center rounded-md hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white"
            aria-label="Notifikasi{{ $unread ? ", $unread belum dibaca" : '' }}">
            <flux:icon.bell variant="outline" class="size-6" />
            @if ($unread > 0)
                <span class="absolute -top-1 left-5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-fite-danger px-1 text-[10px] font-bold leading-none text-white" data-testid="bell-count">{{ $unread > 9 ? '9+' : $unread }}</span>
            @endif
        </button>
        <flux:menu class="w-[22rem] max-w-[calc(100vw-1.5rem)] p-0!">
            <div class="flex items-center justify-between gap-3 px-4 py-3">
                <span class="flex items-center gap-2 text-[15px] font-semibold text-fite-text">
                    Notifikasi
                    @if ($unread > 0)<span class="rounded-full bg-[#FEE2E2] px-2 py-0.5 text-[11px] font-semibold text-[#B91C1C]">{{ $unread }} baru</span>@endif
                </span>
                @if ($unread > 0)
                    <button type="button" wire:click="markAllRead" class="text-[13px] font-medium text-fite-primary hover:underline">Tandai semua dibaca</button>
                @endif
            </div>
            <div class="max-h-[min(70vh,28rem)] divide-y divide-fite-divider overflow-y-auto border-t border-fite-divider">
                @forelse ($items as $n)
                    @php([$nama, $warna] = $ikon((string) ($n->data['type'] ?? $n->type ?? '')))
                    <button type="button" wire:key="bell-{{ $n->id }}" wire:click="open('{{ $n->id }}')"
                        @class(['flex w-full items-start gap-3 px-4 py-3 text-start transition-colors hover:bg-fite-subtle', 'bg-[#F5F9FF]' => ! $n->read_at])>
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full {{ $warna }}" aria-hidden="true">
                            <flux:icon :icon="$nama" variant="micro" class="size-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span @class(['line-clamp-2 block text-[13.5px] leading-snug text-fite-text', 'font-semibold' => ! $n->read_at, 'font-medium' => $n->read_at])>{{ $n->data['title'] ?? '' }}</span>
                            @if (! empty($n->data['body']))
                                <span class="mt-0.5 line-clamp-2 block text-[13px] leading-snug text-fite-text-secondary">{{ $n->data['body'] }}</span>
                            @endif
                            <x-ui.waktu :at="$n->created_at" :absolut="false" class="mt-1 block text-xs text-fite-muted" />
                        </span>
                        @if (! $n->read_at)
                            <span class="mt-1.5 size-2 shrink-0 rounded-full bg-fite-primary" aria-label="Belum dibaca"></span>
                        @endif
                    </button>
                @empty
                    <div class="flex flex-col items-center gap-2 px-4 py-8 text-center text-sm text-fite-text-secondary">
                        <flux:icon.bell-slash variant="outline" class="size-6 text-fite-muted" aria-hidden="true" />
                        Belum ada notifikasi.
                    </div>
                @endforelse
            </div>
            <a href="{{ route('m1.notifications.index') }}" wire:navigate class="block border-t border-fite-divider px-4 py-2.5 text-center text-sm font-medium text-fite-primary hover:bg-fite-subtle">Lihat semua notifikasi</a>
        </flux:menu>
    </flux:dropdown>
</div>
