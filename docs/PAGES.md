# Peta Halaman — Sistem Administrasi TA FITE

Daftar halaman web per peran, sesuai menu sidebar (`config/modul1.php` › `menu`) dan route yang terdaftar
(`php artisan route:list`). URL berbahasa Indonesia; nama route berbahasa Inggris dengan awalan `m1.` (Modul 1,
Kelompok 4) atau `m2.` (Modul 2, Kelompok 5). Halaman bertanda **prototipe** berisi data contoh dari fitur `Prototypes`.
Bila dokumen ini berbeda dengan kode, yang berlaku adalah `php artisan route:list`.

## Akun demo

Dibuat oleh `php artisan db:seed` (data contoh kontrak TAIF-1…TAIF-4) di lingkungan lokal. Kata sandi semua akun: `password`.

| Peran | Username | Nama | Catatan |
|---|---|---|---|
| BAAF | `baaf.fite` | Maya Simanjuntak | Lintas prodi |
| Koordinator TA S1IF | `koordinator.if` | Koordinator TA IF | Prodi Informatika |
| Dosen | `rina.siregar` | Dr. Rina Siregar, S.T., M.T. | Pembimbing 1 TAIF-1, TAIF-2, TAIF-3 |
| Dosen | `andreas.hutabarat` | Andreas Hutabarat, S.T., M.Eng. | Pembimbing 1 TAIF-4, Pembimbing 2 kelompok lain |
| Mahasiswa | `11S22001` | Nadia Siregar | Anggota TAIF-1, pembimbing sudah dipublikasikan |
| Mahasiswa (uji alur) | `11S26100` | — | `php artisan db:seed --class=UjiAlurModul1Seeder`: sudah Layak, berkelompok, berjudul, 1 MoM disetujui |

`DemoUserSeeder` juga membuat akun cadangan `baaf`, `dosen.demo`, `baaf.demo`, dan `11322001` (kata sandi sama).
Login membedakan huruf besar/kecil; NIM mahasiswa ditulis dengan huruf **S kapital**.

## Semua peran

| Halaman | URL | Route |
|---|---|---|
| Login | `/login` | `login` |
| Beranda | `/dashboard` (`/` dan `/beranda` dialihkan ke sini) | `m1.dashboard` |
| Profil Saya | `/profil` | `m1.profile.show` |
| Ubah kata sandi (wajib saat login pertama) | `/profil/kata-sandi` | `m1.profile.password` |
| Notifikasi | `/notifikasi` | `m1.notifications.index` |
| Pengumuman | `/pengumuman`, `/pengumuman/{announcement}` | `m1.announcements.index`, `.show` |
| Timeline periode (tidak di menu; jadwal tahap diatur dari Konfigurasi Prodi › Tahapan TA) | `/timeline` | `m1.timeline.index` |
| Unduh / pratinjau berkas (URL bertanda tangan, 5 menit) | `/file/{file}/unduh`, `/file/{file}/pratinjau` | `m1.files.download`, `.preview` |

## Mahasiswa

| Menu | URL | Route | Modul |
|---|---|---|---|
| Pendaftaran TA | `/pendaftaran`, `/pendaftaran/riwayat` | `m1.registration.form`, `.history` | 1 |
| Kelompok TA (sub-menu: Ringkasan, Usulan Judul, Bimbingan & MoM, LA Mingguan, Dokumen, Pengajuan Perubahan) | `/kelompok-saya` → ruang kelompok | `m1.kelompok.index` | 1 |
| Seminar & Sidang › Ringkasan Asesmen | `/ringkasan-asesmen` | `m2.overview` | 2 |
| › Pengajuan Seminar/Sidang | `/pengajuan-seminar-sidang` | `m2.submissions.index` | 2 |
| › Jadwal | `/jadwal-sidang` | `m2.schedules.index` | 2 |
| › Revisi | `/revisi` | `m2.revisions.index` | 2 |
| Nilai & Kelulusan › Nilai / Artefak Akhir / Kelulusan & Surat | `/nilai-saya`, `/artefak-akhir`, `/kelulusan-saya` | `m2.final-grades.mine`, `m2.artifacts.mine`, `m2.graduation.mine` | 2 |
| Pengumuman | `/pengumuman` | `m1.announcements.index` | 1 |

### Ruang kelompok (`/kelompok/{group}`)

Dibuka oleh anggota, Pembimbing 1/2, Koordinator prodi, dan Penguji (terbatas). Fitur terbuka bertahap:
ruang **a** (baru dibentuk), **b** (judul diajukan), **c** (pembimbing dipublikasikan).

| Fitur | URL | Route |
|---|---|---|
| Ringkasan | `/kelompok/{group}` | `m1.groups.workspace` |
| Usulan Judul | `/kelompok/{group}/judul` | `m1.groups.title` |
| Template form (MoM, LA, SPM Sempro; juga diunduh dari tab Dokumen) | `/kelompok/{group}/template` | `m1.groups.templates` |
| Bimbingan & MoM (jadwal, MoM, progres bimbingan valid) | `/kelompok/{group}/jadwal`, `/kelompok/{group}/mom` | `m1.groups.sessions`, `m1.groups.moms` |
| Laporan Kegiatan (LA) mingguan | `/kelompok/{group}/la`, `/la/{weeklyReport}` | `m1.groups.weekly-reports`, `.show` |
| Dokumen | `/kelompok/{group}/dokumen`, `/dokumen/{documentSubmission}` | `m1.groups.documents`, `.show` |
| Similarity (Turnitin & GenAI) | `/kelompok/{group}/similarity` | `m1.groups.similarity` |
| Kesiapan maju (+ unduh SPM Sempro) | `/kelompok/{group}/kesiapan` | `m1.groups.readiness` |
| Pengajuan Perubahan | `/kelompok/{group}/perubahan` | `m1.groups.changes` |

## Dosen

| Menu | URL | Route | Modul |
|---|---|---|---|
| Usulan Judul (ambil/tolak usulan di prodinya) | `/usulan-judul` | `m1.title-proposals.index` | 1 |
| Kelompok Bimbingan | `/anak-bimbingan` | `m1.lecturer.supervised` | 1 |
| Anak penguji Modul 1 (baca saja; tidak di menu, menu memakai Anak Penguji Modul 2) | `/anak-penguji` | `m1.lecturer.examined` | 1 |
| Seminar & Sidang › Ringkasan Asesmen | `/ringkasan-asesmen` | `m2.overview` | 2 |
| › Persetujuan (Persetujuan Revisi dibuka dari Ruang Ujian dan notifikasi) | `/persetujuan-pembimbing`, `/persetujuan-revisi` | `m2.submissions.approvals`, `m2.revisions.approvals` | 2 |
| › Anak Penguji / Anak Bimbingan | `/asesmen/anak-penguji`, `/asesmen/anak-bimbingan` | `m2.examination.index`, `m2.supervision.index` | 2 |
| › Jadwal | `/jadwal-sidang` | `m2.schedules.index` | 2 |
| Topik TA | `/topik-saya` | `m1.topik.index` | 1 |
| Pengumuman | `/pengumuman` | `m1.announcements.index` | 1 |

Pembimbing Utama menyetujui atau mengembalikan MoM dan LA dari ruang kelompok; Beranda Dosen menampilkan tabel
*Perlu persetujuan Anda* dengan tautan langsung.

## Koordinator TA (akun khusus per prodi)

| Menu | URL | Route | Modul |
|---|---|---|---|
| Pendaftaran (verifikasi kelayakan) | `/verifikasi-kelayakan`, `/{registration}` | `m1.registrations.queue`, `.show` | 1 |
| Kelompok › Pemetaan Kelompok | `/kelompok`, `/kelompok/buat` | `m1.groups.index`, `.create` | 1 |
| › Topik Dosen | `/topik-dosen` | `m1.topik-dosen.index` | 1 |
| › Pembimbing (tab: perlu validasi, siap publikasi, terbit, menunggu dosen) | `/penetapan-pembimbing` | `m1.supervisors.validation` | 1 |
| › Penguji (belum ditetapkan, draf, dipublikasikan) | `/penetapan-penguji` | `m1.examiners.index` | 1 |
| › Pengajuan Perubahan | `/pengajuan-perubahan` | `m1.perubahan.index` | 1 |
| Bimbingan › Pemantauan | `/pemantauan-bimbingan` | `m1.monitoring.index` | 1 |
| › Validasi MoM | `/validasi-mom` | `m1.validasi-mom.index` | 1 |
| › Validasi LA Mingguan (termasuk feedback LA terenkripsi) | `/validasi-la` | `m1.validasi-la.index` | 1 |
| › Validasi Dokumen (Turnitin & GenAI) | `/validasi-dokumen` | `m1.validasi-dokumen.index` | 1 |
| Seminar & Sidang › Ringkasan / Approval Pengajuan / Penjadwalan | `/ringkasan-asesmen`, `/pengajuan-sidang`, `/jadwal-sidang` | `m2.overview`, `m2.submissions.queue`, `m2.schedules.index` | 2 |
| Nilai › Nilai Akhir / Kunci Nilai | `/nilai-akhir`, `/kunci-nilai` | `m2.final-grades.index`, `m2.score-locks.index` | 2 |
| Laporan › Monitoring & Statistik / Ekspor Rekap | `/laporan`, `/ekspor` | `m2.reports`, `m2.exports.index` | 2 |
| Pengumuman (kelola) | `/kelola/pengumuman` | `m1.announcements.manage` | 1 |
| Pengaturan › Konfigurasi Prodi | `/konfigurasi` | `m1.konfigurasi.index` | 1 |
| › Periode | `/master/periode` | `m1.master.periods` | 1 |
| › Komponen Penilaian / Skala Nilai | `/konfigurasi/penilaian`, `/konfigurasi/skala-nilai` | `m1.config.assessment.home`, `m1.config.grade-scale.home` | 1 |
| (dari Konfigurasi Prodi) Template Form | `/konfigurasi/template-form` | `m1.config.form-templates.home` | 1 |
| (dari Konfigurasi Prodi) Dokumen wajib, Syarat kelayakan | `/konfigurasi/dokumen-wajib`, `/konfigurasi/syarat-kelayakan` | `m1.config.required-documents.home`, `m1.config.eligibility.home` | 1 |

Halaman konfigurasi tanpa parameter adalah pemilih prodi/periode; halaman isinya
`/konfigurasi/{studyProgram}/{period}/<bagian>`.

## BAAF

| Menu | URL | Route | Modul |
|---|---|---|---|
| Akun Pengguna (buat, impor Excel, reset sandi, nonaktifkan; terbaru di atas) | `/kelola-akun` | `m1.akun.index` | 1 |
| › Template impor, kata sandi awal hasil impor | `/kelola-akun/template-impor`, `/kelola-akun/impor/{userImport}/kata-sandi` | `m1.akun.import-template`, `m1.akun.import-credentials` | 1 |
| Pendaftaran (lihat saja) | `/verifikasi-kelayakan` | `m1.registrations.queue` | 1 |
| Seminar & Sidang › Ringkasan / Ruang & Tautan Zoom | `/ringkasan-asesmen`, `/jadwal-sidang` | `m2.overview`, `m2.schedules.index` | 2 |
| Kelulusan › Verifikasi Artefak / Penerbitan Surat | `/kelulusan`, `/kelulusan/surat` | `m2.graduation.index`, `m2.graduation.letters` | 2 |
| Ruangan | `/master/ruangan` | `m1.master.rooms` | 1 |
| Ekspor › Rekap & Jadwal | `/ekspor` | `m2.exports.index` | 2 |
| Pengumuman (kelola) | `/kelola/pengumuman` | `m1.announcements.manage` | 1 |

## Halaman prototipe yang masih aktif

`/revisi-saya`, `/pemantauan/revisi`, dan `/jadwal-sidang/{assessmentSchedule}/nilai` (semuanya Modul 2). Repositori TA dan
Arsip Digital sudah dilepas. Prototipe otomatis tidak dipakai lagi begitu Kelompok 5 mendaftarkan route
dengan nama yang sama. Matikan semuanya dengan `MODUL1_PROTOTYPE_PAGES=false`.
