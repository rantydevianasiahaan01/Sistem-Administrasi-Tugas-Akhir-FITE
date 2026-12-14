<x-layouts::app :title="__('Katalog Komponen')">
    <div class="mx-auto w-full max-w-5xl space-y-10">

        <x-ui.page-header title="Katalog Komponen Modul 1" description="Komponen baku dari design system FITE M1 (T4-25). Pakai komponen ini di semua halaman Modul 1.">
            <x-ui.button variant="secondary" icon="arrow-down-tray">Aksi sekunder</x-ui.button>
            <x-ui.button icon="plus">Aksi utama</x-ui.button>
        </x-ui.page-header>

        {{-- Tombol --}}
        <section class="space-y-3">
            <flux:heading size="lg">Tombol</flux:heading>
            <div class="flex flex-wrap gap-2">
                <x-ui.button>Simpan perubahan</x-ui.button>
                <x-ui.button variant="secondary">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="trash">Hapus</x-ui.button>
                <x-ui.button variant="ghost">Lihat detail</x-ui.button>
                <x-ui.button disabled>Simpan perubahan</x-ui.button>
                <x-ui.button size="sm" variant="secondary">Kecil</x-ui.button>
            </div>
        </section>

        {{-- Input --}}
        <section class="space-y-3">
            <flux:heading size="lg">Input</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input label="NIM" placeholder="11S24001" />
                <flux:input label="Email" type="email" placeholder="nama@students.del.ac.id" />
                <flux:select label="Program studi" placeholder="Pilih prodi">
                    <flux:select.option>Informatika</flux:select.option>
                    <flux:select.option>Sistem Informasi</flux:select.option>
                    <flux:select.option>Teknik Elektro</flux:select.option>
                </flux:select>
                <flux:input label="Judul TA" description="Maksimal 200 karakter." />
                <flux:textarea label="Catatan" rows="3" class="sm:col-span-2" />
            </div>
        </section>

        {{-- Badge status --}}
        <section class="space-y-3">
            <flux:heading size="lg">Badge status</flux:heading>
            <div class="flex flex-wrap gap-2">
                @foreach (['disetujui', 'menunggu', 'dikembalikan', 'dibatalkan', 'menunggu_validasi', 'layak', 'draf', 'nonaktif'] as $s)
                    <x-ui.badge-status :status="$s" />
                @endforeach
            </div>
        </section>

        {{-- Alert --}}
        <section class="space-y-3">
            <flux:heading size="lg">Alert</flux:heading>
            <x-ui.alert variant="info">Periode pendaftaran TA dibuka sampai 14 Desember.</x-ui.alert>
            <x-ui.alert variant="success" heading="Berhasil">Pendaftaran berhasil dikirim.</x-ui.alert>
            <x-ui.alert variant="warning">Kata sandi Anda masih kata sandi awal. Segera ganti.</x-ui.alert>
            <x-ui.alert variant="danger" heading="Gagal mengimpor">Baris 12: NIM sudah terdaftar.</x-ui.alert>
        </section>

        {{-- Tabel --}}
        <section class="space-y-3">
            <flux:heading size="lg">Tabel</flux:heading>
            <x-ui.table :headers="['Nama', 'NIM', 'Prodi', 'Status', '']">
                @foreach ([['Budi Santoso', '11S24001', 'Informatika', 'menunggu'], ['Sari Wulandari', '11S24002', 'Informatika', 'layak'], ['Andi Pratama', '12S24003', 'Sistem Informasi', 'perlu_perbaikan']] as [$nama, $nim, $prodi, $status])
                    <tr>
                        <td class="font-medium">{{ $nama }}</td>
                        <td>{{ $nim }}</td>
                        <td>{{ $prodi }}</td>
                        <td><x-ui.badge-status :status="$status" /></td>
                        <td class="text-end"><x-ui.button size="sm" variant="ghost">Detail</x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>

            <flux:text size="sm">Tabel tanpa data:</flux:text>
            <x-ui.table :headers="['Nama', 'Status']" :empty="true" empty-title="Belum ada pendaftaran" empty-description="Pendaftaran yang dikirim mahasiswa akan muncul di sini." />
        </section>

        {{-- Empty state --}}
        <section class="space-y-3">
            <flux:heading size="lg">Empty state</flux:heading>
            <x-ui.empty-state icon="calendar-days" title="Timeline belum diatur" description="Koordinator TA belum menetapkan timeline untuk periode ini.">
                <x-ui.button>Atur timeline</x-ui.button>
            </x-ui.empty-state>
        </section>

        {{-- Modal --}}
        <section class="space-y-3">
            <flux:heading size="lg">Modal konfirmasi</flux:heading>
            <flux:modal.trigger name="contoh-konfirmasi">
                <x-ui.button variant="danger">Nonaktifkan akun</x-ui.button>
            </flux:modal.trigger>

            <flux:modal name="contoh-konfirmasi" class="max-w-md">
                <div class="space-y-6">
                    <div class="space-y-2">
                        <flux:heading size="lg">Nonaktifkan akun?</flux:heading>
                        <flux:text>Pengguna tidak bisa login sampai akunnya diaktifkan kembali.</flux:text>
                    </div>
                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                            <x-ui.button variant="secondary">Batal</x-ui.button>
                        </flux:modal.close>
                        <x-ui.button variant="danger">Nonaktifkan</x-ui.button>
                    </div>
                </div>
            </flux:modal>
        </section>

    </div>
</x-layouts::app>
