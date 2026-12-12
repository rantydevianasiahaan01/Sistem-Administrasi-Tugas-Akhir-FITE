{{-- Halaman Modul 2: Anak Penguji (F08.1 / F12.2) dan Anak Bimbingan (temuan demo 17) memakai tabel yang sama. --}}
@php
    $judul ??= 'Anak Penguji';
    $deskripsi ??= 'Kelompok tempat Anda ditetapkan sebagai penguji oleh Koordinator (Modul 1 › Kelompok › Penguji). Berkas hanya terbuka untuk kelompok yang dijadwalkan untuk Anda.';
    $labelDaftar ??= 'Daftar kelompok penguji';
    $kosongJudul ??= 'Belum ada kelompok yang Anda uji';
    $kosongTeks ??= 'Anda belum ditetapkan sebagai Penguji 1 atau Penguji 2 pada kelompok mana pun untuk periode ini.';
    $warnaPeran ??= 'bg-[#FFFBEB] text-[#92400E]';
@endphp
<div class="mx-auto flex w-full max-w-[1056px] flex-col gap-6 pb-10">
    <div>
        <h1 class="text-2xl font-semibold leading-8 text-fite-text">{{ $judul }}</h1>
        <p class="mt-1 max-w-[840px] text-sm leading-5 text-fite-text-secondary">
            {{ $deskripsi }}
        </p>
    </div>

    <section
        class="rounded-xl border border-fite-border bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04),0_2px_8px_rgba(16,24,40,0.04)] sm:p-6"
        aria-label="{{ $labelDaftar }}"
    >
        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] border-collapse text-left">
                <thead>
                    <tr class="bg-[#F8FAFC]">
                        <th scope="col" class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Kelompok</th>
                        <th scope="col" class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Judul &amp; anggota</th>
                        <th scope="col" class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Peran Anda</th>
                        <th scope="col" class="px-4 py-3 text-xs font-medium text-fite-text-secondary">Jadwal</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-fite-text-secondary">
                            <span class="sr-only">Aksi</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr
                            wire:key="examined-group-{{ $loop->index }}-{{ $row->groupCode }}"
                            class="border-t border-fite-border align-top"
                        >
                            <td class="px-4 py-4 text-sm font-semibold whitespace-nowrap text-fite-text">
                                {{ $row->groupCode }}
                            </td>

                            <td class="max-w-[340px] px-4 py-4">
                                <p class="text-sm leading-5 text-fite-text">{{ $row->title }}</p>
                                <p class="mt-1 text-xs leading-4 text-fite-text-secondary">{{ $row->membersJoined() }}</p>
                            </td>

                            <td class="px-4 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium leading-4 {{ $warnaPeran }}">
                                    {{ $row->roleLabel }}
                                </span>
                            </td>

                            <td class="max-w-[290px] px-4 py-4">
                                <p class="text-sm leading-5 text-fite-text">{{ $row->scheduleText }}</p>
                                <p class="mt-1 text-xs leading-4 text-fite-text-secondary">{{ $row->stageStatusText }}</p>
                            </td>

                            <td class="px-4 py-4 text-right whitespace-nowrap">
                                @if (! $row->isSample && $row->roomUrl !== null)
                                    <a
                                        href="{{ $row->roomUrl }}"
                                        wire:navigate
                                        class="inline-flex h-[34px] items-center justify-center gap-1.5 rounded-lg border border-[#0066CC] bg-white px-3.5 text-xs font-semibold text-[#0066CC] transition-colors hover:bg-fite-tint focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-fite-primary"
                                    >
                                        <span>Buka ruang</span>
                                    </a>
                                @elseif ($row->isSample)
                                    <span class="inline-block max-w-[64px] text-left text-xs leading-4 text-fite-text-secondary">
                                        Data contoh
                                    </span>
                                @else
                                    <span class="text-xs leading-4 text-fite-text-secondary">
                                        Menunggu jadwal
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="border-t border-fite-border">
                            <td colspan="5" class="px-4 py-12 text-center">
                                <div class="mx-auto flex size-11 items-center justify-center rounded-full bg-[#F1F5F9] text-[#64748B]">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                        <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                                    </svg>
                                </div>
                                <p class="mt-3 text-sm font-semibold text-fite-text">{{ $kosongJudul }}</p>
                                <p class="mx-auto mt-1 max-w-md text-xs leading-5 text-fite-text-secondary">
                                    {{ $kosongTeks }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
