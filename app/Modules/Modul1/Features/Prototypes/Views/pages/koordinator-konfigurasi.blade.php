{{-- PROTOTIPE · Figma K19 · Koordinator TA · Pengaturan · Konfigurasi Prodi (tab Profil prodi). Data contoh. --}}
@php
    $bagian = [
        'Kelompok mahasiswa' => [
            ['Minimum anggota per kelompok', '1', '1 = TA perorangan diizinkan.'],
            ['Maksimum anggota per kelompok', '3', '1–10 (pedoman SI/TE: maks. 3).'],
        ],
        'Kuota dosen pembimbing' => [
            ['Kuota maksimum', '6', '1–20 per dosen per periode.', ['kelompok']],
            ['Yang dihitung', null, null, ['Pembimbing Utama + Pendamping', 'Pembimbing Utama saja']],
            ['Jumlah pembimbing pendamping', '1', '0–2 (0 = hanya Pembimbing Utama).'],
        ],
        'Minimum bimbingan valid' => [
            ['Per fase (TA-I / TA-II)', '8', 'Syarat kesiapan maju tiap fase. 1–30 sesi.'],
            ['Per semester', '10', 'Batas minimal sesi sah dalam satu semester. 1–40 sesi.'],
        ],
        'Pemantauan tidak aktif' => [
            ['N minggu tidak aktif', '2', '1–8 minggu.'],
        ],
        'LA mingguan & kode kelompok' => [
            ['Tenggat LA mingguan', '23:59', 'Format 24 jam, mis. 23:59.', ['Jumat'], true],
            ['Format kode kelompok', 'TA{code}-{period}-{seq:02}', 'Hasil: TAIF-2026/2027-01.'],
        ],
    ];
@endphp
<x-layouts::app title="Konfigurasi Prodi">
    <x-ui.prototype-note />
    <x-ui.page-header title="Konfigurasi Prodi" description="Aturan pedoman prodi yang dipakai seluruh fitur, tanpa mengubah kode program.">
        <x-ui.badge-status status="v" tone="info">Konfigurasi v3</x-ui.badge-status>
    </x-ui.page-header>

    <x-ui.card class="mb-4 flex flex-wrap items-center gap-x-8 gap-y-2 px-4 py-3 text-xs text-fite-text-secondary">
        <span>Prodi <strong class="text-sm text-fite-text">S1IF</strong> (akun Koordinator prodi)</span>
        <span>Periode aktif <strong class="text-sm text-fite-text">2026/2027 Ganjil</strong></span>
        @if (\Illuminate\Support\Facades\Route::has('m1.master.periods'))
            <a href="{{ route('m1.master.periods') }}" wire:navigate class="ms-auto text-sm text-fite-primary">Kelola periode di Master Data</a>
        @endif
    </x-ui.card>

    <div x-data="{ tab: 'profil' }">
        <x-ui.tabs :tabs="['profil' => 'Profil prodi', 'tahapan' => 'Tahapan TA', 'timeline' => 'Timeline kegiatan', 'dokumen' => 'Dokumen wajib', 'syarat' => 'Syarat kelayakan', 'bobot' => 'Bobot penilaian', 'skala' => 'Skala nilai', 'salin' => 'Salin dari periode lalu']" />

        <div x-show="tab === 'profil'" class="space-y-4">
            @foreach ($bagian as $judul => $isian)
                <x-ui.card class="grid gap-6 p-5 lg:grid-cols-[1fr_1fr]">
                    <div class="space-y-4">
                        <h2 class="text-[17px] font-semibold text-fite-text">{{ $judul }}</h2>
                        @foreach ($isian as $f)
                            <div>
                                <p class="mb-2 text-[13px] font-medium text-fite-text">{{ $f[0] }} <span class="text-fite-danger">*</span></p>
                                <div class="flex gap-2">
                                    @if (isset($f[3]) && ($f[4] ?? false))
                                        <x-ui.field :options="$f[3]" class="flex-1" />
                                    @endif
                                    @if ($f[1] !== null)
                                        <x-ui.field :value="$f[1]" class="flex-1" />
                                    @else
                                        <x-ui.field :options="$f[3]" class="flex-1" />
                                    @endif
                                    @if (isset($f[3]) && $f[1] !== null && ! ($f[4] ?? false))
                                        <x-ui.field :options="$f[3]" class="flex-1" />
                                    @endif
                                </div>
                                @if ($f[2]) <p class="mt-1.5 text-xs text-fite-text-secondary">{{ $f[2] }}</p> @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="self-start rounded-lg bg-fite-subtle px-4 py-3 text-xs font-medium text-fite-primary">ⓘ Cara kerja aturan ini</div>
                </x-ui.card>
            @endforeach
            <x-ui.button>Simpan konfigurasi</x-ui.button>
        </div>

        <div x-show="tab !== 'profil'" x-cloak>
            <x-ui.empty-state icon="adjustments-horizontal" title="Tab ini belum dibuat di prototipe" description="Desainnya mengikuti pola tab Profil prodi; isi tab akan dibuat bersama fitur Configuration." />
        </div>
    </div>
</x-layouts::app>
