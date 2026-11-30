{{-- Kartu "Kelompok TA Saya" (Mahasiswa) --}}
<section class="rounded-xl border border-fite-border bg-white p-6 shadow-[0_4px_8px_rgba(26,43,77,0.06)]">
    <div class="flex items-start justify-between gap-4">
        <h2 class="text-lg font-semibold text-fite-text">Kelompok TA Saya</h2>
        <span class="rounded-full bg-fite-tint px-2.5 py-1 text-xs font-medium text-fite-primary">{{ $kelompok['ruang'] }}</span>
    </div>

    <p class="mt-3 text-xs font-semibold text-fite-primary">{{ $kelompok['kode'] }}</p>
    <p class="mt-2 text-lg font-semibold text-fite-text">{{ $kelompok['judul'] }}</p>

    <div class="mt-3 space-y-2 text-sm text-fite-text">
        <p class="font-medium">Anggota · {{ count($kelompok['anggota']) }} mahasiswa</p>
        @foreach ($kelompok['anggota'] as $a)
            <p>{{ $a['nama'] }} · {{ $a['nim'] }}@if ($a['ketua']) · Ketua @endif</p>
        @endforeach
    </div>

    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
        <div>
            <dt class="text-xs text-fite-text-secondary">Pembimbing Utama</dt>
            <dd class="mt-1 text-fite-text">{{ $kelompok['pembimbing_utama'] }}</dd>
        </div>
        <div>
            <dt class="text-xs text-fite-text-secondary">Pembimbing Pendamping</dt>
            <dd class="mt-1 text-fite-text">{{ $kelompok['pembimbing_pendamping'] }}</dd>
        </div>
    </dl>

    <x-ui.button class="mt-5 w-full" :href="Route::has('modul1.kelompok.index') ? route('modul1.kelompok.index') : '#'" :disabled="! Route::has('modul1.kelompok.index')">
        Buka Ruang Kelompok
    </x-ui.button>
</section>
