{{--
    Sidebar desktop per jenis akun.
    Figma "figma-proyek" > Sidebar (M01 Mahasiswa, D01 Dosen, K01 Koordinator TA, B01 BAAF):
    lebar 260 px, label peran 14/600 di atas, item 40 px radius 8 px, ikon 20 px,
    aktif = latar #EEF5FD + teks #004C99 600, biasa = #374151, belum tersedia = #9CA3AF + gembok.
    Item grup membuka sub-menu (chevron 16 px). State ciut (`ciut`) dipegang x-data di <body>.
--}}
@php
    $role = \App\Shared\Navigation\CurrentRole::for(auth()->user());
    $roleLabel = config("modul1.roles.$role", ucfirst($role));
    // Dosen yang hanya pembimbing / hanya penguji (diatur BAAF di Akun Pengguna) ditampilkan dengan peran spesifiknya.
    if ($role === 'dosen' && auth()->user() !== null) {
        $roleLabel = match (true) {
            auth()->user()->can_supervise && ! auth()->user()->can_examine => 'Dosen Pembimbing',
            ! auth()->user()->can_supervise && auth()->user()->can_examine => 'Dosen Penguji',
            default => $roleLabel,
        };
    }
    $items = \App\Shared\Navigation\Menu::for($role);

    $rowBase = 'flex h-10 w-full items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary';
    $rowActive = 'bg-fite-nav-active font-semibold text-fite-primary-dark';
    $rowIdle = 'text-fite-nav hover:bg-fite-bg';
    $rowLocked = 'cursor-not-allowed text-fite-muted';
    // Lencana angka merah (HTML v6 sidebar), mis. "Pendaftaran 2".
    $lencana = 'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#DC2626] px-1.5 text-[11px] font-semibold leading-none text-white';
@endphp

<nav
    :class="ciut && 'w-[72px]!'"
    aria-label="Menu {{ $roleLabel }}"
    {{ $attributes->class('flex w-[260px] flex-col gap-1 bg-white px-3 pt-[18px] pb-6 transition-[width] duration-200') }}
>
    <p x-show="!ciut" class="mb-2 truncate px-2 text-sm font-semibold leading-[17px] text-fite-text">{{ $roleLabel }}</p>

    @foreach ($items as $item)
        @if ($item['children'] && ($item['locked_reason'] ?? null) !== 'kelompok')
            {{-- Item grup (grup yang seluruh submenunya terkunci tampil sebagai satu baris terkunci) --}}
            <div x-data="{ buka: @js($item['current']) }">
                <button
                    type="button"
                    x-on:click="ciut ? (ciut = false, buka = true) : (buka = !buka)"
                    :aria-expanded="buka.toString()"
                    title="{{ $item['label'] }}"
                    @class([
                        $rowBase,
                        'font-semibold text-fite-primary-dark hover:bg-fite-bg' => $item['current'],
                        $rowIdle => ! $item['current'] && $item['ready'],
                        $rowLocked => ! $item['ready'],
                    ])
                    :class="ciut && 'justify-center px-0'"
                >
                    <flux:icon :name="$item['icon']" variant="outline" class="size-5 shrink-0" />
                    <span x-show="!ciut" class="min-w-0 flex-1 truncate text-start">{{ $item['label'] }}</span>
                    @if (($item['count'] ?? 0) > 0)
                        <span x-show="!ciut" class="{{ $lencana }}" aria-label="{{ $item['count'] }} perlu tindakan">{{ $item['count'] }}</span>
                    @endif
                    <flux:icon.chevron-down x-show="!ciut" variant="micro" class="size-4 shrink-0 transition-transform" ::class="buka && 'rotate-180'" />
                </button>

                <div x-show="buka && !ciut" x-collapse class="mt-1 flex flex-col gap-1 ps-8">
                    @foreach ($item['children'] as $child)
                        <a
                            href="{{ $child['href'] }}"
                            @if ($child['ready']) wire:navigate @else aria-disabled="true" tabindex="-1" @endif
                            @if ($child['current']) aria-current="page" @endif
                            @class([
                                'flex h-9 items-center gap-2 rounded-lg px-3 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-fite-primary',
                                $rowActive => $child['current'],
                                $rowIdle => ! $child['current'] && $child['ready'],
                                'pointer-events-none '.$rowLocked => ! $child['ready'],
                            ])
                        >
                            <span class="min-w-0 flex-1 truncate">{{ $child['label'] }}</span>
                            @if ($child['ready'] && ($child['count'] ?? 0) > 0)
                                <span class="{{ $lencana }}" aria-label="{{ $child['count'] }} perlu tindakan">{{ $child['count'] }}</span>
                            @endif
                            @unless ($child['ready'])
                                <flux:icon.lock-closed variant="micro" class="size-4 shrink-0" />
                            @endunless
                        </a>
                    @endforeach
                </div>
            </div>
        @else
            <a
                href="{{ $item['href'] }}"
                @if ($item['ready']) wire:navigate @else aria-disabled="true" tabindex="-1" @endif
                @if ($item['current']) aria-current="page" @endif
                title="{{ $item['label'] }}{{ $item['ready'] ? '' : ' (belum tersedia)' }}"
                @class([
                    $rowBase,
                    $rowActive => $item['current'],
                    $rowIdle => ! $item['current'] && $item['ready'],
                    'pointer-events-none '.$rowLocked => ! $item['ready'],
                ])
                :class="ciut && 'justify-center px-0'"
            >
                <flux:icon :name="$item['icon']" variant="outline" class="size-5 shrink-0" />
                <span x-show="!ciut" class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                @if ($item['ready'] && ($item['count'] ?? 0) > 0)
                    <span x-show="!ciut" class="{{ $lencana }}" aria-label="{{ $item['count'] }} perlu tindakan">{{ $item['count'] }}</span>
                @endif
                @unless ($item['ready'])
                    <flux:icon.lock-closed x-show="!ciut" variant="micro" class="size-4 shrink-0" />
                @endunless
            </a>
        @endif
    @endforeach

    {{-- Figma GABUNGAN M-01: catatan menu mahasiswa yang masih terkunci --}}
    @if ($items->contains(fn ($i) => ($i['locked_reason'] ?? null) === 'kelompok'))
        <p x-show="!ciut" class="mt-4 flex gap-1.5 px-2 text-[11px] leading-4 text-fite-text-secondary">
            <flux:icon.lock-closed variant="micro" class="mt-px size-3.5 shrink-0" />
            Tersedia setelah status Layak dan dipetakan ke kelompok
        </p>
    @endif
</nav>
