# PRD — Modul 2: Asesmen, Penilaian, dan Kelulusan

> **Sistem Administrasi Tugas Akhir FITE (Paperless)** · Kelompok 5, APPL 2026
> **Versi:** 3.0 (15 Desember 2026)
> **Acuan:** Pembagian Modul TA — Modul 2 (New_v3), Product Backlog Modul 2 Kelompok 5, User Story Modul 2 M06–M12 v3.0, Use Case Diagram Modul 2 M06–M12 v3.0, Use Case Scenario Modul 2 M06–M12 v3.0, dan Informasi Dokumentasi Proyek Modul 2 (MODUL2-INFORMASI-DOKUMENTASI).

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
10. [Asumsi dan Risiko](#10-asumsi-dan-risiko)
11. [Glosarium](#11-glosarium)

---

## 1. Ringkasan Produk

Modul 2 mendigitalkan proses Tugas Akhir setelah bimbingan di Modul 1: pengajuan seminar/sidang, penjadwalan, pelaksanaan sidang dan penilaian, revisi, nilai akhir, artefak akhir, sampai Surat Keterangan Lulus TA dan status siap yudisium. Empat kegiatan asesmen memakai satu alur: **Seminar Proposal** dan **Sidang TA-I** (fase TA-I), serta **Seminar Hasil** dan **Sidang TA-II** (fase TA-II). Alur mahasiswa selesai saat SKL terbit dan kelompoknya berstatus siap yudisium.

| Atribut | Nilai |
|---|---|
| Pemilik produk | Kelompok 5 |
| Lingkup | M06–M12: 40 fitur (35 Must, 5 Should), 141 story point (124 SP Must, 17 SP Should) |
| Pengguna | Mahasiswa, Dosen Pembimbing (Pembimbing 1 sekaligus Ketua Sidang), Dosen Penguji, Koordinator TA per prodi, BAAF |
| Aktor sistem | Sistem (gate, hitung nilai, daftar revisi, pemeriksaan tenggat harian, rekap dan konversi nilai, peringatan dini) |
| Prodi | S1IF, S1SI, dan S1TE melalui konfigurasi prodi di Modul 1 |
| Platform | Web responsif (desktop, tablet, ponsel), Bahasa Indonesia |
| Arsitektur | Laravel modular monolith bersama Modul 1; kode Modul 2 di `app/Modules/Modul2/Features/*` |

### 1.1 Masalah

- Administrasi seminar/sidang memakai banyak formulir kertas yang harus ditandatangani bergantian (Formulir Siap Maju, Lembar Kelayakan, daftar hadir, lembar masukan, berita acara, Formulir Revisi/Perbaikan).
- Status pengajuan, jadwal, dan revisi sulit dipantau mahasiswa, dosen, dan Koordinator.
- Nilai direkap manual di Excel sehingga rawan salah hitung dan sulit ditelusuri.
- Surat kelulusan dan kelengkapan artefak akhir diurus terpisah oleh BAAF.

### 1.2 Tujuan dan Ukuran Keberhasilan

| Tujuan | Cara | Ukuran |
|---|---|---|
| Tanpa kertas | Persetujuan Layak/Siap Maju, approval Koordinator, daftar hadir, lembar masukan, berita acara, approval revisi, dan verifikasi artefak dilakukan di sistem. Dokumen yang ditandatangani di luar sistem (daftar hadir, berita acara, STMS, SKL) diunggah sebagai berkas. | 0 formulir kertas berpindah tangan pada satu siklus TA penuh (uji end-to-end PB-B58). |
| Hanya kelompok layak yang maju | Gate otomatis membaca data kesiapan maju Modul 1 (F05.9) melalui kontrak ReadinessService dan DocumentReader. | 100% pengajuan yang gagal satu syarat tidak diteruskan dan menampilkan daftar syarat yang kurang. |
| Jadwal jelas bagi semua pihak | Koordinator menyusun hari dan jam, BAAF menetapkan ruangan atau tautan Zoom lalu mempublikasikan undangan. | Setiap jadwal terbit memuat hari, jam, dan ruangan atau tautan; undangan diterima mahasiswa, pembimbing, dan penguji. |
| Penilaian objektif dan dapat ditelusuri | Rubrik dari konfigurasi prodi, hitung otomatis sesuai bobot penilai. | Selisih 0 antara hitungan sistem dan lembar Excel Koordinator untuk data uji. |
| Nilai tidak berubah diam-diam | Nilai terkunci setelah dikirim; buka kunci hanya oleh Koordinator dengan alasan yang tercatat. | Penilai tidak dapat mengubah nilai terkunci; setiap pembukaan kunci punya alasan di riwayat (demo keamanan PB-B59). |
| Revisi tuntas tepat waktu | Revisi terbuka otomatis dari lembar masukan, tenggat ditetapkan Ketua Sidang, pengingat harian dan eskalasi. | Setiap revisi lewat tenggat memicu eskalasi ke Ketua Sidang pada pemeriksaan harian berikutnya. |
| Semua peran tahu langkah berikutnya | Ringkasan Asesmen per peran (mahasiswa, dosen, Koordinator, BAAF). | Tugas inti ≤ 3 klik dari Beranda; uji usability Sprint 7. |
| BAAF tidak melihat nilai | Ekspor nilai hanya untuk Koordinator; ekspor dan dashboard BAAF tanpa kolom nilai. | Permintaan BAAF ke halaman atau ekspor nilai ditolak (uji akses F10.5, F12.4). |

## 2. Pengguna

### 2.1 Mahasiswa (MHS)

- **Siapa:** Anggota kelompok TA.
- **Kebutuhan:** Tahu tahap aktif dan syarat yang kurang, posisi pengajuan, jadwal dan tautan sidang, daftar revisi dan tenggatnya, nilai akhir setelah dipublikasikan, serta artefak dan surat kelulusan.
- **Masalah saat ini:** Harus bolak-balik meminta tanda tangan; tidak tahu status berkas; revisi tercecer.
- **Cakupan data:** Data kelompoknya sendiri; nilai hanya setelah dipublikasikan Koordinator.
- **Fitur:** F06.1, F06.5, F06.6, F09.2, F10.6 (Should), F11.1, F11.5 (Should), F12.1.

### 2.2 Dosen Pembimbing (PBB)

- **Siapa:** Pembimbing kelompok. **Pembimbing 1 adalah Ketua Sidang.** Akun dosen yang sama dapat menjadi penguji pada kelompok lain.
- **Kebutuhan:** Membuka berkas sidang, mengunggah lembar masukan, mengisi rubrik, menilai proses pembimbingan, menyetujui revisi, dan mengonfirmasi berita acara (Pembimbing 2). Sebagai Pembimbing 1 (Ketua Sidang): menyetujui Layak/Siap Maju, mengunggah daftar hadir, mengunggah berita acara dan menetapkan keputusan, menetapkan tenggat revisi, menerima eskalasi, dan menyetujui artefak akhir.
- **Masalah saat ini:** Formulir kertas, penilaian manual di Excel, revisi lewat surel.
- **Cakupan data:** Kelompok yang dibimbingnya saja.
- **Fitur:** F06.3, F06.5, F06.6, F08.1, F08.2, F08.3, F08.4, F08.6, F08.7, F09.3, F09.4, F11.2, F12.2.

### 2.3 Dosen Penguji (PGJ)

- **Siapa:** Anggota dewan penguji kelompok yang ditetapkan di Modul 1.
- **Kebutuhan:** Membuka berkas sebelum sidang, mengunggah lembar masukan, mengisi rubrik sidang dan rubrik proses pengujian, mengonfirmasi berita acara, lalu menyetujui revisi.
- **Masalah saat ini:** Berkas dikirim terpisah; masukan ditulis tangan.
- **Cakupan data:** Kelompok yang diujinya saja.
- **Fitur:** F08.1, F08.3, F08.4, F08.6, F08.8, F09.3, F12.2.

### 2.4 Koordinator TA (KOOR)

- **Siapa:** Koordinator TA per prodi.
- **Kebutuhan:** Memberi approval atau menolak pengajuan, menyusun hari dan jam, membuka kunci nilai dengan alasan, menginput nilai administrasi, memfinalisasi, mempublikasikan, dan mengekspor nilai, memantau kelompok tertinggal, melihat statistik, serta mengekspor rekap TA dan jadwal.
- **Masalah saat ini:** Rekap nilai manual; sulit memantau semua kelompok.
- **Cakupan data:** Data prodinya.
- **Fitur:** F06.4, F06.5, F06.6, F07.1, F08.9, F10.1, F10.4, F10.5, F10.6 (Should), F12.3, F12.4, F12.5 (Should, penerima), F12.6 (Should).

### 2.5 BAAF

- **Siapa:** Biro Administrasi Akademik FITE, lintas prodi.
- **Kebutuhan:** Menetapkan ruangan atau tautan Zoom, mempublikasikan dan menjadwalkan ulang jadwal, melihat daftar hadir, memverifikasi artefak akhir, mengunggah dan mengirim STMS dan SKL, melihat ringkasan asesmen, serta mengekspor rekap TA dan jadwal.
- **Masalah saat ini:** Mengatur ruang dan mengurus surat satu per satu.
- **Cakupan data:** Lintas prodi, **tanpa akses nilai**.
- **Fitur:** F07.2, F07.3, F07.4 (Should), F11.2, F11.3, F11.4, F12.3, F12.4.

### 2.6 Sistem

Aktor non-manusia untuk proses otomatis: gate kelayakan (F06.2), hitung nilai (F08.5), daftar revisi otomatis (F09.1), pemeriksaan tenggat revisi harian pukul 07.00 WIB beserta pengingat dan eskalasi (F09.4), rekap nilai (F10.2), konversi huruf (F10.3), dan peringatan dini (F12.5, Should).

Kaprodi dan GBK tidak menjadi pengguna sistem. Akun, peran, konfigurasi prodi, kelompok, pembimbing, dan penetapan dewan penguji dikelola di Modul 1. Peran di sistem: `mahasiswa`, `dosen`, `koordinator`, dan `baaf`; peran dosen dalam kelompok dibedakan menjadi Pembimbing 1, Pembimbing 2, Penguji 1, dan Penguji 2. Satu akun dosen dapat menjadi pembimbing di satu kelompok dan penguji di kelompok lain; dashboard dosen menampilkan kedua peran secara terpisah (F12.2).

### 2.7 Matriks Hak Akses

| Aksi | MHS | PBB | PGJ | KOOR | BAAF | Fitur |
|---|---|---|---|---|---|---|
| Mengajukan seminar/sidang dan mengajukan ulang | ✓ |  |  |  |  | F06.1, F06.5 |
| Menyetujui atau menolak Layak/Siap Maju (dengan catatan) |  | Pembimbing 1 |  |  |  | F06.3, F06.5 |
| Memberi approval atau menolak pengajuan (dengan catatan) |  |  |  | ✓ |  | F06.4, F06.5 |
| Melacak status pengajuan | kelompoknya | tugasnya |  | tugasnya |  | F06.6 |
| Menyusun hari dan jam |  |  |  | ✓ |  | F07.1 |
| Menetapkan ruangan atau tautan Zoom dan mempublikasikan jadwal |  |  |  |  | ✓ | F07.2, F07.3 |
| Menjadwalkan ulang dengan alasan (Should) |  |  |  |  | ✓ | F07.4 |
| Melihat jadwal dan membuka tautan sidang daring | ✓ | ✓ | ✓ | ✓ | ✓ | F07.3 |
| Membuka berkas sidang di Ruang Ujian |  | ✓ | ✓ |  |  | F08.1 |
| Mengunggah daftar hadir |  | Pembimbing 1 |  |  |  | F08.2 |
| Melihat daftar hadir terkirim |  |  |  |  | ✓ | F08.2 |
| Mengunggah lembar masukan per kelompok |  | ✓ | ✓ |  |  | F08.3 |
| Meninjau lembar masukan kelompoknya | ✓ |  |  |  |  | F08.3, F09.2 |
| Mengisi form penilaian rubrik per mahasiswa |  | ✓ | ✓ |  |  | F08.4 |
| Mengunggah berita acara dan menetapkan keputusan |  | Pembimbing 1 |  |  |  | F08.6 |
| Mengonfirmasi berita acara |  | Pembimbing 2 | Penguji 1 dan 2 |  |  | F08.6 |
| Menilai proses pembimbingan |  | ✓ |  |  |  | F08.7 |
| Menilai proses pengujian |  |  | ✓ |  |  | F08.8 |
| Membuka kunci nilai dengan alasan |  |  |  | ✓ |  | F08.9 |
| Mengunggah dokumen revisi beserta catatan dan tanggapan | ✓ |  |  |  |  | F09.2 |
| Menyetujui atau mengembalikan revisi |  | ✓ | ✓ |  |  | F09.3 |
| Menetapkan atau mengubah tenggat revisi; menerima eskalasi |  | Pembimbing 1 |  |  |  | F09.4 |
| Menginput nilai administrasi; finalisasi dan publikasi nilai |  |  |  | ✓ |  | F10.1, F10.4 |
| Mengekspor nilai ke Excel |  |  |  | ✓ |  | F10.5 |
| Melihat nilai akhir | setelah publikasi |  |  | ✓ |  | F10.4 |
| Mengajukan sanggahan nilai (Should) | ✓ |  |  |  |  | F10.6 |
| Memutus sanggahan nilai (Should) |  |  |  | ✓ |  | F10.6 |
| Mengunggah artefak akhir | ✓ |  |  |  |  | F11.1 |
| Menyetujui atau mengembalikan artefak |  | Pembimbing 1 |  |  |  | F11.2 |
| Menerima atau mengembalikan butir artefak |  |  |  |  | ✓ | F11.2 |
| Mengunggah dan mengirim STMS dan SKL |  |  |  |  | ✓ | F11.3, F11.4 |
| Mengunduh STMS dan SKL | ✓ |  |  |  | ✓ | F11.3, F11.4 |
| Mencari judul dan abstrak TA (Should) | ✓ | ✓ | ✓ | ✓ | ✓ | F11.5 |
| Ringkasan Asesmen sesuai peran | ✓ | ✓ | ✓ | ✓ | tanpa nilai | F12.1–F12.3 |
| Mengekspor rekap TA dan jadwal (tanpa nilai) |  |  |  | ✓ | ✓ | F12.4 |
| Melihat statistik lintas prodi dan periode (Should) |  |  |  | ✓ |  | F12.6 |

Semua aksi lain ditolak di sisi server. BAAF tidak dapat membuka, melihat, atau mengekspor nilai.

## 3. Lingkup

### 3.1 Dalam Lingkup

| Sub-modul | Nama | Folder | Fitur | Must | Should | SP |
|---|---|---|---|---|---|---|
| M06 | Pengajuan dan Approval Seminar/Sidang | `Submissions` | F06.1–F06.6 | 6 | 0 | 22 |
| M07 | Penjadwalan Seminar/Sidang | `Scheduling` | F07.1–F07.4 | 3 | 1 | 12 |
| M08 | Pelaksanaan Sidang dan Penilaian | `Assessment` | F08.1–F08.9 | 9 | 0 | 32 |
| M09 | Revisi Pasca Sidang | `Revisions` | F09.1–F09.4 | 4 | 0 | 16 |
| M10 | Nilai Akhir | `FinalGrades` | F10.1–F10.6 | 5 | 1 | 19 |
| M11 | Artefak Akhir dan Kelulusan | `Graduation` | F11.1–F11.5 | 4 | 1 | 14 |
| M12 | Dashboard, Monitoring, dan Laporan | `Progress` | F12.1–F12.6 | 4 | 2 | 26 |
|  | **Jumlah** |  |  | **35** | **5** | **141** |

Selain fitur di atas, Modul 2 menyediakan halaman pendukung: Anak Bimbingan dan Anak Penguji untuk dosen (bagian dari F12.2), Daftar Hadir untuk BAAF (bagian dari F08.2), tautan sidang daring dari jadwal terbit (bagian dari F07.3), dan Kelulusan untuk verifikasi artefak oleh BAAF (bagian dari F11.2).

### 3.2 Di Luar Lingkup

- **Modul 1 (M00–M05, Kelompok 4):** akun dan peran, konfigurasi prodi (tahap, rantai approval, rubrik, bobot, skala huruf, dokumen wajib dan checklist artefak), pendaftaran, kelompok dan pembimbing, **penetapan dewan penguji dan rekap beban menguji**, timeline, bimbingan, dokumen kerja, master data ruangan dan periode, penyimpanan berkas, dan notifikasi (F00.7).
- Verifikasi kelengkapan berkas pengajuan oleh BAAF; rantai approval pengajuan adalah Gate, Pembimbing 1, lalu Koordinator TA.
- Deteksi bentrok jadwal, input ketersediaan dosen, dan pembuatan surat keputusan penguji.
- Tanda tangan digital, kode QR, dan hash integritas nilai atau dokumen.
- Pembuatan PDF berita acara, STMS, dan SKL oleh sistem; dokumen tersebut dibuat dan ditandatangani di luar sistem lalu diunggah.
- Rekaman sidang daring; sistem hanya menampilkan tautan Zoom.
- Pengajuan perpanjangan tenggat revisi di sistem; mahasiswa menyampaikan permintaan di luar sistem, lalu Ketua Sidang mengubah tenggat (F09.4).
- Arsip digital dan penyerahan ke Perpustakaan/BAA, kalender TA terpadu, serta halaman verifikasi dokumen publik.
- REST API Modul 2; integrasi dengan Modul 1 berjalan di dalam satu aplikasi melalui kontrak PHP.
- Penguji eksternal, surel, dan pengguna publik tanpa login.
- Fitur Should dikerjakan hanya bila seluruh Must pada sprint terkait selesai.

## 4. Alur Utama

Langkah M06–M09 diulang untuk keempat kegiatan asesmen. Tahap berikutnya terbuka setelah tahap sebelumnya selesai, termasuk revisinya disetujui seluruh dosen. Keputusan **Tidak Lulus dengan Seminar/Sidang Ulang** mengarahkan mahasiswa mengajukan ulang kegiatan yang sama. Tahap **Artefak Akhir** pada konfigurasi prodi hanya wadah checklist M11 dan bukan kegiatan asesmen. M12 berjalan sepanjang proses.

```mermaid
flowchart LR
    M1[Modul 1<br/>kelompok, pembimbing, bimbingan,<br/>dokumen, dewan penguji] --> A[M06 Pengajuan<br/>Gate → Pembimbing 1 → Koordinator]
    A -->|ditolak dengan catatan<br/>kembali ke penolak| A
    A --> B[M07 Jadwal<br/>KOOR: hari dan jam<br/>BAAF: ruangan/Zoom, publikasi]
    B --> C[M08 Ruang Ujian<br/>berkas, daftar hadir, lembar masukan,<br/>rubrik, kunci nilai]
    C --> K{Berita acara<br/>Ketua Sidang + 3 konfirmasi}
    K -->|Tidak Lulus dengan Seminar/Sidang Ulang| A
    K -->|Lulus Dengan Perbaikan| D[M09 Revisi<br/>tanggapan, approval seluruh dosen,<br/>tenggat dan eskalasi]
    K -->|Lulus Tanpa Perbaikan| N[Tahap selesai]
    D --> N
    N -->|tahap berikutnya| A
    N -->|setelah Sidang TA-II| E[M10 Nilai Akhir<br/>administrasi, rekap, huruf,<br/>finalisasi, publikasi]
    N -->|setelah Sidang TA-II| S[M11 STMS<br/>unggahan BAAF]
    N -->|setelah Sidang TA-II| R[M11 Artefak<br/>Pembimbing 1 setuju, BAAF verifikasi]
    E --> F[M11 SKL<br/>unggahan BAAF]
    R --> F
    S --> G((Siap yudisium))
    F --> G
```

| Tahap | Yang terjadi | Fitur |
|---|---|---|
| Pengajuan (M06) | Mahasiswa mengajukan tahap aktif; pengajuan ganda ditolak. Gate memeriksa dokumen lengkap, similarity lolos, dan bimbingan cukup dari data kesiapan Modul 1. Pembimbing 1 menandai kelengkapan berkas dan menyetujui Layak/Siap Maju, lalu Koordinator TA memberi approval. Penolakan wajib bercatatan; pengajuan ulang menjalankan gate lagi, menambah siklus, dan kembali langsung ke pihak yang menolak. | F06.1–F06.6 |
| Penjadwalan (M07) | Koordinator menyusun hari dan jam bila dewan penguji dari Modul 1 sudah ada. BAAF menetapkan ruangan atau tautan Zoom, lalu mempublikasikan jadwal dan undangan. Penjadwalan ulang dengan alasan (Should). | F07.1–F07.4 |
| Pelaksanaan dan penilaian (M08) | Di Ruang Ujian, pembimbing dan penguji mempratinjau berkas setelah jadwal terbit. Ketua Sidang mengunggah daftar hadir dari templat. Dosen mengunggah lembar masukan per kelompok. Penilai mengisi rubrik per mahasiswa; pembimbing menilai proses pembimbingan dan penguji menilai proses pengujian. Nilai dihitung otomatis dan terkunci saat dikirim; buka kunci hanya oleh Koordinator dengan alasan. | F08.1–F08.5, F08.7–F08.9 |
| Keputusan (M08) | Ketua Sidang (Pembimbing 1) mengunggah berita acara bernomor unik dan memilih keputusan; Pembimbing 2, Penguji 1, dan Penguji 2 mengonfirmasi. Unggah ulang membatalkan konfirmasi. | F08.6 |
| Revisi (M09) | Revisi tahap terbuka otomatis dengan lembar masukan sebagai daftar revisi wajib. Ketua Sidang menetapkan tenggat. Mahasiswa mengunggah dokumen revisi beserta catatan dan tanggapan per lembar masukan. Setiap penguji dan pembimbing menyetujui atau mengembalikan. Pemeriksaan harian mengirim pengingat dan eskalasi. | F09.1–F09.4 |
| Nilai akhir (M10) | Koordinator menginput nilai administrasi; sistem merekap nilai TA-I dan TA-II dan mengonversi ke huruf; Koordinator memfinalisasi, mempublikasikan, dan mengekspor nilai. Sanggahan nilai (Should). | F10.1–F10.6 |
| Kelulusan (M11) | BAAF mengunggah dan mengirim STMS untuk hasil Sidang TA-II minimal Lulus Dengan Perbaikan. Mahasiswa mengisi checklist artefak; Pembimbing 1 menyetujui dan BAAF memverifikasi per butir. BAAF mengunggah dan mengirim SKL bila artefak diterima dan nilai final dipublikasikan. Setelah semua surat anggota terkirim, kelompok berstatus siap yudisium. | F11.1–F11.5 |
| Pemantauan (M12) | Ringkasan Asesmen per peran, peringatan dini, statistik, serta ekspor rekap TA dan jadwal tanpa kolom nilai. | F12.1–F12.6 |

## 5. Kebutuhan Fitur

Nomor fitur mengikuti Pembagian Modul 2 (New_v3). Nomor use case (UC) mengikuti User Story v3.0, Use Case Diagram v3.0, dan Use Case Scenario v3.0 (UC-01 sampai UC-42 tanpa UC-20 dan UC-25). Kolom PB merujuk ID Product Backlog Modul 2. Kriteria penerimaan sama dengan kolom Kriteria Penerimaan pada Product Backlog; pre-condition dan post-condition diambil dari Use Case Scenario v3.0.

### 5.1 M06 — Pengajuan dan Approval Seminar/Sidang

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-01 | F06.1 | PB-B18 | Pengajuan seminar/sidang sesuai tahap aktif | MHS | Must | 5 | S4 |
| UC-02 | F06.2 | PB-B19 | Gate otomatis dari data kesiapan Modul 1 | Sistem | Must | 5 | S4 |
| UC-03 | F06.3 | PB-B20 | Persetujuan Layak/Siap Maju oleh Pembimbing 1 | PBB | Must | 3 | S4 |
| UC-04 | F06.4 | PB-B21 | Approval Koordinator sesuai alur approval asesmen TA | KOOR | Must | 3 | S4 |
| UC-05 | F06.5 | PB-B22 | Penolakan dengan catatan dan pengajuan ulang ke pihak yang menolak | MHS, PBB, KOOR | Must | 3 | S4 |
| UC-06 | F06.6 | PB-B23 | Pelacakan status pengajuan | MHS, semua penyetuju | Must | 3 | S4 |

#### F06.1 Pengajuan seminar/sidang sesuai tahap aktif (Must)

> Sebagai mahasiswa, saya ingin mengajukan seminar/sidang untuk tahap aktif agar kelompok saya bisa diproses dan dijadwalkan.

- **Use case:** UC-01 · **Backlog:** PB-B18 · **Aktor:** Mahasiswa · **Sprint:** Sprint 4
- **Pre-condition:** Mahasiswa telah login (F00.1), tergabung dalam kelompok TA, dan kelompoknya memiliki tahap asesmen yang aktif pada konfigurasi prodi.
- **Post-condition:** Pengajuan tersimpan, lolos gate, dan menunggu persetujuan Dosen Pembimbing 1.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-02 Memeriksa gate kelayakan otomatis.

Kriteria penerimaan:

- **AC-F06.1-01** **Given** tahap TA aktif (Seminar Proposal, Sidang TA-I, Seminar Hasil, atau Sidang TA-II), **When** mahasiswa membuka Pengajuan Seminar/Sidang, **Then** tahap tampil sebagai tab (selesai, aktif, terkunci) dan hanya tahap aktif yang dapat diajukan.
- **AC-F06.1-02** **Given** mahasiswa memeriksa berkas yang ikut diajukan dan menekan Kirim, **When** pengajuan dikirim, **Then** gate otomatis F06.2 dijalankan.
- **AC-F06.1-03** **Given** masih ada pengajuan aktif untuk tahap yang sama, **When** mahasiswa mengirim lagi, **Then** pengajuan ganda ditolak (BR-02).

#### F06.2 Gate otomatis dari data kesiapan Modul 1 (Must)

> Sebagai sistem, saya ingin memeriksa syarat maju otomatis dari data kesiapan Modul 1 agar pengajuan yang belum siap tidak masuk antrean.

- **Use case:** UC-02 · **Backlog:** PB-B19 · **Aktor:** Sistem · **Sprint:** Sprint 4
- **Pre-condition:** Mahasiswa mengirim pengajuan (UC-01) atau mengajukan ulang setelah ditolak (UC-05).
- **Post-condition:** Pengajuan yang memenuhi syarat diteruskan; pengajuan yang tidak memenuhi syarat tidak masuk antrean.
- **Relasi use case:** di-«include» oleh UC-01 Mengajukan seminar/sidang dan UC-05 Mengajukan ulang; «include» data kesiapan maju (Modul 1, F05.9) lewat kontrak ReadinessService dan DocumentReader.

Kriteria penerimaan:

- **AC-F06.2-01** **Given** data kesiapan Modul 1 (F05.9) lewat kontrak ReadinessService dan DocumentReader, **When** pengajuan dikirim, **Then** pengajuan lolos atau ditolak dengan daftar syarat yang kurang (dokumen lengkap, similarity lolos, bimbingan cukup).
- **AC-F06.2-02** **Given** data Modul 1 tidak tersedia, **When** gate dijalankan, **Then** pengajuan tidak diteruskan dan pesan kesalahan tampil (BR-03).
- **AC-F06.2-03** **Given** pengajuan ulang setelah penolakan, **When** dikirim, **Then** gate dijalankan ulang.

#### F06.3 Persetujuan Layak/Siap Maju oleh Pembimbing 1 (Must)

> Sebagai Pembimbing 1, saya ingin menyetujui Layak/Siap Maju secara digital dengan menandai kelengkapan tiap berkas agar tidak perlu formulir kertas.

- **Use case:** UC-03 · **Backlog:** PB-B20 · **Aktor:** Dosen Pembimbing 1 · **Sprint:** Sprint 4
- **Pre-condition:** Pengajuan telah lolos gate (UC-02) dan Dosen Pembimbing 1 kelompok tersebut telah login.
- **Post-condition:** Pengajuan berstatus disetujui pembimbing dan menunggu approval Koordinator TA.
- **Relasi use case:** «include» Login (Modul 1, F00.1); di-«extend» oleh UC-05 Menolak dengan catatan [pengajuan ditolak Pembimbing 1].

Kriteria penerimaan:

- **AC-F06.3-01** **Given** pengajuan lolos gate, **When** Pembimbing 1 membuka Persetujuan Pembimbing, **Then** berkas dan hasil gate tampil.
- **AC-F06.3-02** **Given** Pembimbing 1 menandai setiap berkas lengkap atau tidak lengkap dan menyetujui, **When** keputusan disimpan, **Then** pengajuan diteruskan ke Koordinator.
- **AC-F06.3-03** **Given** Pembimbing 1 menolak, **When** catatan kosong, **Then** penolakan tidak tersimpan; bila catatan diisi, penolakan diproses lewat F06.5.
- **AC-F06.3-04** **Given** dosen selain Pembimbing 1 kelompok itu, **When** membuka pengajuan, **Then** akses ditolak.

#### F06.4 Approval Koordinator sesuai alur approval asesmen TA (Must)

> Sebagai Koordinator, saya ingin menyetujui pengajuan mengikuti alur approval asesmen TA agar hanya pengajuan layak yang dijadwalkan.

- **Use case:** UC-04 · **Backlog:** PB-B21 · **Aktor:** Koordinator TA · **Sprint:** Sprint 4
- **Pre-condition:** Pengajuan telah disetujui Dosen Pembimbing 1 (UC-03) dan Koordinator TA prodi kelompok tersebut telah login.
- **Post-condition:** Pengajuan disetujui Koordinator TA dan siap dijadwalkan.
- **Relasi use case:** «include» Login (Modul 1, F00.1); di-«extend» oleh UC-05 Menolak dengan catatan [pengajuan ditolak Koordinator].

Kriteria penerimaan:

- **AC-F06.4-01** **Given** Pembimbing 1 sudah menyetujui, **When** Koordinator membuka antrean pengajuan prodinya, **Then** ringkasan hasil gate, keputusan pembimbing, dan berkas tampil.
- **AC-F06.4-02** **Given** semua berkas ditandai Lengkap, **When** Koordinator menyetujui, **Then** pengajuan berstatus siap dijadwalkan dan masuk antrean Perlu dijadwalkan (F07.1).
- **AC-F06.4-03** **Given** ada berkas belum ditandai Lengkap, **When** Koordinator menekan Setujui, **Then** ditolak.
- **AC-F06.4-04** **Given** rantai approval bawaan (Gate, Pembimbing 1, Koordinator), **When** pengajuan diproses, **Then** tidak ada langkah verifikasi BAAF.

#### F06.5 Penolakan dengan catatan dan pengajuan ulang ke pihak yang menolak (Must)

> Sebagai Pembimbing 1 atau Koordinator, saya ingin menolak dengan catatan agar mahasiswa tahu apa yang diperbaiki dan bisa mengajukan ulang langsung ke pihak yang menolak.

- **Use case:** UC-05 · **Backlog:** PB-B22 · **Aktor:** Mahasiswa, Dosen Pembimbing 1, Koordinator TA · **Sprint:** Sprint 4
- **Pre-condition:** Penyetuju sedang memproses pengajuan pada UC-03 atau UC-04.
- **Post-condition:** Penolakan tercatat di riwayat dan pengajuan ulang menunggu keputusan pihak yang sebelumnya menolak.
- **Relasi use case:** «extend» ke UC-03 Menyetujui Layak/Siap Maju [pengajuan ditolak]; «extend» ke UC-04 Memberi approval Koordinator [pengajuan ditolak]; «include» UC-02 Memeriksa gate kelayakan otomatis [pengajuan ulang].

Kriteria penerimaan:

- **AC-F06.5-01** **Given** penyetuju memilih Tolak, **When** catatan kosong (Koordinator: tanpa minimal satu berkas Tidak lengkap), **Then** penolakan tidak tersimpan.
- **AC-F06.5-02** **Given** penolakan dengan catatan, **When** mahasiswa membuka status, **Then** penolak, tanggal, dan catatan terlihat.
- **AC-F06.5-03** **Given** mahasiswa memperbaiki dan mengajukan ulang, **When** dikirim, **Then** gate dijalankan ulang dan pengajuan kembali langsung ke pihak yang menolak tanpa mengulang langkah yang sudah menyetujui; siklus bertambah dan riwayat penolakan tetap tersimpan.

#### F06.6 Pelacakan status pengajuan (Must)

> Sebagai mahasiswa, saya ingin melihat posisi pengajuan saya agar tahu sedang menunggu siapa.

- **Use case:** UC-06 · **Backlog:** PB-B23 · **Aktor:** Mahasiswa, semua penyetuju · **Sprint:** Sprint 4
- **Pre-condition:** Pengguna telah login dan terkait dengan pengajuan sebagai pengaju atau penyetuju.
- **Post-condition:** Pengguna mengetahui posisi terkini pengajuan dan pihak yang sedang ditunggu.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F06.6-01** **Given** pengajuan berjalan, **When** mahasiswa membuka status, **Then** tahap saat ini (Gate, Pembimbing 1, Koordinator, Jadwal) dan pihak yang ditunggu tampil.
- **AC-F06.6-02** **Given** penyetuju (Pembimbing 1 atau Koordinator) membuka daftar, **When** halaman tampil, **Then** status tiap pengajuan yang menjadi tugasnya terlihat.
- **AC-F06.6-03** **Given** cache pengajuan kosong atau tertinggal, **When** status dibuka, **Then** status dibaca dari basis data.

### 5.2 M07 — Penjadwalan Seminar/Sidang

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-07 | F07.1 | PB-B31 | Penyusunan hari dan jam oleh Koordinator | KOOR | Must | 3 | S5 |
| UC-08 | F07.2 | PB-B24 | Penetapan ruangan dan tautan daring | BAAF | Must | 3 | S4 |
| UC-09 | F07.3 | PB-B25 | Publikasi ruangan, tautan Zoom, dan undangan jadwal | BAAF | Must | 3 | S4 |
| UC-10 | F07.4 | PB-B61 | Penjadwalan ulang dengan alasan dan riwayat | BAAF | Should | 3 | S6 |

#### F07.1 Penyusunan hari dan jam oleh Koordinator (Must)

> Sebagai Koordinator, saya ingin menyusun jadwal (hari dan jam) seminar/sidang agar BAAF dapat menetapkan ruangan.

- **Use case:** UC-07 · **Backlog:** PB-B31 · **Aktor:** Koordinator TA · **Sprint:** Sprint 5
- **Pre-condition:** Pengajuan disetujui Koordinator TA (UC-04), dewan penguji kelompok sudah ditetapkan di Modul 1, dan Koordinator TA telah login.
- **Post-condition:** Jadwal (hari dan jam) tersimpan berstatus draf dan menunggu penetapan ruangan oleh BAAF.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» data dewan penguji hasil penetapan (Modul 1, ExaminerAssignmentService).

Kriteria penerimaan:

- **AC-F07.1-01** **Given** pengajuan disetujui Koordinator dan dewan penguji sudah ditetapkan di Modul 1, **When** Koordinator mengisi hari dan jam lalu mengonfirmasi, **Then** jadwal tersimpan dan diteruskan ke BAAF.
- **AC-F07.1-02** **Given** hari atau jam kosong, **When** disimpan, **Then** ditolak.
- **AC-F07.1-03** **Given** dewan penguji belum ada, **When** Koordinator menyusun jadwal, **Then** ditolak (BR-06).
- **AC-F07.1-04** **Given** pengguna selain Koordinator, **When** mengubah jadwal, **Then** akses ditolak.

#### F07.2 Penetapan ruangan dan tautan daring (Must)

> Sebagai BAAF, saya ingin menetapkan ruangan atau tautan daring untuk jadwal dari Koordinator agar sidang punya tempat pelaksanaan.

- **Use case:** UC-08 · **Backlog:** PB-B24 · **Aktor:** BAAF · **Sprint:** Sprint 4
- **Pre-condition:** Jadwal (hari dan jam) sudah disusun Koordinator TA (UC-07) dan BAAF telah login.
- **Post-condition:** Jadwal memiliki ruangan atau tautan daring dan siap dipublikasikan.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» data ruangan (Modul 1, RoomReader).

Kriteria penerimaan:

- **AC-F07.2-01** **Given** Koordinator sudah menetapkan hari dan jam (F07.1), **When** BAAF membuka jadwal, **Then** BAAF dapat memilih ruangan dari master data Modul 1 atau mengisi tautan daring.
- **AC-F07.2-02** **Given** ruangan dan tautan sama-sama kosong, **When** BAAF menyimpan, **Then** penyimpanan ditolak (BR-07).
- **AC-F07.2-03** **Given** pengguna selain BAAF, **When** mencoba mengubah ruangan, **Then** akses ditolak.

#### F07.3 Publikasi ruangan, tautan Zoom, dan undangan jadwal (Must)

> Sebagai BAAF, saya ingin mempublikasikan ruangan, tautan Zoom, dan undangan jadwal agar semua pihak tahu.

- **Use case:** UC-09 · **Backlog:** PB-B25 · **Aktor:** BAAF · **Sprint:** Sprint 4
- **Pre-condition:** Jadwal sudah memiliki hari, jam, dan ruangan atau tautan (UC-08), dan BAAF telah login.
- **Post-condition:** Jadwal terbit dan semua pihak menerima undangan; berkas sidang terbuka bagi dosen (UC-11).
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» Mengirim notifikasi (Modul 1, NotificationService); di-«extend» oleh UC-10 Menjadwalkan ulang [jadwal perlu diubah].

Kriteria penerimaan:

- **AC-F07.3-01** **Given** jadwal (hari, jam) dan ruangan atau tautan lengkap, **When** BAAF mempublikasikan dan mengonfirmasi, **Then** mahasiswa, pembimbing, dan penguji menerima notifikasi berisi hari, jam, ruangan atau tautan Zoom.
- **AC-F07.3-02** **Given** jadwal belum lengkap, **When** BAAF mencoba mempublikasikan, **Then** publikasi ditolak.
- **AC-F07.3-03** **Given** jadwal terbit, **When** pihak terkait membuka Jadwal Sidang, **Then** jadwal tampil sesuai peran dan tautan sidang daring dapat dibuka.

#### F07.4 Penjadwalan ulang dengan alasan dan riwayat (Should)

> Sebagai BAAF, saya ingin menjadwalkan ulang dengan alasan agar perubahan tercatat.

- **Use case:** UC-10 · **Backlog:** PB-B61 · **Aktor:** BAAF · **Sprint:** Sprint 6
- **Pre-condition:** Jadwal sudah terbit (UC-09) dan BAAF telah login.
- **Post-condition:** Jadwal diperbarui, riwayat perubahan tersimpan, dan semua pihak menerima notifikasi.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «extend» ke UC-09 Mempublikasikan jadwal [jadwal perlu diubah]; «include» Mengirim notifikasi (Modul 1, NotificationService).

Kriteria penerimaan:

- **AC-F07.4-01** **Given** jadwal sudah terbit, **When** BAAF mengubah jadwal, **Then** alasan wajib diisi.
- **AC-F07.4-02** **Given** perubahan disimpan, **When** jadwal diperbarui, **Then** riwayat perubahan tersimpan dan pihak terkait menerima notifikasi perubahan jadwal.
- **AC-F07.4-03** **Given** alasan kosong, **When** disimpan, **Then** ditolak.

### 5.3 M08 — Pelaksanaan Sidang dan Penilaian

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-11 | F08.1 | PB-B32 | Akses berkas sidang setelah jadwal dipublikasikan | PBB, PGJ | Must | 2 | S5 |
| UC-12 | F08.2 | PB-B33 | Daftar hadir diunggah Ketua Sidang dari templat | PBB | Must | 3 | S5 |
| UC-13 | F08.3 | PB-B34 | Lembar masukan dari penguji dan pembimbing per kelompok | PGJ, PBB | Must | 3 | S5 |
| UC-14 | F08.4 | PB-B35 | Form penilaian berbasis rubrik | PGJ, PBB | Must | 5 | S5 |
| UC-15 | F08.5 | PB-B36 | Hitung nilai otomatis | Sistem | Must | 5 | S5 |
| UC-16 | F08.6 | PB-B37 | Berita acara dan keputusan hasil dengan konfirmasi tiga dosen | PBB, PGJ | Must | 5 | S5 |
| UC-17 | F08.7 | PB-B38 | Penilaian proses pembimbingan | PBB | Must | 3 | S5 |
| UC-18 | F08.8 | PB-B39 | Penilaian proses pengujian | PGJ | Must | 3 | S5 |
| UC-19 | F08.9 | PB-B42 | Kunci nilai dan buka kunci oleh Koordinator | KOOR | Must | 3 | S6 |

#### F08.1 Akses berkas sidang setelah jadwal dipublikasikan (Must)

> Sebagai dosen penguji atau pembimbing, saya ingin membuka berkas sidang setelah jadwal dipublikasikan agar siap menguji.

- **Use case:** UC-11 · **Backlog:** PB-B32 · **Aktor:** Dosen Pembimbing, Dosen Penguji · **Sprint:** Sprint 5
- **Pre-condition:** Dosen ditugaskan pada kelompok dan telah login.
- **Post-condition:** Dosen telah meninjau berkas sidang dan status pratinjau tersimpan.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» data berkas pengajuan (Modul 1, DocumentReader).

Kriteria penerimaan:

- **AC-F08.1-01** **Given** jadwal belum terbit, **When** dosen membuka tab Berkas sidang di Ruang Ujian, **Then** berkas masih terkunci.
- **AC-F08.1-02** **Given** jadwal terbit, **When** penguji atau pembimbing kelompok membuka berkas, **Then** berkas yang diajukan mahasiswa dapat dipratinjau dan setiap pratinjau tercatat.
- **AC-F08.1-03** **Given** dosen sudah memeriksa semua berkas, **When** menekan tandai semua sudah dipratinjau, **Then** status pratinjau tersimpan.
- **AC-F08.1-04** **Given** dosen yang tidak ditugaskan pada kelompok itu, **When** membuka berkas, **Then** akses ditolak.

#### F08.2 Daftar hadir diunggah Ketua Sidang dari templat (Must)

> Sebagai Pembimbing 1 (Ketua Sidang), saya ingin mengunggah daftar hadir dari templat agar kehadiran sidang tercatat di sistem.

- **Use case:** UC-12 · **Backlog:** PB-B33 · **Aktor:** Dosen Pembimbing 1 (Ketua Sidang) · **Sprint:** Sprint 5
- **Pre-condition:** Sidang berlangsung sesuai jadwal terbit dan Ketua Sidang telah login.
- **Post-condition:** Daftar hadir sidang tersimpan dan dapat dilihat BAAF.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F08.2-01** **Given** sidang berlangsung, **When** Ketua Sidang membuka tab Daftar hadir, **Then** templat Word daftar hadir dapat diunduh.
- **AC-F08.2-02** **Given** Ketua Sidang mengunggah daftar hadir (PDF, JPG, atau PNG, maks. 10 MB), **When** disimpan, **Then** unggahan tersimpan sebagai draf.
- **AC-F08.2-03** **Given** draf sudah benar, **When** Ketua Sidang mengirim dan mengonfirmasi, **Then** daftar hadir terkirim dan dapat dilihat BAAF di halaman Daftar Hadir.
- **AC-F08.2-04** **Given** dosen selain Pembimbing 1, **When** mencoba mengunggah, **Then** ditolak.

#### F08.3 Lembar masukan dari penguji dan pembimbing per kelompok (Must)

> Sebagai penguji atau pembimbing, saya ingin mengisi lembar masukan per kelompok agar masukan tercatat.

- **Use case:** UC-13 · **Backlog:** PB-B34 · **Aktor:** Dosen Penguji, Dosen Pembimbing · **Sprint:** Sprint 5
- **Pre-condition:** Sidang telah berlangsung dan dosen ditugaskan pada kelompok.
- **Post-condition:** Lembar masukan dosen tersimpan dan menjadi sumber daftar revisi bila keputusannya Lulus Dengan Perbaikan.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F08.3-01** **Given** sidang selesai, **When** penguji atau pembimbing mengunggah lembar masukan dari templat, **Then** lembar tersimpan per dosen per kelompok sebagai draf lalu dikirim.
- **AC-F08.3-02** **Given** lembar dikirim ulang, **When** disimpan, **Then** versi baru tersimpan dan versi lama tetap ada.
- **AC-F08.3-03** **Given** lembar masukan terkirim, **When** dosen lain membukanya, **Then** akses dibatasi; mahasiswa kelompok itu dapat meninjau.
- **AC-F08.3-04** **Given** keputusan Lulus Dengan Perbaikan, **When** revisi dibuka, **Then** lembar masukan menjadi sumber daftar revisi (F09.1).
- **AC-F08.3-05** **Given** dosen tanpa penugasan pada kelompok itu, **When** mengunggah, **Then** ditolak.

#### F08.4 Form penilaian berbasis rubrik (Must)

> Sebagai penilai, saya ingin form berbasis rubrik agar penilaian objektif.

- **Use case:** UC-14 · **Backlog:** PB-B35 · **Aktor:** Dosen Penguji, Dosen Pembimbing · **Sprint:** Sprint 5
- **Pre-condition:** Sidang telah berlangsung, dosen ditugaskan pada kelompok, dan rubrik tersedia di konfigurasi prodi.
- **Post-condition:** Nilai penilai tersimpan, terhitung, dan terkunci.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-15 Menghitung nilai otomatis; «include» UC-19 Mengunci nilai.

Kriteria penerimaan:

- **AC-F08.4-01** **Given** rubrik di konfigurasi prodi, **When** penguji atau pembimbing membuka form di tab Pelaksanaan dan masukan, **Then** butir rubrik tampil dan dapat diisi nilai 0-100 per mahasiswa.
- **AC-F08.4-02** **Given** form belum lengkap, **When** disimpan, **Then** tersimpan sebagai draf.
- **AC-F08.4-03** **Given** nilai di luar 0-100, **When** dikirim, **Then** ditolak.
- **AC-F08.4-04** **Given** penilai mengirim, **When** nilai tersimpan, **Then** nilai dikunci (F08.9).

#### F08.5 Hitung nilai otomatis (Must)

> Sebagai sistem, saya ingin menghitung nilai otomatis agar tidak ada salah hitung.

- **Use case:** UC-15 · **Backlog:** PB-B36 · **Aktor:** Sistem · **Sprint:** Sprint 5
- **Pre-condition:** Penilai mengirim nilai melalui UC-14, UC-17, atau UC-18.
- **Post-condition:** Nilai sementara tersedia dan siap direkap pada nilai akhir.
- **Relasi use case:** di-«include» oleh UC-14 Mengisi form penilaian rubrik, UC-17 Menilai proses pembimbingan, dan UC-18 Menilai proses pengujian.

Kriteria penerimaan:

- **AC-F08.5-01** **Given** semua penilai sudah mengirim, **When** dihitung, **Then** NS, NB, dan nilai sementara sesuai komponen dan bobot penilai dari konfigurasi prodi.
- **AC-F08.5-02** **Given** ada penilai yang belum mengirim, **When** dihitung, **Then** nilai belum final dan penilai yang belum mengirim disebutkan (BR-12).
- **AC-F08.5-03** **Given** bobot diubah di konfigurasi, **When** dihitung, **Then** bobot baru dipakai tanpa perubahan kode.

#### F08.6 Berita acara dan keputusan hasil dengan konfirmasi tiga dosen (Must)

> Sebagai Pembimbing 1 (Ketua Sidang), saya ingin mengunggah berita acara dan menetapkan keputusan hasil yang dikonfirmasi dosen lain agar hasil sidang resmi.

- **Use case:** UC-16 · **Backlog:** PB-B37 · **Aktor:** Dosen Pembimbing 1 (Ketua Sidang), Dosen Pembimbing 2, Dosen Penguji · **Sprint:** Sprint 5
- **Pre-condition:** Penilaian sidang lengkap dan Ketua Sidang telah login.
- **Post-condition:** Hasil asesmen resmi tercatat. Jika Lulus Dengan Perbaikan, daftar revisi wajib terbuka otomatis (UC-21).
- **Relasi use case:** «include» Login (Modul 1, F00.1); di-«extend» oleh UC-21 Membuka daftar revisi wajib [keputusan Lulus Dengan Perbaikan].

Kriteria penerimaan:

- **AC-F08.6-01** **Given** penilaian lengkap, **When** Ketua Sidang mengunggah berita acara dengan nomor unik dan memilih keputusan (Lulus Tanpa Perbaikan, Lulus Dengan Perbaikan, atau Tidak Lulus dengan Seminar/Sidang Ulang), **Then** berita acara tersimpan sebagai draf lalu dikirim.
- **AC-F08.6-02** **Given** berita acara terkirim, **When** Pembimbing 2, Penguji 1, dan Penguji 2 menekan Konfirmasi dan menyetujui dialog konfirmasi, **Then** tiga konfirmasi tercatat.
- **AC-F08.6-03** **Given** Ketua Sidang mengunggah ulang berita acara, **When** disimpan, **Then** konfirmasi sebelumnya batal.
- **AC-F08.6-04** **Given** Lulus Dengan Perbaikan, **When** keputusan ditetapkan, **Then** revisi (M09) terbuka; **Given** Tidak Lulus dengan Seminar/Sidang Ulang, **Then** mahasiswa dapat mengajukan ulang kegiatan yang sama.
- **AC-F08.6-05** **Given** dosen selain Pembimbing 1, **When** mengunggah berita acara, **Then** ditolak.

#### F08.7 Penilaian proses pembimbingan (Must)

> Sebagai pembimbing, saya ingin menilai proses pembimbingan agar komponen itu masuk nilai akhir.

- **Use case:** UC-17 · **Backlog:** PB-B38 · **Aktor:** Dosen Pembimbing · **Sprint:** Sprint 5
- **Pre-condition:** Dosen adalah pembimbing kelompok dan rubrik pembimbingan tersedia.
- **Post-condition:** Nilai proses pembimbingan tersimpan dan terkunci.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-15 Menghitung nilai otomatis; «include» UC-19 Mengunci nilai.

Kriteria penerimaan:

- **AC-F08.7-01** **Given** rubrik pembimbingan di konfigurasi, **When** pembimbing mengisi, **Then** nilai tersimpan sebagai komponen NS dan NB nilai akhir.
- **AC-F08.7-02** **Given** dosen yang hanya menjadi penguji kelompok itu, **When** membuka form, **Then** ditolak.
- **AC-F08.7-03** **Given** nilai dikirim, **When** tersimpan, **Then** nilai dikunci (F08.9).

#### F08.8 Penilaian proses pengujian (Must)

> Sebagai penguji, saya ingin menilai proses pengujian dengan rubrik agar komponen itu masuk nilai akhir.

- **Use case:** UC-18 · **Backlog:** PB-B39 · **Aktor:** Dosen Penguji · **Sprint:** Sprint 5
- **Pre-condition:** Dosen adalah penguji kelompok dan rubrik pengujian tersedia.
- **Post-condition:** Nilai proses pengujian tersimpan dan terkunci.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-15 Menghitung nilai otomatis; «include» UC-19 Mengunci nilai.

Kriteria penerimaan:

- **AC-F08.8-01** **Given** rubrik pengujian di konfigurasi, **When** penguji mengisi, **Then** nilai tersimpan sebagai komponen examination nilai akhir.
- **AC-F08.8-02** **Given** dosen yang bukan penguji kelompok itu, **When** membuka form, **Then** ditolak.
- **AC-F08.8-03** **Given** nilai dikirim, **When** tersimpan, **Then** nilai dikunci (F08.9).

#### F08.9 Kunci nilai dan buka kunci oleh Koordinator (Must)

> Sebagai Koordinator, saya ingin nilai terkunci setelah dikirim dan hanya saya yang dapat membuka dengan alasan agar nilai tidak berubah diam-diam.

- **Use case:** UC-19 · **Backlog:** PB-B42 · **Aktor:** Koordinator TA · **Sprint:** Sprint 6
- **Pre-condition:** Penilai telah mengirim nilai melalui UC-14, UC-17, atau UC-18.
- **Post-condition:** Lembar nilai penilai terbuka kembali; penilai memperbaiki lalu mengirim ulang sehingga nilai terkunci lagi.
- **Relasi use case:** di-«include» oleh UC-14, UC-17, dan UC-18; «include» Login (Modul 1, F00.1); di-«extend» oleh Membuka kunci nilai dengan alasan [nilai perlu diubah].

Kriteria penerimaan:

- **AC-F08.9-01** **Given** penilai mengirim nilai, **When** tersimpan, **Then** lembar nilai terkunci dan tidak dapat diubah penilai.
- **AC-F08.9-02** **Given** Koordinator membuka Kunci Nilai, **When** memilih kelompok TA lalu Pratinjau, **Then** tabel nilai terkunci tampil.
- **AC-F08.9-03** **Given** Koordinator membuka kunci tanpa alasan, **When** disimpan, **Then** ditolak.
- **AC-F08.9-04** **Given** Koordinator membuka kunci dengan alasan, **When** disimpan, **Then** nilai terbuka untuk penilai itu, alasan tercatat, dan penilai mengirim ulang.

### 5.4 M09 — Revisi Pasca Sidang

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-21 | F09.1 | PB-B40 | Daftar revisi wajib otomatis saat Lulus Dengan Perbaikan | Sistem | Must | 3 | S5 |
| UC-22 | F09.2 | PB-B41 | Unggah dokumen revisi disertai catatan dan tanggapan | MHS | Must | 3 | S5 |
| UC-23 | F09.3 | PB-B43 | Approval revisi dan pembukaan tahap berikutnya | PGJ, PBB | Must | 5 | S6 |
| UC-24 | F09.4 | PB-B44 | Tenggat revisi oleh Ketua Sidang, pengingat, dan eskalasi | PBB, Sistem | Must | 5 | S6 |

#### F09.1 Daftar revisi wajib otomatis saat Lulus Dengan Perbaikan (Must)

> Sebagai mahasiswa, saya ingin daftar revisi wajib terbuka otomatis dari file feedback penguji dan pembimbing saat keputusan Lulus Dengan Perbaikan agar tidak ada yang terlewat.

- **Use case:** UC-21 · **Backlog:** PB-B40 · **Aktor:** Sistem · **Sprint:** Sprint 5
- **Pre-condition:** Ketua Sidang menetapkan keputusan Lulus Dengan Perbaikan (UC-16) dan lembar masukan dosen sudah dikirim (UC-13).
- **Post-condition:** Revisi tahap terbuka dan mahasiswa dapat melihat daftar revisi wajib.
- **Relasi use case:** «extend» ke UC-16 Menetapkan keputusan hasil [keputusan Lulus Dengan Perbaikan]; memakai lembar masukan dari UC-13 sebagai sumber.

Kriteria penerimaan:

- **AC-F09.1-01** **Given** keputusan Lulus Dengan Perbaikan dan lembar masukan dikirim penguji dan pembimbing, **When** mahasiswa membuka menu Revisi, **Then** revisi tahap itu terbuka dan lembar masukan tampil sebagai daftar revisi wajib.
- **AC-F09.1-02** **Given** Lulus Tanpa Perbaikan, **When** keputusan ditetapkan, **Then** revisi tidak dibuat.

#### F09.2 Unggah dokumen revisi disertai catatan dan tanggapan (Must)

> Sebagai mahasiswa, saya ingin mengunggah dokumen revisi disertai catatan dan tanggapan agar penguji dan pembimbing mudah memeriksa.

- **Use case:** UC-22 · **Backlog:** PB-B41 · **Aktor:** Mahasiswa · **Sprint:** Sprint 5
- **Pre-condition:** Revisi tahap terbuka (UC-21) dan mahasiswa telah login.
- **Post-condition:** Revisi terkirim dan menunggu persetujuan dosen (UC-23).
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F09.2-01** **Given** revisi tahap terbuka, **When** mahasiswa mengunggah dokumen revisi beserta catatan dan tanggapan per lembar masukan, **Then** revisi terkirim dan masuk antrean persetujuan.
- **AC-F09.2-02** **Given** catatan dan tanggapan kosong, **When** dikirim, **Then** ditolak.
- **AC-F09.2-03** **Given** revisi dikembalikan, **When** mahasiswa mengunggah versi baru, **Then** versi lama tetap tersimpan.
- **AC-F09.2-04** **Given** mahasiswa membuka halaman Revisi, **When** memilih tahap, **Then** lembar masukan, berita acara, dan berkas revisinya dapat ditinjau.

#### F09.3 Approval revisi dan pembukaan tahap berikutnya (Must)

> Sebagai penguji/pembimbing, saya ingin menyetujui revisi secara digital agar tidak memakai Formulir Revisi.

- **Use case:** UC-23 · **Backlog:** PB-B43 · **Aktor:** Dosen Penguji, Dosen Pembimbing · **Sprint:** Sprint 6
- **Pre-condition:** Mahasiswa telah mengirim revisi (UC-22).
- **Post-condition:** Revisi selesai dan tahap berikutnya terbuka.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F09.3-01** **Given** revisi dikirim, **When** tiap penguji dan pembimbing memeriksa di Persetujuan Revisi atau tab Revisi Ruang Ujian, **Then** revisi dapat disetujui atau dikembalikan dengan catatan.
- **AC-F09.3-02** **Given** semua penguji dan pembimbing setuju, **When** disimpan, **Then** revisi berstatus selesai.
- **AC-F09.3-03** **Given** revisi tahap sebelumnya belum disetujui seluruh dosen, **When** mahasiswa membuka tahap berikutnya, **Then** tahap berikutnya masih terkunci.

#### F09.4 Tenggat revisi oleh Ketua Sidang, pengingat, dan eskalasi (Must)

> Sebagai Pembimbing 1 (Ketua Sidang), saya ingin menetapkan dan mengubah tenggat revisi, dengan pengingat otomatis ke mahasiswa dan eskalasi keterlambatan ke saya, agar revisi selesai tepat waktu.

- **Use case:** UC-24 · **Backlog:** PB-B44 · **Aktor:** Dosen Pembimbing 1 (Ketua Sidang), Sistem · **Sprint:** Sprint 6
- **Pre-condition:** Revisi tahap terbuka (UC-21).
- **Post-condition:** Mahasiswa menerima pengingat sebelum tenggat dan semua notifikasi tercatat.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» Mengirim notifikasi (Modul 1, NotificationService); di-«extend» oleh Mengeskalasi ke Ketua Sidang [revisi lewat tenggat].

Kriteria penerimaan:

- **AC-F09.4-01** **Given** revisi terbuka, **When** Ketua Sidang menetapkan atau mengubah tenggat di tab Revisi Ruang Ujian, **Then** tenggat tersimpan dan tampil di halaman Revisi mahasiswa.
- **AC-F09.4-02** **Given** tenggat mendekat dan revisi belum dikirim, **When** pemeriksaan harian pukul 07.00 WIB berjalan, **Then** mahasiswa menerima pengingat.
- **AC-F09.4-03** **Given** tenggat lewat dan revisi belum selesai, **When** diperiksa, **Then** eskalasi terkirim ke Ketua Sidang.
- **AC-F09.4-04** **Given** dosen selain Pembimbing 1, **When** mengubah tenggat, **Then** ditolak.

### 5.5 M10 — Nilai Akhir

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-26 | F10.1 | PB-B45 | Input nilai administrasi dan catatan | KOOR | Must | 3 | S6 |
| UC-27 | F10.2 | PB-B46 | Rekap nilai akhir TA-I dan TA-II | Sistem | Must | 5 | S6 |
| UC-28 | F10.3 | PB-B47 | Konversi nilai angka ke huruf | Sistem | Must | 2 | S6 |
| UC-29 | F10.4 | PB-B48 | Finalisasi dan publikasi nilai | KOOR | Must | 3 | S6 |
| UC-30 | F10.5 | PB-B49 | Ekspor nilai ke Excel | KOOR | Must | 3 | S6 |
| UC-31 | F10.6 | PB-B64 | Pengajuan sanggahan nilai | MHS, KOOR | Should | 3 | Backlog |

#### F10.1 Input nilai administrasi dan catatan (Must)

> Sebagai Koordinator, saya ingin menginput nilai administrasi agar komponen itu masuk nilai akhir.

- **Use case:** UC-26 · **Backlog:** PB-B45 · **Aktor:** Koordinator TA · **Sprint:** Sprint 6
- **Pre-condition:** Koordinator TA telah login dan kelompok berada pada prodinya.
- **Post-condition:** Nilai administrasi tersimpan sebagai komponen nilai akhir.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F10.1-01** **Given** Koordinator membuka Nilai Akhir dan memilih kelompok, **When** tabel tampil, **Then** nama dan NIM tiap mahasiswa tampil.
- **AC-F10.1-02** **Given** Koordinator mengisi nilai administrasi 0-100 beserta catatan, **When** menyimpan dan mengonfirmasi, **Then** nilai tersimpan.
- **AC-F10.1-03** **Given** nilai di luar 0-100, **When** disimpan, **Then** ditolak.
- **AC-F10.1-04** **Given** nilai sudah tersimpan, **When** Koordinator menekan Ubah, **Then** nilai dapat diedit.

#### F10.2 Rekap nilai akhir TA-I dan TA-II (Must)

> Sebagai sistem, saya ingin merekap nilai akhir TA-I dan TA-II sesuai bobot prodi.

- **Use case:** UC-27 · **Backlog:** PB-B46 · **Aktor:** Sistem · **Sprint:** Sprint 6
- **Pre-condition:** Koordinator TA memfinalisasi nilai (UC-29).
- **Post-condition:** Nilai akhir per fase dan hurufnya tersedia.
- **Relasi use case:** di-«include» oleh UC-29 Memfinalisasi dan mempublikasikan nilai; «include» UC-28 Mengonversi nilai angka ke huruf.

Kriteria penerimaan:

- **AC-F10.2-01** **Given** semua komponen terisi, **When** direkap, **Then** nilai akhir per fase (TA-I, TA-II) sesuai bobot konfigurasi prodi (contoh S1IF: 40% NS, 45% NB, 15% nilai administrasi) tanpa pembulatan antara.
- **AC-F10.2-02** **Given** komponen belum lengkap, **When** direkap, **Then** nilai akhir belum dihitung dan komponen yang kurang disebutkan.

#### F10.3 Konversi nilai angka ke huruf (Must)

> Sebagai sistem, saya ingin mengonversi angka ke huruf sesuai skala prodi.

- **Use case:** UC-28 · **Backlog:** PB-B47 · **Aktor:** Sistem · **Sprint:** Sprint 6
- **Pre-condition:** Nilai akhir angka sudah dihitung (UC-27).
- **Post-condition:** Setiap mahasiswa memiliki nilai huruf dan status lulus fase.
- **Relasi use case:** di-«include» oleh UC-27 Merekap nilai akhir TA-I dan TA-II.

Kriteria penerimaan:

- **AC-F10.3-01** **Given** nilai angka, **When** dikonversi, **Then** huruf sesuai skala konfigurasi prodi.
- **AC-F10.3-02** **Given** huruf A, AB, B, atau BC, **When** status ditentukan, **Then** mahasiswa dinyatakan lulus fase.
- **AC-F10.3-03** **Given** skala diubah di konfigurasi, **When** dikonversi, **Then** skala baru dipakai tanpa perubahan kode.

#### F10.4 Finalisasi dan publikasi nilai (Must)

> Sebagai Koordinator, saya ingin memfinalisasi dan mempublikasikan nilai ke mahasiswa.

- **Use case:** UC-29 · **Backlog:** PB-B48 · **Aktor:** Koordinator TA · **Sprint:** Sprint 6
- **Pre-condition:** Semua lembar nilai terkunci dan nilai administrasi terisi.
- **Post-condition:** Nilai akhir final dan terpublikasi kepada mahasiswa.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» UC-27 Merekap nilai akhir TA-I dan TA-II.

Kriteria penerimaan:

- **AC-F10.4-01** **Given** semua nilai terkunci dan nilai administrasi terisi, **When** Koordinator memfinalisasi, **Then** nilai menjadi final (BR-17).
- **AC-F10.4-02** **Given** nilai dipublikasikan, **When** mahasiswa membuka Nilai Saya, **Then** nilai akhir dan status Lulus atau Tidak lulus tampil tanpa rincian per penilai dan tanpa tabel skala huruf.
- **AC-F10.4-03** **Given** syarat belum lengkap, **When** difinalisasi, **Then** ditolak dan syarat yang kurang disebutkan.

#### F10.5 Ekspor nilai ke Excel (Must)

> Sebagai Koordinator, saya ingin mengekspor nilai ke Excel agar bisa direkap.

- **Use case:** UC-30 · **Backlog:** PB-B49 · **Aktor:** Koordinator TA · **Sprint:** Sprint 6
- **Pre-condition:** Nilai final sudah tersedia dan Koordinator TA telah login.
- **Post-condition:** File Excel nilai final terunduh.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F10.5-01** **Given** nilai final, **When** Koordinator mengekspor per periode dan prodi, **Then** file Excel nilai terunduh.
- **AC-F10.5-02** **Given** BAAF atau pengguna lain, **When** mencoba mengekspor nilai, **Then** ditolak.

#### F10.6 Pengajuan sanggahan nilai (Should)

> Sebagai mahasiswa, saya ingin mengajukan sanggahan nilai.

- **Use case:** UC-31 · **Backlog:** PB-B64 · **Aktor:** Mahasiswa, Koordinator TA · **Sprint:** Backlog (Should)
- **Pre-condition:** Nilai akhir sudah dipublikasikan (UC-29).
- **Post-condition:** Sanggahan tercatat beserta keputusan Koordinator TA.
- **Relasi use case:** «extend» ke Melihat nilai terpublikasi [mahasiswa keberatan atas nilai].

Kriteria penerimaan:

- Kriteria penerimaan ditulis lengkap saat story masuk sprint.

### 5.6 M11 — Artefak Akhir dan Kelulusan

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-32 | F11.1 | PB-B50 | Checklist artefak akhir | MHS | Must | 3 | S6 |
| UC-33 | F11.2 | PB-B51 | Persetujuan artefak oleh Pembimbing 1 dan verifikasi BAAF | PBB, BAAF | Must | 2 | S6 |
| UC-34 | F11.3 | PB-B52 | Surat Tanda Telah Menyelesaikan Sidang (unggahan BAAF) | BAAF | Must | 3 | S6 |
| UC-35 | F11.4 | PB-B53 | Surat Keterangan Lulus TA dan status siap yudisium | BAAF | Must | 3 | S6 |
| UC-36 | F11.5 | PB-B65 | Repositori judul dan abstrak TA | Semua | Should | 3 | Backlog |

#### F11.1 Checklist artefak akhir (Must)

> Sebagai mahasiswa, saya ingin checklist artefak akhir agar tahu yang harus dikumpulkan.

- **Use case:** UC-32 · **Backlog:** PB-B50 · **Aktor:** Mahasiswa · **Sprint:** Sprint 6
- **Pre-condition:** Koordinator TA telah mengisi Dokumen Wajib pada tahap Artefak Akhir di konfigurasi prodi dan mahasiswa telah login.
- **Post-condition:** Butir artefak menunggu persetujuan Dosen Pembimbing 1.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F11.1-01** **Given** Koordinator sudah mengisi Dokumen Wajib pada tahap Artefak Akhir di konfigurasi prodi, **When** mahasiswa membuka Artefak Akhir, **Then** checklist artefak tampil dan tiap butir dapat diunggah atau diisi tautan.
- **AC-F11.1-02** **Given** butir dikembalikan pembimbing atau BAAF, **When** mahasiswa mengunggah ulang, **Then** hanya butir itu yang berubah.
- **AC-F11.1-03** **Given** berkas sudah diunggah, **When** mahasiswa memilih Lihat, **Then** berkas atau tautan dapat ditinjau.

#### F11.2 Persetujuan artefak oleh Pembimbing 1 dan verifikasi BAAF (Must)

> Sebagai Pembimbing 1 dan BAAF, kami ingin menyetujui dan memverifikasi artefak agar kualitas dan kelengkapannya terjamin.

- **Use case:** UC-33 · **Backlog:** PB-B51 · **Aktor:** Dosen Pembimbing 1, BAAF · **Sprint:** Sprint 6
- **Pre-condition:** Mahasiswa telah mengunggah artefak (UC-32).
- **Post-condition:** Artefak akhir diterima BAAF.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» Mengirim notifikasi (Modul 1, NotificationService).

Kriteria penerimaan:

- **AC-F11.2-01** **Given** artefak diunggah, **When** Pembimbing 1 memeriksa, **Then** artefak disetujui atau dikembalikan dengan catatan.
- **AC-F11.2-02** **Given** Pembimbing 1 menyetujui, **When** BAAF membuka Kelulusan, **Then** BAAF dapat menerima atau mengembalikan tiap butir dengan catatan.
- **AC-F11.2-03** **Given** semua butir diterima BAAF, **When** disimpan, **Then** artefak berstatus diterima dan syarat penerbitan surat terpenuhi.

#### F11.3 Surat Tanda Telah Menyelesaikan Sidang (unggahan BAAF) (Must)

> Sebagai BAAF, saya ingin menerbitkan Surat Tanda Telah Menyelesaikan Sidang.

- **Use case:** UC-34 · **Backlog:** PB-B52 · **Aktor:** BAAF · **Sprint:** Sprint 6
- **Pre-condition:** Hasil Sidang TA-II mahasiswa minimal Lulus Dengan Perbaikan (BR-20) dan BAAF telah login.
- **Post-condition:** STMS terbit dan dapat diunduh mahasiswa.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» Menyimpan berkas (Modul 1, FileStorageService).

Kriteria penerimaan:

- **AC-F11.3-01** **Given** hasil Sidang TA-II minimal Lulus Dengan Perbaikan, **When** BAAF mengunggah PDF surat final (maks. 5 MB) per mahasiswa, **Then** draf surat dapat ditinjau BAAF.
- **AC-F11.3-02** **Given** draf sudah benar, **When** BAAF menekan Kirim, **Then** STMS terbit dengan nomor dan kode verifikasi otomatis dan dapat diunduh mahasiswa di Kelulusan Saya.
- **AC-F11.3-03** **Given** hasil Tidak Lulus dengan Seminar/Sidang Ulang, **When** BAAF mencoba menerbitkan, **Then** ditolak (BR-20).

#### F11.4 Surat Keterangan Lulus TA dan status siap yudisium (Must)

> Sebagai BAAF, saya ingin menerbitkan Surat Keterangan Lulus TA dan menandai siap yudisium.

- **Use case:** UC-35 · **Backlog:** PB-B53 · **Aktor:** BAAF · **Sprint:** Sprint 6
- **Pre-condition:** Artefak diterima BAAF (UC-33) dan nilai final sudah dipublikasikan (BR-21).
- **Post-condition:** SKL terbit, kelompok berstatus siap yudisium, dan alur mahasiswa selesai.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» Menyimpan berkas (Modul 1, FileStorageService).

Kriteria penerimaan:

- **AC-F11.4-01** **Given** artefak diterima BAAF dan nilai final dipublikasikan, **When** BAAF mengunggah PDF SKL final dan menekan Kirim, **Then** SKL terbit dengan nomor dan kode verifikasi otomatis (BR-21).
- **AC-F11.4-02** **Given** semua STMS dan SKL anggota kelompok terkirim, **When** surat terakhir dikirim, **Then** kelompok ditandai Siap yudisium serta judul dan abstrak dicatat ke repositori.
- **AC-F11.4-03** **Given** syarat belum terpenuhi, **When** BAAF mencoba menerbitkan, **Then** ditolak dan syarat yang kurang tampil.

#### F11.5 Repositori judul dan abstrak TA (Should)

> Sebagai pengguna, saya ingin mencari judul dan abstrak TA.

- **Use case:** UC-36 · **Backlog:** PB-B65 · **Aktor:** Semua pengguna · **Sprint:** Backlog (Should)
- **Pre-condition:** Judul dan abstrak TA tercatat saat kelompok siap yudisium (UC-35) dan menu Repositori TA ditayangkan.
- **Post-condition:** Pengguna menemukan judul dan abstrak TA.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- Kriteria penerimaan ditulis lengkap saat story masuk sprint.

### 5.7 M12 — Dashboard, Monitoring, dan Laporan

| UC | Fitur | PB | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| UC-37 | F12.1 | PB-B26 | Dashboard mahasiswa | MHS | Must | 5 | S4 |
| UC-38 | F12.2 | PB-B27 | Dashboard dosen | PBB, PGJ | Must | 5 | S4 |
| UC-39 | F12.3 | PB-B28 | Dashboard Koordinator dan ringkasan BAAF | KOOR, BAAF | Must | 5 | S4 |
| UC-40 | F12.4 | PB-B54 | Ekspor Excel rekap TA dan jadwal seminar/sidang | KOOR, BAAF | Must | 3 | S6 |
| UC-41 | F12.5 | PB-B66 | Peringatan dini kelompok tertinggal | Sistem | Should | 3 | S6 |
| UC-42 | F12.6 | PB-B67 | Statistik lintas prodi dan periode | KOOR | Should | 5 | S6 |

#### F12.1 Dashboard mahasiswa (Must)

> Sebagai mahasiswa, saya ingin dashboard yang menunjukkan langkah berikutnya agar tidak bingung.

- **Use case:** UC-37 · **Backlog:** PB-B26 · **Aktor:** Mahasiswa · **Sprint:** Sprint 4
- **Pre-condition:** Mahasiswa telah login dan tergabung dalam kelompok TA.
- **Post-condition:** Mahasiswa mengetahui posisi dan langkah berikutnya.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F12.1-01** **Given** mahasiswa login, **When** membuka Ringkasan Asesmen, **Then** timeline tahap, status tiap tahap, dan notifikasi tampil.
- **AC-F12.1-02** **Given** pengajuan ditolak, **When** dashboard dibuka, **Then** langkah berikutnya mengarahkan ke perbaikan dan pengajuan ulang.
- **AC-F12.1-03** **Given** nilai belum dipublikasikan, **When** dashboard dibuka, **Then** nilai tidak tampil.

#### F12.2 Dashboard dosen (Must)

> Sebagai dosen, saya ingin dashboard bimbingan dan ujian agar tahu tugas saya.

- **Use case:** UC-38 · **Backlog:** PB-B27 · **Aktor:** Dosen Pembimbing, Dosen Penguji · **Sprint:** Sprint 4
- **Pre-condition:** Dosen telah login.
- **Post-condition:** Dosen mengetahui tugas bimbingan dan pengujiannya.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F12.2-01** **Given** dosen login, **When** membuka Ringkasan Asesmen, **Then** daftar kelompok bimbingan, daftar ujian, dan approval yang menunggu tampil.
- **AC-F12.2-02** **Given** dosen menjadi pembimbing dan penguji pada kelompok berbeda, **When** dashboard dibuka, **Then** kedua peran tampil terpisah (Anak Bimbingan, Anak Penguji).
- **AC-F12.2-03** **Given** kelompok di luar penugasannya, **When** diakses, **Then** ditolak.

#### F12.3 Dashboard Koordinator dan ringkasan BAAF (Must)

> Sebagai Koordinator, saya ingin dashboard progres semua kelompok agar tahu yang tertinggal; BAAF juga mendapat ringkasan asesmen.

- **Use case:** UC-39 · **Backlog:** PB-B28 · **Aktor:** Koordinator TA, BAAF · **Sprint:** Sprint 4
- **Pre-condition:** Koordinator TA atau BAAF telah login.
- **Post-condition:** Koordinator TA dan BAAF mengetahui progres asesmen.
- **Relasi use case:** «include» Login (Modul 1, F00.1); «include» data progres (Modul 1, ProgressReader); di-«extend» oleh UC-41 Mengirim peringatan dini [ada kelompok tertinggal]; di-«extend» oleh UC-42 Melihat statistik [Koordinator membuka statistik].

Kriteria penerimaan:

- **AC-F12.3-01** **Given** data timeline dan bimbingan dari Modul 1 (kontrak ProgressReader), **When** Koordinator membuka Ringkasan Asesmen, **Then** progres per kelompok dan tahap serta keterlambatan tampil.
- **AC-F12.3-02** **Given** kelompok melewati tenggat, **When** dashboard dibuka, **Then** kelompok ditandai terlambat dan dapat disaring.
- **AC-F12.3-03** **Given** data Modul 1 gagal dibaca, **When** dashboard dibuka, **Then** data terakhir tampil beserta waktunya.
- **AC-F12.3-04** **Given** BAAF login, **When** membuka Ringkasan Asesmen, **Then** ringkasan asesmen untuk BAAF tampil tanpa nilai.

#### F12.4 Ekspor Excel rekap TA dan jadwal seminar/sidang (Must)

> Sebagai Koordinator atau BAAF, saya ingin mengekspor rekap TA dan jadwal seminar/sidang ke Excel.

- **Use case:** UC-40 · **Backlog:** PB-B54 · **Aktor:** Koordinator TA, BAAF · **Sprint:** Sprint 6
- **Pre-condition:** Pengguna telah login sebagai Koordinator TA atau BAAF.
- **Post-condition:** File Excel rekap terunduh dan riwayat ekspor tercatat.
- **Relasi use case:** «include» Login (Modul 1, F00.1).

Kriteria penerimaan:

- **AC-F12.4-01** **Given** data periode, **When** Koordinator atau BAAF mengekspor, **Then** file Excel rekap TA dan jadwal seminar/sidang terunduh tanpa kolom nilai.
- **AC-F12.4-02** **Given** ekspor dilakukan, **When** file terunduh, **Then** ekspor tercatat di riwayat ekspor.
- **AC-F12.4-03** **Given** pengguna selain Koordinator dan BAAF, **When** mencoba mengekspor, **Then** ditolak.

#### F12.5 Peringatan dini kelompok tertinggal (Should)

> Sebagai Koordinator, saya ingin peringatan dini kelompok tertinggal.

- **Use case:** UC-41 · **Backlog:** PB-B66 · **Aktor:** Sistem · **Sprint:** Sprint 6
- **Pre-condition:** Data progres kelompok tersedia.
- **Post-condition:** Koordinator TA mengetahui kelompok yang perlu ditindaklanjuti.
- **Relasi use case:** «extend» ke UC-39 Melihat dashboard Koordinator [ada kelompok tertinggal].

Kriteria penerimaan:

- **AC-F12.5-01** **Given** kelompok tertinggal timeline atau kurang bimbingan, **When** dashboard Koordinator dibuka, **Then** kelompok tampil sebagai peringatan dini.
- **AC-F12.5-02** **Given** peringatan baru muncul, **When** diperiksa sistem, **Then** Koordinator menerima notifikasi peringatan dini.

#### F12.6 Statistik lintas prodi dan periode (Should)

> Sebagai Koordinator, saya ingin statistik lintas prodi dan periode.

- **Use case:** UC-42 · **Backlog:** PB-B67 · **Aktor:** Koordinator TA · **Sprint:** Sprint 6
- **Pre-condition:** Koordinator TA telah login.
- **Post-condition:** Koordinator TA memperoleh statistik asesmen.
- **Relasi use case:** «extend» ke UC-39 Melihat dashboard Koordinator [Koordinator membuka statistik].

Kriteria penerimaan:

- **AC-F12.6-01** **Given** Koordinator membuka Monitoring dan Statistik, **When** memilih prodi dan periode, **Then** statistik asesmen tampil.
- **AC-F12.6-02** **Given** pengguna selain Koordinator, **When** membuka halaman, **Then** akses ditolak.

## 6. Aturan Bisnis

| ID | Aturan | Fitur |
|---|---|---|
| BR-01 | Empat kegiatan asesmen (Seminar Proposal dan Sidang TA-I pada fase TA-I; Seminar Hasil dan Sidang TA-II pada fase TA-II) memakai alur yang sama. Mahasiswa hanya dapat mengajukan tahap aktif kelompoknya; urutan tahap mengikuti urutan pada konfigurasi prodi. Tahap Artefak Akhir bukan kegiatan asesmen. | F06.1 |
| BR-02 | Satu kelompok hanya boleh punya satu pengajuan aktif untuk tahap yang sama. | F06.1 |
| BR-03 | Pengajuan diteruskan hanya bila lolos gate: dokumen lengkap, similarity lolos, dan bimbingan cukup menurut data kesiapan Modul 1 (F05.9). Bila data Modul 1 tidak tersedia, pengajuan tidak diteruskan. Gate dijalankan ulang pada setiap pengajuan ulang. | F06.2 |
| BR-04 | Rantai approval bawaan adalah Gate → Pembimbing 1 → Koordinator TA, tanpa langkah verifikasi BAAF. Hanya Pembimbing 1 kelompok yang memberi persetujuan Layak/Siap Maju. Koordinator hanya dapat menyetujui bila semua berkas ditandai Lengkap. | F06.3, F06.4 |
| BR-05 | Setiap penolakan wajib disertai catatan; penolakan Koordinator juga memerlukan minimal satu berkas bertanda Tidak lengkap. Pengajuan ulang menambah siklus dan kembali langsung ke pihak yang menolak tanpa mengulang langkah yang sudah menyetujui; bila penolak tidak tercatat, pengajuan kembali ke langkah pertama. Riwayat penolakan tetap tersimpan. | F06.5 |
| BR-06 | Dewan penguji ditetapkan di Modul 1. Koordinator TA menyusun hari dan jam hanya untuk pengajuan yang sudah disetujui Koordinator dan dewan pengujinya sudah tersedia. | F07.1 |
| BR-07 | BAAF menetapkan ruangan atau tautan daring (minimal salah satu) setelah hari dan jam disusun Koordinator, lalu mempublikasikan jadwal dengan konfirmasi. Jadwal yang belum lengkap tidak dapat dipublikasikan. Status jadwal: `draft` lalu `published`. | F07.2, F07.3 |
| BR-08 | Berkas sidang, lembar masukan, dan form penilaian hanya dapat diakses pembimbing dan penguji yang ditugaskan pada kelompok itu; berkas sidang terkunci sampai jadwal terbit dan setiap pratinjau tercatat. | F08.1, F08.3, F08.4 |
| BR-09 | Ketua Sidang adalah Dosen Pembimbing 1. Hanya Ketua Sidang yang mengunggah daftar hadir, mengunggah berita acara dan menetapkan keputusan, serta menetapkan tenggat revisi. | F08.2, F08.6, F09.4 |
| BR-10 | Lembar masukan diunggah per dosen per kelompok dari templat, berversi, tidak terlihat oleh dosen lain, dan dapat ditinjau mahasiswa kelompok itu. Lembar masukan menjadi sumber daftar revisi wajib. | F08.3, F09.1 |
| BR-11 | Komponen, bobot penilai, rubrik, skala huruf, dan checklist artefak selalu dibaca dari konfigurasi prodi (Modul 1); perubahan konfigurasi tidak memerlukan perubahan kode. Skor rubrik di luar 0–100 ditolak. | F08.4, F08.5, F08.7, F08.8, F10.2, F10.3, F11.1 |
| BR-12 | Nilai belum final selama masih ada penilai yang belum mengirim; sistem menyebutkan penilai yang belum mengirim. | F08.5 |
| BR-13 | Keputusan hasil hanya tiga: Lulus Tanpa Perbaikan (`passed_without_revision`), Lulus Dengan Perbaikan (`passed_with_revision`, revisi terbuka), dan Tidak Lulus dengan Seminar/Sidang Ulang (`failed_retake`, mahasiswa mengajukan ulang kegiatan yang sama). | F08.6, F09.1 |
| BR-14 | Lembar nilai terkunci begitu dikirim penilai (status `draft`, `locked`, `unlocked`). Hanya Koordinator TA yang dapat membuka kunci, wajib dengan alasan yang tercatat; penilai lalu mengirim ulang. | F08.9 |
| BR-15 | Revisi wajib disertai dokumen, catatan, dan tanggapan per lembar masukan; versi lama tetap tersimpan. Revisi selesai bila semua penguji dan pembimbing menyetujui (status `in_progress`, `returned`, `completed`). | F09.2, F09.3 |
| BR-16 | Pemeriksaan tenggat revisi berjalan setiap hari pukul 07.00 WIB: pengingat dikirim ke mahasiswa bila tenggat mendekat dan revisi belum dikirim, eskalasi dikirim ke Ketua Sidang bila tenggat lewat; setiap notifikasi tercatat. | F09.4 |
| BR-17 | Finalisasi nilai hanya bila semua nilai terkunci dan nilai administrasi terisi. Mahasiswa melihat nilai hanya setelah dipublikasikan, berupa nilai akhir dan status Lulus/Tidak lulus tanpa rincian per penilai. | F10.4, F12.1 |
| BR-18 | BAAF tidak berhak melihat atau mengekspor nilai. Ekspor nilai hanya oleh Koordinator; ekspor rekap TA dan jadwal tidak memuat kolom nilai. | F10.5, F12.3, F12.4 |
| BR-19 | Artefak akhir disetujui Pembimbing 1, lalu diverifikasi BAAF per butir (status `not_uploaded`, `uploaded`, `supervisor_review`, `awaiting_baaf`, `accepted_by_baaf`, `needs_fix`). Butir yang dikembalikan hanya diunggah ulang butir itu. | F11.1, F11.2 |
| BR-20 | STMS hanya terbit untuk hasil Sidang TA-II minimal Lulus Dengan Perbaikan. | F11.3 |
| BR-21 | SKL hanya terbit bila artefak diterima BAAF dan nilai final sudah dipublikasikan. Setelah semua STMS dan SKL anggota kelompok terkirim, kelompok ditandai siap yudisium serta judul dan abstrak dicatat ke repositori. | F11.4 |
| BR-22 | Daftar hadir, berita acara, STMS, dan SKL dibuat dan ditandatangani di luar sistem, lalu diunggah. STMS dan SKL berupa PDF maksimal 5 MB; nomor surat dan kode verifikasi diberikan otomatis secara berurutan per jenis dan tahun saat surat dikirim. Notifikasi memakai layanan Modul 1 (F00.7). | F08.2, F08.6, F11.3, F11.4 |
| BR-23 | Setiap persetujuan, penolakan, perubahan status, publikasi, dan pembukaan kunci tercatat pelaku dan waktunya. | Semua |
| BR-24 | Status asesmen dapat dibaca Modul 1 melalui service Modul 2 (lencana menu, pintasan Beranda Koordinator, banner tahap berjalan) tanpa data nilai. | F12.1, PB-B55 |
| BR-25 | Tahap berikutnya terbuka setelah revisi tahap sebelumnya disetujui seluruh dosen. Tahap yang belum ada di konfigurasi prodi dan tahap Artefak Akhir tidak terkunci oleh revisi. | F06.1, F09.3 |
| BR-26 | Unggahan di Ruang Ujian (daftar hadir, lembar masukan, berita acara) disimpan sebagai draf lebih dulu, lalu dikirim dengan konfirmasi. Unggah ulang berita acara membatalkan konfirmasi yang sudah ada. | F08.2, F08.3, F08.6 |

### 6.1 Model Nilai

Semua angka di bawah adalah **contoh konfigurasi S1IF** yang dibaca dari Modul 1, bukan aturan yang ditanam di kode.

| Unsur | Ketentuan |
|---|---|
| Komponen | Sidang (rubrik F08.4, penguji dan pembimbing), proses pembimbingan (F08.7, pembimbing; komponen NS dan NB), proses pengujian (F08.8, penguji; komponen pengujian), dan nilai administrasi (F10.1, Koordinator; satu skor 0–100 beserta catatan). |
| Rubrik sidang S1IF | Butir A Deliverables 40%, B1 Presentation: Delivery 5%, B2 Presentation: Organization 5%, C Questions and Answers 50%; skor 0–100 per butir, per penilai, per mahasiswa. |
| Rubrik pembimbingan S1IF | A 20%, B1 20%, B2 30%, C1 20%, C2 10%. |
| Nilai sidang | NS, NB, dan nilai sementara dihitung sesuai komponen dan bobot penilai dari konfigurasi. |
| Nilai akhir fase | Per fase TA-I dan TA-II sesuai bobot konfigurasi prodi, tanpa pembulatan antara (contoh S1IF: 40% NS, 45% NB, 15% nilai administrasi). |
| Skala huruf | Dari konfigurasi prodi (contoh: A ≥ 79,5; AB ≥ 72; B ≥ 64,5; BC ≥ 57; C ≥ 49,5; D ≥ 34; E < 34; batas bawah inklusif). |
| Lulus fase | Huruf A, AB, B, atau BC. |

### 6.2 Keputusan Hasil

| Keputusan | Kode | Tindak lanjut |
|---|---|---|
| Lulus Tanpa Perbaikan | `passed_without_revision` | Tahap selesai; revisi tidak dibuat. |
| Lulus Dengan Perbaikan | `passed_with_revision` | Revisi tahap (M09) terbuka; untuk Sidang TA-II, STMS dapat diterbitkan. |
| Tidak Lulus dengan Seminar/Sidang Ulang | `failed_retake` | Mahasiswa mengajukan ulang kegiatan yang sama melalui F06.1; STMS tidak dapat diterbitkan. |

## 7. Kebutuhan Non-Fungsional

| ID | Parameter | Kebutuhan |
|---|---|---|
| NFR-01 | Keamanan (otorisasi) | Otorisasi berlapis di sisi server: peran pada route (`mahasiswa`, `dosen`, `koordinator`, `baaf`), lalu pemeriksaan peran dalam kelompok melalui kontrak GroupAccessGate di setiap service. Akses tidak berhak menghasilkan HTTP 403. |
| NFR-02 | Keamanan (form dan input) | Semua halaman Modul 2 berada di belakang login dan perlindungan CSRF Laravel; input divalidasi dan pelanggaran validasi menghasilkan HTTP 422, pelanggaran aturan bisnis HTTP 409. |
| NFR-03 | Keamanan (proteksi antarmuka) | Modul 2 tidak membuka REST API. Proteksi diwujudkan pada route web dan kontrak antarmodul: permintaan tanpa login, lintas kelompok, dan lintas peran ditolak. |
| NFR-04 | Keamanan berkas | Berkas disimpan melalui FileStorageService Modul 1; hak lihat dan unduh berkas milik Modul 2 ditentukan resolver hak akses per fitur (FileAccessResolver). |
| NFR-05 | Integritas | Nilai terkunci setelah dikirim; perubahan hanya setelah Koordinator membuka kunci dengan alasan yang tercatat. |
| NFR-06 | Auditabilitas | Persetujuan, penolakan, perubahan status, publikasi, pratinjau berkas, dan pembukaan kunci tercatat siapa dan kapan, melalui riwayat keputusan pada entitas utama dan tabel riwayat. |
| NFR-07 | Privasi | Berkas dan nilai hanya dapat diakses pihak berwenang (pembimbing dan penguji kelompok, mahasiswa kelompok setelah publikasi, Koordinator prodi); BAAF tidak mengakses nilai. |
| NFR-08 | Paperless | Tidak ada formulir kertas yang berpindah tangan; dokumen bertanda tangan diunggah sebagai berkas dan dapat dipratinjau di sistem. |
| NFR-09 | Konfigurabilitas | Aturan yang berbeda antarprodi (tahap, rubrik, bobot, skala, checklist artefak) tidak ditanam di kode. |
| NFR-10 | Kinerja | Halaman utama dan Ringkasan Asesmen tampil dalam 3 detik pada kondisi normal. |
| NFR-11 | Usabilitas | Ringkasan Asesmen menampilkan langkah berikutnya; pesan penolakan menyebut apa yang harus diperbaiki; tindakan penting memakai dialog konfirmasi; tampilan responsif dan konsisten dengan Modul 1. |
| NFR-12 | Pratinjau berkas | Berkas PDF, DOCX, dan gambar dapat dipratinjau langsung di peramban. |
| NFR-13 | Keandalan | Bila data Modul 1 tidak tersedia, pengajuan tidak diteruskan dan dashboard menampilkan data terakhir beserta waktunya. Status pengajuan dibaca dari basis data bila data sementara kosong atau tertinggal. |
| NFR-14 | Pemeliharaan | Kode per fitur terpisah (Data, Http, Livewire, Models, Policies, Services, Views). Modul 2 bergantung pada Modul 1 hanya melalui kontrak `App\Contracts\Modul1`; implementasi Fake dan SampleData (`MODUL1_CONTRACTS=fake`) dapat diganti implementasi basis data (`auto`) tanpa mengubah logika inti. |
| NFR-15 | Pengujian | Setiap fitur memiliki uji Pest pada PostgreSQL, termasuk uji otorisasi per peran dan penolakan akses lintas kelompok; dijalankan otomatis oleh GitHub Actions bersama Laravel Pint. |
| NFR-16 | Zona waktu | Waktu disimpan dalam UTC (`timestamptz`) dan ditampilkan dalam WIB; penjadwal harian berjalan pukul 07.00 WIB. |
| NFR-17 | Keamanan transport dan data | Akses melalui HTTPS; kata sandi di-hash oleh Laravel Fortify (Modul 1); enkripsi data mengikuti kesepakatan dengan dosen Kriptografi (PB-B59). |
| NFR-18 | Kapasitas berkas | Unggahan daftar hadir PDF/JPG/PNG maksimal 10 MB; STMS dan SKL PDF maksimal 5 MB. |

## 8. Teknis dan Integrasi

### 8.1 Arsitektur dan Teknologi

| Aspek | Keputusan |
|---|---|
| Aplikasi | Laravel 13 modular monolith bersama Modul 1; Livewire 4 dan Flux untuk UI reaktif; Alpine.js; Tailwind CSS 4; Vite 7; font Inter. |
| Bahasa | PHP 8.3 atau lebih baru. |
| Kode Modul 2 | `app/Modules/Modul2/Features/{Submissions, Scheduling, Assessment, Revisions, FinalGrades, Graduation, Progress}`; setiap fitur dimuat otomatis oleh `Modul2ServiceProvider` dan route mendapat prefiks nama `m2.`. |
| Basis data | PostgreSQL; skema dikelola migrasi Sequelize di folder `schema/`. |
| Autentikasi dan peran | Laravel Fortify dan Sanctum dari Modul 1; spatie/laravel-permission untuk peran `mahasiswa`, `dosen`, `koordinator`, `baaf`. |
| Ekspor Excel | OpenSpout. |
| Pratinjau berkas | PDF.js, docx-preview, dan gambar melalui komponen berkas Modul 1. |
| Penjadwal | Laravel Scheduler: perintah `m2:revisions-check-deadlines` pukul 07.00 WIB. |
| Antrean, cache, sesi | Antrean sinkron (tanpa worker); cache dan sesi berbasis file. |
| Integrasi | Hanya melalui kontrak `App\Contracts\Modul1`; tidak ada REST API. |
| Kesalahan | 409 aturan bisnis atau data terkunci; 422 validasi; 403 lintas kelompok, prodi, atau peran. |
| Pengujian | Pest dengan PostgreSQL, Laravel Pint, GitHub Actions. |

### 8.2 Kontrak Modul 1 yang Dipakai

| Kontrak | Operasi utama | Kegunaan | Fitur |
|---|---|---|---|
| `Groups\GroupAccessGate` | `rolesIn`, `isMember`, `isPrimarySupervisor`, `isSecondarySupervisor`, `isExaminer`, `isCoordinatorOf`, `summary` | Otorisasi dan profil kelompok | Semua |
| `Configuration\ConfigurationReader` | `snapshotForGroup`, `requiredDocumentsForStage` | Tahap, rantai approval, bobot, rubrik, skala huruf, checklist artefak | F06, F08.4–F08.8, F10.2, F10.3, F11.1 |
| `Readiness\ReadinessService` | `evaluate(group, stage)` | Gate kelayakan | F06.2 |
| `Documents\DocumentReader` | `forStage(group, stage)` | Berkas pengajuan dan berkas sidang | F06.1, F06.2, F08.1 |
| `Examiners\ExaminerAssignmentService` | `current` | Dewan penguji hasil penetapan di Modul 1 | F07.1 |
| `Timeline\TimelineWindowService` | `windowForStage`, `isOpen` | Jendela waktu kegiatan | F06.1, F12 |
| `MasterData\PeriodReader` | `activePeriod`, `forStudyProgram` | Periode dan prodi | F10.5, F12.4, F12.6 |
| `MasterData\RoomReader` | `all`, `find` | Master ruangan | F07.2 |
| `Progress\ProgressReader` | `forStudent`, `forLecturer`, `forCoordinator` | Data progres dashboard | F12.1–F12.3, F12.5 |
| `Notifications\NotificationService` | `notify`, `notifyMany`, `notifyGroup` | Notifikasi status, undangan, pengingat, eskalasi, peringatan dini, surat | Semua |
| `Files\FileStorageService` | `store`, `replace`, `validate` | Penyimpanan unggahan | F08.2, F08.3, F08.6, F09.2, F11.1, F11.3, F11.4 |
| `Files\FileAccessService` | `canView`, `canDownload`, `previewUrl` | Pratinjau dan unduh berkas | Semua unggahan |
| `Files\FileAccessResolver` | `resolve(file, user, action)` | Diimplementasikan Modul 2 untuk menentukan hak akses berkas miliknya | Semua unggahan |

Arah sebaliknya, Modul 1 memanggil service Modul 2 untuk lencana menu, pintasan Beranda Koordinator, dan banner tahap berjalan mahasiswa (PB-B55). Selain melalui kontrak, Modul 2 membaca langsung tabel Modul 1 berikut sebagai ketergantungan baca-saja: `ta_groups`, `group_lecturers`, `group_members`, `users`, `stages`, `files`, `study_programs`, `assessment_components`, `required_documents`, `guidance_forms`, dan `grade_scales`.

### 8.3 Data

Modul 2 memiliki 29 tabel PostgreSQL. Entitas mengikuti Class Diagram Modul 2 v3.0.

| Sub-modul | Tabel |
|---|---|
| M06 | `assessment_submissions`, `submission_approvals`, `submission_files`, `submission_gate_checks` |
| M07 | `assessment_schedules`, `schedule_changes` |
| M08 | `assessment_results`, `attendance_sheets`, `feedback_sheets`, `minutes_submissions`, `minutes_confirmations`, `online_sessions`, `score_sheets`, `score_items`, `score_unlocks`, `assessment_upload_drafts` |
| M09 | `revisions`, `revision_submissions`, `revision_responses`, `revision_approvals`, `revision_notifications` |
| M10 | `administration_scores`, `final_grades`, `grade_appeals` |
| M11 | `final_artifacts`, `graduation_letters`, `repository_entries` |
| M12 | `early_warnings`, `report_exports` |

- **Status pengajuan.** Status resmi pengajuan tersimpan pada `assessment_submissions.status` dengan sembilan nilai: `submitted`, `gate_failed`, `gate_passed`, `supervisor_approved`, `ready_to_schedule`, `rejected`, `scheduled`, `completed`, `retake_required`. Rincian berkas, hasil gate, dan keputusan pengajuan juga dicatat pada rekaman pengajuan aplikasi yang setiap kali disimpan dicerminkan ke tabel tersebut; bila rekaman kosong atau tertinggal, status dibaca dari basis data.
- **Satu hasil per jadwal** pada `assessment_results`; satu `final_grades` per mahasiswa per fase.
- **Surat kelulusan**: `graduation_letters.type` bernilai `stms` atau `skl`; penanda siap yudisium hanya pada SKL. Baris surat dibuat saat surat dikirim.
- **Repositori**: satu `repository_entries` per kelompok.
- **Kunci nilai**: `score_sheets.status = locked`; pembukaan kunci tercatat di `score_unlocks` beserta alasan.
- **Tautan sidang daring** disimpan pada `online_sessions` dan ditampilkan dari jadwal terbit.
- **Dashboard** dihitung oleh service PHP; tidak ada view basis data.
- Kolom waktu bertipe `timestamptz` (UTC).

### 8.4 Halaman Modul 2

| Route | URL | Pengguna |
|---|---|---|
| `m2.overview` | `/ringkasan-asesmen` | Mahasiswa, Dosen, Koordinator, BAAF |
| `m2.submissions.index` | `/pengajuan-seminar-sidang` | Mahasiswa |
| `m2.submissions.approvals` | `/persetujuan-pembimbing` | Dosen (Pembimbing 1) |
| `m2.submissions.queue` | `/pengajuan-sidang` | Koordinator |
| `m2.submissions.group` | `/kelompok/{group}/pengajuan-sidang` | Koordinator |
| `m2.schedules.index` | `/jadwal-sidang` | Semua peran |
| `m2.examination.index` | `/asesmen/anak-penguji` | Dosen |
| `m2.supervision.index` | `/asesmen/anak-bimbingan` | Dosen |
| `m2.exam-room.show` | `/ruang-ujian/{schedule}` | Dosen |
| `m2.exam-room.group` | `/ruang-ujian/kelompok/{group}` | Dosen |
| `m2.online-sessions.show` | `/sidang-daring/{schedule}` | Peserta sidang |
| `m2.attendance.index` | `/daftar-hadir` | BAAF |
| `m2.score-locks.index` | `/kunci-nilai` | Koordinator |
| `m2.revisions.index` | `/revisi` | Mahasiswa |
| `m2.revisions.approvals` | `/persetujuan-revisi` | Dosen |
| `m2.final-grades.index` | `/nilai-akhir` | Koordinator |
| `m2.final-grades.show` | `/nilai-akhir/{kelompok}` | Koordinator |
| `m2.final-grades.export` | `/nilai-akhir/ekspor` | Koordinator |
| `m2.final-grades.mine` | `/nilai-saya` | Mahasiswa |
| `m2.artifacts.mine` | `/artefak-akhir` | Mahasiswa |
| `m2.graduation.mine` | `/kelulusan-saya` | Mahasiswa |
| `m2.graduation.index` | `/kelulusan` | BAAF |
| `m2.graduation.letters` | `/kelulusan/surat` | BAAF |
| `m2.exports.index` | `/ekspor` | Koordinator, BAAF |
| `m2.exports.download` | `/ekspor/unduh` | Koordinator, BAAF |
| `m2.reports` | `/laporan` | Koordinator |

Ruang Ujian memiliki enam tab: Ringkasan, Berkas sidang, Daftar hadir, Pelaksanaan dan masukan, Keputusan dan berita acara, serta Revisi.

## 9. Rencana Rilis

| Sprint | Item | SP | Fokus | Fitur |
|---|---|---|---|---|
| Sprint 4 | 11 | 43 | pengajuan dan approval, ruangan dan publikasi jadwal, dashboard | F06.1, F06.2, F06.3, F06.4, F06.5, F06.6, F07.2, F07.3, F12.1, F12.2, F12.3 |
| Sprint 5 | 11 | 38 | penyusunan jadwal, pelaksanaan sidang dan penilaian, awal revisi | F07.1, F08.1, F08.2, F08.3, F08.4, F08.5, F08.6, F08.7, F08.8, F09.1, F09.2 |
| Sprint 6 | 16 | 54 | kunci nilai, approval dan tenggat revisi, nilai akhir, artefak dan surat, ekspor, Should terpilih | F07.4 (Should), F08.9, F09.3, F09.4, F10.1, F10.2, F10.3, F10.4, F10.5, F11.1, F11.2, F11.3, F11.4, F12.4, F12.5 (Should), F12.6 (Should) |
| Backlog (Should) | 2 | 6 | dikerjakan bila seluruh Must selesai | F10.6 (Should), F11.5 (Should) |
| **Jumlah** | **40** | **141** |  |  |

Item non-fitur per sprint (Product Backlog): Sprint 4 — validasi ulang pembagian modul (PB-B17) dan implementasi Fake kontrak Modul 1 (PB-B29); Sprint 5 — pembaruan artefak analisis dan desain (PB-B30); Sprint 6 — status asesmen dapat dibaca Modul 1 (PB-B55) dan deploy bersama Modul 1 (PB-B56); Sprint 7 — penyelarasan dokumen dengan sistem (PB-B68), penghapusan route prototipe sisa (PB-B69), eksekusi test plan (PB-B57), uji integrasi end-to-end (PB-B58), serta uji dan demo keamanan (PB-B59); Minggu 16 — presentasi (PB-B60).

## 10. Asumsi dan Risiko

**Asumsi:**

- Kelompok, pembimbing, dan dewan penguji sudah tersedia di Modul 1 sebelum penjadwalan.
- Konfigurasi prodi di Modul 1 memuat empat tahap asesmen, tahap Artefak Akhir dengan dokumen wajibnya, rantai approval, komponen dan bobot penilai, rubrik, skala huruf, periode aktif, ruangan, dan templat dokumen (daftar hadir, lembar masukan, berita acara).
- Dokumen bertanda tangan (daftar hadir, berita acara, STMS, SKL) disiapkan di luar sistem sebelum diunggah.
- Nilai hanya terlihat mahasiswa setelah dipublikasikan.

**Risiko:**

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Modul 2 bergantung pada data dan kontrak Modul 1 | Gate, jadwal, dashboard, dan penilaian tidak berjalan bila konfigurasi atau data Modul 1 belum lengkap | Implementasi Fake dan SampleData untuk pengujian; uji integrasi end-to-end bersama Kelompok 4 (PB-B58) |
| Pembacaan langsung tabel Modul 1 | Perubahan skema Modul 1 dapat memengaruhi Modul 2 | Daftar tabel yang dibaca dicatat pada bagian 8.2 dan ERD; perubahan skema dikoordinasikan dengan Kelompok 4 |
| Cakupan enkripsi data untuk mata kuliah Kriptografi | Demo keamanan tidak memenuhi harapan dosen | Uji dan demo keamanan disiapkan di Sprint 7 (PB-B59) bersama dosen Kriptografi |
| Server demo belum stabil | Klien belum dapat mencoba sistem secara mandiri | Deploy bersama Modul 1 dengan HTTPS dan data contoh tiga prodi (PB-B56) |
| Sprint 7 memuat banyak item pengujian dan dokumentasi | Waktu perbaikan bug sempit menjelang presentasi | Bug kritis diprioritaskan; CI GitHub Actions dijalankan pada setiap perubahan |

## 11. Glosarium

| Istilah | Arti |
|---|---|
| Kegiatan asesmen | Seminar Proposal, Sidang TA-I, Seminar Hasil, atau Sidang TA-II |
| Tahap Artefak Akhir | Tahap pada konfigurasi prodi yang berisi checklist artefak akhir; bukan kegiatan asesmen |
| Gate | Pemeriksaan otomatis syarat maju dari data kesiapan Modul 1 (dokumen lengkap, similarity lolos, bimbingan cukup) |
| Rantai approval | Gate → Pembimbing 1 → Koordinator TA |
| Siklus pengajuan | Nomor urut pengajuan ulang setelah penolakan |
| Ketua Sidang | Dosen Pembimbing 1 kelompok |
| Dewan penguji | Penguji 1 dan Penguji 2 kelompok yang ditetapkan di Modul 1 |
| Ruang Ujian | Halaman dosen per jadwal atau kelompok dengan tab Ringkasan, Berkas sidang, Daftar hadir, Pelaksanaan dan masukan, Keputusan dan berita acara, serta Revisi |
| Lembar masukan | Berkas masukan dosen untuk kelompok yang menjadi daftar revisi wajib |
| Kunci nilai | Lembar nilai tidak dapat diubah penilai setelah dikirim; hanya Koordinator yang membuka dengan alasan |
| NS, NB | Komponen nilai sidang dan nilai bimbingan pada perhitungan nilai |
| Nilai administrasi | Satu skor 0–100 beserta catatan yang diinput Koordinator TA |
| STMS | Surat Tanda Telah Menyelesaikan Sidang |
| SKL | Surat Keterangan Lulus TA |
| Siap yudisium | Status kelompok setelah semua STMS dan SKL anggotanya terkirim |
| Kontrak Modul 1 | Antarmuka PHP `App\Contracts\Modul1` yang dipakai Modul 2 untuk membaca data dan layanan Modul 1 |
| UC / F / PB | Nomor use case, nomor fitur Pembagian Modul 2, dan ID Product Backlog |
