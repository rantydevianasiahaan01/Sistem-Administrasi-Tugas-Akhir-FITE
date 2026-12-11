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

## Tahap 7: gabung dengan main (PR #46–#51) dan semua menu terbuka

**Gabung main.** Tim Modul 1 menggabungkan Pengumuman (#46), Dokumen wajib + Template form (#47),
Pendaftaran TA (#50), serta Anak bimbingan/penguji (#51). Untuk fitur yang tumpang tindih, versi
`main` yang dipakai; versi tahap 3 dan 5 di branch ini dihapus:
- Pengumuman: `m1.announcements.index` (/pengumuman), `m1.announcements.manage` (/kelola/pengumuman).
- Pendaftaran: `m1.registration.form` (/pendaftaran), `m1.registrations.queue` (/verifikasi-kelayakan,
  Koordinator memutuskan, BAAF melihat), syarat kelayakan `m1.config.eligibility.home`.
- Dosen: `m1.lecturer.supervised` (/anak-bimbingan), `m1.lecturer.examined` (/anak-penguji; menu hanya
  tampil bila ada penugasan penguji).
- Konfigurasi: `/konfigurasi` (tahap 6) tetap; tab "Syarat · Dokumen · Template" menautkan ke halaman
  syarat kelayakan, dokumen wajib, dan template form dari main.
- `Menu::for()` menggabungkan grup/anak (tahap 1) dengan kunci `can` dari main (berlaku juga untuk anak).
- Skema: main menambah migrasi `20261204000009-m00-pengumuman-draf` (published_at boleh NULL).

**Menu Modul 2 terbuka.** Halaman prototipe (data contoh) untuk semua menu Modul 2, didaftarkan oleh
`Features/Prototypes` dengan nama dan URL dari `docs/Rancangan_Route_API_Modul1_Modul2_v3.md`
(Halaman web M06–M12). File Modul 2 milik Kelompok 5 tidak disentuh; begitu Kelompok 5 mendaftarkan
nama route yang sama, prototipe otomatis tidak dipakai.

| Nama route | URL | Peran |
|---|---|---|
| `m2.submissions.queue` | /pengajuan-sidang | Dosen, Koordinator, BAAF |
| `m2.examiners.index` | /penetapan-penguji | Koordinator |
| `m2.schedules.index` | /jadwal-sidang | Semua (mahasiswa: alur Seminar & Sidang kelompoknya) |
| `m2.sessions.scores` | /jadwal-sidang/{id}/nilai | Dosen, Koordinator |
| `m2.revisions.overdue` | /pemantauan/revisi | Koordinator |
| `m2.final-grades.index` | /nilai-akhir | Koordinator, BAAF |
| `m2.final-grades.mine` | /nilai-saya | Mahasiswa |
| `m2.graduation.index` | /kelulusan | Koordinator, BAAF |
| `m2.repository` | /repositori | Semua |
| `m2.reports` | /laporan | Koordinator, BAAF |
| `m2.exports.index` | /ekspor | BAAF (usulan; belum ada di rancangan route) |

Tes: `PrototypesTest` memeriksa setiap halaman dan bahwa sidebar keempat peran tidak punya menu terkunci.

## Tahap 8: identitas visual, mode gelap, halaman error

- **Logo IT Del** `public/images/logo-del.png` (512 px, 36 KB), dibuat dari logo resmi beresolusi
  lebih tinggi; menggantikan `logo-del.svg` lama (hasil trace Figma yang pecah). Komponen
  `<x-modul1.logo class="h-11" />` cukup diberi tinggi; lebar mengikuti rasio.
- **Favicon & ikon aplikasi**: `favicon.ico` (16/32/48), `favicon-32.png`, `apple-touch-icon.png`,
  `images/icon-192.png`, `images/icon-512.png`, `site.webmanifest`, `theme-color` #0066CC.
- **Mode gelap**: tombol bulan/matahari di header dan pilihan Tampilan (Terang/Gelap/Sistem) di
  menu akun. Pilihan disimpan di localStorage `fite.tema`; bawaan terang. Skrip di
  `resources/views/partials/tema.blade.php` (dijalankan di `<head>` agar tidak berkedip; tetap
  berlaku saat `wire:navigate`). Palet gelap menimpa token `fite-*` di `resources/css/app.css`,
  sehingga halaman tim yang memakai token ikut gelap; warna hex yang ditulis langsung di view
  (status kuning/merah/hijau/biru, `bg-white`) disesuaikan di blok yang sama.
- **Ikon menu** lebih sesuai isi: Pendaftaran (clipboard-document-check), Kelompok (user-group),
  Seminar & Sidang (presentation-chart-bar), Bimbingan (chat-bubble-left-right), Repositori
  (building-library), Usulan Judul (pencil-square), Laporan (document-chart-bar), Pengaturan
  (cog-6-tooth), Kelola Akun (identification), Master Data (circle-stack), SK (document-check).
- **Halaman error bermerek** `resources/views/errors/` (403, 404, 419, 429, 500, 503) dengan logo,
  pesan berbahasa Indonesia, tombol "Kembali ke Beranda".
- Penanda prototipe kini "Prototipe tampilan · data contoh, belum tersimpan ke database" (ikon mata).
- Login: kartu "Akun uji (khusus demo)" dihapus.
- Tes: `tests/Features/Modul1/Tampilan/TampilanTest.php`.

## Tahap 9: revisi Figma "PERUBAHAN · HTML v6" (layar BAAF B01–B21)

Halaman Figma baru `PERUBAHAN · HTML v6` hanya mengubah layar BAAF (Mahasiswa, Dosen, Koordinator, Login tetap).
- **Menu BAAF**: "Kelola Akun" → "Akun Pengguna"; "Master Data" dihapus (milik Koordinator TA); submenu
  Seminar & Sidang (Ringkasan Asesmen · Ruang & Tautan Zoom), Kelulusan (Verifikasi Artefak · Penerbitan
  Surat · Arsip Digital), Ekspor (Ekspor Rekap & Jadwal). Ikon menu semua peran kembali ke ikon Figma.
  Subjudul akun BAAF di header: "Biro Administrasi Akademik FITE".
- **B01 Beranda BAAF**: "Beranda · BAAF", kartu Akun mahasiswa · Akun dosen · Akun nonaktif · Pendaftaran
  masuk (FITE), kartu "Seminar, Sidang & Kelulusan · perlu tindakan". Ringkasan prodi dan "ruangan aktif"
  tidak lagi tampil (data API `programs`/`cards` tetap ada). Kontrak `RegistrationQueueReader::submittedCount()`.
- **B02 Akun Pengguna**: tab "Pemegang akun Koordinator" dihapus; filter Cari · Peran · Prodi; ubah/buat
  akun lewat modal (B02_02) dengan catatan "Peran akun tetap (BR-16). Koordinator TA memakai akun khusus terpisah."
- **B03 Pendaftaran**: label status "Menunggu Verifikasi", "Perlu Perbaikan", "Tidak Layak".
- **B09 Ruangan**: deskripsi baru, kolom "Nama", kapasitas angka saja, kotak cari dihapus.
- **Modul 2 BAAF (prototipe)**: Ringkasan Asesmen (`m2.overview`, /ringkasan-asesmen), Ruang & Tautan Zoom
  per tahap (`m2.schedules.index` untuk BAAF), Verifikasi Artefak per tahap (`m2.graduation.index` untuk BAAF),
  Penerbitan Surat (`m2.graduation.letters`, /kelulusan/surat), Arsip Digital (`m2.graduation.archive`,
  /kelulusan/arsip), Ekspor Rekap & Jadwal (`m2.exports.index`). Nama route baru = usulan untuk Kelompok 5.
- BAAF tidak memverifikasi berkas pengajuan seminar/sidang dan tidak melihat nilai: `/pengajuan-sidang` dan
  `/nilai-akhir` hanya untuk Dosen/Koordinator. Alur pengajuan: Pembimbing (Siap Maju) → Koordinator → BAAF (ruang/Zoom).
- Komponen baru `<x-ui.panel-table>` (kartu berjudul + tabel dengan baris kosong).

## Tahap 10: layar Koordinator TA disamakan dengan Figma K01–K42

Revisi HTML v6 tidak mengubah layar Koordinator, tetapi beberapa layar Koordinator di "PROTIPE DAN DESAIN"
belum diikuti sebelumnya:
- **Menu Koordinator** (K01): Kelompok (Pemetaan · Topik Dosen · Pembimbing · Penguji · Pengajuan Perubahan),
  Bimbingan (Pemantauan · Validasi MoM & LA MoM · Validasi Dokumen), Seminar & Sidang (Ringkasan Asesmen ·
  Approval Pengajuan · Penjadwalan), Nilai (Nilai Akhir · Kunci Nilai), Laporan (Monitoring & Statistik ·
  Ekspor Rekap), Pengaturan (Konfigurasi Prodi · Periode · Template Form). Syarat kelayakan & dokumen wajib
  tetap dibuka dari tab Konfigurasi Prodi.
- **Header Koordinator**: penanda "S1IF · 2026/2027 Ganjil" (`CurrentRole::periodeKoordinator`) dan subjudul
  "Pemegang: <dosen>" dari `coordinator_account_holders`.
- **Prototipe Modul 2 Koordinator**: Dashboard/Ringkasan (K11, `m2.overview`), Approval Pengajuan per tahap
  (K12, K26–K28, `m2.submissions.queue`), Penjadwalan per tahap (K13, K29–K31, `m2.schedules.index`), Nilai Akhir
  (K14) + pratinjau kelompok (K32–K42, usulan `m2.final-grades.show` /nilai-akhir/{kelompok}), Kunci Nilai (K15,
  usulan `m2.score-locks.index`), Monitoring & Statistik (K16, `m2.reports`), Ekspor Rekap & Nilai (K17,
  `m2.exports.index`). Data contoh di `Features/Prototypes/Data/kelompok-contoh.php`.
- Route prototipe bisa memetakan peran → view (`pages/m2-per-peran`), karena satu URL punya layar berbeda
  untuk Koordinator, BAAF, dan peran lain.
- Catatan: Figma K12 menulis "lolos verifikasi BAAF", sedangkan revisi B04 menyatakan berkas pengajuan tidak
  diverifikasi BAAF; prototipe mengikuti revisi terbaru.

## Tahap 11: Pendaftaran mahasiswa & Beranda Koordinator (Figma GABUNGAN), pratinjau berkas

- **Pendaftaran TA** (Figma GABUNGAN M-01a–M-01h), view `registration-form` ditulis ulang; logika Livewire tim tetap:
  langkah Daftar · Verifikasi · Layak · Dipetakan, "Data mahasiswa · hanya baca", kartu syarat 2 kolom dengan status
  (Belum lengkap · Lengkap · Perlu Perbaikan · Terkunci), unggah bukti tarik-&-lepas, "Pernyataan dan pengajuan"
  (Kirim aktif setelah lengkap + dicentang). Status menunggu/layak/tidak layak → "Status & Riwayat Kelayakan".
  Formulir tampil sejak awal; draf dibuat otomatis saat Simpan Draf/Kirim pertama (`RegistrationForm::registration()`).
- **Menu mahasiswa**: Kelompok TA, Seminar & Sidang, Nilai & Kelulusan terkunci sampai mahasiswa masuk kelompok
  (`'requires' => 'kelompok'`, `Menu::sudahBerkelompok()` lewat `GroupAccessGate::summariesFor`), dengan catatan
  "Tersedia setelah status Layak dan dipetakan ke kelompok". Header: "NIM … · Peserta TA 2026/2027".
- **Beranda Koordinator** (Figma K01/K-00): "Beranda · Koordinator TA S1IF", "Perlu tindakan Anda" (8 tindakan)
  dan "Seminar & Sidang · perlu tindakan"; tombol biru bila ada angka. Kontrak
  `RegistrationQueueReader::pendingStudentNames()`.
- **Pratinjau berkas tidak mengunduh**: `file-link` mode pratinjau membuka jendela di halaman (PDF di iframe, gambar
  sebagai gambar) dengan tombol Unduh terpisah; `FileDownloadController::preview` mengirim PNG/JPG/PDF `inline`.

## Belum dikerjakan

- Halaman Modul 2 masih prototipe (data contoh); fitur aslinya dikerjakan Kelompok 5.
- Tombol di halaman prototipe belum melakukan apa pun; modal (Buat akun, Tolak, dll.) belum dibuat.
- Konfigurasi Prodi: baru tab "Profil prodi"; tab lain menampilkan keadaan kosong.
- Ikon: memakai Heroicons (Flux), bukan set ikon `⚙ Icons` dari Figma (warna ikon Figma tertanam per keadaan).
- Badge jumlah di sidebar (mis. "Seminar & Sidang 1") belum ada sumber datanya.
- Versi mobile mengikuti tata letak responsif yang sudah ada (bottom nav), belum dicocokkan layar 📱 satu per satu.

## Uji

`php vendor/bin/pest` → 481 tes lolos (setelah merge main #54).

## Tahap 12 · Penyelarasan dengan Prototipe HTML v6 (Mahasiswa & Dosen)

Sumber: `Prototipe_Interaktif_Terintegrasi_Modul_1_dan_2_SistemAdministrasiTA_FITE_v6.html`.

- **Menu Mahasiswa**: *Seminar & Sidang* (Ringkasan Asesmen, Pengajuan Seminar/Sidang, Jadwal, Revisi) dan
  *Nilai & Kelulusan* (Nilai, Artefak Akhir, Kelulusan & Surat) kini berupa grup. Sebelum mahasiswa masuk kelompok,
  grup tampil sebagai satu baris terkunci (`Menu` memberi `locked_reason=kelompok` bila semua submenu terkunci).
- **Menu Dosen**: *Seminar & Sidang* berisi Ringkasan Asesmen, Persetujuan, Anak Penguji (hanya bila ada penugasan),
  Anak Bimbingan, Jadwal.
- **Halaman prototipe Modul 2 baru** (`Features/Prototypes/Views/pages`):
  `m2-mhs-dash`, `m2-mhs-ajuan`, `m2-mhs-jadwal`, `m2-mhs-revisi`, `m2-mhs-artefak`, `m2-mhs-lulus`, `m2-nilai-saya` (diperbarui),
  `m2-dsn-dash`, `m2-dsn-persetujuan` (tab tahap + sub-tab Layak/Siap Maju · Revisi · Artefak Akhir), `m2-dsn-bimbingan`, `m2-dsn-jadwal`.
- **Rute usulan** (didaftarkan hanya bila Kelompok 5 belum membuatnya): `m2.submissions.index` `/pengajuan-seminar-sidang` (kini halaman asli F06.1 Kelompok 5),
  `m2.revisions.mine` `/revisi-saya`, `m2.artifacts.mine` `/artefak-akhir`, `m2.graduation.mine` `/kelulusan-saya`,
  `m2.supervision.index` `/asesmen/anak-bimbingan`. `m2.overview` dan `m2.schedules.index` kini punya tampilan per peran untuk
  Mahasiswa dan Dosen.
- Belum diubah: submenu *Kelompok TA* mahasiswa (Usulan Judul, Bimbingan & MoM, Dokumen, Pengajuan Perubahan, Topik Dosen) karena
  rute aslinya belum dibuka untuk mahasiswa; isinya tetap di ruang kelompok (`/kelompok-saya`).

## Tahap 13 · Pendaftaran, Verifikasi, Beranda Koordinator, Pemetaan Kelompok (HTML v6 + Figma K01–K03, K-01b/c, M02)

- **Pendaftaran TA (M02):** judul kartu 18 px, kartu syarat bertanda merah bila *Perlu Perbaikan*, petunjuk nilai
  ("120 memenuhi minimum 110."), item belum lengkap berupa tautan ke kartunya, tombol 280/200/160 px. Tampilan status:
  4 kartu (Status, Diajukan, Diputuskan oleh, Tanggal keputusan), alert berwarna sesuai status, "Hasil cek per syarat",
  dan "Riwayat keputusan" (garis waktu, terbaru di atas, item ditandai).
- **Antrean Verifikasi Pendaftaran (K02):** satu daftar semua status (menunggu di atas), kolom Mahasiswa · NIM · Diajukan ·
  Status · Aksi ("Verifikasi" / "Pratinjau"), saring status + cari.
- **Detail Verifikasi (K-01b/K-01c):** tiap syarat ditandai *Memenuhi / Tidak Memenuhi* (mulai belum diperiksa), kartu
  "Tetapkan hasil" dengan **Terima** (semua Memenuhi) dan **Perlu Perbaikan** (modal "Kembalikan untuk perbaikan",
  catatan wajib; item Tidak Memenuhi otomatis ditandai perlu diganti). Komponen: `VerificationShow::terima()` / `kembalikan()`.
- **Pratinjau bukti (ikon mata):** `file-link variant="tautan"` → "Pratinjau · Unduh". PDF dirender **PDF.js** (disertakan di `public/vendor/pdfjs`, tanpa paket npm)
  lewat `resources/js/pratinjau-pdf.js` di jendela pratinjau, jadi tidak pernah terunduh otomatis walau
  browser diatur "unduh PDF". Gambar tampil sebagai `<img>`.
- **Beranda Koordinator (K01):** deskripsi aksi menyebut kelompok/dosen ("TAIF-4 dipilih …", "TAIF-2 siap dipublikasikan"),
  bagian Pengumuman bergaya v6 (label [Kategori] · Disematkan · Lampiran PDF, tombol "Lihat Semua").
- **Lencana menu:** `MenuBadgeSource` (Shared) diimplementasikan `Dashboard\Services\MenuBadgeCounter`;
  item config `badge` → Koordinator: Pendaftaran, Kelompok › Pembimbing; Dosen: Usulan Judul; Mahasiswa: Pendaftaran TA
  (Perlu Perbaikan). Grup menjumlahkan lencana anaknya.
- **Pemetaan Kelompok (K03):** alur 5 langkah, "Daftar kelompok (n)", anggota + n/maks, status, usulan judul,
  aksi Pratinjau/Buka ruang · Ubah · Hapus (modal konfirmasi), "Publikasikan pembimbing" bila judul disetujui.
  **Buat/Ubah kelompok** sekarang modal K03_01/K03_03 (nomor TAIF-n, kode resmi otomatis, anggota n/maks, cari).
  Kelompok baru berstatus **Draf** (`ta_groups.group_published_at` NULL, migrasi 029, 12 Des 2026) dan belum terlihat
  anggotanya; tombol **Publikasikan** (modal konfirmasi, `POST /groups/{group}/publish`) membuka menu Kelompok TA
  dan mengirim notifikasi `group_published` ke anggota.
- **Kunci fitur mahasiswa:** halaman Seminar & Sidang serta Nilai & Kelulusan memakai middleware
  `EnsureStudentGrouped` → halaman "Menu terkunci" (403) sampai Layak **dan** dipetakan ke kelompok. Beranda mahasiswa
  menampilkan kartu sesuai status pendaftaran (Langkah pertama / Menunggu Verifikasi / Perlu Perbaikan / Layak – menunggu
  pemetaan) + kartu "Seminar & Sidang · Terkunci".
- Lain-lain: waktu usulan judul kini WIB, label tahap penilaian berbahasa Indonesia, identitas header mahasiswa demo
  "NIM … · Peserta TA <periode>".

## Tahap 14 — Kontrak Modul 1 asli untuk gerbang pengajuan (finalisasi)

- **Masalah:** halaman *Pengajuan Seminar/Sidang* (Modul 2) error 500 "Kelompok dengan id N tidak ditemukan"
  untuk kelompok yang dibentuk lewat alur asli, karena `ReadinessService`, `DocumentReader`, dan `ProgressReader`
  masih memakai Fake (hanya mengenal kelompok contoh id 1–4).
- **Perbaikan:** implementasi asli berbasis database, diikat di `bindings.php` fitur masing-masing:
  - `Documents/Services/DatabaseDocumentReader` — checklist dokumen wajib tahap (dokumen `per_student` dipecah per anggota),
    status dari `document_submissions`, hasil Turnitin/GenAI dari `similarity_checks`.
  - `Readiness/Services/DatabaseReadinessService` — syarat maju: pembimbing dipublikasikan, MoM disetujui ≥ `min_guidance`,
    dokumen tahap disetujui, similarity lulus validasi Koordinator; alasan belum siap dikembalikan sebagai `Reason`.
  - `Monitoring/Services/DatabaseProgressReader` — kemajuan kelompok untuk mahasiswa/dosen/koordinator + kalender
    (jadwal bimbingan terkonfirmasi dan jendela timeline).
- Label "Prototipe tampilan · data contoh…" dihilangkan; halaman prototipe tampil polos.
- Tes: `tests/Features/Modul1/Readiness/KesiapanMajuTest.php`. Seluruh suite: 537 lulus.
- Penelusuran semua tautan menu dan isi halaman untuk tiap peran (mahasiswa, dosen, koordinator, BAAF): tanpa 404/500.

## Tahap 15 — Sinkron main (PR #69–#72)

- `sidebar-nav` dan `app-header` milik Modul 1 tetap memakai versi berbasis `config/modul1.php` (gembok + lencana);
  fitur baru dari sidebar Kelompok 5 dipindahkan ke konfigurasi:
  - Mahasiswa › Seminar & Sidang › **Revisi** → halaman asli `/revisi` (`m2.revisions.index`, F09.2) + lencana `revisi`.
  - Dosen › Seminar & Sidang › **Persetujuan Pembimbing** → `/persetujuan-pembimbing` (`m2.submissions.approvals`, F06.3)
    + lencana `persetujuan` (`SubmissionService::supervisorPendingCount`).
- Halaman asli Modul 2 di menu mahasiswa ber-`requires=kelompok` ikut digembok `EnsureStudentGrouped`
  (dipasang pada objek rute dari Prototypes/routes, tanpa mengubah file Modul 2).
- Seluruh suite: 586 lulus.

## Tahap 16 — Sinkron main (PR #73–#82) dan siap PR

- Menu dosen **Persetujuan Revisi** (`/persetujuan-revisi`, F09.3) + lencana `revisi_dosen`
  (`RevisionWorkspace::pendingCountFor`); lencana Revisi mahasiswa kini dari `RevisionWorkspace::needsUploadForGroup` (PostgreSQL).
- `DatabaseSeeder` memuat seeder demo Modul 2 (revisi, ruang ujian) setelah seeder Modul 1.
- `ContractSampleSeederTest`: penguji yang ditambahkan `Modul2RevisionDemoSeeder` ke kelompok contoh dikeluarkan sebelum
  dibandingkan dengan Fake.
- Commit lama di remote (0dc2c13, versi awal UI) dicatat sebagai sudah digabung; isinya tercakup versi ini.
- Seluruh suite: 655 lulus.
