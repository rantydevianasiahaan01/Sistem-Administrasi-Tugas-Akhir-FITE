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

## Belum dikerjakan (di luar cakupan / perlu fitur dulu)

- Halaman yang fiturnya belum ada di `main` tetap terkunci di sidebar: Pendaftaran, Kelola Akun (B02, sedang dikerjakan di `feat/m1-kelola-akun-ui`), Pengumuman, Bimbingan/MoM/LA, Dokumen, Konfigurasi, Template Form, Laporan, dan seluruh layar Modul 2.
- Ikon: memakai Heroicons (Flux), bukan set ikon `⚙ Icons` dari Figma (warna ikon Figma tertanam per keadaan).
- Badge jumlah di sidebar (mis. "Seminar & Sidang 1") belum ada sumber datanya.
- Versi mobile mengikuti tata letak responsif yang sudah ada (bottom nav), belum dicocokkan layar 📱 satu per satu.

## Uji

`php vendor/bin/pest` → 362 tes lolos.
