{{-- Temuan demo 11: tab Ringkasan Ruang Ujian berisi informasi kelompok dan jadwal. Memakai variabel halaman induk. --}}
@php
    $label = 'text-xs text-fite-text-secondary';
    $nilai = 'mt-0.5 text-sm font-medium text-fite-text';
@endphp

<section class="{{ $kartu }} p-6" aria-labelledby="judul-ringkasan-kelompok">
    <h2 id="judul-ringkasan-kelompok" class="text-lg font-semibold leading-7 text-fite-text">Informasi kelompok</h2>
    <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
        <div>
            <dt class="{{ $label }}">Kode kelompok</dt>
            <dd class="{{ $nilai }}">{{ $group->officialCode }}</dd>
        </div>
        <div>
            <dt class="{{ $label }}">Tahap</dt>
            <dd class="{{ $nilai }}">{{ $room['stageName'] }}</dd>
        </div>
        <div class="sm:col-span-2">
            <dt class="{{ $label }}">Judul</dt>
            <dd class="{{ $nilai }}">{{ $group->currentTitle ?: '—' }}</dd>
        </div>
        <div>
            <dt class="{{ $label }}">Anggota</dt>
            <dd class="mt-0.5">
                <ul class="space-y-0.5 text-sm text-fite-text">
                    @forelse ($ringkasan['anggota'] as $anggota)
                        <li wire:key="ringkasan-anggota-{{ $loop->index }}">{{ $anggota['name'] }}@if ($anggota['detail'] !== '') <span class="text-xs text-fite-text-secondary">· {{ $anggota['detail'] }}</span>@endif</li>
                    @empty
                        <li>—</li>
                    @endforelse
                </ul>
            </dd>
        </div>
        <div>
            <dt class="{{ $label }}">Dosen panitia</dt>
            <dd class="mt-0.5">
                <ul class="space-y-0.5 text-sm text-fite-text">
                    @forelse ($ringkasan['panitia'] as $d)
                        <li wire:key="ringkasan-dosen-{{ $loop->index }}">{{ $d['name'] }} <span class="text-xs text-fite-text-secondary">· {{ $d['role'] }}</span></li>
                    @empty
                        <li>—</li>
                    @endforelse
                </ul>
            </dd>
        </div>
    </dl>
</section>

<section class="{{ $kartu }} p-6" aria-labelledby="judul-ringkasan-jadwal">
    <h2 id="judul-ringkasan-jadwal" class="text-lg font-semibold leading-7 text-fite-text">Jadwal {{ $room['stageName'] }}</h2>
    @if ($daring !== null)
        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="{{ $label }}">Waktu</dt>
                <dd class="{{ $nilai }}">{{ $daring['when'] }}</dd>
            </div>
            <div>
                <dt class="{{ $label }}">Ruang</dt>
                <dd class="{{ $nilai }}">{{ $daring['room'] ?: '—' }}</dd>
            </div>
            @if ($daring['meetingUrl'])
                <div class="sm:col-span-2">
                    <dt class="{{ $label }}">Tautan Zoom</dt>
                    <dd class="mt-0.5 break-all text-sm"><a href="{{ $daring['meetingUrl'] }}" target="_blank" rel="noopener" class="font-medium text-[#0066CC] hover:underline">{{ $daring['meetingUrl'] }}</a></dd>
                </div>
            @endif
        </dl>
    @else
        <p class="mt-2 text-sm text-fite-text-secondary">Jadwal belum diterbitkan BAAF. Tanggal, jam, ruang, dan tautan Zoom tampil di sini setelah jadwal dipublikasikan.</p>
    @endif
</section>
