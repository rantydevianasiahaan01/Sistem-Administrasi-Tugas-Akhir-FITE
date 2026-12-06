# PRD — Modul 2: Asesmen, Penilaian, dan Kelulusan

> **Sistem Administrasi Tugas Akhir FITE (Paperless)** · Kelompok 5 (Tim B), APPL 2026
> **Versi:** 2.1 (5 Desember 2026, penyelarasan dengan desain Figma) · **Status:** draf, ditinjau PM Kelompok 5
> **Acuan:** Pembagian Modul TA — Modul 2 (baru), Product Backlog Modul 2 Kelompok 5 (baru, PB-B01–PB-B67), User Story Modul 2 M06–M12 v2.0, Use Case Diagram Modul 2 M06–M12 v2.0, Use Case Scenario Modul 2 M06–M12 v2.0. Dokumen turunan: [ERD Modul 2 v2.1](ERD-modul2.md), [Build Plan](build-plan-kel5.md), [Build Tracker](build-tracker-kel5.md). SRS, Use Case, User Story, dan Class Diagram belum memuat perubahan versi 2.1 (diperbarui lewat PB-B30).

## Daftar Isi

1. [Ringkasan Produk](#1-ringkasan-produk)
2. [Pengguna](#2-pengguna)
3. [Lingkup](#3-lingkup)
4. [Alur Utama](#4-alur-utama)
5. [Kebutuhan Fitur](#5-kebutuhan-fitur)
6. [Aturan Bisnis](#6-aturan-bisnis)
7. [Kebutuhan Non-Fungsional](#7-kebutuhan-non-fungsional)
8. [Teknis dan Integrasi](#8-teknis-dan-integrasi)
9. [Rencana Rilis](#9-rencana-rilis)
10. [Asumsi, Risiko, dan Keputusan Terbuka](#10-asumsi-risiko-dan-keputusan-terbuka)
11. [Glosarium](#11-glosarium)
12. [Riwayat Perubahan](#12-riwayat-perubahan)

---

## 1. Ringkasan Produk

Modul 2 mendigitalkan proses Tugas Akhir setelah bimbingan di Modul 1: pengajuan seminar/sidang, penjadwalan, pelaksanaan dan penilaian, revisi, nilai akhir, artefak akhir, sampai Surat Keterangan Lulus dan status siap yudisium. Empat kegiatan asesmen memakai satu alur: **Seminar Proposal** dan **Sidang TA-I** (fase TA-I), **Seminar Hasil** dan **Sidang TA-II** (fase TA-II).

| Atribut | Nilai |
|---|---|
| Pemilik produk | Kelompok 5 (Tim B) |
| Lingkup | M06–M12: 41 fitur (35 Must, 6 Should), 144 story point (124 SP Must, 20 SP Should) |
| Pengguna | Mahasiswa, Dosen Pembimbing (Pembimbing 1 sekaligus Ketua Sidang), Dosen Penguji, Koordinator TA per prodi, BAAF |
| Aktor sistem | Sistem (gate, hitung nilai, rekap, konversi, daftar revisi, pengingat, peringatan dini) |
| Prodi | S1IF (acuan); S1SI dan S1TE lewat konfigurasi Modul 1 |
| Platform | Web responsif (desktop, tablet, ponsel), Bahasa Indonesia |
| Kode | `app/Modules/Modul2/Features/*` |


### 1.0 Perubahan versi 2.0 (pembagian modul baru)

Versi 1.1 disusun dari prototipe v7 dan SRS rev7. Setelah validasi ulang pembagian modul (PB-B17), lingkup Modul 2 berubah dari 43 fitur (37 Must, 6 Should, 167 SP) menjadi 42 fitur (35 Must, 7 Should, 147 SP). Nomor fitur mengikuti dokumen Pembagian Modul baru dan nomor use case mengikuti User Story v2.0 (UC-01–UC-42).

Versi 2.1 menyelaraskan daftar hadir (F08.2), lembar masukan (F08.3), berita acara (F08.6), serta tenggat dan tanggapan revisi (M09) dengan desain Figma yang disepakati tim, dan menghapus F09.5; lingkup menjadi 41 fitur (35 Must, 6 Should, 144 SP). Tabel di bawah membandingkan versi 1.1 dengan versi yang berlaku sekarang.

| Area | Versi 1.1 | Versi 2.x |
|---|---|---|
| Tanda tangan digital (F00.9) | Rekap Nilai dan STMS bertanda tangan digital, verifikasi QR publik | Dihapus dari lingkup Modul 2 |
| Kunci nilai | Kunci dengan hash SHA-256 (F08.8 lama) | F08.9: nilai terkunci setelah dikirim, buka kunci hanya oleh Koordinator dengan alasan; tanpa hash |
| Riwayat sesi dan sesi ulang (F06.8 v7) | Sesi Gagal tersimpan, Koordinator membuka sesi ulang | Tidak ada di pembagian modul baru. Keputusan Tidak Lulus Dengan Seminar Ulang mengarahkan mahasiswa mengajukan ulang kegiatan yang sama (F06.1); riwayat pengajuan tetap tersimpan (F06.5, F06.6) |
| Gate (F06.2) | Enam butir termasuk penguji ditetapkan dan jendela timeline | Tiga syarat dari API F05.9: dokumen lengkap, similarity lolos, bimbingan cukup |
| Alur approval | Rantai dari konfigurasi; langkah BAAF dapat diaktifkan per prodi | Gate → Dosen Pembimbing → Koordinator TA (F06.4); tidak ada verifikasi BAAF |
| Penjadwalan | Koordinator menetapkan tanggal dan sesi; deteksi bentrok (F07.2 lama) | Koordinator menyusun hari dan jam (F07.1); BAAF menetapkan ruangan atau tautan daring (F07.2) dan mempublikasikan (F07.3); deteksi bentrok dihapus |
| Penjadwalan ulang (F07.4) | Koordinator dan BAAF | BAAF (Should) |
| Daftar hadir (F08.2) | Ketua Sidang (Pembimbing 1), formulir berversi | Pembimbing 1 (Ketua Sidang) mengunggah pindaian templat yang sudah diisi (2.1) |
| Lembar masukan (F08.3) | Lembar feedback per poin, poin wajib revisi | Lembar masukan per kelompok beserta file feedback yang menjadi sumber daftar revisi |
| Penilaian proses pengujian | Tidak ada | F08.8 baru: penguji menilai proses pengujian dengan rubrik konfigurasi |
| Berita acara (F08.6) | Empat kategori keputusan, saran sistem, konfirmasi empat dosen | Tiga kategori (Lulus Tanpa Perbaikan, Lulus Dengan Perbaikan, Tidak Lulus Dengan Seminar Ulang) ditetapkan Pembimbing 1 (Ketua Sidang); berita acara diunggah dari templat dan dikonfirmasi Pembimbing 2 serta penguji (2.1) |
| Revisi (M09) | Tanggapan per poin; tenggat dari Ketua Sidang; eskalasi ke Koordinator | Tanggapan per lembar masukan dan catatan umum opsional; tenggat ditetapkan dan dapat diubah Ketua Sidang; eskalasi ke Ketua Sidang; tanpa alur perpanjangan (2.1) |
| Nilai akhir (M10) | Finalisasi dengan hash dan Rekap Nilai bertanda tangan | Finalisasi dan publikasi oleh Koordinator; ekspor nilai hanya Koordinator; sanggahan nilai (F10.6, Should) kembali masuk lingkup |
| Artefak dan surat (M11) | Pembimbing → verifikasi BAAF → STMS/SKL; arsip ke Perpustakaan/BAA | Pembimbing menyetujui, lalu BAAF menerbitkan STMS (F11.3) dan SKL (F11.4); verifikasi BAAF dan arsip perpustakaan dihapus |
| Laporan (F12.4) | Koordinator dan BAAF, termasuk jadwal dan nilai | BAAF mengekspor rekap TA dan SK tanpa nilai |
| Publik | Halaman verifikasi QR dan repositori tanpa login | Tidak ada pengguna publik; repositori (F11.5, Should) untuk pengguna yang login |
| Hak akses Koordinator (v7) | BAAF memberi hak akses Koordinator ke akun Dosen/Admin SDI/BAA | Tidak tercantum di pembagian modul baru; dicatat sebagai keputusan terbuka bersama Kelompok 4 (Bab 10) |


### 1.1 Masalah

- Administrasi seminar/sidang memakai banyak formulir kertas yang harus ditandatangani bergantian (Formulir Siap Maju, Lembar Kelayakan, daftar hadir, lembar masukan, Formulir Revisi/Perbaikan).
- Status pengajuan, jadwal, dan revisi sulit dipantau mahasiswa, dosen, dan Koordinator.
- Nilai direkap manual di Excel sehingga rawan salah hitung dan sulit ditelusuri.
- Surat kelulusan disusun satu per satu oleh BAAF.

### 1.2 Tujuan dan Ukuran Keberhasilan

| Tujuan | Cara | Ukuran |
|---|---|---|
| Tanpa kertas | Persetujuan Layak/Siap Maju, approval Koordinator, lembar masukan, konfirmasi berita acara, dan approval revisi dilakukan di sistem; daftar hadir dan berita acara diisi dari templat lalu diarsipkan sebagai unggahan; STMS dan SKL dibuat sebagai PDF bernomor dari data (F00.8 Modul 1). | 0 formulir kertas pada satu siklus TA penuh (uji end-to-end PB-B58). |
| Hanya kelompok layak yang maju | Gate otomatis membaca API kesiapan maju Modul 1 (F05.9) sebelum pengajuan masuk antrean. | 100% pengajuan yang gagal satu syarat ditolak di gate dengan daftar syarat yang kurang (uji skenario F06.2). |
| Jadwal jelas bagi semua pihak | Koordinator menyusun hari dan jam, BAAF menetapkan ruangan atau tautan lalu mempublikasikan undangan. | Setiap jadwal terbit memuat hari, jam, dan ruangan atau tautan; undangan diterima mahasiswa, pembimbing, dan penguji (uji F07.3). |
| Penilaian objektif dan dapat ditelusuri | Rubrik dari konfigurasi, hitung otomatis sesuai bobot penilai, rincian asal angka tersimpan. | Selisih 0 antara hitungan sistem dan lembar Excel Koordinator untuk data uji. |
| Nilai tidak berubah diam-diam | Nilai terkunci setelah dikirim; buka kunci hanya oleh Koordinator dengan alasan yang tercatat. | Penilai tidak dapat mengubah nilai terkunci; setiap pembukaan kunci punya alasan di riwayat (demo keamanan PB-B59). |
| Revisi tuntas tepat waktu | Daftar revisi dari file feedback, pengingat tenggat, eskalasi ke Ketua Sidang. | Setiap revisi lewat tenggat memicu eskalasi ke Ketua Sidang pada pemeriksaan berikutnya. |
| Semua peran tahu langkah berikutnya | Dashboard per peran (mahasiswa, dosen, Koordinator). | Tugas inti ≤ 3 klik dari Beranda; uji usability Sprint 7. |
| BAAF tidak melihat nilai | Ekspor nilai hanya untuk Koordinator; ekspor BAAF tanpa kolom nilai. | Permintaan BAAF ke data atau ekspor nilai ditolak (uji akses F10.5, F12.4). |


## 2. Pengguna

### 2.1 Mahasiswa (MHS)

- **Siapa:** Anggota kelompok TA.
- **Kebutuhan:** Tahu syarat yang kurang sebelum maju, posisi pengajuan, kapan dan di mana sidang, daftar revisi dan tenggatnya, nilai akhir setelah dipublikasikan, serta artefak dan surat yang harus diurus.
- **Masalah saat ini:** Harus bolak-balik meminta tanda tangan; tidak tahu status berkas; revisi tercecer.
- **Cakupan data:** Data kelompoknya sendiri; nilai hanya setelah dipublikasikan Koordinator.
- **Fitur:** F06.1, F06.6, F09.2, F10.6 (Should), F11.1, F11.5 (Should), F12.1.

### 2.2 Dosen Pembimbing (PBB)

- **Siapa:** Pembimbing kelompok. **Pembimbing 1 adalah Ketua Sidang.** Akun Dosen yang sama dapat menjadi penguji pada kelompok lain.
- **Kebutuhan:** Menyetujui Layak/Siap Maju, membuka berkas sidang, mengisi lembar masukan dan rubrik, menilai proses pembimbingan, mengonfirmasi berita acara, menyetujui revisi dan artefak. Sebagai Ketua Sidang: mengunggah daftar hadir, menetapkan keputusan dan berita acara, menetapkan tenggat revisi, dan menerima eskalasi revisi.
- **Masalah saat ini:** Formulir kertas, penilaian manual di Excel, revisi lewat surel.
- **Cakupan data:** Kelompok yang dibimbingnya saja.
- **Fitur:** F06.3, F06.5, F06.6, F08.1, F08.2, F08.3, F08.4, F08.6, F08.7, F09.3, F09.4 (tenggat dan eskalasi), F11.2, F12.2.

### 2.3 Dosen Penguji (PGJ)

- **Siapa:** Anggota dewan penguji kelompok yang ditetapkan di Modul 1.
- **Kebutuhan:** Membaca berkas sebelum sidang, mengisi lembar masukan, rubrik sidang, dan rubrik proses pengujian, mengonfirmasi berita acara, lalu menyetujui revisi.
- **Masalah saat ini:** Berkas dikirim terpisah; masukan ditulis tangan.
- **Cakupan data:** Kelompok yang diujinya saja.
- **Fitur:** F08.1, F08.3, F08.4, F08.6 (konfirmasi), F08.8, F09.3, F12.2.

### 2.4 Koordinator TA (KOOR)

- **Siapa:** Koordinator TA per prodi.
- **Kebutuhan:** Memberi approval pengajuan, menyusun hari dan jam, membuka kunci nilai dengan alasan, menginput nilai administrasi, memfinalisasi, mempublikasikan, dan mengekspor nilai, serta memantau kelompok tertinggal.
- **Masalah saat ini:** Rekap nilai manual; sulit memantau semua kelompok.
- **Cakupan data:** Data prodinya.
- **Fitur:** F06.4, F06.5, F06.6, F07.1, F08.9, F10.1, F10.4, F10.5, F10.6 (Should), F12.3, F12.5 (Should, penerima), F12.6 (Should).

### 2.5 BAAF

- **Siapa:** Biro Administrasi Akademik FITE, lintas prodi.
- **Kebutuhan:** Menetapkan ruangan atau tautan daring, mempublikasikan jadwal dan undangan, menjadwalkan ulang dan mendukung sidang daring (Should), menerbitkan STMS dan SKL, serta mengekspor rekap TA dan SK.
- **Masalah saat ini:** Mengatur ruang dan menyusun surat satu per satu.
- **Cakupan data:** Lintas prodi, **tanpa akses nilai**.
- **Fitur:** F07.2, F07.3, F07.4 (Should), F08.10 (Should), F11.3, F11.4, F12.4.

### 2.6 Sistem

Aktor non-manusia untuk proses otomatis: gate kelayakan (F06.2), hitung nilai (F08.5), daftar revisi (F09.1), pengingat dan eskalasi tenggat (F09.4, dijalankan penjadwal waktu), rekap nilai (F10.2), konversi huruf (F10.3), dan peringatan dini (F12.5, Should).

Kaprodi dan GBK tidak menjadi pengguna sistem. Akun, peran, konfigurasi, kelompok, pembimbing, dan penetapan dewan penguji dikelola di Modul 1. Satu akun Dosen dapat menjadi pembimbing di satu kelompok dan penguji di kelompok lain; dashboard dosen menampilkan kedua peran secara terpisah (F12.2).

### 2.7 Matriks Hak Akses

| Aksi | MHS | PBB | PGJ | KOOR | BAAF | Fitur |
|---|---|---|---|---|---|---|
| Mengajukan seminar/sidang dan mengajukan ulang | ✓ |  |  |  |  | F06.1, F06.5 |
| Menyetujui atau menolak Layak/Siap Maju (dengan catatan) |  | ✓ |  |  |  | F06.3, F06.5 |
| Memberi approval atau menolak pengajuan (dengan catatan) |  |  |  | ✓ |  | F06.4, F06.5 |
| Melacak status pengajuan | kelompoknya | tugasnya |  | tugasnya |  | F06.6 |
| Menyusun hari dan jam |  |  |  | ✓ |  | F07.1 |
| Menetapkan ruangan atau tautan daring dan mempublikasikan jadwal |  |  |  |  | ✓ | F07.2, F07.3 |
| Menjadwalkan ulang dengan alasan (Should) |  |  |  |  | ✓ | F07.4 |
| Mengelola tautan rapat dan rekaman sidang daring (Should) |  |  |  |  | ✓ | F08.10 |
| Membuka berkas sidang |  | ✓ | ✓ |  |  | F08.1 |
| Mengunggah daftar hadir |  | Pembimbing 1 |  |  |  | F08.2 |
| Mengisi lembar masukan dan file feedback per kelompok |  | ✓ | ✓ |  |  | F08.3 |
| Mengisi form penilaian rubrik per mahasiswa |  | ✓ | ✓ |  |  | F08.4 |
| Mengunggah berita acara dan menetapkan keputusan hasil |  | Pembimbing 1 |  |  |  | F08.6 |
| Mengonfirmasi berita acara |  | Pembimbing 2 | ✓ |  |  | F08.6 |
| Menilai proses pembimbingan |  | ✓ |  |  |  | F08.7 |
| Menilai proses pengujian |  |  | ✓ |  |  | F08.8 |
| Membuka kunci nilai dengan alasan |  |  |  | ✓ |  | F08.9 |
| Mengunggah dokumen revisi beserta tanggapan | ✓ |  |  |  |  | F09.2 |
| Menyetujui atau mengembalikan revisi |  | ✓ | ✓ |  |  | F09.3 |
| Menetapkan dan mengubah tenggat revisi |  | Pembimbing 1 |  |  |  | F09.4 |
| Menerima eskalasi revisi lewat tenggat |  | Pembimbing 1 |  |  |  | F09.4 |
| Menginput nilai administrasi; finalisasi dan publikasi nilai |  |  |  | ✓ |  | F10.1, F10.4 |
| Mengekspor nilai ke Excel |  |  |  | ✓ |  | F10.5 |
| Melihat nilai akhir | setelah publikasi |  |  | ✓ |  | F10.4, F12.1 |
| Mengajukan sanggahan nilai (Should) | ✓ |  |  |  |  | F10.6 |
| Memutus sanggahan nilai (Should) |  |  |  | ✓ |  | F10.6 |
| Mengunggah artefak akhir | ✓ |  |  |  |  | F11.1 |
| Menyetujui atau mengembalikan artefak |  | ✓ |  |  |  | F11.2 |
| Menerbitkan STMS dan SKL; menandai siap yudisium |  |  |  |  | ✓ | F11.3, F11.4 |
| Mengunduh STMS dan SKL | ✓ |  |  |  | ✓ | F11.3, F11.4 |
| Mencari judul dan abstrak TA (Should) | ✓ | ✓ | ✓ | ✓ | ✓ | F11.5 |
| Dashboard sesuai peran | ✓ | ✓ | ✓ | ✓ |  | F12.1–F12.3 |
| Mengekspor rekap TA dan SK (tanpa nilai) |  |  |  |  | ✓ | F12.4 |
| Melihat statistik lintas prodi dan periode (Should) |  |  |  | ✓ |  | F12.6 |

Semua aksi lain ditolak di sisi server. BAAF tidak dapat membuka, melihat, atau mengekspor nilai.


## 3. Lingkup

### 3.1 Dalam Lingkup

| Sub-modul | Nama | Folder | Fitur | Must | Should | SP |
|---|---|---|---|---|---|---|
| M06 | Pengajuan dan Approval Seminar/Sidang | `Submissions` | F06.1–F06.6 | 6 | 0 | 22 |
| M07 | Penjadwalan dan Penetapan Penguji | `Scheduling` | F07.1–F07.4 | 3 | 1 | 12 |
| M08 | Pelaksanaan Sidang, Penilaian, dan Keamanan Dokumen | `Assessment` | F08.1–F08.10 | 9 | 1 | 35 |
| M09 | Revisi Pasca Sidang | `Revisions` | F09.1–F09.4 | 4 | 0 | 16 |
| M10 | Nilai Akhir | `FinalGrades` | F10.1–F10.6 | 5 | 1 | 19 |
| M11 | Artefak Akhir dan Kelulusan | `Graduation` | F11.1–F11.5 | 4 | 1 | 14 |
| M12 | Dashboard, Monitoring, dan Laporan | `Progress` | F12.1–F12.6 | 4 | 2 | 26 |
|  | **Jumlah** |  |  | 35 | 6 | 144 |


### 3.2 Di Luar Lingkup

- **Modul 1 (M00–M05, Kelompok 4):** akun dan peran, konfigurasi (rubrik, bobot, skala huruf, checklist artefak), pendaftaran, kelompok dan pembimbing, **penetapan dewan penguji dan rekap beban menguji**, timeline, bimbingan, dokumen kerja, notifikasi (F00.7), dan generator PDF bernomor (F00.8).
- **Fitur yang dihapus pada validasi ulang:**

  - Verifikasi kelengkapan berkas oleh BAAF (F06.4 lama): BAAF tidak melakukan verifikasi kelengkapan berkas.
  - Penetapan dewan penguji oleh Koordinator (F07.1 lama): Penetapan penguji dilakukan di Modul 1.
  - Deteksi bentrok jadwal (F07.3 lama): Implementasi terlalu kompleks untuk kapasitas tim.
  - Generate SK Penguji (F07.5 lama): Implementasi terlalu kompleks untuk kapasitas tim.
  - Input ketersediaan dosen dan saran jadwal (F07.6 lama): Implementasi terlalu kompleks untuk kapasitas tim.
  - Rekap beban menguji per dosen (F07.8 lama): Diatur Modul 1 saat penetapan penguji.
  - Tanda tangan digital dokumen resmi (F00.9 lama): Implementasi terlalu kompleks untuk kapasitas tim.
  - Verifikasi dan penerimaan artefak oleh BAAF (F11.3 lama): Setelah pembimbing menyetujui, BAAF langsung menerbitkan surat.
  - Arsip digital dan penyerahan ke Perpustakaan/BAA (F11.6 lama): Perpustakaan berada di luar sistem.
  - Kalender TA terpadu (F12.7 lama): Implementasi terlalu kompleks untuk kapasitas tim.
  - Perpanjangan tenggat revisi (F09.5, UC-25, PB-B63; dihapus pada versi 2.1): Ketua Sidang dapat mengubah tenggat revisi secara langsung (F09.4). Nomor fitur, use case, dan backlog lain tidak digeser.
- **Tidak tercantum di pembagian modul baru:** riwayat sesi dan sesi ulang (F06.8 v7), saran keputusan otomatis dari nilai sementara, halaman verifikasi dokumen publik, hak akses Koordinator untuk akun Dosen/Admin SDI/BAA (dibahas di Bab 10).
- Penguji eksternal, email, dan tanda tangan basah di luar sistem.
- Fitur Should dikerjakan hanya bila seluruh Must di sprint itu selesai.

## 4. Alur Utama

Langkah M06–M09 diulang untuk keempat kegiatan asesmen; kegiatan berikutnya terbuka setelah kegiatan sebelumnya selesai. Keputusan **Tidak Lulus Dengan Seminar Ulang** mengarahkan mahasiswa mengajukan ulang kegiatan yang sama. M10 dan M11 dijalankan setelah Sidang TA-II. M12 memantau seluruh tahap.

```mermaid
flowchart LR
    M1[Modul 1<br/>kelompok, pembimbing, bimbingan,<br/>dokumen, dewan penguji] --> A[M06 Pengajuan<br/>Gate → Pembimbing → Koordinator]
    A -->|ditolak dengan catatan| A
    A --> B[M07 Jadwal<br/>KOOR: hari dan jam<br/>BAAF: ruangan/tautan, publikasi]
    B --> C[M08 Sidang<br/>berkas, unggah daftar hadir, lembar masukan,<br/>rubrik, kunci nilai]
    C --> K{Berita acara<br/>unggah Ketua Sidang,<br/>konfirmasi dosen}
    K -->|Tidak Lulus Dengan Seminar Ulang| A
    K -->|Lulus Dengan Perbaikan| D[M09 Revisi<br/>file feedback, tenggat Ketua Sidang,<br/>unggah, approval, eskalasi]
    K -->|Lulus Tanpa Perbaikan| N[Kegiatan selesai]
    D --> N
    N -->|kegiatan berikutnya| A
    N -->|setelah Sidang TA-II| E[M10 Nilai Akhir<br/>administrasi, rekap, huruf,<br/>finalisasi, publikasi]
    N -->|setelah Sidang TA-II| S[M11 STMS<br/>BAAF]
    E --> F[M11 Artefak dan SKL<br/>pembimbing setuju, BAAF terbitkan]
    F --> G((Siap yudisium))
```

| Tahap | Yang terjadi | Fitur |
|---|---|---|
| Pengajuan (M06) | Mahasiswa mengajukan kegiatan tahap aktif; pengajuan ganda ditolak. Gate memeriksa API F05.9 (dokumen lengkap, similarity lolos, bimbingan cukup). Dosen Pembimbing menyetujui Layak/Siap Maju, lalu Koordinator TA memberi approval. Penolakan wajib bercatatan; pengajuan ulang kembali melalui gate dan alur approval, riwayat penolakan tetap tersimpan. | F06.1–F06.6 |
| Penjadwalan (M07) | Koordinator menyusun hari dan jam memakai dewan penguji dari Modul 1. BAAF menetapkan ruangan atau tautan daring, lalu mempublikasikan jadwal dan undangan kepada mahasiswa, pembimbing, dan penguji. Penjadwalan ulang dengan alasan (Should). | F07.1–F07.4 |
| Pelaksanaan dan penilaian (M08) | Pembimbing dan penguji membuka berkas setelah jadwal terbit. Ketua Sidang mengunggah daftar hadir yang diisi dari templat. Dosen mengisi lembar masukan per kelompok beserta file feedback. Penilai mengisi rubrik per mahasiswa; pembimbing menilai proses pembimbingan dan penguji menilai proses pengujian. Nilai dihitung otomatis dan terkunci saat dikirim; buka kunci hanya oleh Koordinator dengan alasan. | F08.1–F08.5, F08.7–F08.10 |
| Keputusan (M08) | Ketua Sidang (Pembimbing 1) mengunggah berita acara bernomor dan memilih Lulus Tanpa Perbaikan, Lulus Dengan Perbaikan, atau Tidak Lulus Dengan Seminar Ulang; Pembimbing 2 dan para penguji mengonfirmasi; setelah lengkap, hasil berlaku dan statusnya dikirim ke Modul 1. | F08.6 |
| Revisi (M09) | File feedback menjadi daftar revisi wajib. Ketua Sidang menetapkan tenggat. Mahasiswa mengunggah dokumen revisi beserta tanggapan per lembar masukan. Setiap penguji dan pembimbing menyetujui atau mengembalikan. Pengingat tenggat dan eskalasi ke Ketua Sidang. | F09.1–F09.4 |
| Nilai akhir (M10) | Koordinator menginput nilai administrasi; sistem merekap nilai TA-I dan TA-II dan mengonversi ke huruf; Koordinator memfinalisasi, mempublikasikan, dan mengekspor nilai. Sanggahan nilai (Should). | F10.1–F10.6 |
| Kelulusan (M11) | BAAF menerbitkan STMS untuk hasil Sidang TA-II minimal Lulus Dengan Perbaikan. Mahasiswa mengunggah artefak sesuai checklist; pembimbing menyetujui; BAAF menerima notifikasi lalu menerbitkan SKL dan menandai siap yudisium bila nilai final sudah dipublikasikan. | F11.1–F11.5 |
| Pemantauan (M12) | Dashboard mahasiswa, dosen, dan Koordinator; ekspor rekap TA dan SK oleh BAAF; peringatan dini dan statistik (Should). | F12.1–F12.6 |


## 5. Kebutuhan Fitur

Nomor fitur mengikuti dokumen Pembagian Modul baru. Nomor use case (UC) mengikuti User Story v2.0 dan Use Case Diagram v2.0, berbeda dari penomoran SRS rev7 pada PRD versi 1.1. Kolom PB merujuk ID Product Backlog baru. Kriteria penerimaan Must diambil dari Product Backlog (format Given/When/Then); butir bertanda **(UCS)** diturunkan dari alur alternatif dan kesalahan pada Use Case Scenario v2.0. Kriteria fitur Should adalah draf dari Use Case Scenario dan ditulis lengkap saat masuk sprint.

### 5.1 M06 — Pengajuan dan Approval Seminar/Sidang

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-01 | F06.1 | PB-B18 | Pengajuan seminar/sidang sesuai tahap aktif | MHS | Must | 5 | S4 |
| UC-02 | F06.2 | PB-B19 | Gate otomatis kelayakan | Sistem | Must | 5 | S4 |
| UC-03 | F06.3 | PB-B20 | Persetujuan Layak/Siap Maju oleh pembimbing | PBB | Must | 3 | S4 |
| UC-04 | F06.4 | PB-B21 | Approval Koordinator sesuai alur approval asesmen TA | KOOR | Must | 3 | S4 |
| UC-05 | F06.5 | PB-B22 | Penolakan dengan catatan dan pengajuan ulang | PBB, KOOR | Must | 3 | S4 |
| UC-06 | F06.6 | PB-B23 | Pelacakan status pengajuan | MHS, PBB, KOOR | Must | 3 | S4 |


#### F06.1 Pengajuan seminar/sidang sesuai tahap aktif (Must)

> Sebagai mahasiswa, saya ingin mengajukan seminar/sidang untuk tahap aktif agar kelompok saya bisa diproses dan dijadwalkan.

- **Use case:** UC-01 · **Backlog:** PB-B18 · **Aktor:** Mahasiswa · **Sprint:** Sprint 4
- **Pre-condition:** Mahasiswa telah login (F00.1), tergabung dalam kelompok TA, dan kelompoknya berada pada tahap asesmen yang aktif.
- **Post-condition:** Pengajuan tersimpan, lolos gate, dan menunggu persetujuan Dosen Pembimbing.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-02 Memeriksa gate kelayakan otomatis.
- **Perubahan dari User Story lama:** Tetap; kriteria penerimaan dilengkapi.

Kriteria penerimaan:

- [ ] **AC-F06.1-01** **Given** tahap TA aktif (Seminar Proposal, Sidang TA-I, Seminar Hasil, atau Sidang TA-II), **When** mahasiswa membuka menu Pengajuan, **Then** hanya kegiatan tahap aktif kelompoknya yang dapat diajukan.
- [ ] **AC-F06.1-02** **Given** mahasiswa mengunggah berkas dan menekan Kirim, **When** pengajuan dikirim, **Then** gate otomatis F06.2 dijalankan.
- [ ] **AC-F06.1-03** **Given** pengajuan untuk kegiatan yang sama masih diproses, **When** mahasiswa mengirim lagi, **Then** pengajuan ganda ditolak.
- [ ] **AC-F06.1-04** **Given** unggah berkas gagal, **When** pengajuan dikirim, **Then** pengajuan tidak disimpan dan pesan kesalahan tampil. (UCS)


#### F06.2 Gate otomatis kelayakan (Must)

> Sebagai sistem, saya ingin memeriksa syarat maju otomatis agar pengajuan yang belum siap tidak masuk antrean.

- **Use case:** UC-02 · **Backlog:** PB-B19 · **Aktor:** Sistem · **Sprint:** Sprint 4
- **Pre-condition:** Mahasiswa mengirim pengajuan seminar/sidang (UC-01).
- **Post-condition:** Pengajuan yang memenuhi syarat masuk antrean persetujuan pembimbing; pengajuan yang tidak memenuhi syarat tidak masuk antrean.
- **Relasi use case:** di-«include» oleh UC-01 Mengajukan seminar/sidang sesuai tahap aktif; «include» API kesiapan maju (Modul 1, F05.9).
- **Perubahan dari User Story lama:** Syarat jendela timeline dihapus dari gate.

Kriteria penerimaan:

- [ ] **AC-F06.2-01** **Given** data dari API F05.9 (dokumen lengkap, similarity lolos, bimbingan cukup), **When** pengajuan dikirim, **Then** pengajuan lolos atau ditolak dengan daftar syarat yang kurang.
- [ ] **AC-F06.2-02** **Given** API Modul 1 tidak merespons, **When** gate dijalankan, **Then** pengajuan tidak diteruskan dan pesan kesalahan tampil.
- [ ] **AC-F06.2-03** **Given** pengajuan ulang setelah penolakan, **When** dikirim, **Then** gate dijalankan ulang.


#### F06.3 Persetujuan Layak/Siap Maju oleh pembimbing (Must)

> Sebagai pembimbing, saya ingin menyetujui Layak/Siap Maju secara digital agar tidak perlu formulir kertas.

- **Use case:** UC-03 · **Backlog:** PB-B20 · **Aktor:** Dosen Pembimbing · **Sprint:** Sprint 4
- **Pre-condition:** Pengajuan telah lolos gate (UC-02) dan Dosen Pembimbing telah login sebagai pembimbing kelompok terkait.
- **Post-condition:** Pengajuan berstatus "Disetujui pembimbing" dan menunggu approval Koordinator TA.
- **Relasi use case:** «include» Login (Modul 1, F00.1); di-«extend» oleh UC-05 Menolak dengan catatan [pengajuan ditolak pembimbing].
- **Perubahan dari User Story lama:** Keterangan pengganti formulir dihapus dari nama fitur.

Kriteria penerimaan:

- [ ] **AC-F06.3-01** **Given** pengajuan lolos gate, **When** pembimbing membuka pengajuan kelompok bimbingannya, **Then** berkas dan hasil gate tampil.
- [ ] **AC-F06.3-02** **Given** pembimbing menyetujui, **When** keputusan disimpan, **Then** pengajuan diteruskan ke Koordinator.
- [ ] **AC-F06.3-03** **Given** pembimbing menolak, **When** catatan diisi, **Then** penolakan tercatat dan diproses lewat F06.5.
- [ ] **AC-F06.3-04** **Given** dosen bukan pembimbing kelompok itu, **When** membuka pengajuan, **Then** akses ditolak.
- [ ] **AC-F06.3-05** **Given** pengajuan lolos gate, **When** hasil gate disimpan, **Then** Dosen Pembimbing menerima notifikasi pengajuan baru. (UCS)


#### F06.4 Approval Koordinator sesuai alur approval asesmen TA (Must)

> Sebagai Koordinator, saya ingin menyetujui pengajuan mengikuti alur approval asesmen TA agar hanya pengajuan layak yang dijadwalkan.

- **Use case:** UC-04 · **Backlog:** PB-B21 · **Aktor:** Koordinator TA · **Sprint:** Sprint 4
- **Pre-condition:** Pengajuan telah disetujui Dosen Pembimbing (UC-03) dan Koordinator TA telah login.
- **Post-condition:** Pengajuan disetujui Koordinator TA dan siap dijadwalkan.
- **Relasi use case:** «include» Login (Modul 1, F00.1); di-«extend» oleh UC-05 Menolak dengan catatan [pengajuan ditolak Koordinator].
- **Perubahan dari User Story lama:** Dulu F06.5; rantai konfigurasi diganti alur Gate, Pembimbing, Koordinator; SP 5 menjadi 3.

Kriteria penerimaan:

- [ ] **AC-F06.4-01** **Given** pembimbing sudah menyetujui, **When** Koordinator membuka pengajuan, **Then** ringkasan hasil gate, keputusan pembimbing, dan berkas tampil.
- [ ] **AC-F06.4-02** **Given** Koordinator menyetujui, **When** keputusan disimpan, **Then** pengajuan siap dijadwalkan (F07.1).
- [ ] **AC-F06.4-03** **Given** alur approval asesmen TA (Gate, Pembimbing, Koordinator), **When** pengajuan diproses, **Then** tidak ada langkah verifikasi BAAF.
- [ ] **AC-F06.4-04** **Given** pengajuan belum disetujui pembimbing, **When** Koordinator membuka pengajuan, **Then** tombol approval tidak tersedia. (UCS)
- [ ] **AC-F06.4-05** **Given** Koordinator menyetujui, **When** keputusan disimpan, **Then** mahasiswa dan Dosen Pembimbing menerima notifikasi. (UCS)


#### F06.5 Penolakan dengan catatan dan pengajuan ulang (Must)

> Sebagai pembimbing atau Koordinator, saya ingin menolak dengan catatan agar mahasiswa tahu apa yang diperbaiki dan bisa mengajukan ulang.

- **Use case:** UC-05 · **Backlog:** PB-B22 · **Aktor:** Dosen Pembimbing, Koordinator TA · **Sprint:** Sprint 4
- **Pre-condition:** Penyetuju sedang memproses pengajuan pada UC-03 atau UC-04.
- **Post-condition:** Penolakan tercatat dan terlihat oleh mahasiswa; pengajuan ulang kembali melalui gate dan alur approval.
- **Relasi use case:** «extend» ke UC-03 Menyetujui Layak/Siap Maju [pengajuan ditolak]; «extend» ke UC-04 Memberi approval Koordinator [pengajuan ditolak].
- **Perubahan dari User Story lama:** Dulu F06.6; aktor BAAF dihapus.

Kriteria penerimaan:

- [ ] **AC-F06.5-01** **Given** penyetuju memilih Tolak, **When** catatan kosong, **Then** penolakan tidak tersimpan.
- [ ] **AC-F06.5-02** **Given** penolakan dengan catatan, **When** mahasiswa membuka status, **Then** penolak, tanggal, dan catatan terlihat.
- [ ] **AC-F06.5-03** **Given** mahasiswa memperbaiki dan mengajukan ulang, **When** dikirim, **Then** pengajuan kembali melalui gate dan alur approval; riwayat penolakan tetap tersimpan.
- [ ] **AC-F06.5-04** **Given** mahasiswa tidak mengajukan ulang, **When** status dibuka, **Then** pengajuan tetap berstatus Ditolak. (UCS)


#### F06.6 Pelacakan status pengajuan (Must)

> Sebagai mahasiswa, saya ingin melihat posisi pengajuan saya agar tahu sedang menunggu siapa.

- **Use case:** UC-06 · **Backlog:** PB-B23 · **Aktor:** Mahasiswa, semua penyetuju · **Sprint:** Sprint 4
- **Pre-condition:** Pengguna telah login dan terdapat pengajuan yang berkaitan dengannya.
- **Post-condition:** Pengguna mengetahui posisi dan riwayat pengajuan.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Dulu F06.7.

Kriteria penerimaan:

- [ ] **AC-F06.6-01** **Given** pengajuan berjalan, **When** mahasiswa membuka status, **Then** tahap saat ini (Gate, Pembimbing, Koordinator, Jadwal) dan pihak yang ditunggu tampil.
- [ ] **AC-F06.6-02** **Given** penyetuju (pembimbing atau Koordinator) membuka daftar, **When** halaman tampil, **Then** status tiap pengajuan yang menjadi tugasnya terlihat.
- [ ] **AC-F06.6-03** **Given** pengguna membuka pengajuan yang tidak berkaitan dengannya, **When** halaman diminta, **Then** akses ditolak. (UCS)

### 5.2 M07 — Penjadwalan dan Penetapan Penguji

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-07 | F07.1 | PB-B31 | Penyusunan jadwal (hari dan jam) oleh Koordinator | KOOR | Must | 3 | S5 |
| UC-08 | F07.2 | PB-B24 | Penetapan ruangan dan tautan daring | BAAF | Must | 3 | S4 |
| UC-09 | F07.3 | PB-B25 | Publikasi ruangan, tautan zoom, dan undangan jadwal | BAAF | Must | 3 | S4 |
| UC-10 | F07.4 | PB-B61 | Penjadwalan ulang dengan alasan dan riwayat | BAAF | Should | 3 | — |


#### F07.1 Penyusunan jadwal (hari dan jam) oleh Koordinator (Must)

> Sebagai Koordinator, saya ingin menyusun jadwal (hari dan jam) seminar/sidang agar BAAF dapat menetapkan ruangan.

- **Use case:** UC-07 · **Backlog:** PB-B31 · **Aktor:** Koordinator TA · **Sprint:** Sprint 5
- **Pre-condition:** Pengajuan telah disetujui Koordinator TA (UC-04) dan dewan penguji kelompok telah ditetapkan di Modul 1.
- **Post-condition:** Jadwal (hari dan jam) tersimpan dan menunggu penetapan ruangan oleh BAAF.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» data dewan penguji hasil penetapan (Modul 1).
- **Perubahan dari User Story lama:** Baru; menggantikan penetapan dewan penguji yang pindah ke Modul 1.

Kriteria penerimaan:

- [ ] **AC-F07.1-01** **Given** pengajuan disetujui Koordinator dan dewan penguji sudah ditetapkan di Modul 1, **When** Koordinator mengisi hari dan jam, **Then** jadwal tersimpan dan diteruskan ke BAAF.
- [ ] **AC-F07.1-02** **Given** hari atau jam kosong, **When** disimpan, **Then** ditolak.
- [ ] **AC-F07.1-03** **Given** pengguna selain Koordinator, **When** mengubah jadwal, **Then** akses ditolak.
- [ ] **AC-F07.1-04** **Given** data dewan penguji dari Modul 1 belum tersedia, **When** Koordinator membuka pengajuan, **Then** jadwal belum dapat disusun dan pesan tampil. (UCS)
- [ ] **AC-F07.1-05** **Given** jadwal belum dipublikasikan, **When** Koordinator mengubah hari atau jam, **Then** perubahan tersimpan. (UCS)


#### F07.2 Penetapan ruangan dan tautan daring (Must)

> Sebagai BAAF, saya ingin menetapkan ruangan atau tautan daring untuk jadwal dari Koordinator agar sidang punya tempat pelaksanaan.

- **Use case:** UC-08 · **Backlog:** PB-B24 · **Aktor:** BAAF · **Sprint:** Sprint 4
- **Pre-condition:** Koordinator TA telah menyimpan hari dan jam (UC-07) dan BAAF telah login.
- **Post-condition:** Jadwal memiliki ruangan atau tautan daring dan siap dipublikasikan (UC-09).
- **Relasi use case:** «include» Login (Modul 1, F00.1); di-«extend» oleh UC-20 Mengelola sidang daring [sidang dilaksanakan daring].
- **Perubahan dari User Story lama:** Lingkup diubah: BAAF hanya menetapkan ruangan dan tautan; SP 5 menjadi 3.

Kriteria penerimaan:

- [ ] **AC-F07.2-01** **Given** Koordinator sudah menetapkan hari dan jam (F07.1), **When** BAAF membuka jadwal, **Then** BAAF dapat memilih ruangan atau mengisi tautan daring.
- [ ] **AC-F07.2-02** **Given** ruangan atau tautan belum diisi, **When** BAAF menyimpan, **Then** penyimpanan ditolak.
- [ ] **AC-F07.2-03** **Given** pengguna selain BAAF, **When** mencoba mengubah ruangan, **Then** akses ditolak.


#### F07.3 Publikasi ruangan, tautan zoom, dan undangan jadwal (Must)

> Sebagai BAAF, saya ingin mempublikasikan ruangan, tautan zoom, dan undangan jadwal agar semua pihak tahu.

- **Use case:** UC-09 · **Backlog:** PB-B25 · **Aktor:** BAAF · **Sprint:** Sprint 4
- **Pre-condition:** Jadwal telah memiliki hari, jam, dan ruangan atau tautan (UC-08).
- **Post-condition:** Jadwal terbit dan undangan terkirim kepada semua pihak.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» Mengirim notifikasi (F00.7); di-«extend» oleh UC-10 Menjadwalkan ulang [jadwal perlu diubah].
- **Perubahan dari User Story lama:** Dulu F07.4; deteksi bentrok dihapus.

Kriteria penerimaan:

- [ ] **AC-F07.3-01** **Given** jadwal (hari, jam) dan ruangan atau tautan lengkap, **When** BAAF mempublikasikan, **Then** mahasiswa, pembimbing, dan penguji menerima undangan berisi hari, jam, ruangan atau tautan zoom.
- [ ] **AC-F07.3-02** **Given** jadwal belum lengkap, **When** BAAF mencoba mempublikasikan, **Then** publikasi ditolak.
- [ ] **AC-F07.3-03** **Given** jadwal terbit, **When** pihak terkait membuka dashboard, **Then** jadwal tampil.
- [ ] **AC-F07.3-04** **Given** pengiriman notifikasi gagal, **When** jadwal dipublikasikan, **Then** jadwal tetap terbit dan kegagalan dicatat untuk dikirim ulang. (UCS)


#### F07.4 Penjadwalan ulang dengan alasan dan riwayat (Should)

> Sebagai BAAF, saya ingin menjadwalkan ulang dengan alasan agar perubahan tercatat.

- **Use case:** UC-10 · **Backlog:** PB-B61 · **Aktor:** BAAF · **Sprint:** Backlog (jika waktu)
- **Pre-condition:** Jadwal telah terbit (UC-09).
- **Post-condition:** Jadwal baru berlaku dan riwayat perubahan tersimpan.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «extend» ke UC-09 Mempublikasikan jadwal [jadwal perlu diubah]; «include» Mengirim notifikasi (F00.7).
- **Perubahan dari User Story lama:** Dulu F07.7; tidak lagi meng-include deteksi bentrok.

Kriteria penerimaan (draf, ditulis lengkap saat masuk sprint):

- [ ] **AC-F07.4-01** **Given** jadwal sudah terbit, **When** BAAF memilih Jadwalkan ulang lalu mengisi jadwal baru dan alasan, **Then** jadwal baru berlaku dan jadwal lama tersimpan di riwayat beserta alasan, pelaku, dan waktu.
- [ ] **AC-F07.4-02** **Given** alasan kosong, **When** disimpan, **Then** ditolak.
- [ ] **AC-F07.4-03** **Given** jadwal ulang tersimpan, **When** diproses, **Then** mahasiswa, pembimbing, dan penguji menerima notifikasi perubahan (F00.7).

### 5.3 M08 — Pelaksanaan Sidang, Penilaian, dan Keamanan Dokumen

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-11 | F08.1 | PB-B32 | Akses berkas sidang untuk dosen penguji dan pembimbing | PBB, PGJ | Must | 2 | S5 |
| UC-12 | F08.2 | PB-B33 | Daftar hadir digital | PBB | Must | 3 | S5 |
| UC-13 | F08.3 | PB-B34 | Lembar masukan dari penguji dan pembimbing per kelompok | PGJ, PBB | Must | 3 | S5 |
| UC-14 | F08.4 | PB-B35 | Form penilaian berbasis rubrik | PGJ, PBB | Must | 5 | S5 |
| UC-15 | F08.5 | PB-B36 | Hitung nilai otomatis | Sistem | Must | 5 | S5 |
| UC-16 | F08.6 | PB-B37 | Berita acara dan keputusan hasil | PBB | Must | 5 | S5 |
| UC-17 | F08.7 | PB-B38 | Penilaian proses pembimbingan | PBB | Must | 3 | S5 |
| UC-18 | F08.8 | PB-B39 | Penilaian proses pengujian | PGJ | Must | 3 | S5 |
| UC-19 | F08.9 | PB-B42 | Kunci nilai dan buka kunci oleh Koordinator | KOOR | Must | 3 | S6 |
| UC-20 | F08.10 | PB-B62 | Dukungan sidang daring | BAAF | Should | 3 | — |


#### F08.1 Akses berkas sidang untuk dosen penguji dan pembimbing (Must)

> Sebagai dosen penguji atau pembimbing, saya ingin membuka berkas sidang sebelum hari pelaksanaan agar siap menguji.

- **Use case:** UC-11 · **Backlog:** PB-B32 · **Aktor:** Dosen Pembimbing, Dosen Penguji · **Sprint:** Sprint 5
- **Pre-condition:** Jadwal sidang telah terbit (UC-09) dan dosen telah login.
- **Post-condition:** Dosen dapat membaca berkas sidang sebelum pelaksanaan.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Aktor ditambah pembimbing.

Kriteria penerimaan:

- [ ] **AC-F08.1-01** **Given** jadwal terbit, **When** penguji atau pembimbing kelompok membuka berkas, **Then** berkas yang dikirim mahasiswa dapat diakses.
- [ ] **AC-F08.1-02** **Given** dosen yang tidak ditugaskan pada kelompok itu, **When** membuka berkas, **Then** akses ditolak.
- [ ] **AC-F08.1-03** **Given** jadwal belum terbit, **When** dosen membuka berkas, **Then** berkas belum dapat dibuka. (UCS)


#### F08.2 Daftar hadir digital (Must)

> Sebagai pembimbing 1 (Ketua Sidang), saya ingin menyimpan daftar hadir di sistem agar arsipnya tidak tercecer.

- **Use case:** UC-12 · **Backlog:** PB-B33 · **Aktor:** Dosen Pembimbing 1 (Ketua Sidang) · **Sprint:** Sprint 5
- **Pre-condition:** Sidang sedang berlangsung sesuai jadwal terbit, templat daftar hadir tersedia, dan Ketua Sidang telah login.
- **Post-condition:** Berkas daftar hadir sidang tersimpan dan dapat dibuka dosen kelompok.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Aktor diubah menjadi Pembimbing 1 (Ketua Sidang). Versi 2.1: kehadiran tidak dicentang di sistem; Ketua Sidang mengunduh templat, mengisinya, lalu mengunggah hasil pindaiannya (mengikuti desain Figma).
- **Templat:** Berkas Word dari tim, sama untuk keempat kegiatan, dipasang lewat seeder. Sistem hanya menyimpan dan menyajikannya; isinya tidak dibuat dari data.

Kriteria penerimaan:

- [ ] **AC-F08.2-01** **Given** sidang berlangsung, **When** Ketua Sidang membuka daftar hadir, **Then** templat daftar hadir dapat diunduh.
- [ ] **AC-F08.2-02** **Given** daftar hadir sudah diisi di luar sistem, **When** Ketua Sidang mengunggah berkas PDF, JPG, atau PNG maksimal 10 MB, **Then** berkas tersimpan beserta pengunggah dan waktunya.
- [ ] **AC-F08.2-03** **Given** dosen selain Pembimbing 1, **When** mencoba mengunggah, **Then** ditolak; dosen kelompok hanya dapat melihat unggahan terbaru.
- [ ] **AC-F08.2-04** **Given** sidang belum ditutup, **When** Ketua Sidang mengunggah ulang, **Then** versi baru tersimpan dan versi lama tetap ada. (UCS)
- [ ] **AC-F08.2-05** **Given** format tidak didukung atau ukuran melebihi 10 MB, **When** diunggah, **Then** ditolak dengan pesan kesalahan. (UCS)


#### F08.3 Lembar masukan dari penguji dan pembimbing per kelompok (Must)

> Sebagai penguji atau pembimbing, saya ingin mengisi lembar masukan per kelompok agar masukan tercatat.

- **Use case:** UC-13 · **Backlog:** PB-B34 · **Aktor:** Dosen Penguji, Dosen Pembimbing · **Sprint:** Sprint 5
- **Pre-condition:** Sidang telah selesai dan dosen ditugaskan pada kelompok tersebut.
- **Post-condition:** Lembar masukan dan file feedback tersimpan dan tersedia bagi mahasiswa.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-21 Menyediakan daftar revisi wajib otomatis.
- **Perubahan dari User Story lama:** Per kelompok (bukan per mahasiswa); aktor ditambah pembimbing. Versi 2.1: templat untuk Seminar Proposal dan Seminar Hasil; format unggahan PDF atau DOCX.
- **Templat:** Satu berkas Word dari tim untuk Seminar Proposal dan Seminar Hasil, dipakai penguji dan pembimbing, dipasang lewat seeder. Sidang TA-I dan TA-II tidak memakai templat karena berfokus pada penilaian.

Kriteria penerimaan:

- [ ] **AC-F08.3-01** **Given** sidang selesai, **When** penguji atau pembimbing mengisi lembar masukan, **Then** masukan tersimpan per dosen per kelompok.
- [ ] **AC-F08.3-02** **Given** dosen mengunggah file feedback (PDF atau DOCX, maksimal 10 MB), **When** disimpan, **Then** file menjadi sumber daftar revisi (F09.1).
- [ ] **AC-F08.3-03** **Given** dosen tanpa penugasan pada kelompok itu, **When** mengisi, **Then** ditolak.
- [ ] **AC-F08.3-04** **Given** unggah file gagal, format tidak didukung, atau ukuran melebihi 10 MB, **When** disimpan, **Then** pesan kesalahan tampil. (UCS)
- [ ] **AC-F08.3-05** **Given** Seminar Proposal atau Seminar Hasil, **When** dosen membuka lembar masukan, **Then** templat feedback dapat diunduh.
- [ ] **AC-F08.3-06** **Given** file feedback sudah pernah dikirim, **When** dosen mengunggah ulang, **Then** versi baru tersimpan dan versi lama tetap ada.



#### F08.4 Form penilaian berbasis rubrik (Must)

> Sebagai penilai, saya ingin form berbasis rubrik agar penilaian objektif.

- **Use case:** UC-14 · **Backlog:** PB-B35 · **Aktor:** Dosen Penguji, Dosen Pembimbing · **Sprint:** Sprint 5
- **Pre-condition:** Sidang telah dilaksanakan, rubrik telah dikonfigurasi di Modul 1, dan penilai ditugaskan pada kelompok.
- **Post-condition:** Nilai penilai tersimpan, terhitung, dan terkunci.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-15 Menghitung nilai otomatis; «include» UC-19 Mengunci nilai.
- **Perubahan dari User Story lama:** Tetap; relasi kunci nilai tanpa hash.

Kriteria penerimaan:

- [ ] **AC-F08.4-01** **Given** rubrik di konfigurasi, **When** penguji atau pembimbing membuka form, **Then** komponen sesuai prodi tampil dan dapat diisi per mahasiswa.
- [ ] **AC-F08.4-02** **Given** skor di luar rentang rubrik, **When** dikirim, **Then** ditolak.
- [ ] **AC-F08.4-03** **Given** penilai mengirim, **When** nilai tersimpan, **Then** nilai dikunci (F08.9).
- [ ] **AC-F08.4-04** **Given** penilai menyimpan sebagai draf, **When** disimpan, **Then** nilai belum dihitung dan belum dikunci. (UCS)


#### F08.5 Hitung nilai otomatis (Must)

> Sebagai sistem, saya ingin menghitung nilai otomatis agar tidak ada salah hitung.

- **Use case:** UC-15 · **Backlog:** PB-B36 · **Aktor:** Sistem · **Sprint:** Sprint 5
- **Pre-condition:** Penilai telah mengirim nilai (UC-14, UC-17, atau UC-18).
- **Post-condition:** Nilai terhitung dan dapat ditelusuri.
- **Relasi use case:** di-«include» oleh UC-14 Mengisi form penilaian rubrik, UC-17 Menilai proses pembimbingan, dan UC-18 Menilai proses pengujian.
- **Perubahan dari User Story lama:** Tetap; ditambah relasi ke UC-18.

Kriteria penerimaan:

- [ ] **AC-F08.5-01** **Given** semua penilai sudah mengirim, **When** dihitung, **Then** hasil sesuai komponen dan bobot penilai dari konfigurasi.
- [ ] **AC-F08.5-02** **Given** ada penilai yang belum mengirim, **When** dihitung, **Then** nilai belum final dan penilai yang belum mengirim disebutkan.
- [ ] **AC-F08.5-03** **Given** bobot diubah di konfigurasi, **When** dihitung, **Then** bobot baru dipakai tanpa perubahan kode.


#### F08.6 Berita acara dan keputusan hasil (Must)

> Sebagai Pembimbing 1 (Ketua Sidang), saya ingin menetapkan keputusan hasil dan berita acara yang dikonfirmasi dosen agar hasil resmi.

- **Use case:** UC-16 · **Backlog:** PB-B37 · **Aktor:** Dosen Pembimbing 1 (Ketua Sidang); konfirmasi oleh Pembimbing 2, Penguji 1, dan Penguji 2 · **Sprint:** Sprint 5
- **Pre-condition:** Penilaian seluruh penilai telah lengkap, templat berita acara tersedia, dan Ketua Sidang telah login.
- **Post-condition:** Keputusan hasil dan berita acara yang sudah dikonfirmasi seluruh dosen tersimpan sebagai hasil resmi.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» Mengirim notifikasi (F00.7).
- **Perubahan dari User Story lama:** Aktor diubah menjadi Pembimbing 1 (Ketua Sidang); tiga kategori keputusan; tanda tangan digital dihapus. Versi 2.1: berita acara diunggah dari templat dan dikonfirmasi dosen lain, bukan dibuat sistem (mengikuti desain Figma).
- **Templat:** Berkas Word dari tim, sama untuk keempat kegiatan, dipasang lewat seeder. Berita acara tidak lagi dibuat oleh generator PDF (F00.8).

Kriteria penerimaan:

- [ ] **AC-F08.6-01** **Given** penilaian lengkap, **When** Ketua Sidang mengunggah berita acara (PDF maksimal 10 MB), mengisi nomornya, memilih keputusan (Lulus Tanpa Perbaikan, Lulus Dengan Perbaikan, atau Tidak Lulus Dengan Seminar Ulang), lalu mengirim, **Then** berita acara menunggu konfirmasi Pembimbing 2, Penguji 1, dan Penguji 2 yang mendapat notifikasi.
- [ ] **AC-F08.6-02** **Given** seluruh dosen tersebut sudah mengonfirmasi dan keputusannya Lulus Dengan Perbaikan, **When** konfirmasi terakhir disimpan, **Then** tahap revisi (M09) terbuka.
- [ ] **AC-F08.6-03** **Given** keputusannya Tidak Lulus Dengan Seminar Ulang, **When** konfirmasi terakhir disimpan, **Then** mahasiswa diarahkan mengajukan ulang kegiatan yang sama.
- [ ] **AC-F08.6-04** **Given** dosen selain Pembimbing 1, **When** mengunggah atau mengirim berita acara, **Then** ditolak.
- [ ] **AC-F08.6-05** **Given** konfirmasi terakhir disimpan, **When** hasil menjadi resmi, **Then** status hasil asesmen dikirim ke Modul 1 dan mahasiswa menerima notifikasi. (UCS)
- [ ] **AC-F08.6-06** **Given** konfirmasi belum lengkap, **When** mahasiswa atau Modul 1 meminta hasil, **Then** hasil belum berlaku dan dosen yang belum mengonfirmasi disebutkan.
- [ ] **AC-F08.6-07** **Given** konfirmasi belum lengkap, **When** Ketua Sidang mengunggah ulang berita acara, **Then** versi baru tersimpan dan konfirmasi versi sebelumnya tidak berlaku.
- [ ] **AC-F08.6-08** **Given** seluruh konfirmasi sudah lengkap, **When** Ketua Sidang mencoba mengunggah ulang, **Then** ditolak.
- [ ] **AC-F08.6-09** **Given** penilaian belum lengkap, nomor berita acara kosong atau sudah dipakai, atau berkas bukan PDF atau melebihi 10 MB, **When** dikirim, **Then** ditolak dengan alasan. (UCS)

Tidak ada tombol tolak pada konfirmasi; dosen yang tidak setuju menyampaikannya di luar sistem dan Ketua Sidang mengunggah ulang.



#### F08.7 Penilaian proses pembimbingan (Must)

> Sebagai pembimbing, saya ingin menilai proses pembimbingan agar komponen itu masuk nilai akhir.

- **Use case:** UC-17 · **Backlog:** PB-B38 · **Aktor:** Dosen Pembimbing · **Sprint:** Sprint 5
- **Pre-condition:** Rubrik pembimbingan telah dikonfigurasi dan Dosen Pembimbing ditugaskan pada kelompok.
- **Post-condition:** Nilai proses pembimbingan tersimpan dan terkunci.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-15 Menghitung nilai otomatis; «include» UC-19 Mengunci nilai.
- **Perubahan dari User Story lama:** Tetap; relasi kunci nilai tanpa hash.

Kriteria penerimaan:

- [ ] **AC-F08.7-01** **Given** rubrik pembimbingan di konfigurasi, **When** pembimbing mengisi, **Then** nilai tersimpan sebagai komponen nilai akhir.
- [ ] **AC-F08.7-02** **Given** dosen yang hanya menjadi penguji kelompok itu, **When** membuka form, **Then** ditolak.


#### F08.8 Penilaian proses pengujian (Must)

> Sebagai penguji, saya ingin menilai proses pengujian dengan rubrik agar komponen itu masuk nilai akhir.

- **Use case:** UC-18 · **Backlog:** PB-B39 · **Aktor:** Dosen Penguji · **Sprint:** Sprint 5
- **Pre-condition:** Rubrik pengujian telah dikonfigurasi dan Dosen Penguji ditugaskan pada kelompok.
- **Post-condition:** Nilai proses pengujian tersimpan dan terkunci.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-15 Menghitung nilai otomatis; «include» UC-19 Mengunci nilai.
- **Perubahan dari User Story lama:** Baru.

Kriteria penerimaan:

- [ ] **AC-F08.8-01** **Given** rubrik pengujian di konfigurasi, **When** penguji mengisi, **Then** nilai tersimpan sebagai komponen nilai akhir.
- [ ] **AC-F08.8-02** **Given** dosen yang bukan penguji kelompok itu, **When** membuka form, **Then** ditolak.
- [ ] **AC-F08.8-03** **Given** nilai dikirim, **When** tersimpan, **Then** nilai dikunci (F08.9).


#### F08.9 Kunci nilai dan buka kunci oleh Koordinator (Must)

> Sebagai Koordinator, saya ingin nilai terkunci setelah dikirim dan hanya saya yang dapat membuka dengan alasan agar nilai tidak berubah diam-diam.

- **Use case:** UC-19 · **Backlog:** PB-B42 · **Aktor:** Koordinator TA · **Sprint:** Sprint 6
- **Pre-condition:** Penilai telah mengirim nilai (UC-14, UC-17, atau UC-18).
- **Post-condition:** Nilai tetap terkunci kecuali dibuka Koordinator TA dengan alasan yang tercatat.
- **Relasi use case:** di-«include» oleh UC-14, UC-17, dan UC-18; «include» Login (Modul 1, F00.1); di-«extend» oleh Membuka kunci nilai dengan alasan [nilai perlu diubah].
- **Perubahan dari User Story lama:** Dulu F08.8; hash integritas dihapus; SP 5 menjadi 3.

Kriteria penerimaan:

- [ ] **AC-F08.9-01** **Given** penilai mengirim nilai, **When** tersimpan, **Then** nilai terkunci dan tidak dapat diubah penilai.
- [ ] **AC-F08.9-02** **Given** Koordinator membuka kunci tanpa alasan, **When** disimpan, **Then** ditolak.
- [ ] **AC-F08.9-03** **Given** Koordinator membuka kunci dengan alasan, **When** disimpan, **Then** nilai terbuka untuk penilai itu dan alasan tercatat di riwayat.
- [ ] **AC-F08.9-04** **Given** penilai mengirim ulang setelah kunci dibuka, **When** tersimpan, **Then** nilai kembali terkunci dan dihitung ulang (F08.5). (UCS)
- [ ] **AC-F08.9-05** **Given** pengguna selain Koordinator, **When** mencoba membuka kunci, **Then** akses ditolak. (UCS)


#### F08.10 Dukungan sidang daring (Should)

> Sebagai BAAF, saya ingin mendukung sidang daring (tautan rapat dan rekaman) agar sidang jarak jauh bisa berjalan.

- **Use case:** UC-20 · **Backlog:** PB-B62 · **Aktor:** BAAF · **Sprint:** Backlog (jika waktu)
- **Pre-condition:** Jadwal sidang ditetapkan daring (UC-08).
- **Post-condition:** Tautan rapat dan rekaman sidang daring tersedia bagi pihak terkait.
- **Relasi use case:** «extend» ke UC-08 Menetapkan ruangan dan tautan daring [sidang dilaksanakan daring].
- **Perubahan dari User Story lama:** Dulu F08.9.

Kriteria penerimaan (draf, ditulis lengkap saat masuk sprint):

- [ ] **AC-F08.10-01** **Given** jadwal ditetapkan daring (F07.2), **When** BAAF mengisi atau memperbarui tautan rapat, **Then** tautan tampil bagi mahasiswa, pembimbing, dan penguji kelompok.
- [ ] **AC-F08.10-02** **Given** sidang daring selesai, **When** BAAF menyimpan tautan rekaman, **Then** rekaman dapat dibuka pihak terkait.
- [ ] **AC-F08.10-03** **Given** tautan tidak valid, **When** disimpan, **Then** ditolak.

### 5.4 M09 — Revisi Pasca Sidang

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-21 | F09.1 | PB-B40 | Daftar revisi wajib otomatis dari file feedback | Sistem | Must | 3 | S5 |
| UC-22 | F09.2 | PB-B41 | Unggah dokumen revisi disertai tanggapan per lembar masukan | MHS | Must | 3 | S5 |
| UC-23 | F09.3 | PB-B43 | Approval revisi oleh penguji dan pembimbing | PGJ, PBB | Must | 5 | S6 |
| UC-24 | F09.4 | PB-B44 | Tenggat revisi, pengingat, dan eskalasi ke Ketua Sidang | Sistem, PBB | Must | 5 | S6 |


#### F09.1 Daftar revisi wajib otomatis dari file feedback (Must)

> Sebagai mahasiswa, saya ingin daftar revisi wajib tersedia otomatis dari file feedback penguji dan pembimbing agar tidak ada yang terlewat.

- **Use case:** UC-21 · **Backlog:** PB-B40 · **Aktor:** Sistem · **Sprint:** Sprint 5
- **Pre-condition:** Keputusan sidang Lulus Dengan Perbaikan sudah dikonfirmasi seluruh dosen (UC-16) dan dosen telah mengirim file feedback (UC-13).
- **Post-condition:** Daftar revisi wajib tersedia dan dapat ditinjau mahasiswa.
- **Relasi use case:** di-«include» oleh UC-13 Mengisi lembar masukan.
- **Perubahan dari User Story lama:** Sumber diubah menjadi file feedback penguji dan pembimbing; SP 5 menjadi 3.

Kriteria penerimaan:

- [ ] **AC-F09.1-01** **Given** keputusan Lulus Dengan Perbaikan sudah dikonfirmasi lengkap dan file feedback dikirim penguji dan pembimbing, **When** mahasiswa membuka menu Revisi, **Then** file feedback tampil sebagai daftar revisi wajib.
- [ ] **AC-F09.1-02** **Given** Lulus Tanpa Perbaikan, **When** berita acara dikonfirmasi lengkap, **Then** daftar revisi tidak dibuat.
- [ ] **AC-F09.1-03** **Given** belum ada file feedback yang dikirim, **When** mahasiswa membuka menu Revisi, **Then** keterangan daftar revisi belum tersedia tampil. (UCS)


#### F09.2 Unggah dokumen revisi disertai tanggapan (Must)

> Sebagai mahasiswa, saya ingin mengunggah dokumen revisi disertai tanggapan atas tiap lembar masukan agar penguji dan pembimbing mudah memeriksa.

- **Use case:** UC-22 · **Backlog:** PB-B41 · **Aktor:** Mahasiswa · **Sprint:** Sprint 5
- **Pre-condition:** Daftar revisi wajib tersedia (UC-21) dan mahasiswa telah login.
- **Post-condition:** Dokumen revisi dan tanggapan tersimpan dan menunggu persetujuan.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Tanggapan tidak lagi per poin. Versi 2.1: tanggapan diisi per lembar masukan dosen, catatan umum opsional (mengikuti desain Figma).

Kriteria penerimaan:

- [ ] **AC-F09.2-01** **Given** daftar revisi tersedia, **When** mahasiswa mengunggah satu dokumen revisi (PDF maksimal 10 MB) beserta tanggapan untuk setiap lembar masukan, **Then** revisi tersimpan dan masuk antrean pemeriksaan.
- [ ] **AC-F09.2-02** **Given** ada lembar masukan yang belum ditanggapi, **When** dikirim, **Then** ditolak dengan menyebut lembar yang kurang.
- [ ] **AC-F09.2-03** **Given** revisi dikembalikan, **When** mahasiswa mengunggah versi baru, **Then** dokumen dan tanggapan versi lama tetap tersimpan.
- [ ] **AC-F09.2-04** **Given** catatan umum dikosongkan, **When** dikirim dengan dokumen dan tanggapan lengkap, **Then** revisi tetap diterima.
- [ ] **AC-F09.2-05** **Given** dosen mengunggah ulang file feedback, **When** mahasiswa mengirim revisi berikutnya, **Then** tanggapan untuk lembar versi baru wajib ditulis ulang.



#### F09.3 Approval revisi oleh penguji dan pembimbing (Must)

> Sebagai penguji/pembimbing, saya ingin menyetujui revisi secara digital agar tidak memakai Formulir Revisi.

- **Use case:** UC-23 · **Backlog:** PB-B43 · **Aktor:** Dosen Penguji, Dosen Pembimbing · **Sprint:** Sprint 6
- **Pre-condition:** Mahasiswa telah mengunggah dokumen revisi (UC-22).
- **Post-condition:** Revisi selesai bila seluruh penguji dan pembimbing menyetujui.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan:

- [ ] **AC-F09.3-01** **Given** revisi diunggah, **When** tiap penguji dan pembimbing memeriksa, **Then** revisi dapat disetujui atau dikembalikan dengan catatan.
- [ ] **AC-F09.3-02** **Given** semua penguji dan pembimbing setuju, **When** disimpan, **Then** revisi dinyatakan selesai.
- [ ] **AC-F09.3-03** **Given** dosen mengembalikan revisi tanpa catatan, **When** disimpan, **Then** ditolak. (UCS)
- [ ] **AC-F09.3-04** **Given** salah satu dosen mengembalikan revisi, **When** disimpan, **Then** mahasiswa mengunggah versi baru (F09.2). (UCS)


#### F09.4 Tenggat revisi, pengingat, dan eskalasi ke Ketua Sidang (Must)

> Sebagai sistem, saya ingin mengirim pengingat dan eskalasi atas tenggat revisi yang ditetapkan Ketua Sidang agar revisi tidak terlambat.

- **Use case:** UC-24 · **Backlog:** PB-B44 · **Aktor:** Sistem; Dosen Pembimbing 1 (Ketua Sidang) menetapkan tenggat · **Sprint:** Sprint 6
- **Pre-condition:** Terdapat revisi berjalan.
- **Post-condition:** Tenggat tercatat beserta riwayatnya; pengingat dan eskalasi terkirim sesuai kondisi tenggat.
- **Relasi use case:** «include» Mengirim notifikasi (F00.7); di-«extend» oleh Mengeskalasi ke Ketua Sidang [revisi lewat tenggat].
- **Perubahan dari User Story lama:** Eskalasi diubah dari Koordinator ke Ketua Sidang. Versi 2.1: tenggat ditetapkan dan dapat diubah Ketua Sidang, bukan diambil dari timeline (mengikuti desain Figma); menggantikan alur pengajuan perpanjangan (F09.5, dihapus).

Kriteria penerimaan:

- [ ] **AC-F09.4-01** **Given** revisi berjalan, **When** Ketua Sidang menetapkan tenggat yang tidak lebih awal dari tanggal pelaksanaan, **Then** tenggat tersimpan dan mahasiswa menerima notifikasi.
- [ ] **AC-F09.4-02** **Given** tenggat sudah ditetapkan dan mendekat, **When** diperiksa, **Then** mahasiswa menerima pengingat.
- [ ] **AC-F09.4-03** **Given** tenggat lewat dan revisi belum selesai, **When** diperiksa, **Then** eskalasi terkirim ke Pembimbing 1 (Ketua Sidang).
- [ ] **AC-F09.4-04** **Given** revisi sudah diunggah sebelum tenggat, **When** tenggat mendekat, **Then** pengingat tidak dikirim.
- [ ] **AC-F09.4-05** **Given** pengiriman pengingat atau eskalasi gagal, **When** diperiksa, **Then** kegagalan dicatat dan dicoba lagi pada pemeriksaan berikutnya. (UCS)
- [ ] **AC-F09.4-06** **Given** tenggat sudah ditetapkan, **When** Ketua Sidang mengubahnya, **Then** tenggat baru berlaku, perubahan tercatat di riwayat, dan mahasiswa menerima notifikasi. Permintaan tambahan waktu disampaikan di luar sistem.
- [ ] **AC-F09.4-07** **Given** dosen selain Pembimbing 1, atau tanggal lebih awal dari tanggal pelaksanaan, **When** menetapkan tenggat, **Then** ditolak.
- [ ] **AC-F09.4-08** **Given** tenggat belum ditetapkan, **When** diperiksa, **Then** pengingat dan eskalasi tidak dikirim.


### 5.5 M10 — Nilai Akhir

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-26 | F10.1 | PB-B45 | Input nilai administrasi | KOOR | Must | 3 | S6 |
| UC-27 | F10.2 | PB-B46 | Rekap nilai akhir TA-I dan TA-II | Sistem | Must | 5 | S6 |
| UC-28 | F10.3 | PB-B47 | Konversi nilai angka ke huruf | Sistem | Must | 2 | S6 |
| UC-29 | F10.4 | PB-B48 | Finalisasi dan publikasi nilai | KOOR | Must | 3 | S6 |
| UC-30 | F10.5 | PB-B49 | Ekspor nilai ke Excel | KOOR | Must | 3 | S6 |
| UC-31 | F10.6 | PB-B64 | Pengajuan sanggahan nilai | MHS, KOOR | Should | 3 | — |


#### F10.1 Input nilai administrasi (Must)

> Sebagai Koordinator, saya ingin menginput nilai administrasi agar komponen itu masuk nilai akhir.

- **Use case:** UC-26 · **Backlog:** PB-B45 · **Aktor:** Koordinator TA · **Sprint:** Sprint 6
- **Pre-condition:** Rubrik administrasi telah dikonfigurasi dan Koordinator TA telah login.
- **Post-condition:** Nilai administrasi tersimpan.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan:

- [ ] **AC-F10.1-01** **Given** rubrik administrasi di konfigurasi, **When** Koordinator mengisi, **Then** nilai tersimpan.
- [ ] **AC-F10.1-02** **Given** nilai di luar rentang rubrik, **When** disimpan, **Then** ditolak.
- [ ] **AC-F10.1-03** **Given** nilai akhir belum difinalisasi, **When** Koordinator mengubah nilai administrasi, **Then** perubahan tersimpan. (UCS)


#### F10.2 Rekap nilai akhir TA-I dan TA-II (Must)

> Sebagai sistem, saya ingin merekap nilai akhir TA-I dan TA-II sesuai bobot prodi.

- **Use case:** UC-27 · **Backlog:** PB-B46 · **Aktor:** Sistem · **Sprint:** Sprint 6
- **Pre-condition:** Koordinator TA menjalankan finalisasi nilai (UC-29).
- **Post-condition:** Nilai akhir TA-I dan TA-II terekap.
- **Relasi use case:** di-«include» oleh UC-29 Memfinalisasi dan mempublikasikan nilai; «include» UC-28 Mengonversi nilai angka ke huruf.
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan:

- [ ] **AC-F10.2-01** **Given** semua komponen terisi, **When** direkap, **Then** nilai akhir sesuai bobot konfigurasi prodi.
- [ ] **AC-F10.2-02** **Given** komponen belum lengkap, **When** direkap, **Then** nilai akhir belum dihitung dan komponen yang kurang disebutkan.


#### F10.3 Konversi nilai angka ke huruf (Must)

> Sebagai sistem, saya ingin mengonversi angka ke huruf sesuai skala prodi.

- **Use case:** UC-28 · **Backlog:** PB-B47 · **Aktor:** Sistem · **Sprint:** Sprint 6
- **Pre-condition:** Nilai akhir angka telah direkap (UC-27).
- **Post-condition:** Nilai huruf tersimpan bersama nilai angka.
- **Relasi use case:** di-«include» oleh UC-27 Merekap nilai akhir TA-I dan TA-II.
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan:

- [ ] **AC-F10.3-01** **Given** nilai angka, **When** dikonversi, **Then** huruf sesuai skala konfigurasi.
- [ ] **AC-F10.3-02** **Given** skala diubah di konfigurasi, **When** dikonversi, **Then** skala baru dipakai tanpa perubahan kode.


#### F10.4 Finalisasi dan publikasi nilai (Must)

> Sebagai Koordinator, saya ingin memfinalisasi dan mempublikasikan nilai ke mahasiswa.

- **Use case:** UC-29 · **Backlog:** PB-B48 · **Aktor:** Koordinator TA · **Sprint:** Sprint 6
- **Pre-condition:** Semua nilai penilai terkunci dan nilai administrasi telah diisi.
- **Post-condition:** Nilai akhir final dan dapat dilihat mahasiswa.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-27 Merekap nilai akhir TA-I dan TA-II.
- **Perubahan dari User Story lama:** Relasi tanda tangan digital dihapus.

Kriteria penerimaan:

- [ ] **AC-F10.4-01** **Given** semua nilai terkunci dan nilai administrasi terisi, **When** Koordinator memfinalisasi, **Then** nilai menjadi final.
- [ ] **AC-F10.4-02** **Given** nilai dipublikasikan, **When** mahasiswa membuka dashboard, **Then** nilai akhir dapat dilihat.
- [ ] **AC-F10.4-03** **Given** syarat belum lengkap, **When** difinalisasi, **Then** ditolak dan syarat yang kurang disebutkan.


#### F10.5 Ekspor nilai ke Excel (Must)

> Sebagai Koordinator, saya ingin mengekspor nilai ke Excel agar bisa direkap.

- **Use case:** UC-30 · **Backlog:** PB-B49 · **Aktor:** Koordinator TA · **Sprint:** Sprint 6
- **Pre-condition:** Nilai telah final.
- **Post-condition:** File Excel nilai terunduh.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Aktor BAAF dihapus; BAAF tidak berhak melihat nilai.

Kriteria penerimaan:

- [ ] **AC-F10.5-01** **Given** nilai final, **When** Koordinator mengekspor per periode dan prodi, **Then** file Excel nilai terunduh.
- [ ] **AC-F10.5-02** **Given** BAAF atau pengguna lain, **When** mencoba mengekspor nilai, **Then** ditolak.
- [ ] **AC-F10.5-03** **Given** belum ada nilai final pada filter yang dipilih, **When** diekspor, **Then** keterangan data kosong tampil. (UCS)


#### F10.6 Pengajuan sanggahan nilai (Should)

> Sebagai mahasiswa, saya ingin mengajukan sanggahan nilai.

- **Use case:** UC-31 · **Backlog:** PB-B64 · **Aktor:** Mahasiswa, Koordinator TA · **Sprint:** Backlog (jika waktu)
- **Pre-condition:** Nilai telah dipublikasikan (UC-29).
- **Post-condition:** Sanggahan tercatat beserta keputusannya.
- **Relasi use case:** «extend» ke Melihat nilai terpublikasi [mahasiswa keberatan atas nilai].
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan (draf, ditulis lengkap saat masuk sprint):

- [ ] **AC-F10.6-01** **Given** nilai sudah dipublikasikan, **When** mahasiswa mengajukan sanggahan dengan alasan, **Then** Koordinator menerima notifikasi.
- [ ] **AC-F10.6-02** **Given** Koordinator menerima atau menolak dengan catatan, **When** disimpan, **Then** keputusan tampil bagi mahasiswa; bila diterima, Koordinator membuka kunci nilai terkait (F08.9).
- [ ] **AC-F10.6-03** **Given** alasan kosong, **When** dikirim, **Then** ditolak.

### 5.6 M11 — Artefak Akhir dan Kelulusan

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-32 | F11.1 | PB-B50 | Checklist artefak akhir | MHS | Must | 3 | S6 |
| UC-33 | F11.2 | PB-B51 | Persetujuan artefak oleh pembimbing | PBB | Must | 2 | S6 |
| UC-34 | F11.3 | PB-B52 | Surat Tanda Telah Menyelesaikan Sidang | BAAF | Must | 3 | S6 |
| UC-35 | F11.4 | PB-B53 | Surat Keterangan Lulus TA | BAAF | Must | 3 | S6 |
| UC-36 | F11.5 | PB-B65 | Repositori judul dan abstrak TA | Semua (login) | Should | 3 | — |


#### F11.1 Checklist artefak akhir (Must)

> Sebagai mahasiswa, saya ingin checklist artefak akhir agar tahu yang harus dikumpulkan.

- **Use case:** UC-32 · **Backlog:** PB-B50 · **Aktor:** Mahasiswa · **Sprint:** Sprint 6
- **Pre-condition:** Mahasiswa telah lulus Sidang TA-II dan login.
- **Post-condition:** Artefak akhir terkirim dan menunggu persetujuan pembimbing.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan:

- [ ] **AC-F11.1-01** **Given** konfigurasi prodi, **When** mahasiswa membuka Artefak Akhir, **Then** checklist artefak sesuai prodi tampil dan tiap item dapat diunggah.
- [ ] **AC-F11.1-02** **Given** item dikembalikan pembimbing, **When** mahasiswa mengunggah ulang, **Then** hanya item itu yang berubah.


#### F11.2 Persetujuan artefak oleh pembimbing (Must)

> Sebagai pembimbing, saya ingin menyetujui artefak agar kualitasnya terjamin.

- **Use case:** UC-33 · **Backlog:** PB-B51 · **Aktor:** Dosen Pembimbing · **Sprint:** Sprint 6
- **Pre-condition:** Mahasiswa telah mengirim artefak akhir (UC-32).
- **Post-condition:** Artefak disetujui pembimbing dan BAAF menerima notifikasi.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» Mengirim notifikasi ke BAAF (F00.7).
- **Perubahan dari User Story lama:** Setelah disetujui langsung lanjut ke penerbitan surat oleh BAAF.

Kriteria penerimaan:

- [ ] **AC-F11.2-01** **Given** artefak diunggah, **When** pembimbing memeriksa, **Then** artefak disetujui atau dikembalikan dengan catatan.
- [ ] **AC-F11.2-02** **Given** semua artefak disetujui, **When** disimpan, **Then** BAAF menerima notifikasi untuk menerbitkan surat.
- [ ] **AC-F11.2-03** **Given** pembimbing mengembalikan artefak tanpa catatan, **When** disimpan, **Then** ditolak. (UCS)


#### F11.3 Surat Tanda Telah Menyelesaikan Sidang (Must)

> Sebagai BAAF, saya ingin menerbitkan Surat Tanda Telah Menyelesaikan Sidang.

- **Use case:** UC-34 · **Backlog:** PB-B52 · **Aktor:** BAAF · **Sprint:** Sprint 6
- **Pre-condition:** Berita acara Sidang TA-II telah terbit (UC-16).
- **Post-condition:** Surat terbit dan dapat diunduh mahasiswa.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» Membuat PDF bernomor (F00.8).
- **Perubahan dari User Story lama:** Dulu F11.4.

Kriteria penerimaan:

- [ ] **AC-F11.3-01** **Given** hasil Sidang TA-II minimal Lulus Dengan Perbaikan, **When** BAAF menerbitkan, **Then** PDF bernomor terbit dan dapat diunduh mahasiswa.
- [ ] **AC-F11.3-02** **Given** hasil Tidak Lulus Dengan Seminar Ulang, **When** BAAF mencoba menerbitkan, **Then** ditolak.


#### F11.4 Surat Keterangan Lulus TA (Must)

> Sebagai BAAF, saya ingin menerbitkan Surat Keterangan Lulus TA dan menandai siap yudisium.

- **Use case:** UC-35 · **Backlog:** PB-B53 · **Aktor:** BAAF · **Sprint:** Sprint 6
- **Pre-condition:** Artefak akhir telah disetujui pembimbing (UC-33) dan nilai final telah dipublikasikan (UC-29).
- **Post-condition:** SKL terbit dan mahasiswa berstatus siap yudisium.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» Membuat PDF bernomor (F00.8).
- **Perubahan dari User Story lama:** Dulu F11.5; syarat artefak diterima BAAF diganti artefak disetujui pembimbing.

Kriteria penerimaan:

- [ ] **AC-F11.4-01** **Given** artefak disetujui pembimbing dan nilai final dipublikasikan, **When** BAAF menerbitkan, **Then** SKL terbit dan mahasiswa ditandai siap yudisium.
- [ ] **AC-F11.4-02** **Given** syarat belum terpenuhi, **When** BAAF mencoba menerbitkan, **Then** ditolak dan syarat yang kurang tampil.


#### F11.5 Repositori judul dan abstrak TA (Should)

> Sebagai pengguna, saya ingin mencari judul dan abstrak TA.

- **Use case:** UC-36 · **Backlog:** PB-B65 · **Aktor:** Semua pengguna · **Sprint:** Backlog (jika waktu)
- **Pre-condition:** Pengguna telah login.
- **Post-condition:** Pengguna menemukan judul dan abstrak TA.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Dulu F11.7.

Kriteria penerimaan (draf, ditulis lengkap saat masuk sprint):

- [ ] **AC-F11.5-01** **Given** pengguna login, **When** mencari dengan kata kunci, **Then** judul, penulis, tahun, dan abstrak TA yang cocok tampil tanpa data nilai.
- [ ] **AC-F11.5-02** **Given** pengguna memilih filter prodi atau tahun, **When** diterapkan, **Then** hasil tersaring.
- [ ] **AC-F11.5-03** **Given** tidak ada hasil, **When** pencarian selesai, **Then** keterangan pencarian kosong tampil.

### 5.7 M12 — Dashboard, Monitoring, dan Laporan

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-37 | F12.1 | PB-B26 | Dashboard mahasiswa | MHS | Must | 5 | S4 |
| UC-38 | F12.2 | PB-B27 | Dashboard dosen | PBB, PGJ | Must | 5 | S4 |
| UC-39 | F12.3 | PB-B28 | Dashboard Koordinator | KOOR | Must | 5 | S4 |
| UC-40 | F12.4 | PB-B54 | Ekspor Excel rekap TA dan SK | BAAF | Must | 3 | S6 |
| UC-41 | F12.5 | PB-B66 | Peringatan dini kelompok tertinggal | Sistem | Should | 3 | — |
| UC-42 | F12.6 | PB-B67 | Statistik lintas prodi dan periode | KOOR | Should | 5 | — |


#### F12.1 Dashboard mahasiswa (Must)

> Sebagai mahasiswa, saya ingin dashboard yang menunjukkan langkah berikutnya agar tidak bingung.

- **Use case:** UC-37 · **Backlog:** PB-B26 · **Aktor:** Mahasiswa · **Sprint:** Sprint 4
- **Pre-condition:** Mahasiswa telah login.
- **Post-condition:** Mahasiswa mengetahui posisi dan langkah berikutnya.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan:

- [ ] **AC-F12.1-01** **Given** mahasiswa login, **When** membuka dashboard, **Then** timeline pribadi dan status tiap tahap tampil.
- [ ] **AC-F12.1-02** **Given** pengajuan ditolak, **When** dashboard dibuka, **Then** langkah berikutnya mengarahkan ke perbaikan dan pengajuan ulang.
- [ ] **AC-F12.1-03** **Given** nilai belum dipublikasikan, **When** dashboard dibuka, **Then** nilai tidak tampil.
- [ ] **AC-F12.1-04** **Given** data Modul 1 tidak tersedia, **When** dashboard dibuka, **Then** bagian terkait menampilkan pesan. (UCS)


#### F12.2 Dashboard dosen (Must)

> Sebagai dosen, saya ingin dashboard bimbingan dan ujian agar tahu tugas saya.

- **Use case:** UC-38 · **Backlog:** PB-B27 · **Aktor:** Dosen Pembimbing, Dosen Penguji · **Sprint:** Sprint 4
- **Pre-condition:** Dosen telah login.
- **Post-condition:** Dosen mengetahui tugas yang harus diselesaikan.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan:

- [ ] **AC-F12.2-01** **Given** dosen login, **When** membuka dashboard, **Then** daftar kelompok bimbingan, daftar ujian, dan approval yang menunggu tampil.
- [ ] **AC-F12.2-02** **Given** dosen menjadi pembimbing dan penguji pada kelompok berbeda, **When** dashboard dibuka, **Then** kedua peran tampil terpisah.
- [ ] **AC-F12.2-03** **Given** kelompok di luar penugasannya, **When** diakses, **Then** ditolak.


#### F12.3 Dashboard Koordinator (Must)

> Sebagai Koordinator, saya ingin dashboard progres semua kelompok agar tahu yang tertinggal.

- **Use case:** UC-39 · **Backlog:** PB-B28 · **Aktor:** Koordinator TA · **Sprint:** Sprint 4
- **Pre-condition:** Koordinator TA telah login dan data timeline serta bimbingan tersedia dari API Modul 1.
- **Post-condition:** Koordinator TA mengetahui kelompok yang tertinggal.
- **Relasi use case:** «include» Login (Modul 1, F00.1); di-«extend» oleh UC-41 Mengirim peringatan dini [ada kelompok tertinggal]; di-«extend» oleh UC-42 Melihat statistik [Koordinator membuka statistik].
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan:

- [ ] **AC-F12.3-01** **Given** data timeline dan bimbingan dari API Modul 1, **When** Koordinator membuka dashboard, **Then** progres per kelompok dan tahap serta keterlambatan tampil.
- [ ] **AC-F12.3-02** **Given** kelompok melewati tenggat, **When** dashboard dibuka, **Then** kelompok ditandai terlambat dan dapat disaring.
- [ ] **AC-F12.3-03** **Given** API Modul 1 tidak merespons, **When** dashboard dibuka, **Then** data terakhir yang tersimpan tampil beserta waktunya. (UCS)


#### F12.4 Ekspor Excel rekap TA dan SK (Must)

> Sebagai BAAF, saya ingin mengekspor rekap TA dan SK ke Excel.

- **Use case:** UC-40 · **Backlog:** PB-B54 · **Aktor:** BAAF · **Sprint:** Sprint 6
- **Pre-condition:** BAAF telah login.
- **Post-condition:** File Excel rekap TA dan SK terunduh.
- **Relasi use case:** «include» Login (Modul 1, F00.1).
- **Perubahan dari User Story lama:** Aktor menjadi BAAF; nilai dikeluarkan dari ekspor.

Kriteria penerimaan:

- [ ] **AC-F12.4-01** **Given** data periode, **When** BAAF mengekspor, **Then** Excel rekap TA dan SK terunduh tanpa kolom nilai.
- [ ] **AC-F12.4-02** **Given** BAAF mencoba mengekspor nilai, **When** diproses, **Then** ditolak.
- [ ] **AC-F12.4-03** **Given** data periode kosong, **When** diekspor, **Then** keterangan data kosong tampil. (UCS)


#### F12.5 Peringatan dini kelompok tertinggal (Should)

> Sebagai Koordinator, saya ingin peringatan dini kelompok tertinggal.

- **Use case:** UC-41 · **Backlog:** PB-B66 · **Aktor:** Sistem · **Sprint:** Backlog (jika waktu)
- **Pre-condition:** Data timeline dan bimbingan tersedia.
- **Post-condition:** Koordinator TA menerima peringatan dini.
- **Relasi use case:** «extend» ke UC-39 Melihat dashboard Koordinator [ada kelompok tertinggal].
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan (draf, ditulis lengkap saat masuk sprint):

- [ ] **AC-F12.5-01** **Given** data timeline dan bimbingan tersedia, **When** pemeriksaan berkala berjalan, **Then** kelompok yang tertinggal timeline atau kurang bimbingan tampil sebagai peringatan di dashboard Koordinator dan Koordinator menerima notifikasi.
- [ ] **AC-F12.5-02** **Given** data tidak tersedia, **When** pemeriksaan berjalan, **Then** pemeriksaan dilewati dan dicatat.


#### F12.6 Statistik lintas prodi dan periode (Should)

> Sebagai Koordinator, saya ingin statistik lintas prodi dan periode.

- **Use case:** UC-42 · **Backlog:** PB-B67 · **Aktor:** Koordinator TA · **Sprint:** Backlog (jika waktu)
- **Pre-condition:** Koordinator TA membuka Dashboard Koordinator (UC-39).
- **Post-condition:** Koordinator TA memperoleh gambaran statistik TA.
- **Relasi use case:** «extend» ke UC-39 Melihat dashboard Koordinator [Koordinator membuka statistik].
- **Perubahan dari User Story lama:** Tetap.

Kriteria penerimaan (draf, ditulis lengkap saat masuk sprint):

- [ ] **AC-F12.6-01** **Given** Koordinator membuka Statistik dari dashboard, **When** halaman tampil, **Then** jumlah kelompok, kelulusan, dan keterlambatan per prodi dan periode tampil.
- [ ] **AC-F12.6-02** **Given** Koordinator mengubah filter prodi atau periode, **When** diterapkan, **Then** statistik diperbarui.
- [ ] **AC-F12.6-03** **Given** data periode kosong, **When** dibuka, **Then** keterangan data kosong tampil.

## 6. Aturan Bisnis

| ID | Aturan | Fitur |
|---|---|---|
| BR-01 | Empat kegiatan asesmen (Seminar Proposal dan Sidang TA-I pada fase TA-I; Seminar Hasil dan Sidang TA-II pada fase TA-II) memakai alur yang sama. Mahasiswa hanya dapat mengajukan kegiatan tahap aktif kelompoknya; kegiatan berikutnya terbuka setelah kegiatan sebelumnya selesai. | F06.1 |
| BR-02 | Satu kelompok hanya boleh punya satu pengajuan yang sedang diproses untuk kegiatan yang sama. | F06.1 |
| BR-03 | Pengajuan masuk antrean approval hanya bila lolos gate: dokumen lengkap, similarity lolos, dan bimbingan cukup menurut API kesiapan maju Modul 1 (F05.9). Bila API tidak merespons, pengajuan tidak diteruskan. Gate dijalankan ulang pada setiap pengajuan ulang. | F06.2 |
| BR-04 | Alur approval asesmen TA adalah Gate → Dosen Pembimbing → Koordinator TA. Tidak ada langkah verifikasi berkas oleh BAAF. Hanya pembimbing kelompok yang dapat memberi persetujuan Layak/Siap Maju. | F06.3, F06.4 |
| BR-05 | Setiap penolakan wajib disertai catatan. Pengajuan ulang kembali melalui gate dan alur approval; riwayat penolakan (penolak, tanggal, catatan) tetap tersimpan. | F06.5 |
| BR-06 | Dewan penguji ditetapkan di Modul 1. Koordinator TA menyusun hari dan jam hanya untuk pengajuan yang sudah disetujui Koordinator dan dewan pengujinya sudah tersedia. | F07.1 |
| BR-07 | BAAF menetapkan ruangan atau tautan daring (salah satu wajib) setelah hari dan jam disusun Koordinator, lalu mempublikasikan jadwal. Jadwal yang belum lengkap tidak dapat dipublikasikan. | F07.2, F07.3 |
| BR-08 | Berkas sidang, lembar masukan, dan form penilaian hanya dapat diakses pembimbing dan penguji yang ditugaskan pada kelompok itu; berkas terbuka setelah jadwal terbit. | F08.1, F08.3, F08.4 |
| BR-09 | Ketua Sidang adalah Dosen Pembimbing 1. Hanya Ketua Sidang yang mengunggah daftar hadir dan berita acara, menetapkan keputusan hasil, serta menetapkan tenggat revisi. | F08.2, F08.6, F09.4 |
| BR-10 | Lembar masukan diisi per dosen per kelompok (bukan per mahasiswa). File feedback dari penguji dan pembimbing menjadi sumber daftar revisi. | F08.3, F09.1 |
| BR-11 | Komponen, bobot penilai, rubrik (sidang, pembimbingan, pengujian, administrasi), skala huruf, dan checklist artefak selalu dibaca dari konfigurasi prodi (Modul 1); perubahan konfigurasi tidak memerlukan perubahan kode. Skor di luar rentang rubrik ditolak. | F08.4, F08.5, F08.7, F08.8, F10.1–F10.3, F11.1 |
| BR-12 | Nilai belum final selama masih ada penilai yang belum mengirim; sistem menyebutkan penilai yang belum mengirim. | F08.5 |
| BR-13 | Keputusan hasil hanya tiga, berlaku setelah berita acara dikonfirmasi lengkap: Lulus Tanpa Perbaikan (kegiatan selesai, tanpa revisi), Lulus Dengan Perbaikan (tahap revisi terbuka), dan Tidak Lulus Dengan Seminar Ulang (mahasiswa mengajukan ulang kegiatan yang sama). | F08.6, F09.1 |
| BR-14 | Nilai terkunci begitu dikirim penilai. Hanya Koordinator TA yang dapat membuka kunci, wajib dengan alasan, dan alasan tercatat di riwayat. | F08.9 |
| BR-15 | Revisi wajib disertai dokumen dan tanggapan untuk setiap lembar masukan; catatan umum opsional; versi lama tetap tersimpan. Revisi selesai bila semua penguji dan pembimbing menyetujui. | F09.2, F09.3 |
| BR-16 | Tenggat revisi ditetapkan dan dapat diubah Ketua Sidang, tidak lebih awal dari tanggal pelaksanaan, dengan riwayat perubahan. Pengingat dikirim saat tenggat mendekat (tidak dikirim bila revisi sudah diunggah); revisi lewat tenggat dieskalasi ke Ketua Sidang. | F09.4 |
| BR-17 | Finalisasi nilai hanya bila semua nilai terkunci dan nilai administrasi terisi. Mahasiswa melihat nilai hanya setelah dipublikasikan Koordinator. | F10.4, F12.1 |
| BR-18 | BAAF tidak berhak melihat atau mengekspor nilai. Ekspor nilai hanya oleh Koordinator; ekspor BAAF (rekap TA dan SK) tidak memuat kolom nilai. | F10.5, F12.4 |
| BR-19 | Artefak akhir cukup disetujui pembimbing; setelah semua artefak disetujui, BAAF menerima notifikasi untuk menerbitkan surat. Item yang dikembalikan hanya diunggah ulang item itu. | F11.1, F11.2 |
| BR-20 | STMS hanya terbit untuk hasil Sidang TA-II minimal Lulus Dengan Perbaikan. | F11.3 |
| BR-21 | SKL hanya terbit bila artefak disetujui pembimbing dan nilai final sudah dipublikasikan; saat terbit, mahasiswa ditandai siap yudisium. | F11.4 |
| BR-22 | STMS dan SKL dibuat sebagai PDF bernomor melalui generator Modul 1 (F00.8); notifikasi memakai layanan Modul 1 (F00.7). | F07.3, F11.3, F11.4 |
| BR-23 | Setiap persetujuan, penolakan, perubahan status, publikasi, dan pembukaan kunci tercatat pelaku dan waktunya. | Semua |
| BR-24 | Status hasil asesmen per tahap (keputusan berita acara yang sudah dikonfirmasi lengkap) dikirim ke Modul 1 tanpa data nilai. | F08.6, PB-B55 |
| BR-25 | Templat daftar hadir, lembar masukan (Seminar Proposal dan Seminar Hasil), dan berita acara adalah berkas Word dari tim yang dipasang lewat seeder; sistem hanya menyimpan dan menyajikannya. Unggahan maksimal 10 MB: daftar hadir PDF/JPG/PNG, file feedback PDF/DOCX, berita acara dan dokumen revisi PDF. | F08.2, F08.3, F08.6, F09.2 |
| BR-26 | Berita acara dikonfirmasi Pembimbing 2, Penguji 1, dan Penguji 2. Nomor berita acara diisi manual dan unik. Unggah ulang hanya sebelum konfirmasi lengkap dan membatalkan konfirmasi sebelumnya. Tidak ada penolakan di sistem. | F08.6 |


### 6.1 Model Nilai

Semua angka di bawah adalah **konfigurasi bawaan S1IF** yang dibaca dari Modul 1, bukan aturan yang ditanam di kode.

| Unsur | Ketentuan |
|---|---|
| Komponen | Sidang (rubrik F08.4, penguji dan pembimbing), proses pembimbingan (F08.7, pembimbing), proses pengujian (F08.8, penguji, baru), dan administrasi (F10.1, Koordinator). |
| Rubrik sidang S1IF | Butir A Deliverables 40%, B1 Presentation: Delivery 5%, B2 Presentation: Organization 5%, C Questions and Answers 50%; skor 0–100 per butir, per penilai, per mahasiswa. |
| Rubrik pembimbingan S1IF | A 20%, B1 20%, B2 30%, C1 20%, C2 10%. |
| Rubrik pengujian | Belum ada di konfigurasi S1IF; butir dan bobot perlu ditetapkan (Bab 10). |
| Bobot nilai akhir fase | Dari konfigurasi prodi. Rumus v1.1 (NA = 0,40·NS + 0,45·NB + 0,15·NAD) belum memuat komponen pengujian sehingga perlu dikonfirmasi ulang (Bab 10). |
| Skala huruf | A ≥ 79,5; AB ≥ 72; B ≥ 64,5; BC ≥ 57; C ≥ 49,5; D ≥ 34; E < 34 (batas bawah inklusif). |
| Lulus fase | Minimal BC (57). Mahasiswa yang belum dinilai ditampilkan "belum dinilai", bukan E. |
| Seminar Proposal dan Seminar Hasil | Tanpa nilai angka; hanya keputusan hasil. |

### 6.2 Keputusan Hasil

| Keputusan | Tindak lanjut |
|---|---|
| Lulus Tanpa Perbaikan | Kegiatan selesai; daftar revisi tidak dibuat. |
| Lulus Dengan Perbaikan | Tahap revisi (M09) terbuka; untuk Sidang TA-II, STMS dapat diterbitkan. |
| Tidak Lulus Dengan Seminar Ulang | Mahasiswa diarahkan mengajukan ulang kegiatan yang sama melalui F06.1; STMS tidak dapat diterbitkan. |

## 7. Kebutuhan Non-Fungsional

| ID | Parameter | Kebutuhan |
|---|---|---|
| SRS-NFR-01 | Keamanan | Otorisasi di sisi server (Gate/Policy) untuk setiap aksi dan endpoint, bukan hanya menyembunyikan menu; akses tidak berhak menghasilkan HTTP 403. |
| SRS-NFR-02 | Keamanan | Semua halaman dan form Modul 2 dilindungi CSRF, Policy/Gate, dan rate limiting dari Modul 1 serta memvalidasi input melalui Form Request. |
| SRS-NFR-03 | Keamanan (proteksi API) | Endpoint `/api/v1` Modul 2 hanya menerima permintaan berkredensial (token dengan ability `modul2:*`); permintaan tanpa kredensial, lintas kelompok, dan lintas peran ditolak. Menggantikan kebutuhan tanda tangan digital v1.1 yang dihapus. |
| SRS-NFR-04 | Integritas | Nilai terkunci setelah dikirim; perubahan hanya setelah Koordinator membuka kunci dengan alasan yang tercatat. |
| SRS-NFR-05 | Auditabilitas | Persetujuan, penolakan, perubahan status, publikasi, dan pembukaan kunci tercatat siapa, kapan, dan apa pada entitas terkait. |
| SRS-NFR-06 | Privasi | Berkas dan nilai hanya dapat diakses pihak berwenang (pembimbing dan penguji kelompok, mahasiswa kelompok setelah publikasi, Koordinator prodi); BAAF tidak mengakses nilai. |
| SRS-NFR-07 | Paperless | Arsip kegiatan asesmen tersimpan di sistem: daftar hadir dan berita acara sebagai unggahan dari templat; STMS dan SKL dihasilkan sistem dalam PDF bernomor. |
| SRS-NFR-08 | Konfigurabilitas | Aturan yang berbeda antarprodi (rubrik, bobot, skala, checklist artefak) tidak ditanam di kode. |
| SRS-NFR-09 | Kinerja (usulan) | Halaman utama dan dashboard tampil dalam 3 detik pada kondisi normal; pembuatan satu PDF dalam 10 detik. |
| SRS-NFR-10 | Usabilitas | Dashboard menampilkan langkah berikutnya; pesan penolakan menyebut apa yang harus diperbaiki; tampilan responsif dan konsisten dengan Modul 1. |
| SRS-NFR-11 | Keandalan | Kegagalan notifikasi atau PDF tidak menghilangkan status (jadwal tetap terbit, keputusan tetap tersimpan) dan dapat dicoba ulang. Kegagalan API Modul 1 tidak meneruskan pengajuan yang belum diperiksa gate. |
| SRS-NFR-12 | Pemeliharaan | Kode modul terpisah (migration, model, controller, rute, halaman) dan memakai mock JSON saat API Modul 1 belum tersedia; pergantian ke API asli tanpa mengubah logika inti (PB-B29). |
| SRS-NFR-13 | Pengujian | Tiap fitur Must memiliki skenario uji dan lulus uji fungsional sebelum presentasi (PB-B57). |
| SRS-NFR-14 | Ketersediaan (usulan) | Sistem dapat diakses selama masa pengajuan, seminar/sidang, revisi, dan penerbitan surat. Basis data dicadangkan berkala (usulan: harian). |
| SRS-NFR-15 | Kompatibilitas | Berjalan pada peramban modern (usulan: Chrome, Firefox, Edge, Safari) dengan tampilan responsif; dijalankan dengan Docker Compose. |
| SRS-NFR-16 | Keamanan transport dan data | Seluruh akses melalui HTTPS (TLS); kata sandi di-hash dengan bcrypt/argon2 (Modul 1); kolom sensitif disimpan terenkripsi (encrypted cast AES-256). |
| SRS-NFR-17 | Kapasitas (usulan) | Satu periode TA (usulan: 300 pengguna terdaftar, 50 pengguna bersamaan, berkas maksimal 10 MB) tanpa penurunan kinerja di luar SRS-NFR-09. |
| SRS-NFR-18 | Kepatuhan pengujian | Pengujian unit dan fitur memakai Pest, termasuk uji Policy per peran dan uji penolakan akses lintas kelompok dan lintas prodi; dijalankan otomatis oleh GitHub Actions. Demo keamanan Sprint 7 menunjukkan otentikasi aman, enkripsi data sensitif, proteksi API, dan kunci nilai F08.9 (PB-B59). |


## 8. Teknis dan Integrasi

### 8.1 Arsitektur

| Aspek | Keputusan |
|---|---|
| Aplikasi | Laravel modular monolith untuk Modul 1 dan 2; Blade + Livewire; Tailwind CSS; Vite. Versi Laravel (11 atau 13) disamakan dengan Kelompok 4 dan dikonfirmasi dosen PABWE (PB-B16). |
| Kode Modul 2 | `app/Modules/Modul2/Features/{Submissions, Scheduling, Assessment, Revisions, FinalGrades, Graduation, Progress}`; folder `Signatures` dihapus. |
| Basis data | PostgreSQL 17; skema bersama dengan Kelompok 4 (PB-B15). |
| Route | Web (URL Indonesia, nama `m2.*`) dan REST `/api/v1` (Sanctum, ability `modul2:*`); keduanya memanggil Service yang sama. |
| Integrasi | Hanya melalui kontrak `App\Contracts\Modul1`; mock JSON sejak Sprint 4, API asli pada deploy Sprint 6 (PB-B56). |
| Autentikasi | Dari Modul 1 (sesi dan peran). |
| Kesalahan | 409 aturan bisnis atau data terkunci; 422 validasi atau catatan kosong; 403 lintas kelompok, prodi, atau peran; 503 bila API Modul 1 tidak merespons. |
| Pengujian | Pest (unit, fitur, Arch), Pint, GitHub Actions. |


### 8.2 Kontrak Modul 1 yang Dipakai

| Kontrak | Penyedia | Kegunaan | Fitur |
|---|---|---|---|
| `ReadinessService` (API F05.9) | Readiness | Gate: dokumen lengkap, similarity lolos, bimbingan cukup | F06.2 |
| `GuidanceReader` (API F04.5) | Bimbingan | Data bimbingan untuk dashboard dan peringatan dini | F12.3, F12.5 |
| `TimelineReader` (API F01.3) | Timeline | Tahap aktif, keterlambatan | F06.1, F12.1, F12.3 |
| `ConfigurationReader` | Configuration | Rubrik (sidang, pembimbingan, pengujian, administrasi), bobot, skala huruf, checklist artefak | F08.4, F08.5, F08.7, F08.8, F10.1–F10.3, F11.1 |
| `GroupAccessGate` | Grouping | Otorisasi: anggota, Pembimbing 1/2, penguji, Koordinator prodi | Semua |
| `ExaminerAssignmentReader` | Grouping | Dewan penguji hasil penetapan di Modul 1 | F07.1, F08.1, F08.3, F08.4, F08.8 |
| `RoomReader` | MasterData | Master ruangan untuk BAAF | F07.2 |
| `DocumentReader` | Documents | Berkas pengajuan dan berkas sidang | F06.1, F08.1 |
| `FileStorageService` | Files | Unggah berkas, templat, daftar hadir, berita acara, file feedback, revisi, artefak; penyimpanan PDF | F08.2, F08.3, F08.6, F09.2, F11.1 |
| `PdfGenerator` (F00.8) | Documents | PDF bernomor: STMS, SKL | F11.3, F11.4 |
| `NotificationService` (F00.7) | Notifications | Notifikasi in-app untuk perubahan status, undangan, pengingat, eskalasi | F07.3, F07.4, F09.4, F11.2 |
| `PeriodReader` | MasterData | Filter periode dan prodi | F10.5, F12.4, F12.6 |
| `AssessmentStatusProvider` (disediakan Kelompok 5) | Modul 2 → Modul 1 | Status hasil per kegiatan tanpa data nilai | F08.6, PB-B55 |

Nama kontrak masih usulan dan difinalkan dalam kontrak integrasi tertulis dengan Kelompok 4 (PB-B15).


### 8.3 Data

Entitas Modul 2 mengikuti Class Diagram Modul 2 v2.0. Nama tabel difinalkan saat ERD diperbarui (PB-B30).

| Fitur | Kelas (Class Diagram v2.0) |
|---|---|
| `Submissions` (M06) | `PengajuanAsesmen`, `HasilGate`, `LangkahApproval` |
| `Scheduling` (M07) | `Jadwal`, `RiwayatJadwal` |
| `Assessment` (M08) | `DaftarHadir`, `BeritaAcara`, `KonfirmasiBeritaAcara`, `LembarMasukan`, `Penilaian`, `DetailNilai`, `RiwayatBukaKunci`, `HasilAsesmen`, `SidangDaring` |
| `Revisions` (M09) | `DaftarRevisi`, `DokumenRevisi`, `TanggapanRevisi`, `PersetujuanRevisi`, `NotifikasiTenggat` |
| `FinalGrades` (M10) | `NilaiAdministrasi`, `NilaiAkhir`, `SanggahanNilai` |
| `Graduation` (M11) | `ArtefakAkhir`, `SuratKelulusan`, `RepositoriTA` |
| `Progress` (M12) | `DashboardMahasiswa`, `DashboardDosen`, `DashboardKoordinator` («view»), `EksporRekap`, `PeringatanDini`, `StatistikTA` |
| Enumerasi | `StatusPengajuan`, `KeputusanApproval`, `StatusJadwal`, `JenisPenilaian` (SIDANG, PEMBIMBINGAN, PENGUJIAN, ADMINISTRASI), `KeputusanHasil` (tiga kategori), `StatusRevisi`, `StatusArtefak`, `JenisSurat` (STMS, SKL) |

Penyesuaian tabel dituangkan di [ERD Modul 2 v2.1](ERD-modul2.md): daftar hadir menjadi unggahan berversi, berita acara dan konfirmasinya disimpan tersendiri, tanggapan revisi per lembar masukan, tenggat dicatat beserta penetapnya, dan tabel perpanjangan tenggat dihapus.


## 9. Rencana Rilis

| Sprint | Item | SP | Fokus | Fitur |
|---|---|---|---|---|
| Sprint 4 | 11 | 43 | pengajuan dan approval, ruangan dan publikasi jadwal, dashboard | F06.1, F06.2, F06.3, F06.4, F06.5, F06.6, F07.2, F07.3, F12.1, F12.2, F12.3 |
| Sprint 5 | 11 | 38 | penyusunan jadwal, pelaksanaan sidang dan penilaian, awal revisi | F07.1, F08.1, F08.2, F08.3, F08.4, F08.5, F08.6, F08.7, F08.8, F09.1, F09.2 |
| Sprint 6 | 13 | 43 | kunci nilai, approval dan tenggat revisi, nilai akhir, artefak dan surat, ekspor | F08.9, F09.3, F09.4, F10.1, F10.2, F10.3, F10.4, F10.5, F11.1, F11.2, F11.3, F11.4, F12.4 |
| Should | 6 | 20 | dikerjakan bila seluruh Must di sprint itu selesai | F07.4, F08.10, F10.6, F11.5, F12.5, F12.6 |
| **Jumlah** | 41 | 144 |  |  |


- **Item non-fitur per sprint** (Product Backlog): Sprint 4 — validasi ulang pembagian modul (PB-B17, selesai) dan mock JSON API Modul 1 (PB-B29); Sprint 5 — pembaruan artefak analisis dan desain (PB-B30); Sprint 6 — status hasil asesmen ke Modul 1 (PB-B55) dan deploy bersama Modul 1 (PB-B56); Sprint 7 — eksekusi test plan (PB-B57), uji integrasi end-to-end (PB-B58), uji dan demo keamanan (PB-B59); Minggu 16 — presentasi (PB-B60).
- **Ketergantungan sprint:** F07.1 (Sprint 5) adalah prasyarat F07.2 dan F07.3 (Sprint 4). Usulan: F07.1 dipindah ke Sprint 4 melalui Change Request (Bab 10).
- **Kandidat diturunkan ke Should** bila velocity rendah: F12.4 (sesuai catatan PB-B54). F08.9 tidak boleh dipotong karena menjadi bagian demo keamanan (PB-B59).
- Product Backlog tidak memuat story point; SP mengikuti User Story v2.0. Enam estimasi baru atau berubah (F06.4, F07.1, F07.2, F08.8, F08.9, F09.1) perlu disepakati di sprint planning.

## 10. Asumsi, Risiko, dan Keputusan Terbuka

| Hal | Keadaan | Pemutus |
|---|---|---|
| Urutan sprint F07.1 | F07.1 tertulis Sprint 5, padahal F07.2 dan F07.3 (Sprint 4) bergantung padanya. Usulan: pindahkan ke Sprint 4 lewat Change Request. | PO Kelompok 5 + dosen MPTI |
| Persetujuan perubahan lingkup | Perubahan 43/50 fitur menjadi 41 fitur (termasuk penghapusan F09.5 pada versi 2.1) adalah Change Request terhadap baseline (PB-B11). | Klien + dosen |
| Arti "SK" pada F12.4 | Belum dipastikan apakah SK berarti Surat Keterangan Lulus (F11.4) atau surat keputusan lain. | Klien + Koordinator |
| Cakupan keamanan Kripto | Tanda tangan digital (F00.9) dan hash nilai dihapus; demo keamanan tinggal otentikasi, enkripsi data sensitif, proteksi API, akses lintas peran, dan kunci nilai. | Dosen Kriptografi |
| Rubrik dan bobot proses pengujian (F08.8) | Komponen baru belum ada di konfigurasi S1IF; rumus nilai akhir v1.1 belum memuatnya. | Koordinator TA + Kelompok 4 (konfigurasi) |
| Penjadwalan ulang oleh BAAF (F07.4) | Hari dan jam disusun Koordinator (F07.1), tetapi penjadwalan ulang dipegang BAAF. Perlu dipastikan apakah BAAF boleh mengubah hari dan jam atau hanya ruangan dan tautan. | Klien + Koordinator |
| Urutan revisi TA-II dan artefak | Belum dipastikan apakah artefak baru dapat diunggah setelah revisi Sidang TA-II selesai. | Koordinator TA |
| STMS dan alur artefak | STMS (F11.3) digambarkan paralel dengan alur artefak karena syaratnya hanya hasil Sidang TA-II. | Koordinator TA |
| Tanda tangan pada surat | STMS dan SKL dibuat sebagai PDF bernomor (F00.8); cara pengesahan (tanda tangan basah atau unggah pindaian) belum ditetapkan. | Klien + BAAF |
| Hak akses Koordinator (v7) | Tidak ada di pembagian modul baru. Bila tetap diperlukan, tabel dan halamannya berada di Modul 1. | Kelompok 4 + 5 |
| Konfigurasi S1SI dan S1TE | Sementara memakai struktur S1IF. | Klien |
| Batas pengajuan ulang setelah Tidak Lulus | Belum ada aturan jumlah maksimum seminar ulang. | Klien |
| Nama atribut dan tipe data | Masih rancangan Class Diagram v2.0; diselaraskan dengan ERD dan kontrak integrasi. | Kelompok 4 + 5 |
| Lembar masukan dan revisi pada TA-I/TA-II | Templat feedback hanya untuk Seminar Proposal dan Seminar Hasil, tetapi desain Sidang TA-I masih menampilkan unggah lembar feedback pembimbing. Perlu dipastikan apakah lembar masukan dan tahap revisi berlaku pada TA-I dan TA-II. | Tim Kelompok 5 |
| Tempat penyimpanan templat | Usulan: menambah jenis templat pada `form_templates` milik Modul 1 (saat ini hanya `mom`, `la`, `spm_sempro`, wajib per prodi dan periode). Alternatif: tabel milik Modul 2. | Kelompok 4 + 5 |
| Berkas templat | Berkas Word daftar hadir, lembar masukan, dan berita acara belum diserahkan. | Tim Kelompok 5 |


- **Risiko:**
  - Sprint 4 dan Sprint 6 sama-sama 43 SP; Sprint 6 memuat item terbanyak (13 fitur) dan bergantung pada hampir seluruh alur sebelumnya.
  - Modul 2 bergantung pada API Modul 1 (F05.9, F04.5, F01.3, konfigurasi, dewan penguji, F00.7, F00.8). Mitigasinya mock JSON sejak Sprint 4 (PB-B29).
  - Perubahan lingkup belum disetujui klien dan dosen (PB-B11).
- **Asumsi:**
  - Kelompok, pembimbing, dan dewan penguji sudah dipublikasikan di Modul 1 sebelum penjadwalan.
  - Rubrik, bobot, skala, dan checklist artefak tersedia di konfigurasi Modul 1.
  - Nilai hanya terlihat mahasiswa setelah dipublikasikan.

## 11. Glosarium

| Istilah | Arti |
|---|---|
| Kegiatan asesmen | Seminar Proposal, Sidang TA-I, Seminar Hasil, atau Sidang TA-II |
| Gate | Pemeriksaan otomatis syarat maju dari API F05.9 (dokumen lengkap, similarity lolos, bimbingan cukup) |
| Alur approval asesmen TA | Gate → Dosen Pembimbing → Koordinator TA |
| Ketua Sidang | Dosen Pembimbing 1 kelompok |
| Dewan penguji | Penguji kelompok yang ditetapkan di Modul 1 |
| Lembar masukan | Masukan dosen untuk kelompok, termasuk file feedback |
| File feedback | Berkas masukan dari penguji dan pembimbing yang menjadi daftar revisi wajib |
| Kunci nilai | Nilai tidak dapat diubah penilai setelah dikirim; hanya Koordinator yang membuka dengan alasan |
| Nilai administrasi | Komponen nilai yang diinput Koordinator TA |
| STMS | Surat Tanda Telah Menyelesaikan Sidang |
| SKL | Surat Keterangan Lulus TA |
| BA | Berita acara |
| UC / F / PB | Nomor use case (User Story v2.0), nomor fitur (Pembagian Modul baru), dan ID Product Backlog baru |
| (UCS) | Kriteria penerimaan yang diturunkan dari Use Case Scenario v2.0 |


## 12. Riwayat Perubahan

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 3 Des 2026 | Versi awal dari prototipe v4, SRS rev6 v2.2, dan keputusan repo (architect.md, ERD v1.8) |
| 1.1 | 3 Des 2026 | Prototipe v6 → v7: F06.4 dihapus, F06.8 baru, F12.7 ditunda, Ketua Sidang = Pembimbing 1, formulir isian (hadir, feedback, berita acara), hak akses Koordinator; jumlah 43 fitur (37 Must, 6 Should), 167 SP. SRS diperbarui ke rev7 v2.3. |

| 2.0 | 4 Des 2026 | Disesuaikan dengan Pembagian Modul baru, Product Backlog baru, User Story v2.0, Use Case Diagram v2.0, dan Use Case Scenario v2.0: 42 fitur (35 Must, 7 Should), 147 SP; penomoran fitur dan UC baru; F00.9, hash nilai, sesi ulang, deteksi bentrok, verifikasi BAAF, arsip, dan pengguna publik dikeluarkan; F07.1 (jadwal oleh Koordinator) dan F08.8 (penilaian proses pengujian) ditambahkan; aktor diperbarui (Ketua Sidang, BAAF, Koordinator); kriteria penerimaan dari Product Backlog dan Use Case Scenario; aturan bisnis, NFR, kontrak, data, rencana rilis, dan keputusan terbuka diperbarui. |
| 2.1 | 5 Des 2026 | Mengikuti desain Figma atas kesepakatan tim: daftar hadir diunggah dari templat (F08.2); berita acara diunggah, bernomor manual, dan dikonfirmasi Pembimbing 2 serta penguji (F08.6); templat feedback untuk Seminar Proposal dan Seminar Hasil (F08.3); tanggapan revisi per lembar masukan (F09.2); tenggat revisi ditetapkan Ketua Sidang (F09.4); F09.5 dihapus; BR-25 dan BR-26 baru; 41 fitur, 144 SP. Hash pada kunci nilai dan kolom "Fakta" pada rubrik di desain tidak diikuti. |
