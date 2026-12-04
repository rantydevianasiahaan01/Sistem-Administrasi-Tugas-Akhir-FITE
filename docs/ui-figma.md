# Penyesuaian UI Modul 1 dengan Figma "figma-proyek"

Sumber desain: Figma `figma-proyek` › halaman **PROTIPE DAN DESAIN** (layar M·, D·, K·, B·).
Branch: `feat/m1-ui-figma` (dasar: `main` @ 5ffd40c, PR #45).

## Yang berubah

| Bagian | Berkas | Mengikuti Figma |
|---|---|---|
| Token warna, bayangan | `resources/css/app.css` | Latar #F6F7F9, teks #111827/#4B5563, border #E5E7EB, input #D1D5DB, menu aktif #EEF5FD/#004C99, bayangan kartu 0 2 4 rgba(15,23,41,.08) |
| Header | `components/modul1/app-header` | 72 px, logo 40×44, judul 2 baris 17/600, tombol menu di tepi sidebar, lonceng 24 px + badge, akun (nama 14/600, identitas #DBEAFE) |
| Sidebar | `components/modul1/sidebar-nav`, `config/modul1.php` (`menu`) | Label peran, item 40 px, sub-menu (Kelompok, Bimbingan, Pengaturan, Seminar & Sidang Dosen), item belum tersedia redup + gembok, bisa diciutkan |
| Layout | `layouts/app`, `layouts/app/sidebar` | Isi maks. 1056 px, 62 px dari sidebar, footer "Sistem Administrasi TA FITE" |
| Komponen | `components/ui/*` | `page-header` (22/600 + garis bawah), `button` (40 px; varian `outline`, `ghost-danger` baru), `badge-status` (palet Figma, prop `tone`), `table`, `alert` (gaya kotak pengingat M01), `card` (baru) |
| Login | `Auth/Views/login` | 00 · Login; label "Nama pengguna"; kartu "Akun uji (khusus demo)" hanya di `APP_ENV=local` |
| Beranda | `Dashboard/Views/beranda/*` | M01/D01/K01/B01: pengingat kata sandi, kartu kelompok, pengumuman, timeline langkah |
| Profil Saya | `Auth/Views/profile/*` | M14: "Informasi akun" 3 kolom, form "Ubah kata sandi" |
| Halaman lain | Grouping, Titles, MasterData, Notifications, Workspace | Gaya kartu, judul bagian 17/600, aksi baris tabel berupa teks (B02/B09) |

Perubahan perilaku kecil:
- `Menu` mendukung item grup (`children`); `ProfileBuilder::menus` (API `/me`) memakai `Menu::flatConfig()` sehingga `menus[]` tetap daftar datar.
- Header tabel Periode tidak lagi hilang kolom aksinya (`array_filter` membuang `''`).
- Tes login: label "Username" → "Nama pengguna".

## Halaman prototipe (tahap 2)

Menu Modul 1 yang fiturnya belum ada kini membuka **halaman prototipe**: tampilan sesuai Figma,
berisi **data contoh**, belum tersimpan ke database, dan diberi label kuning "Prototipe".

- Lokasi: `app/Modules/Modul1/Features/Prototypes/` (`routes/web.php` + `Views/pages/*.blade.php`).
- Nama route = nama route menu (mis. `m1.akun.index`). Route prototipe **hanya** didaftarkan bila
  nama itu belum dipakai fitur asli, jadi begitu fitur asli mendaftarkan route yang sama,
  halaman prototipe otomatis tidak dipakai. Hapus baris/berkasnya bila sudah tidak perlu.
- Dibatasi per peran (`role:*`). Matikan semuanya dengan `MODUL1_PROTOTYPE_PAGES=false`.
- Komponen baru: `ui.tabs`, `ui.pills`, `ui.stepper`, `ui.info-box`, `ui.field`, `ui.prototype-note`.
- Tes: `tests/Features/Modul1/Prototypes/PrototypesTest.php`.

| Peran | Halaman (Figma) | URL |
|---|---|---|
| Semua | Timeline Periode (M15/D16/K24/B15) | `/timeline` |
| Dosen | Kelompok Bimbingan (D03), Anak Penguji (D08), Topik TA (D11) | `/kelompok-bimbingan`, `/anak-penguji`, `/topik-saya` |
| Koordinator TA | Topik Dosen (K04), Penguji (K06), Pengajuan Perubahan (K07), Pemantauan (K08), Validasi MoM & LA (K09), Validasi Dokumen (K10), Template Form (K21) | `/topik-dosen`, `/penguji`, `/pengajuan-perubahan`, `/pemantauan-bimbingan`, `/validasi-mom`, `/validasi-dokumen`, `/template-form` |
| BAAF | SK Pembimbing (B10) | `/sk-pembimbing` |

## Fitur asli: Pengumuman (tahap 3)

`/pengumuman` kini fitur sungguhan (`Features/Announcements`, FR-M00-08, FR-M00-13), tersimpan di
tabel `announcements`, `announcement_study_program`, `announcement_attachments`.

- Koordinator TA & BAAF: **Kelola Pengumuman** (Figma K18/B12): buat, ubah, sematkan, hapus; kategori
  per peran (BAAF: [FITE]/[BAAF]/[Info]; Koordinator: [Koordinator TA]/[Info]); target semua prodi atau
  prodi tertentu (Koordinator hanya prodinya); Exp. Date; lampiran PDF ≤ 10 MB (lewat fitur Files,
  lampiran baru menggantikan yang lama). Hanya pembuat yang boleh mengubah.
- Mahasiswa & Dosen: daftar pengumuman (M12/D13) sesuai prodi, disematkan di atas, cari + filter kategori,
  unduh lampiran (signed URL, hak dicek `AnnouncementFileAccess`).
- Beranda menampilkan 5 pengumuman terbaru lewat kontrak internal `AnnouncementFeed`.
- Kontrak publik `AnnouncementService` (untuk Modul 2) kini memakai implementasi asli `DatabaseAnnouncementService`.
- Kolom `published_place` diisi label pembuat ("BAAF FITE", "Koordinator TA S1IF"); perlu dikonfirmasi tim bila maksudnya lain.
- Belum: notifikasi otomatis ke pembaca saat pengumuman terbit.
- Tes: `tests/Features/Modul1/Announcements/AnnouncementsTest.php`.

## Fitur asli: Kelola Akun (tahap 4)

`/kelola-akun` kini memakai backend UserManagement yang sudah ada (`Livewire\Accounts`, BAAF saja):
buat akun (kata sandi awal acak, tampil sekali, wajib ganti saat login pertama, peran spatie otomatis),
ubah nama/prodi/kelas, nonaktifkan/aktifkan (sesi diakhiri), reset kata sandi dengan verifikasi
identitas (KTM/KTP/kartu pegawai), pemegang akun Koordinator, impor Excel (template, status, unduh
kata sandi awal sekali). Tes: `tests/Features/Modul1/UserManagement/AccountsPageTest.php`.

## Fitur asli: Pendaftaran TA (tahap 5)

- Mahasiswa `/pendaftaran` (Figma M02): draf → isi syarat (nilai, jenis alternatif, bukti PDF/JPG/PNG
  ≤ 5 MB lewat Files) → ajukan; status, hasil cek per syarat, riwayat keputusan; ajukan ulang setelah
  "Perlu perbaikan". Layanan baru `RegistrationSubmissionService`; Koordinator prodi dapat notifikasi.
- Koordinator `/verifikasi-pendaftaran` (K02): antrean per status, cek per syarat (saran otomatis dari
  nilai minimum), keputusan Layak / Perlu perbaikan / Tidak layak lewat `RegistrationVerificationService`.
- BAAF `/pendaftaran-ta` (B03): lintas prodi, hanya melihat.
- Seeder `EligibilityRequirementSeeder`: syarat bawaan (sks ≥ 110, IPK ≥ 2.00, Nilai Perilaku ≥ B,
  TOEFL ITP 475 / IELTS 5.5) untuk periode aktif yang belum punya syarat. Jalankan `php artisan db:seed --class=EligibilityRequirementSeeder`.
- Tes: `tests/Features/Modul1/Registration/RegistrationPagesTest.php`.

## Fitur asli: Konfigurasi Prodi (tahap 6)

`/konfigurasi` (Figma K19, Koordinator TA): tab **Profil prodi** (ProfileService, berversi),
**Tahapan TA** (StageService: tambah, urutkan, aktif/nonaktif, hapus, rantai approval),
**Syarat kelayakan** (komponen `modul1-registration::requirements`: tambah, ubah, aktif/nonaktif,
alternatif, wajib bukti). Tab timeline/dokumen wajib/bobot/skala menyusul bersama fiturnya.
Tes: `tests/Features/Modul1/Configuration/SettingsPageTest.php`.

## Belum dikerjakan

- Menu Modul 2 (Seminar & Sidang, Nilai, Kelulusan, Repositori TA, Laporan, Ekspor, Jadwal) tetap terkunci; milik Kelompok 5.
- Tombol di halaman prototipe belum melakukan apa pun; modal (Buat akun, Tolak, dll.) belum dibuat.
- Konfigurasi Prodi: baru tab "Profil prodi"; tab lain menampilkan keadaan kosong.
- Ikon: memakai Heroicons (Flux), bukan set ikon `⚙ Icons` dari Figma (warna ikon Figma tertanam per keadaan).
- Badge jumlah di sidebar (mis. "Seminar & Sidang 1") belum ada sumber datanya.
- Versi mobile mengikuti tata letak responsif yang sudah ada (bottom nav), belum dicocokkan layar 📱 satu per satu.

## Uji

`php vendor/bin/pest` → 399 tes lolos.
