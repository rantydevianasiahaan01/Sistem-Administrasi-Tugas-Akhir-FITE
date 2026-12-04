{{-- PROTOTIPE · Figma B02 · BAAF · Kelola Akun (tab Daftar akun). Data contoh. --}}
@php
    $akun = [
        ['Nadia Siregar', '11322001', 'Mahasiswa', 'S1IF · 13IF1', true],
        ['Yosua Hutapea', '11322015', 'Mahasiswa', 'S1IF · 13IF1', true],
        ['Benny Lumbantobing', 'nonaktif01', 'Mahasiswa', 'S1IF · 13IF2', false],
        ['Dr. Rosni Panjaitan, M.T.', '0309058701', 'Dosen', 'S1IF', true],
        ['Samuel Pardede, S.T., M.Kom.', '0310078802', 'Dosen', 'S1IF', true],
        ['Dr. Tiur Gultom, M.Sc.', '0312119003', 'Dosen', 'S1IF', true],
        ['Koordinator TA S1IF', 'koor.s1if', 'Koordinator TA', 'S1IF', true],
        ['Koordinator TA S1TE', 'koor.s1te', 'Koordinator TA', 'S1TE', true],
        ['BAAF FITE', 'baaf.fite', 'BAAF', '—', true],
        ['Dr. Arnaldo Sinaga, M.T.', '0305128105', 'Dosen', 'S1IF', true],
        ['Koordinator TA S1SI', 'koor.s1si', 'Koordinator TA', 'S1SI', true],
        ['Ruth Purba', '12322007', 'Mahasiswa', 'S1SI · 12SI1', true],
    ];
@endphp
<x-layouts::app title="Kelola Akun">
    <x-ui.prototype-note />
    <x-ui.page-header title="Kelola Akun" description="Tambah, ubah, nonaktifkan akun, dan reset kata sandi." />

    <div x-data="{ tab: 'daftar' }">
        <x-ui.tabs :tabs="['daftar' => 'Daftar akun', 'akses' => 'Pemegang akun Koordinator', 'impor' => 'Impor akun dari Excel']" />

        <div x-show="tab === 'daftar'">
            <x-ui.card class="mb-4 grid items-end gap-3 p-4 md:grid-cols-[1fr_190px_160px_auto]">
                <x-ui.field label="Cari" placeholder="Username atau nama" />
                <x-ui.field label="Peran" :options="['Semua', 'Mahasiswa', 'Dosen', 'Koordinator TA', 'BAAF']" />
                <x-ui.field label="Prodi" :options="['Semua', 'S1IF', 'S1SI', 'S1TE']" />
                <x-ui.button>+ Buat akun</x-ui.button>
            </x-ui.card>

            <x-ui.table :headers="['Pengguna', 'Peran', 'Prodi · Kelas', 'Status', '']">
                @foreach ($akun as [$nama, $user, $peran, $prodi, $aktif])
                    <tr>
                        <td><p class="font-medium">{{ $nama }}</p><p class="text-xs text-fite-text-secondary">{{ $user }}</p></td>
                        <td>{{ $peran }}</td>
                        <td>{{ $prodi }}</td>
                        <td><x-ui.badge-status :status="$aktif ? 'aktif' : 'nonaktif'" /></td>
                        <td class="whitespace-nowrap">
                            <x-ui.button size="sm" variant="ghost">Ubah</x-ui.button>
                            <x-ui.button size="sm" variant="ghost">Reset sandi</x-ui.button>
                            @if ($aktif)
                                <x-ui.button size="sm" variant="ghost-danger">Nonaktifkan</x-ui.button>
                            @else
                                <x-ui.button size="sm" variant="ghost">Aktifkan</x-ui.button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            <p class="mt-3 text-xs text-fite-text-secondary">Akun dinonaktifkan, tidak dihapus.</p>
        </div>

        <div x-show="tab === 'akses'" x-cloak>
            <x-ui.table :headers="['Akun Koordinator', 'Prodi', 'Pemegang saat ini', 'Sejak', '']">
                @foreach ([['koor.s1if', 'S1IF', 'Hendra Silalahi, S.Kom., M.Sc.', '1 Agu 2026'], ['koor.s1si', 'S1SI', 'Dr. Lestari Sinaga, M.Kom.', '1 Agu 2026'], ['koor.s1te', 'S1TE', 'Dr. Arnaldo Sinaga, M.T.', '1 Agu 2025']] as [$akunK, $prodiK, $pemegang, $sejak])
                    <tr>
                        <td class="font-medium">{{ $akunK }}</td><td>{{ $prodiK }}</td><td>{{ $pemegang }}</td>
                        <td class="text-xs text-fite-text-secondary">{{ $sejak }}</td>
                        <td><x-ui.button size="sm" variant="ghost">Ganti pemegang</x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>
        </div>

        <div x-show="tab === 'impor'" x-cloak>
            <x-ui.card class="p-6">
                <h2 class="text-[17px] font-semibold text-fite-text">Impor akun dari Excel</h2>
                <p class="mt-1 text-sm text-fite-text-secondary">Unggah berkas .xlsx/.csv sesuai template. Kata sandi awal dibuat sistem dan diserahkan langsung oleh BAAF.</p>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <x-ui.button variant="secondary" icon="arrow-down-tray">Unduh template</x-ui.button>
                    <x-ui.button icon="arrow-up-tray">Unggah berkas</x-ui.button>
                    <span class="text-xs text-fite-text-secondary">XLSX/CSV · maks. 500 baris</span>
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts::app>
