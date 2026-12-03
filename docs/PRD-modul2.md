# PRD — Modul 2: Asesmen, Penilaian, dan Kelulusan

> **Sistem Administrasi Tugas Akhir FITE (Paperless)** · Kelompok 5 (Tim B), APPL 2026  
> **Versi:** 1.1 (3 Desember 2026, prototipe v7) · **Status:** draf, ditinjau PM Kelompok 5  
> **Acuan:** Prototipe Interaktif Terintegrasi Modul 1 + Modul 2 v7, SRS Modul 2 rev7 v2.3, [ERD Modul 2 v1.1](ERD-modul2.md), [Build Plan](build-plan-kel5.md), [Build Tracker](build-tracker-kel5.md)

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
| Lingkup | M06–M12 dan F00.9: 43 fitur (37 Must, 6 Should), 167 story point |
| Pengguna | Mahasiswa, Dosen (Pembimbing/Penguji), Koordinator TA per prodi (akun prodi atau pemegang hak akses), BAAF, Admin SDI/BAA (bila diberi hak akses), Publik |
| Prodi | S1IF (acuan); S1SI dan S1TE lewat konfigurasi |
| Platform | Web responsif (desktop, tablet, ponsel), Bahasa Indonesia |
| Kode | `app/Modules/Modul2/Features/*` |


### 1.0 Perubahan versi 1.1 (prototipe v6 → v7)

| Asal | Butir | Perubahan |
|---|---|---|
| v6 | F06.4 Verifikasi kelengkapan berkas oleh BAAF | Dihapus dari rantai S1IF (Pembimbing 1 → Koordinator TA). Tabel tetap mendukung langkah BAAF bila prodi mengaktifkannya. |
| v6 | Ketua Sidang | Ketua Sidang = Pembimbing 1; Penguji 1 = Ketua Penguji; Penguji 2 = Anggota Penguji. |
| v6 | Lembar feedback | Per kelompok dari empat dosen (bukan per mahasiswa dari dua penguji). |
| v6 | F12.7 Kalender TA terpadu | Ditunda (tidak dikerjakan pada rilis ini). |
| v7 | F06.8 Riwayat sesi dan sesi ulang | Baru (Must, 5 SP): sesi gagal tetap tersimpan, Koordinator membuka sesi baru, berlaku untuk keempat kegiatan. |
| v7 | F08.2, F08.3, F08.6 formulir isian | Daftar hadir, lembar feedback, dan berita acara diisi di sistem (berversi), PDF dibangkitkan dari data. |
| v7 | Hak akses Koordinator | BAAF memberi hak akses Koordinator TA per prodi ke akun Dosen/Admin SDI/BAA (usulan Modul 1, tabel coordinator_access_grants). |


### 1.1 Masalah

- Administrasi seminar/sidang memakai banyak formulir kertas yang harus ditandatangani bergantian.
- Status pengajuan, jadwal, dan revisi sulit dipantau mahasiswa, dosen, dan Koordinator.
- Nilai direkap manual di Excel sehingga rawan salah hitung dan sulit ditelusuri.
- Keaslian dokumen kelulusan tidak dapat diperiksa cepat.

### 1.2 Tujuan dan Ukuran Keberhasilan

| Tujuan | Cara | Ukuran |
|---|---|---|
| Tanpa kertas | Formulir Siap Maju, Lembar Kelayakan, daftar hadir, lembar feedback, berita acara, dan Formulir Revisi diganti formulir isian di sistem; PDF dibangkitkan dari data. | 0 formulir kertas dan 0 unggahan formulir hasil pindai pada satu siklus TA penuh (uji T-7.5). |
| Hanya kelompok layak yang maju | Gate otomatis membaca data Modul 1 sebelum pengajuan dikirim. | 100% pengajuan yang gagal satu syarat ditolak di gate (uji skenario). |
| Jadwal tanpa bentrok | Deteksi bentrok dosen, mahasiswa, dan ruang saat Koordinator dan BAAF menjadwalkan. | 0 jadwal terbit yang bentrok (constraint basis data + uji). |
| Penilaian objektif dan dapat ditelusuri | Rubrik dari konfigurasi, kolom Fakta wajib, hitung otomatis, asal angka dapat dibuka. | Selisih 0 antara hitungan sistem dan lembar Excel Koordinator untuk data uji. |
| Nilai dan dokumen tidak dapat dipalsukan | Kunci nilai dengan hash SHA-256; Rekap Nilai dan STMS bertanda tangan digital dengan QR. | Perubahan nilai di basis data terdeteksi; QR dokumen palsu dinyatakan tidak sah (demo Sprint 7). |
| Revisi tuntas tepat waktu | Daftar revisi otomatis, tenggat dari Ketua Sidang, pengingat H-1, eskalasi. | Setiap revisi lewat tenggat muncul di dashboard Koordinator dalam 1 hari. |
| Semua peran tahu langkah berikutnya | Dashboard per peran dengan antrean tugas. | Tugas inti ≤ 3 klik dari Beranda; uji usability T-7.3. |
| Riwayat asesmen utuh | Sesi yang gagal tetap tersimpan; sesi ulang dibuka Koordinator dengan catatan. | Setiap kelompok yang pernah Tidak Lulus memiliki riwayat sesi lengkap (jadwal, hadir, feedback, berita acara) yang dapat dibuka. |


## 2. Pengguna

### 2.1 Mahasiswa (MHS)

- **Siapa:** Anggota kelompok TA (2–3 orang).
- **Kebutuhan:** Ingin tahu apa yang kurang sebelum mengajukan, kapan dan di mana sidang, poin revisi mana yang belum, dan kapan surat lulus terbit.
- **Masalah saat ini:** Harus bolak-balik meminta tanda tangan; tidak tahu status berkas; revisi tercecer.
- **Cakupan data:** Data kelompoknya sendiri; nilai hanya total dan huruf setelah dipublikasikan.

### 2.2 Dosen Pembimbing (PBB)

- **Siapa:** Pembimbing 1 (Utama, sekaligus Ketua Sidang) atau Pembimbing 2 suatu kelompok; akun Dosen yang sama dengan penguji.
- **Kebutuhan:** Menyetujui Layak/Siap Maju, mengisi daftar hadir dan berita acara (Pembimbing 1), mengisi lembar feedback, menilai sidang dan bimbingan, menyetujui revisi dan artefak.
- **Masalah saat ini:** Formulir kertas, penilaian manual di Excel, revisi lewat surel.
- **Cakupan data:** Kelompok yang dibimbingnya saja.

### 2.3 Dosen Penguji (PGJ)

- **Siapa:** Penguji 1 (Ketua Penguji) atau Penguji 2 (Anggota Penguji), ditetapkan untuk keempat kegiatan.
- **Kebutuhan:** Membaca berkas sebelum sidang, mengisi lembar feedback dan rubrik di satu tempat, mengonfirmasi berita acara.
- **Masalah saat ini:** Berkas dikirim terpisah; masukan ditulis tangan.
- **Cakupan data:** Kelompok yang diujinya saja (lainnya 403).

### 2.4 Koordinator TA (KOOR)

- **Siapa:** Akun jabatan per prodi (koor.s1if, koor.s1si, koor.s1te) atau akun Dosen/Admin SDI/BAA yang diberi hak akses Koordinator oleh BAAF (v7).
- **Kebutuhan:** Menyetujui pengajuan, menetapkan tanggal dan sesi, membuka sesi ulang setelah Tidak Lulus, merekap nilai tanpa salah hitung, memantau kelompok tertinggal.
- **Masalah saat ini:** Rekap nilai manual; sulit memantau semua kelompok; tugas Koordinator sering dibantu staf tetapi berbagi akun.
- **Cakupan data:** Semua data prodinya selama hak akses berlaku; prodi lain 403.

### 2.5 BAAF

- **Siapa:** Biro Administrasi Akademik FITE, lintas prodi.
- **Kebutuhan:** Mengatur ruang/Zoom, memverifikasi artefak per item, menerbitkan STMS dan SKL, mengarsipkan, memberi dan mencabut hak akses Koordinator (Modul 1).
- **Masalah saat ini:** Memeriksa berkas fisik; menyusun surat satu per satu.
- **Cakupan data:** Lintas prodi, tanpa akses nilai.

### 2.6 Publik

- **Siapa:** Siapa pun yang memindai QR dokumen atau membuka repositori.
- **Kebutuhan:** Memastikan dokumen asli; mencari judul TA.
- **Masalah saat ini:** —
- **Cakupan data:** Halaman verifikasi dan repositori saja.

Kaprodi dan GBK tidak menjadi pengguna sistem. Tidak ada admin sistem; akun dikelola BAAF di Modul 1. Satu akun Dosen dapat menjadi pembimbing di satu kelompok dan penguji di kelompok lain tanpa login ulang. **Hak akses Koordinator (v7):** BAAF dapat memberikan hak akses Koordinator TA satu prodi kepada akun Dosen, Admin SDI, atau BAA untuk rentang tanggal tertentu. Akun Dosen berpindah tampilan lewat pemilih *Akses* di header; akun Admin SDI/BAA tanpa hak akses aktif tidak dapat masuk ke Modul 2.

### 2.7 Matriks Hak Akses

| Aksi | MHS | PBB | PGJ | KOOR | BAAF | Publik |
|---|---|---|---|---|---|---|
| Mengajukan seminar/sidang dan mengunggah ulang berkas | ✓ |  |  |  |  |  |
| Menyetujui Layak/Siap Maju (Pembimbing 1) |  | ✓ |  |  |  |  |
| Verifikasi artefak akhir (verifikasi berkas pengajuan hanya bila diaktifkan prodi) |  |  |  |  | ✓ |  |
| Approval akhir pengajuan |  |  |  | ✓ |  |  |
| Menetapkan tanggal dan sesi |  |  |  | ✓ |  |  |
| Menetapkan ruang/Zoom dan menerbitkan jadwal |  |  |  |  | ✓ |  |
| Membuka berkas sidang (Ruang Ujian) |  | ✓ | ✓ | ✓ |  |  |
| Mengisi daftar hadir, berita acara, tenggat revisi |  | Pembimbing 1 |  |  |  |  |
| Mengisi lembar feedback kelompok |  | ✓ | ✓ |  |  |  |
| Mengisi rubrik sidang (Sidang TA-I/TA-II) |  | ✓ | ✓ |  |  |  |
| Mengisi rubrik bimbingan |  | ✓ |  |  |  |  |
| Mengonfirmasi berita acara; menyetujui revisi |  | ✓ | ✓ |  |  |  |
| Membuka sesi ulang setelah Tidak Lulus |  |  |  | ✓ |  |  |
| Melihat riwayat sesi | kelompoknya | ✓ | ✓ | ✓ |  |  |
| Menanggapi revisi dan mengunggah dokumen revisi | ✓ |  |  |  |  |  |
| Membuka kunci nilai; input nilai administrasi |  |  |  | ✓ |  |  |
| Finalisasi, tanda tangan, publikasi, ekspor nilai |  |  |  | ✓ |  |  |
| Melihat nilai akhir (total dan huruf) | setelah publikasi |  |  | ✓ |  |  |
| Mengunggah artefak akhir | ✓ |  |  |  |  |  |
| Menyetujui artefak (Pembimbing 1) |  | ✓ |  |  |  |  |
| Menerbitkan STMS; mengunggah pindaian SKL; arsip |  |  |  |  | ✓ |  |
| Memberi/mencabut hak akses Koordinator (Modul 1) |  |  |  |  | ✓ |  |
| Ekspor rekap TA dan jadwal (tanpa nilai) |  |  |  | ✓ | ✓ |  |
| Verifikasi dokumen (QR), repositori | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |


Kolom KOOR berlaku untuk akun Koordinator prodi dan akun pemegang hak akses Koordinator yang masih berlaku.


## 3. Lingkup

### 3.1 Dalam Lingkup

| Sub-modul | Nama | Folder | Fitur | Must | Should | SP |
|---|---|---|---|---|---|---|
| M06 | Pengajuan dan Approval Seminar/Sidang | `Submissions` | F06.1–F06.8 | 7 | 0 | 29 |
| M07 | Penjadwalan Seminar/Sidang | `Scheduling` | F07.1–F07.4 | 3 | 1 | 16 |
| M08 | Pelaksanaan Sidang, Penilaian, dan Keamanan Dokumen | `Assessment` + `Signatures` | F00.9, F08.1–F08.9 | 9 | 1 | 42 |
| M09 | Revisi Pasca Sidang | `Revisions` | F09.1–F09.4 | 4 | 0 | 18 |
| M10 | Nilai Akhir | `FinalGrades` | F10.1–F10.5 | 5 | 0 | 16 |
| M11 | Artefak Akhir dan Kelulusan | `Graduation` | F11.1–F11.7 | 5 | 2 | 20 |
| M12 | Dashboard, Monitoring, dan Laporan | `Progress` | F12.1–F12.6 | 4 | 2 | 26 |
|  | **Jumlah** |  |  | 37 | 6 | 167 |


### 3.2 Di Luar Lingkup

- Modul 1 (M00–M05): akun, konfigurasi, pendaftaran, kelompok dan pembimbing, penetapan penguji (UC-M03-21), bimbingan, dokumen kerja.
- Fitur yang dihapus karena tidak ada di prototipe: SK Penguji, ketersediaan dosen dan saran jadwal, rekap beban menguji, perpanjangan tenggat revisi, sanggahan nilai; sejak v6 juga verifikasi berkas pengajuan oleh BAAF (F06.4) untuk S1IF.
- Penguji eksternal, email, tanda tangan Prodi pada SKL (di luar sistem). Kalender TA terpadu (F12.7) ditunda. Halaman pengelolaan hak akses Koordinator berada di Modul 1 (BAAF → Akun); Modul 2 hanya membaca hak akses.
- Fitur Should dikerjakan hanya bila seluruh Must selesai.

## 4. Alur Utama

Langkah M06–M09 diulang untuk keempat kegiatan; kegiatan berikutnya baru terbuka setelah kegiatan sebelumnya selesai. Bila berita acara memuat Tidak Lulus, sesi ditutup **Gagal** dan Koordinator membuka **sesi baru** untuk kegiatan yang sama (F06.8). M10 dan M11 dijalankan setelah Sidang TA-II.

```mermaid
flowchart LR
    M1[Modul 1<br/>bimbingan, dokumen,<br/>penetapan penguji] --> A[M06 Pengajuan<br/>gate → Pembimbing 1 → Koordinator]
    A --> B[M07 Jadwal<br/>KOOR: tanggal & sesi<br/>BAAF: ruang/Zoom]
    B --> C[M08 Ruang Ujian<br/>formulir hadir, feedback,<br/>rubrik, berita acara]
    C -->|Tidak Lulus: sesi Gagal| R[Koordinator buka<br/>sesi ulang]
    R --> A
    C --> D[M09 Revisi<br/>tenggat Pembimbing 1,<br/>setuju 4 dosen]
    D -->|kegiatan berikutnya| A
    D --> E[M10 Nilai Akhir<br/>NAD, rekap, finalisasi + TTD]
    E --> F[M11 Kelulusan<br/>artefak, STMS, SKL]
    F --> G((Siap yudisium))
```

| Tahap | Yang terjadi |
|---|---|
| Pengajuan (M06) | Gate dari data Modul 1 (dokumen disetujui, Turnitin & GenAI lolos, bimbingan valid, formulir bimbingan, penguji ditetapkan, jendela timeline). Pembimbing 1 → Koordinator TA (S1IF; langkah BAAF dapat diaktifkan per prodi); penolakan bercatatan dan menandai berkas; pengajuan ulang kembali ke langkah yang menolak. |
| Sesi (M06, v7) | Setiap kegiatan punya satu atau lebih sesi. Tidak Lulus → sesi Gagal tersimpan; Koordinator membuka sesi baru dengan catatan; anggota yang sudah lulus dibawa dan terkunci. |
| Penjadwalan (M07) | Koordinator memilih tanggal dan sesi (S1IF: 4 sesi); bentrok dosen/mahasiswa ditolak. BAAF memilih ruang dan/atau tautan Zoom; jadwal terbit dan undangan in-app terkirim. |
| Ruang Ujian (M08) | Berkas sidang; formulir daftar hadir oleh Ketua Sidang (Pembimbing 1); lembar feedback per dosen (4 dosen, poin wajib revisi); rubrik sidang dan bimbingan dengan kolom Fakta pada Sidang TA-I/TA-II; Kirim & kunci (hash). Semua isian berversi dan PDF dibangkitkan dari data. |
| Keputusan (M08) | Ketua Sidang (Pembimbing 1) mengisi formulir berita acara: keputusan per mahasiswa (saran sistem) dan catatan; berita acara dikonfirmasi Pembimbing 2, Penguji 1, Penguji 2; Ketua Sidang menetapkan tenggat revisi. |
| Revisi (M09) | Poin revisi wajib menjadi daftar revisi; mahasiswa menanggapi per poin dan mengunggah dokumen; empat dosen menyetujui/mengembalikan; pengingat H-1 dan eskalasi. |
| Nilai akhir (M10) | NAD per fase; NA = 0,40·NS + 0,45·NB + 0,15·NAD; huruf; finalisasi (hash), tanda tangan digital Rekap Nilai, publikasi, ekspor (Koordinator). |
| Kelulusan (M11) | Artefak per item → Pembimbing 1 → BAAF; STMS bertanda tangan digital BAAF; SKL tanpa angka nilai, pindaian bertanda tangan Prodi diunggah BAAF; siap yudisium. |
| Pemantauan (M12) | Dashboard per peran dengan langkah berikutnya; panel tindak lanjut Tidak Lulus di dashboard Koordinator; ekspor rekap; peringatan dini dan statistik (Should). |


## 5. Kebutuhan Fitur

Nomor mengikuti SRS rev7 v2.3: F06.4 dihapus, F06.8 (UC-07) baru, F12.7 ditunda; nomor UC M06 bergeser (UC-04–UC-07), UC-08 ke atas tetap. Kriteria penerimaan di bawah adalah versi produk dan sudah mengikuti prototipe v7.

### 5.1 M06 — Pengajuan dan Approval Seminar/Sidang

| UC | Fitur | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|
| UC-01 | F06.1 | Pengajuan seminar/sidang sesuai kegiatan aktif | MHS | Must | 5 | S4 |
| UC-02 | F06.2 | Gate otomatis kelayakan | Sistem | Must | 5 | S4 |
| UC-03 | F06.3 | Persetujuan Layak/Siap Maju oleh pembimbing | PBB | Must | 3 | S4 |
| UC-04 | F06.5 | Approval Koordinator sesuai rantai konfigurasi | KOOR | Must | 5 | S4 |
| UC-05 | F06.6 | Penolakan dengan catatan dan pengajuan ulang | PBB, KOOR | Must | 3 | S4 |
| UC-06 | F06.7 | Pelacakan status pengajuan | MHS, PBB, KOOR | Must | 3 | S4 |
| UC-07 | F06.8 | Riwayat sesi dan sesi ulang setelah Tidak Lulus | KOOR, MHS, PBB, PGJ | Must | 5 | S6 |


#### F06.1 Pengajuan seminar/sidang sesuai kegiatan aktif (Must)

> Sebagai mahasiswa, saya ingin mengajukan seminar/sidang untuk kegiatan asesmen yang sedang aktif agar kelompok saya dapat dijadwalkan.

Kriteria penerimaan:

- [ ] **AC-F06.1-01** Sistem harus memungkinkan anggota kelompok mengajukan seminar/sidang hanya untuk kegiatan asesmen yang aktif (Seminar Proposal, Sidang TA-I, Seminar Hasil, Sidang TA-II) sesuai timeline; pengajuan menyimpan kegiatan, siklus, waktu, dan pengaju.
- [ ] **AC-F06.1-02** Halaman Pengajuan Seminar/Sidang menampilkan keempat kegiatan; kegiatan berikutnya baru dibuka setelah kegiatan sebelumnya berstatus Selesai.
- [ ] **AC-F06.1-03** Berkas yang ikut diajukan dibaca dari dokumen kelompok yang sudah disetujui pembimbing di Modul 1 (proposal/laporan, hasil Turnitin dan GenAI, formulir bimbingan) dan dapat dipratinjau sebelum diajukan.
- [ ] **AC-F06.1-04** Pengajuan dikonfirmasi melalui dialog; setelah terkirim, Pembimbing 1, Pembimbing 2, dan seluruh anggota kelompok menerima notifikasi.


#### F06.2 Gate otomatis kelayakan (Must)

> Sebagai sistem, saya ingin memeriksa syarat maju secara otomatis agar pengajuan yang belum siap tidak masuk antrean approval.

Kriteria penerimaan:

- [ ] **AC-F06.2-01** Sistem harus memeriksa syarat maju secara otomatis dari data Modul 1 (API kesiapan maju F05.9 dan bimbingan valid F04.5) sebelum pengajuan dapat dikirim.
- [ ] **AC-F06.2-02** Butir yang diperiksa: (a) dokumen wajib kegiatan disetujui pembimbing; (b) hasil Turnitin dan GenAI dinyatakan Lolos oleh Koordinator di Modul 1 (batas S1IF: similarity proposal 20%, laporan 15%; GenAI 10%); (c) bimbingan valid mencapai minimum konfigurasi (S1IF: 8); (d) formulir bimbingan fase disetujui Koordinator; (e) dosen penguji sudah ditetapkan dan dipublikasikan Koordinator di Modul 1; (f) jendela pengajuan sedang terbuka.
- [ ] **AC-F06.2-03** Hasil gate ditampilkan per butir (lolos/belum) beserta keterangan bagian yang kurang dan tempat memperbaikinya di Modul 1.
- [ ] **AC-F06.2-04** Tombol Ajukan hanya aktif bila seluruh butir lolos; gate dijalankan ulang setiap kali mahasiswa mengajukan ulang.
- [ ] **AC-F06.2-05** Sistem memakai mock F05.9 sampai API Modul 1 tersedia.


#### F06.3 Persetujuan Layak/Siap Maju oleh pembimbing (Must)

> Sebagai pembimbing, saya ingin menyetujui Layak/Siap Maju secara digital agar tidak perlu Formulir Siap Maju dan Lembar Kelayakan kertas.

Kriteria penerimaan:

- [ ] **AC-F06.3-01** Sistem harus memungkinkan Pembimbing 1 (Utama) menyetujui atau menolak Layak/Siap Maju sebagai pengganti Formulir Siap Maju dan Lembar Kelayakan; Pembimbing 2 menerima notifikasi dan dapat melihat pengajuan.
- [ ] **AC-F06.3-02** Menu Persetujuan menampilkan antrean per kegiatan asesmen beserta riwayat pengajuan yang sudah diproses.
- [ ] **AC-F06.3-03** Setiap berkas dapat dibuka lalu ditandai Lengkap atau Tidak lengkap; penolakan wajib disertai catatan.
- [ ] **AC-F06.3-04** Keputusan tercatat dengan nama dan waktu; pengajuan yang disetujui langsung diteruskan ke Koordinator TA (S1IF tanpa verifikasi BAAF).


#### F06.5 Approval Koordinator sesuai rantai konfigurasi (Must)

> Sebagai Koordinator TA (atau pemegang hak akses Koordinator), saya ingin memberi approval akhir sesuai rantai di konfigurasi agar prosedur tiap prodi tidak memerlukan kode baru.

Kriteria penerimaan:

- [ ] **AC-F06.5-01** Sistem harus menjalankan rantai approval dari konfigurasi (S1IF: Pembimbing 1 → Koordinator TA; langkah verifikasi BAAF dapat diaktifkan per prodi); langkah tidak dapat dilompati.
- [ ] **AC-F06.5-02** Approval akhir dapat dilakukan akun Koordinator TA prodi atau akun Dosen/Admin SDI/BAA yang sedang memegang hak akses Koordinator prodi tersebut; prodi lain ditolak (HTTP 403) dan pelaku tercatat beserta hak akses yang dipakai.
- [ ] **AC-F06.5-03** Koordinator membuka setiap berkas, menandainya, lalu menyetujui atau menolak dengan catatan.
- [ ] **AC-F06.5-04** Pengajuan yang disetujui berstatus Menunggu jadwal dan memakai dewan penguji yang ditetapkan Koordinator di Modul 1; mahasiswa dan penguji menerima notifikasi.


#### F06.6 Penolakan dengan catatan dan pengajuan ulang (Must)

> Sebagai penyetuju, saya ingin menolak dengan catatan dan menandai berkas yang bermasalah agar mahasiswa tahu apa yang harus diperbaiki lalu mengajukan ulang.

Kriteria penerimaan:

- [ ] **AC-F06.6-01** Sistem harus mewajibkan catatan pada setiap penolakan dan menyimpan daftar berkas yang ditandai Tidak lengkap.
- [ ] **AC-F06.6-02** Mahasiswa menerima notifikasi berisi penolak, catatan, dan berkas yang ditandai; berkas yang ditandai diunggah ulang dan tersimpan di dokumen Modul 1.
- [ ] **AC-F06.6-03** Pengajuan ulang kembali langsung ke langkah yang menolak; langkah yang sudah menyetujui tetap berlaku dan tidak diulang.
- [ ] **AC-F06.6-04** Gate dijalankan ulang, nomor siklus bertambah, dan riwayat seluruh siklus tersimpan.


#### F06.7 Pelacakan status pengajuan (Must)

> Sebagai mahasiswa, saya ingin melihat posisi pengajuan saya agar tahu sedang menunggu siapa.

Kriteria penerimaan:

- [ ] **AC-F06.7-01** Sistem harus menampilkan pelacak langkah sesuai rantai prodi (S1IF: gate otomatis, Pembimbing 1, Koordinator TA, jadwal, serta ruang dan tautan Zoom), lengkap dengan status selesai, sedang berjalan, atau dikembalikan, dan nomor sesi bila sesi ulang.
- [ ] **AC-F06.7-02** Catatan penolakan dan berkas yang ditandai tampil pada langkah yang menolak.
- [ ] **AC-F06.7-03** Riwayat pengajuan menampilkan waktu, pelaku, aksi, dan catatan untuk setiap siklus.
- [ ] **AC-F06.7-04** Penyetuju melihat antrean per kegiatan dan riwayatnya; menu menampilkan jumlah tindakan yang menunggu.


#### F06.8 Riwayat sesi dan sesi ulang setelah Tidak Lulus (Must)

> Sebagai Koordinator TA, saya ingin sesi seminar/sidang yang gagal tetap tercatat dan dapat membuka sesi baru agar kelompok mengajukan ulang kegiatan yang sama tanpa kehilangan riwayat.

Kriteria penerimaan:

- [ ] **AC-F06.8-01** Sistem harus menyimpan setiap sesi kegiatan asesmen (nomor sesi, jadwal, daftar hadir, lembar feedback, berita acara, keputusan per mahasiswa) dan tidak menghapus sesi yang gagal.
- [ ] **AC-F06.8-02** Bila berita acara yang telah dikonfirmasi memuat keputusan Tidak Lulus, sesi ditutup berstatus Gagal dan kelompok tampil pada panel “Tindak lanjut hasil Tidak Lulus” di dashboard Koordinator.
- [ ] **AC-F06.8-03** Koordinator TA (atau pemegang hak akses) membuka sesi ulang dengan catatan wajib; sesi baru bernomor berikutnya dan kelompok mengajukan ulang melalui gate dan rantai approval yang sama.
- [ ] **AC-F06.8-04** Anggota yang sudah lulus pada sesi sebelumnya dibawa ke sesi baru sebagai “lulus (sesi n)” dan keputusannya terkunci; berita acara sesi baru hanya memutus anggota yang belum lulus.
- [ ] **AC-F06.8-05** Riwayat sesi tampil di halaman Pengajuan mahasiswa, Ruang Ujian dosen, dan Monitoring Koordinator; setiap sesi dapat dibuka rinciannya beserta PDF yang dibangkitkan dari data.
- [ ] **AC-F06.8-06** Nomor berita acara menyertakan nomor sesi (mis. …/S2); kegiatan berikutnya baru terbuka setelah sesi terakhir kegiatan ini Lulus.

### 5.2 M07 — Penjadwalan Seminar/Sidang

| UC | Fitur | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|
| UC-08 | F07.1 | Penetapan jadwal (tanggal dan sesi) oleh Koordinator | KOOR | Must | 5 | S4 |
| UC-09 | F07.2 | Deteksi bentrok jadwal | Sistem | Must | 5 | S4 |
| UC-10 | F07.3 | Penetapan ruang dan tautan Zoom serta publikasi jadwal | BAAF | Must | 3 | S4 |
| UC-11 | F07.4 | Penjadwalan ulang dengan alasan dan riwayat | KOOR, BAAF | Should | 3 | — |


#### F07.1 Penetapan jadwal (tanggal dan sesi) oleh Koordinator (Must)

> Sebagai Koordinator TA, saya ingin menetapkan tanggal dan sesi seminar/sidang agar kegiatan terlaksana tertib tanpa bentrok.

Kriteria penerimaan:

- [ ] **AC-F07.1-01** Sistem harus memungkinkan Koordinator TA menetapkan tanggal (dipilih dari kalender) dan sesi untuk pengajuan yang telah disetujui seluruh rantai approval.
- [ ] **AC-F07.1-02** Pilihan sesi dibaca dari konfigurasi (S1IF: Sesi 1 08.00–10.00, Sesi 2 10.00–12.00, Sesi 3 13.00–15.00, Sesi 4 15.00–17.00 WIB).
- [ ] **AC-F07.1-03** Slot yang bentrok ditandai sebelum disimpan (UC-09).
- [ ] **AC-F07.1-04** Jadwal tersimpan bersama dewan penguji dari Modul 1; BAAF dan mahasiswa menerima notifikasi untuk tahap ruang dan tautan Zoom.
- [ ] **AC-F07.1-05** Menu Penjadwalan menampilkan antrean per kegiatan dan daftar jadwal yang sudah ditetapkan.


#### F07.2 Deteksi bentrok jadwal (Must)

> Sebagai Koordinator TA dan BAAF, saya ingin sistem mendeteksi bentrok agar tidak ada jadwal ganda.

Kriteria penerimaan:

- [ ] **AC-F07.2-01** Sistem harus mendeteksi bentrok dosen (pembimbing dan penguji kelompok) serta mahasiswa pada tanggal dan sesi yang sama dengan jadwal lain yang sudah terbit.
- [ ] **AC-F07.2-02** Sistem harus mendeteksi ruang yang sudah dipakai pada tanggal dan sesi yang sama serta ruang berstatus nonaktif di master Ruangan Modul 1.
- [ ] **AC-F07.2-03** Sumber bentrok (jenis dan kegiatan yang bertabrakan) ditampilkan pada slot.
- [ ] **AC-F07.2-04** Slot yang bentrok tidak dapat dipilih atau diberi peringatan sebelum disimpan.


#### F07.3 Penetapan ruang dan tautan Zoom serta publikasi jadwal (Must)

> Sebagai BAAF, saya ingin menetapkan ruang dan tautan Zoom lalu mempublikasikan jadwal agar semua pihak menerima undangan.

Kriteria penerimaan:

- [ ] **AC-F07.3-01** Sistem harus memungkinkan BAAF memilih ruang dari master Ruangan Modul 1 dan/atau mengisi tautan Zoom; minimal salah satu wajib diisi dan format tautan divalidasi.
- [ ] **AC-F07.3-02** Penyimpanan ruang dan tautan sekaligus mempublikasikan jadwal (status Terjadwal) setelah konfirmasi.
- [ ] **AC-F07.3-03** Undangan dikirim otomatis kepada mahasiswa, Pembimbing 1 dan 2, Penguji 1 dan 2, serta Koordinator.
- [ ] **AC-F07.3-04** Jadwal yang terbit tampil pada menu Jadwal, dashboard, dan kalender setiap pihak.


#### F07.4 Penjadwalan ulang dengan alasan dan riwayat (Should)

> Sebagai Koordinator TA atau BAAF, saya ingin mengubah jadwal dengan alasan agar perubahan tercatat dan diketahui semua pihak.

Kriteria penerimaan:

- [ ] **AC-F07.4-01** Sistem sebaiknya memungkinkan Koordinator mengubah tanggal dan sesi, serta BAAF mengubah ruang dan tautan Zoom, pada jadwal yang sudah terbit.
- [ ] **AC-F07.4-02** Alasan perubahan wajib diisi; perubahan tanggal/sesi diperiksa bentroknya (UC-09).
- [ ] **AC-F07.4-03** Riwayat jadwal (dari, ke, alasan, pelaku, waktu) tersimpan dan tampil pada jadwal mahasiswa.
- [ ] **AC-F07.4-04** Mahasiswa, pembimbing, penguji, dan BAAF menerima notifikasi perubahan.

### 5.3 M08 — Pelaksanaan Sidang, Penilaian, dan Keamanan Dokumen

| UC | Fitur | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|
| UC-12 | F00.9 | Tanda tangan digital dan verifikasi dokumen resmi | KOOR, BAAF, PGJ, PBB | Must | 8 | S5 |
| UC-13 | F08.1 | Akses berkas sidang untuk pembimbing dan penguji | PGJ, PBB | Must | 2 | S5 |
| UC-14 | F08.2 | Daftar hadir digital (formulir isian) | PBB | Must | 3 | S5 |
| UC-15 | F08.3 | Lembar feedback per dosen untuk kelompok (formulir isian) | PGJ, PBB | Must | 3 | S5 |
| UC-16 | F08.4 | Form penilaian berbasis rubrik | PGJ, PBB | Must | 5 | S5 |
| UC-17 | F08.5 | Hitung nilai otomatis | Sistem | Must | 5 | S5 |
| UC-18 | F08.6 | Keputusan hasil dan berita acara | PBB, PGJ | Must | 5 | S5 |
| UC-19 | F08.7 | Penilaian proses pembimbingan | PBB | Must | 3 | S5 |
| UC-20 | F08.8 | Kunci nilai dengan hash integritas | KOOR | Must | 5 | S6 |
| UC-21 | F08.9 | Dukungan sidang daring (tautan Zoom) | BAAF | Should | 3 | — |


#### F00.9 Tanda tangan digital dan verifikasi dokumen resmi (Must)

> Sebagai penanda tangan, saya ingin dokumen resmi disahkan secara digital agar keabsahannya dapat diverifikasi siapa pun melalui QR.

Kriteria penerimaan:

- [ ] **AC-F00.9-01** Sistem harus membuat dokumen resmi bernomor otomatis dengan kode verifikasi dan QR, serta menyimpan hash SHA-256 isinya.
- [ ] **AC-F00.9-02** Rekap Nilai Akhir (oleh Koordinator TA) dan Surat Tanda Telah Menyelesaikan Sidang (oleh BAAF) ditandatangani digital: hash ditandatangani dengan kunci privat penanda tangan.
- [ ] **AC-F00.9-03** Berita acara disahkan melalui konfirmasi elektronik oleh Penguji 1, Penguji 2, Pembimbing 1, dan Pembimbing 2; setiap konfirmasi tercatat nama dan waktunya.
- [ ] **AC-F00.9-04** Surat Keterangan Lulus ditandatangani Prodi di luar sistem; statusnya Terbit setelah BAAF mengunggah pindaian.
- [ ] **AC-F00.9-05** Halaman verifikasi publik (tanpa login) menghitung ulang hash dari isi dokumen dan menyatakan SAH, TIDAK SAH (isi berubah), atau belum lengkap; untuk SKL menyatakan terdaftar dan terbit.


#### F08.1 Akses berkas sidang untuk pembimbing dan penguji (Must)

> Sebagai penguji, saya ingin membuka berkas sidang sebelum hari pelaksanaan agar siap menguji.

Kriteria penerimaan:

- [ ] **AC-F08.1-01** Sistem harus menyediakan Ruang Ujian kelompok yang hanya dapat dibuka pembimbing dan penguji kelompok tersebut pada kegiatan terkait.
- [ ] **AC-F08.1-02** Berkas sidang (dokumen dari Modul 1) dapat dipratinjau setelah jadwal terbit; status pratinjau per berkas ditampilkan dan tercatat di audit trail.
- [ ] **AC-F08.1-03** Dosen yang bukan pembimbing atau penguji kelompok menerima HTTP 403.


#### F08.2 Daftar hadir digital (formulir isian) (Must)

> Sebagai Ketua Sidang (Pembimbing 1), saya ingin mengisi daftar hadir langsung di sistem agar data kehadiran terstruktur dan PDF dibuat otomatis.

Kriteria penerimaan:

- [ ] **AC-F08.2-01** Sistem harus menyediakan formulir daftar hadir untuk Ketua Sidang (Pembimbing 1): status Hadir/Izin/Tidak hadir untuk setiap mahasiswa dan keempat dosen panitia, jam mulai dan selesai, serta catatan.
- [ ] **AC-F08.2-02** Seluruh peserta wajib diberi status dan jam selesai harus setelah jam mulai; tombol “Tandai semua hadir” tersedia.
- [ ] **AC-F08.2-03** Setiap simpan membuat versi baru; versi lama tetap tersimpan dan dapat dipratinjau.
- [ ] **AC-F08.2-04** PDF daftar hadir dibangkitkan dari data isian (bukan unggahan); dosen lain dan BAAF hanya dapat melihat.


#### F08.3 Lembar feedback per dosen untuk kelompok (formulir isian) (Must)

> Sebagai penguji atau pembimbing, saya ingin mengisi lembar feedback untuk kelompok di sistem agar masukan tercatat per poin dan langsung menjadi daftar revisi.

Kriteria penerimaan:

- [ ] **AC-F08.3-01** Sistem harus menyediakan satu lembar feedback per dosen panitia (Penguji 1, Penguji 2, Pembimbing 1, Pembimbing 2) untuk kelompok pada sesi berjalan.
- [ ] **AC-F08.3-02** Setiap poin berisi bab/bagian, masukan (wajib), dan penanda “wajib revisi”; poin dapat ditambah dan dihapus; tersedia catatan umum.
- [ ] **AC-F08.3-03** Lembar dapat dikirim ulang sebagai versi baru; versi terakhir yang berlaku dan seluruh versi dapat dipratinjau sebagai PDF yang dibangkitkan dari data.
- [ ] **AC-F08.3-04** Poin bertanda wajib revisi pada versi berlaku menjadi item daftar revisi (UC-22); dosen melihat status kiriman dosen lain.


#### F08.4 Form penilaian berbasis rubrik (Must)

> Sebagai penilai, saya ingin form penilaian berbasis rubrik dengan kolom fakta agar penilaian objektif.

Kriteria penerimaan:

- [ ] **AC-F08.4-01** Sistem harus menyediakan form penilaian rubrik sidang (NS) untuk Sidang TA-I dan Sidang TA-II; Seminar Proposal dan Seminar Hasil tidak memiliki nilai angka.
- [ ] **AC-F08.4-02** Butir dan bobot dibaca dari konfigurasi prodi (S1IF: A Deliverables 40, B1 Presentasi–Delivery 5, B2 Presentasi–Organization 5, C Tanya jawab 50).
- [ ] **AC-F08.4-03** Penilai NS adalah Pembimbing 1 (15%), Pembimbing 2 (15%), Penguji 1/Ketua (35%), dan Penguji 2/Anggota (35%); diisi per mahasiswa.
- [ ] **AC-F08.4-04** Setiap butir wajib berisi nilai 0–100 dan kolom Fakta; nilai dikirim melalui “Kirim & kunci” (UC-20).


#### F08.5 Hitung nilai otomatis (Must)

> Sebagai sistem, saya ingin menghitung nilai otomatis agar tidak ada salah hitung dan asal angkanya dapat ditelusuri.

Kriteria penerimaan:

- [ ] **AC-F08.5-01** Sistem harus menghitung nilai komponen dari butir rubrik (Σ nilai butir × bobot butir), lalu nilai penilai digabung sesuai bobot penilai dari konfigurasi.
- [ ] **AC-F08.5-02** Nilai sementara kegiatan dihitung dari komponen sidang dan bimbingan; nilai tidak dibulatkan pada perhitungan antara.
- [ ] **AC-F08.5-03** Penilai yang belum mengirim ditampilkan “belum dinilai”, bukan 0.
- [ ] **AC-F08.5-04** Rincian asal angka dapat ditelusuri oleh penilai terkait dan Koordinator.


#### F08.6 Keputusan hasil dan berita acara (Must)

> Sebagai Ketua Sidang (Pembimbing 1), saya ingin mengisi keputusan per mahasiswa dan catatan berita acara di sistem lalu dikonfirmasi seluruh dosen agar hasil resmi dan dapat diolah.

Kriteria penerimaan:

- [ ] **AC-F08.6-01** Formulir berita acara tersedia bagi Ketua Sidang (Pembimbing 1) setelah daftar hadir, keempat lembar feedback, dan (untuk Sidang TA-I/TA-II) seluruh nilai terkirim.
- [ ] **AC-F08.6-02** Keputusan dipilih per mahasiswa dari kategori konfigurasi (S1IF: Lulus Tanpa Perbaikan, Lulus Dengan Perbaikan, Tidak Lulus dengan Seminar/Sidang Ulang, Tidak Lulus); sistem menampilkan saran dari nilai sementara (di bawah 57 disarankan Tidak Lulus).
- [ ] **AC-F08.6-03** Catatan/perbaikan wajib bila ada keputusan Tidak Lulus; anggota yang sudah lulus pada sesi sebelumnya tampil terkunci.
- [ ] **AC-F08.6-04** Berita acara (PDF) dibangkitkan dari isian, bernomor dengan nomor sesi, lalu dikonfirmasi Pembimbing 2, Penguji 1, dan Penguji 2; kirim ulang membuat versi baru.
- [ ] **AC-F08.6-05** Setelah semua mengonfirmasi: Lulus Dengan Perbaikan membuka revisi; seluruh Lulus Tanpa Perbaikan menyelesaikan kegiatan; ada Tidak Lulus menutup sesi sebagai Gagal (F06.8).


#### F08.7 Penilaian proses pembimbingan (Must)

> Sebagai pembimbing, saya ingin menilai proses pembimbingan agar komponen itu masuk nilai akhir.

Kriteria penerimaan:

- [ ] **AC-F08.7-01** Sistem harus memungkinkan Pembimbing 1 dan Pembimbing 2 menilai proses pembimbingan (NB) pada Sidang TA-I dan Sidang TA-II; masing-masing berbobot 50%.
- [ ] **AC-F08.7-02** Butir dibaca dari konfigurasi (S1IF: A Personality 20, B1 Proses bimbingan–interaksi 20, B2 Proses bimbingan 30, C1 Penguasaan materi 20, C2 Skill penunjang 10) dengan kolom Fakta wajib.
- [ ] **AC-F08.7-03** Pembimbing juga mengisi rubrik sidang (UC-16); kedua form dikirim melalui “Kirim & kunci”.


#### F08.8 Kunci nilai dengan hash integritas (Must)

> Sebagai Koordinator TA, saya ingin nilai terkunci dengan hash agar tidak berubah diam-diam.

Kriteria penerimaan:

- [ ] **AC-F08.8-01** Sistem harus mengunci nilai secara otomatis saat penilai menekan “Kirim & kunci” dan menyimpan hash SHA-256 nilai tersebut; nilai administrasi juga dikunci dengan hash.
- [ ] **AC-F08.8-02** Halaman Kunci Nilai menampilkan kegiatan, penilai, status, hash, dan waktu kunci.
- [ ] **AC-F08.8-03** Pembukaan kunci hanya oleh Koordinator TA dengan alasan wajib; penilai menerima notifikasi, nilai kembali menjadi draf, dan pengiriman ulang menghasilkan hash baru.
- [ ] **AC-F08.8-04** Setiap pengunciaan dan pembukaan tercatat di audit trail.


#### F08.9 Dukungan sidang daring (tautan Zoom) (Should)

> Sebagai BAAF, saya ingin menyimpan tautan Zoom agar seminar/sidang dapat diikuti secara daring.

Kriteria penerimaan:

- [ ] **AC-F08.9-01** Sistem sebaiknya memungkinkan BAAF menyimpan tautan Zoom (opsional) pada jadwal, dengan validasi format tautan.
- [ ] **AC-F08.9-02** Tautan tampil pada undangan, menu Jadwal, dan detail jadwal dosen; dapat diperbarui dengan alasan (UC-11).

### 5.4 M09 — Revisi Pasca Sidang

| UC | Fitur | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|
| UC-22 | F09.1 | Daftar revisi wajib otomatis | Sistem | Must | 5 | S5 |
| UC-23 | F09.2 | Unggah revisi dengan tanggapan per poin | MHS | Must | 3 | S5 |
| UC-24 | F09.3 | Approval revisi penguji dan pembimbing | PGJ, PBB | Must | 5 | S6 |
| UC-25 | F09.4 | Tenggat revisi, pengingat, dan eskalasi | PBB, Sistem | Must | 5 | S6 |


#### F09.1 Daftar revisi wajib otomatis (Must)

> Sebagai mahasiswa, saya ingin daftar revisi dibuat otomatis dari lembar feedback dosen agar tidak ada yang terlewat.

Kriteria penerimaan:

- [ ] **AC-F09.1-01** Sistem harus membentuk daftar revisi wajib secara otomatis saat berita acara dikonfirmasi, dari poin bertanda wajib revisi pada versi berlaku keempat lembar feedback (Penguji 1, Penguji 2, Pembimbing 1, Pembimbing 2).
- [ ] **AC-F09.1-02** Setiap item memuat asal (dosen dan perannya), isi masukan dan bagian, serta status: Belum ditanggapi, Ditanggapi (draf), Diperbarui, Diperiksa, atau Disetujui.
- [ ] **AC-F09.1-03** Bila dosen mengirim ulang lembar feedback (versi baru), item yang berubah diperbarui dan ditandai “Diperbarui”.


#### F09.2 Unggah revisi dengan tanggapan per poin (Must)

> Sebagai mahasiswa, saya ingin mengunggah revisi dengan tanggapan per poin agar penguji dan pembimbing mudah memeriksa.

Kriteria penerimaan:

- [ ] **AC-F09.2-01** Sistem harus mewajibkan tanggapan pada setiap item revisi dan satu dokumen revisi (PDF, maksimal 10 MB).
- [ ] **AC-F09.2-02** Mahasiswa menulis respon dan catatan untuk setiap lembar feedback (empat dosen) selain tanggapan per item revisi.
- [ ] **AC-F09.2-03** Revisi dikirim sekaligus kepada Penguji 1, Penguji 2, Pembimbing 1, dan Pembimbing 2.
- [ ] **AC-F09.2-04** Setiap kiriman tersimpan sebagai versi baru (kiriman ke-n) dan versi lama tetap tersimpan.


#### F09.3 Approval revisi penguji dan pembimbing (Must)

> Sebagai penguji atau pembimbing, saya ingin menyetujui revisi secara digital agar tidak memakai Formulir Revisi/Perbaikan.

Kriteria penerimaan:

- [ ] **AC-F09.3-01** Sistem harus memungkinkan Penguji 1, Penguji 2, Pembimbing 1, dan Pembimbing 2 masing-masing menyetujui (catatan opsional) atau mengembalikan revisi (catatan wajib), sebagai pengganti Formulir Revisi/Perbaikan.
- [ ] **AC-F09.3-02** Revisi yang dikembalikan membuka putaran baru dan mahasiswa mengirim versi baru.
- [ ] **AC-F09.3-03** Revisi selesai bila keempat dosen menyetujui; kegiatan berstatus Selesai, status hasil dikirim ke Modul 1, dan kegiatan berikutnya dibuka.
- [ ] **AC-F09.3-04** Penguji dapat mengedit poin revisi dan mengirim ulang informasi revisi kepada mahasiswa.


#### F09.4 Tenggat revisi, pengingat, dan eskalasi (Must)

> Sebagai Ketua Sidang (Pembimbing 1), saya ingin menetapkan tenggat revisi dan sistem mengirim pengingat serta eskalasi agar revisi tidak terlambat.

Kriteria penerimaan:

- [ ] **AC-F09.4-01** Sistem harus memungkinkan Ketua Sidang (Pembimbing 1) menetapkan dan mengubah tenggat revisi (tanggal tidak boleh sebelum tanggal pelaksanaan); tidak ada tenggat bawaan sistem.
- [ ] **AC-F09.4-02** Mahasiswa menerima notifikasi tenggat; halaman Revisi menampilkan tenggat, sisa hari, dan bilah waktu.
- [ ] **AC-F09.4-03** Sistem mengirim pengingat otomatis H-1 dan menandai revisi yang lewat tenggat.
- [ ] **AC-F09.4-04** Revisi yang lewat tenggat dieskalasi ke Koordinator melalui panel Peringatan dini & eskalasi di dashboard Koordinator.

### 5.5 M10 — Nilai Akhir

| UC | Fitur | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|
| UC-26 | F10.1 | Input nilai administrasi | KOOR | Must | 3 | S6 |
| UC-27 | F10.2 | Rekap nilai akhir TA-I dan TA-II | Sistem | Must | 5 | S6 |
| UC-28 | F10.3 | Konversi nilai angka ke huruf | Sistem | Must | 2 | S6 |
| UC-29 | F10.4 | Finalisasi dan publikasi nilai | KOOR | Must | 3 | S6 |
| UC-30 | F10.5 | Ekspor nilai ke Excel | KOOR | Must | 3 | S6 |


#### F10.1 Input nilai administrasi (Must)

> Sebagai Koordinator TA, saya ingin menginput nilai administrasi agar komponen itu masuk nilai akhir.

Kriteria penerimaan:

- [ ] **AC-F10.1-01** Sistem harus memungkinkan Koordinator TA menginput satu skor 0–100 per mahasiswa per fase (TA-I dan TA-II) beserta catatan alasan.
- [ ] **AC-F10.1-02** Nilai administrasi berbobot 15% (konfigurasi S1IF) dan dapat diisi setelah Sidang TA-II kelompok selesai.
- [ ] **AC-F10.1-03** Penyimpanan sekaligus mengunci nilai dengan hash (UC-20).


#### F10.2 Rekap nilai akhir TA-I dan TA-II (Must)

> Sebagai sistem, saya ingin merekap nilai akhir TA-I dan TA-II sesuai bobot prodi agar nilai dapat ditelusuri.

Kriteria penerimaan:

- [ ] **AC-F10.2-01** Sistem harus menghitung nilai akhir fase NA = 0,40·NS + 0,45·NB + 0,15·NAD (bobot S1IF dari konfigurasi) tanpa pembulatan antara.
- [ ] **AC-F10.2-02** TA-I dihitung dari Seminar Proposal dan Sidang TA-I; TA-II dari Seminar Hasil dan Sidang TA-II.
- [ ] **AC-F10.2-03** Rincian asal angka per mahasiswa (kegiatan, komponen, bobot penilai) dapat dibuka Koordinator.
- [ ] **AC-F10.2-04** Komponen yang belum tersedia ditandai pada rekap.


#### F10.3 Konversi nilai angka ke huruf (Must)

> Sebagai sistem, saya ingin mengonversi angka ke huruf sesuai skala prodi.

Kriteria penerimaan:

- [ ] **AC-F10.3-01** Sistem harus mengonversi nilai ke huruf sesuai skala konfigurasi (S1IF: A ≥ 79,5; AB ≥ 72; B ≥ 64,5; BC ≥ 57; C ≥ 49,5; D ≥ 34; E < 34) dengan batas bawah inklusif.
- [ ] **AC-F10.3-02** Nilai akhir yang ditampilkan dibulatkan ke atas tanpa desimal dan huruf mengikuti angka yang ditampilkan.
- [ ] **AC-F10.3-03** Batas lulus tiap fase adalah BC (57); mahasiswa yang belum dinilai tampil “belum dinilai”, bukan E.


#### F10.4 Finalisasi dan publikasi nilai (Must)

> Sebagai Koordinator TA, saya ingin memfinalisasi dan mempublikasikan nilai agar mahasiswa melihat nilai yang sah.

Kriteria penerimaan:

- [ ] **AC-F10.4-01** Sistem harus memungkinkan Koordinator memfinalisasi nilai setelah nilai administrasi kedua fase tersimpan; finalisasi mengunci nilai dengan hash integritas.
- [ ] **AC-F10.4-02** Finalisasi membuat Rekap Nilai Akhir PDF yang ditandatangani digital oleh Koordinator (UC-12).
- [ ] **AC-F10.4-03** Publikasi mengirim notifikasi kepada mahasiswa; mahasiswa melihat total dan huruf tiap fase serta hash integritas, sedangkan rincian per butir hanya dilihat penilai terkait dan Koordinator.


#### F10.5 Ekspor nilai ke Excel (Must)

> Sebagai Koordinator TA, saya ingin mengekspor nilai ke Excel untuk BAA dan Dekan.

Kriteria penerimaan:

- [ ] **AC-F10.5-01** Sistem harus memungkinkan Koordinator mengekspor nilai akhir prodinya (NIM, nama, kelompok, TA-I, huruf TA-I, TA-II, huruf TA-II, status) ke Excel dengan filter periode.
- [ ] **AC-F10.5-02** Ekspor nilai hanya tersedia di akun Koordinator; BAAF tidak melihat dan tidak mengekspor nilai.

### 5.6 M11 — Artefak Akhir dan Kelulusan

| UC | Fitur | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|
| UC-31 | F11.1 | Checklist artefak akhir | MHS | Must | 3 | S6 |
| UC-32 | F11.2 | Persetujuan artefak oleh pembimbing | PBB | Must | 2 | S6 |
| UC-33 | F11.3 | Verifikasi dan penerimaan artefak oleh BAAF | BAAF | Must | 3 | S6 |
| UC-34 | F11.4 | Surat Tanda Telah Menyelesaikan Sidang | BAAF | Must | 3 | S6 |
| UC-35 | F11.5 | Surat Keterangan Lulus TA | BAAF | Must | 3 | S6 |
| UC-36 | F11.6 | Arsip digital dan penyerahan ke Perpustakaan/BAA | BAAF | Should | 3 | — |
| UC-37 | F11.7 | Repositori judul dan abstrak TA | Publik | Should | 3 | — |


#### F11.1 Checklist artefak akhir (Must)

> Sebagai mahasiswa, saya ingin checklist artefak akhir agar tahu apa yang harus dikumpulkan.

Kriteria penerimaan:

- [ ] **AC-F11.1-01** Sistem harus menampilkan checklist artefak akhir dari konfigurasi prodi setelah Sidang TA-II selesai (contoh S1IF: Laporan TA final, Artikel ilmiah, Kode sumber dan panduan instalasi, Poster TA, Video demo sistem, Abstrak Bahasa Indonesia dan Inggris).
- [ ] **AC-F11.1-02** Setiap item diunggah dengan validasi format dan ukuran sesuai konfigurasi, dan memiliki status (Belum diunggah, Diunggah, Diperiksa pembimbing, Disetujui pembimbing, Dikembalikan, Diterima BAAF).
- [ ] **AC-F11.1-03** Artefak dikirim ke pembimbing setelah semua item lengkap; tahapan Unggah → Pembimbing → BAAF → Diterima ditampilkan.


#### F11.2 Persetujuan artefak oleh pembimbing (Must)

> Sebagai pembimbing, saya ingin menyetujui artefak agar kualitasnya terjamin.

Kriteria penerimaan:

- [ ] **AC-F11.2-01** Sistem harus memungkinkan Pembimbing 1 membuka setiap item artefak, menandainya, lalu menyetujui (catatan opsional) atau mengembalikan (catatan wajib).
- [ ] **AC-F11.2-02** Artefak yang disetujui diteruskan ke BAAF; yang dikembalikan membuka putaran baru bagi mahasiswa.


#### F11.3 Verifikasi dan penerimaan artefak oleh BAAF (Must)

> Sebagai BAAF, saya ingin memverifikasi dan menerima artefak per item agar arsip lengkap.

Kriteria penerimaan:

- [ ] **AC-F11.3-01** Sistem harus memungkinkan BAAF menandai setiap item artefak diterima atau dikembalikan.
- [ ] **AC-F11.3-02** Item yang dikembalikan harus diunggah ulang mahasiswa dan melewati persetujuan pembimbing lagi.
- [ ] **AC-F11.3-03** Bila semua item diterima, artefak berstatus Diterima dan surat kelulusan dapat diproses.


#### F11.4 Surat Tanda Telah Menyelesaikan Sidang (Must)

> Sebagai BAAF, saya ingin menerbitkan Surat Tanda Telah Menyelesaikan Sidang bertanda tangan digital.

Kriteria penerimaan:

- [ ] **AC-F11.4-01** Sistem harus menerbitkan STMS dalam PDF bernomor otomatis hanya untuk mahasiswa dengan keputusan Sidang TA-II minimal Lulus Dengan Perbaikan.
- [ ] **AC-F11.4-02** STMS ditandatangani digital dengan kunci BAAF (UC-12) dan dapat diunduh serta diverifikasi mahasiswa.


#### F11.5 Surat Keterangan Lulus TA (Must)

> Sebagai BAAF, saya ingin menyiapkan Surat Keterangan Lulus TA, mengunggah pindaian bertanda tangan Prodi, dan menandai mahasiswa siap yudisium.

Kriteria penerimaan:

- [ ] **AC-F11.5-01** Sistem harus menyiapkan SKL bernomor otomatis (tanpa angka nilai) bila artefak diterima BAAF, nilai final, Sidang TA-II selesai, dan nilai tiap fase minimal BC.
- [ ] **AC-F11.5-02** SKL berstatus Menunggu tanda tangan Prodi; tanda tangan basah atau resmi institusi dilakukan di luar sistem.
- [ ] **AC-F11.5-03** BAAF mengunggah pindaian SKL bertanda tangan (PDF/JPG/PNG, maksimal 10 MB) per mahasiswa.
- [ ] **AC-F11.5-04** Setelah seluruh pindaian diunggah, SKL berstatus Terbit, kelompok ditandai siap yudisium, dan pihak terkait menerima notifikasi.


#### F11.6 Arsip digital dan penyerahan ke Perpustakaan/BAA (Should)

> Sebagai BAAF, saya ingin mengarsipkan dokumen TA secara terstruktur dan menyerahkannya ke Perpustakaan/BAA.

Kriteria penerimaan:

- [ ] **AC-F11.6-01** Sistem sebaiknya menyediakan arsip terstruktur (TA-FITE / periode / prodi / kelompok) berisi berita acara tiap kegiatan, rekap nilai, surat, dan artefak beserta status keabsahannya.
- [ ] **AC-F11.6-02** Penyerahan ke Perpustakaan/BAA tersedia setelah SKL terbit dan tercatat waktunya; judul dan abstrak kelompok kemudian tampil di repositori.


#### F11.7 Repositori judul dan abstrak TA (Should)

> Sebagai pengguna, saya ingin mencari judul dan abstrak TA yang sudah lulus.

Kriteria penerimaan:

- [ ] **AC-F11.7-01** Sistem sebaiknya menyediakan repositori publik (tanpa login) yang dapat dicari berdasarkan judul, penulis, dan kata kunci.
- [ ] **AC-F11.7-02** Hasil menampilkan tahun, prodi, judul, penulis, kata kunci, dan abstrak.

### 5.7 M12 — Dashboard, Monitoring, dan Laporan

| UC | Fitur | Nama | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|
| UC-38 | F12.1 | Dashboard mahasiswa | MHS | Must | 5 | S4 |
| UC-39 | F12.2 | Dashboard dosen | PBB, PGJ | Must | 5 | S4 |
| UC-40 | F12.3 | Dashboard Koordinator | KOOR | Must | 5 | S4 |
| UC-41 | F12.4 | Ekspor Excel rekap TA, jadwal asesmen, dan nilai | KOOR, BAAF | Must | 3 | S6 |
| UC-42 | F12.5 | Peringatan dini kelompok tertinggal | Sistem | Should | 3 | — |
| UC-43 | F12.6 | Statistik lintas prodi dan periode | KOOR | Should | 5 | — |


#### F12.1 Dashboard mahasiswa (Must)

> Sebagai mahasiswa, saya ingin dashboard yang menunjukkan langkah berikutnya agar tidak bingung.

Kriteria penerimaan:

- [ ] **AC-F12.1-01** Sistem harus menampilkan kotak “Langkah berikutnya” dengan tombol aksi yang sesuai status.
- [ ] **AC-F12.1-02** Dashboard memuat kelompok aktif, judul, anggota, pembimbing, status tiap kegiatan asesmen, notifikasi terbaru, dan timeline pribadi keempat kegiatan.
- [ ] **AC-F12.1-03** Menu yang belum relevan (Jadwal, Revisi, Nilai, Artefak, Kelulusan) terkunci dan terbuka otomatis sesuai tahap.


#### F12.2 Dashboard dosen (Must)

> Sebagai dosen, saya ingin satu dashboard bimbingan dan ujian agar tahu tugas saya tanpa berganti akun.

Kriteria penerimaan:

- [ ] **AC-F12.2-01** Sistem harus memakai satu akun Dosen; peran pembimbing atau penguji ditentukan per kelompok, tanpa login ulang atau menu ganti peran.
- [ ] **AC-F12.2-02** Dashboard memuat ringkasan (anak bimbingan, anak penguji, approval menunggu, berita acara perlu dikonfirmasi), daftar Perlu tindakan, serta daftar kelompok sebagai pembimbing dan sebagai penguji.
- [ ] **AC-F12.2-03** Menu dosen: Anak Bimbingan, Anak Penguji, Persetujuan, Jadwal, dan Repositori TA (Kalender TA ditunda); pemegang hak akses Koordinator berpindah ke tampilan Koordinator lewat pemilih Akses di header.


#### F12.3 Dashboard Koordinator (Must)

> Sebagai Koordinator TA, saya ingin dashboard progres seluruh kelompok prodi saya agar tahu yang tertinggal.

Kriteria penerimaan:

- [ ] **AC-F12.3-01** Sistem harus menampilkan ringkasan (kelompok aktif, menunggu approval, terjadwal, terlambat/peringatan) untuk prodi akun Koordinator.
- [ ] **AC-F12.3-02** Tabel progres memuat kelompok, judul, Pembimbing 1, kegiatan, status, bimbingan valid, dan penanda.
- [ ] **AC-F12.3-03** Data dibatasi prodi akun; akses ke data prodi lain ditolak (HTTP 403).
- [ ] **AC-F12.3-04** Dashboard dapat dibuka akun Koordinator TA prodi atau akun Dosen/Admin SDI/BAA yang memegang hak akses Koordinator prodi tersebut; label peran menampilkan nama pemegang (mis. “Koordinator TA S1IF (Admin SDI FITE)”) dan panel tindak lanjut Tidak Lulus tampil di atas.


#### F12.4 Ekspor Excel rekap TA, jadwal asesmen, dan nilai (Must)

> Sebagai Koordinator TA, saya ingin mengekspor rekap TA, jadwal asesmen, dan nilai ke Excel untuk BAA dan Dekan.

Kriteria penerimaan:

- [ ] **AC-F12.4-01** Sistem harus mengekspor rekap TA (kelompok, judul, pembimbing, tahap, status) dan jadwal asesmen (penguji, jadwal, ruang, tautan Zoom) ke Excel dengan filter periode.
- [ ] **AC-F12.4-02** Koordinator mengekspor data prodinya, termasuk nilai akhir; BAAF dapat memilih semua prodi atau satu prodi tetapi tidak dapat mengekspor nilai.
- [ ] **AC-F12.4-03** Sistem menampilkan pratinjau isi berkas sebelum diunduh.


#### F12.5 Peringatan dini kelompok tertinggal (Should)

> Sebagai Koordinator TA, saya ingin peringatan dini kelompok yang tertinggal.

Kriteria penerimaan:

- [ ] **AC-F12.5-01** Sistem sebaiknya mendeteksi kelompok yang belum memiliki pembimbing, kurang bimbingan valid, atau revisinya lewat tenggat.
- [ ] **AC-F12.5-02** Peringatan tampil pada panel Peringatan dini & eskalasi di dashboard Koordinator dengan tombol Kirim pengingat.


#### F12.6 Statistik lintas prodi dan periode (Should)

> Sebagai Koordinator TA, saya ingin statistik lintas prodi dan periode.

Kriteria penerimaan:

- [ ] **AC-F12.6-01** Sistem sebaiknya menampilkan statistik lintas prodi dalam bentuk agregat (jumlah kelompok, terjadwal/selesai, perlu perhatian) tanpa data pribadi prodi lain.
- [ ] **AC-F12.6-02** Sistem sebaiknya menampilkan statistik lintas periode untuk prodi akun (persentase lulus tepat waktu).

## 6. Aturan Bisnis

| ID | Aturan |
|---|---|
| BR-01 | Empat kegiatan asesmen (Seminar Proposal dan Sidang TA-I pada fase TA-I; Seminar Hasil dan Sidang TA-II pada fase TA-II) memakai alur yang sama; nama, jendela waktu, dan komponen dibaca dari konfigurasi prodi. Kegiatan berikutnya dibuka setelah kegiatan sebelumnya selesai. |
| BR-02 | Pengajuan hanya dapat dikirim bila seluruh butir gate F06.2 lolos, termasuk penetapan penguji di Modul 1. |
| BR-03 | Urutan approval mengikuti rantai di konfigurasi prodi. S1IF (v6/v7): Pembimbing 1 lalu approval Koordinator TA; langkah verifikasi BAAF dapat diaktifkan per prodi. Kaprodi dan GBK berada di luar sistem. |
| BR-04 | Penolakan pada langkah mana pun wajib bercatatan; pengajuan ulang kembali ke langkah yang menolak dan langkah yang sudah menyetujui tetap berlaku. |
| BR-05 | Jadwal (tanggal dan sesi oleh Koordinator; ruang dan tautan Zoom oleh BAAF) hanya dibuat untuk pengajuan yang telah disetujui seluruh rantai approval. |
| BR-06 | Dewan penguji ditetapkan Koordinator di Modul 1 dan berlaku untuk keempat kegiatan; pembimbing dan dosen nonaktif tidak dapat menjadi penguji kelompok yang sama. |
| BR-07 | Berkas dan Ruang Ujian hanya dapat diakses pembimbing dan penguji kelompok terkait; Koordinator (akun prodi atau pemegang hak akses aktif) hanya mengakses data prodinya. |
| BR-08 | Komponen, bobot, rubrik, skala nilai, kategori keputusan, dan checklist artefak selalu dibaca dari konfigurasi prodi. Seminar Proposal dan Seminar Hasil tidak memiliki nilai angka. |
| BR-09 | Nilai terkunci dengan hash saat dikirim; pembukaan kunci hanya oleh Koordinator dengan alasan dan tercatat. |
| BR-10 | Rekap Nilai Akhir dan STMS wajib bertanda tangan digital; berita acara dikirim Ketua Sidang (Pembimbing 1) dan dikonfirmasi Pembimbing 2, Penguji 1, dan Penguji 2; SKL ditandatangani Prodi di luar sistem dan pindaiannya diunggah BAAF. |
| BR-11 | Revisi dinyatakan selesai bila Penguji 1, Penguji 2, Pembimbing 1, dan Pembimbing 2 menyetujui. |
| BR-12 | Nilai tampil ke mahasiswa hanya setelah difinalisasi dan dipublikasikan Koordinator; mahasiswa melihat total dan huruf tiap fase, sedangkan rincian per butir hanya untuk penilai terkait dan Koordinator. |
| BR-13 | Surat Tanda Telah Menyelesaikan Sidang hanya untuk keputusan Sidang TA-II minimal Lulus Dengan Perbaikan. |
| BR-14 | Surat Keterangan Lulus hanya terbit bila artefak diterima BAAF, nilai final, dan nilai tiap fase minimal BC (57); SKL tidak memuat angka nilai. |
| BR-15 | Setiap perubahan status, persetujuan, penolakan, konfirmasi, dan pembukaan kunci tercatat siapa dan kapan (audit trail). |
| BR-16 | Ketua Sidang adalah Pembimbing 1: mengisi daftar hadir, berita acara (keputusan per mahasiswa), dan tenggat revisi. Penguji 1 = Ketua Penguji, Penguji 2 = Anggota Penguji. |
| BR-17 | BAAF tidak melihat dan tidak mengekspor nilai; ekspor nilai hanya dari akun Koordinator TA. |
| BR-18 | Daftar hadir, lembar feedback, dan berita acara diisi sebagai formulir di sistem; setiap kiriman membuat versi baru dan PDF dibangkitkan dari data (bukan unggahan berkas). |
| BR-19 | Sesi kegiatan asesmen yang berakhir Tidak Lulus tetap tersimpan sebagai sesi Gagal; hanya Koordinator TA (atau pemegang hak akses) yang membuka sesi ulang dengan catatan; anggota yang sudah lulus tidak diuji ulang. |
| BR-20 | Hak akses Koordinator TA diberikan BAAF kepada akun Dosen, Admin SDI, atau BAA per prodi untuk rentang tanggal tertentu dan dapat dicabut; peran global akun tidak berubah dan setiap aksi mencatat hak akses yang dipakai. |


### 6.1 Model Nilai (S1IF)

| Unsur | Ketentuan |
|---|---|
| Nilai sidang (NS) | Sidang TA-I/TA-II: Pembimbing 1 15%, Pembimbing 2 15%, Penguji 1 (Ketua) 35%, Penguji 2 (Anggota) 35%. Butir: A 40%, B1 5%, B2 5%, C 50%. |
| Nilai bimbingan (NB) | Pembimbing 1 dan 2 masing-masing 50%. Butir 20/20/30/20/10%. |
| Kolom Fakta | Wajib per butir; terkunci saat dikirim. |
| Seminar Proposal, Seminar Hasil | Tanpa nilai angka. |
| NAD | Satu skor 0–100 per fase oleh Koordinator. |
| NA | 0,40·NS + 0,45·NB + 0,15·NAD tanpa pembulatan antara. |
| Skala | A ≥ 79,5; AB ≥ 72; B ≥ 64,5; BC ≥ 57; C ≥ 49,5; D ≥ 34; E < 34; tampilan dibulatkan ke atas. |
| Lulus fase | Minimal BC (57); belum dinilai ≠ E. |


### 6.2 Keputusan Hasil (S1IF)

- Lulus Tanpa Perbaikan — kegiatan selesai.
- Lulus Dengan Perbaikan — revisi dibuka.
- Tidak Lulus dengan Seminar/Sidang Ulang — perlu tindak lanjut Koordinator.
- Tidak Lulus — perlu tindak lanjut Koordinator.
- Saran sistem: Tidak Lulus bila nilai sementara < 57; keputusan tetap pada Ketua Sidang.

## 7. Kebutuhan Non-Fungsional

| ID | Parameter | Kebutuhan |
|---|---|---|
| SRS-NFR-01 | Keamanan | Otorisasi di sisi server (Gate/Policy) untuk setiap aksi dan endpoint, bukan hanya menyembunyikan menu; akses tidak berhak menghasilkan HTTP 403. |
| SRS-NFR-02 | Keamanan | Semua halaman dan form Modul 2 dilindungi CSRF, Policy/Gate, dan rate limiting dari Modul 1 (Tim A) serta memvalidasi input melalui Form Request. |
| SRS-NFR-03 | Keamanan | Tanda tangan digital: hash SHA-256, tanda tangan dengan kunci privat per penanda tangan yang tersimpan aman, dan verifikasi publik melalui QR. |
| SRS-NFR-04 | Integritas | Nilai terkunci dengan hash integritas; perubahan setelah kunci hanya melalui pembukaan kunci beralasan. |
| SRS-NFR-05 | Auditabilitas | Seluruh persetujuan, penolakan, konfirmasi, perubahan status, dan pembukaan kunci tercatat siapa, kapan, dan apa pada kolom decision_history (jsonb) entitas terkait; tanpa tabel audit terpusat (ERD v1.8). |
| SRS-NFR-06 | Privasi | Berkas dan nilai hanya dapat diakses pihak berwenang (pembimbing dan penguji kelompok, mahasiswa kelompok, Koordinator prodi); BAAF tidak mengakses nilai. |
| SRS-NFR-07 | Paperless | Tidak ada formulir kertas; semua dokumen resmi dihasilkan sistem dalam PDF. Pengecualian: SKL ditandatangani Prodi di luar sistem, lalu pindaiannya diarsipkan. |
| SRS-NFR-08 | Konfigurabilitas | Aturan yang berbeda antarprodi tidak ditanam di kode. |
| SRS-NFR-09 | Kinerja (usulan) | Halaman utama dan dashboard tampil dalam 3 detik pada kondisi normal; pembuatan satu PDF dalam 10 detik. |
| SRS-NFR-10 | Usabilitas | Dashboard selalu menampilkan langkah berikutnya; pesan penolakan menyebut apa yang harus diperbaiki; tampilan responsif (desktop dengan sidebar, tablet dengan rail, ponsel dengan navigasi bawah) dan konsisten dengan Modul 1. |
| SRS-NFR-11 | Keandalan | Kegagalan notifikasi atau PDF tidak boleh menghilangkan status pengajuan; dapat dicoba ulang. |
| SRS-NFR-12 | Pemeliharaan | Kode modul terpisah (migration, model, controller, rute, halaman) dan memakai mock saat API Modul 1 (Tim A) belum tersedia. |
| SRS-NFR-13 | Pengujian | Tiap fitur Must memiliki skenario uji dan lulus uji fungsional sebelum Sprint 7. |
| SRS-NFR-14 | Ketersediaan (usulan) | Sistem dapat diakses selama masa pengajuan, seminar/sidang, revisi, dan penerbitan dokumen. Basis data PostgreSQL 17 dicadangkan berkala (usulan: harian) dan prosedur pemulihan diuji sebelum Sprint 7. |
| SRS-NFR-15 | Kompatibilitas dan portabilitas | Sistem berjalan pada peramban modern (usulan: Chrome, Firefox, Edge, Safari) dengan tampilan responsif; dijalankan dengan Docker Compose (Nginx, PHP-FPM, PostgreSQL 17) dan dikembangkan dengan Laravel Sail. |
| SRS-NFR-16 | Keamanan transport dan data | Seluruh akses melalui HTTPS (TLS); kata sandi di-hash dengan bcrypt/argon2; kolom sensitif disimpan terenkripsi (encrypted cast AES-256). |
| SRS-NFR-17 | Kapasitas (usulan) | Sistem melayani satu periode TA (usulan: 300 pengguna terdaftar, 50 pengguna bersamaan, berkas unggahan maksimal 10 MB) tanpa penurunan kinerja di luar SRS-NFR-09. |
| SRS-NFR-18 | Kepatuhan pengujian | Pengujian unit dan fitur memakai Pest, termasuk uji Policy per peran, uji komponen Livewire, dan uji penolakan akses lintas kelompok dan lintas prodi; dijalankan otomatis oleh GitHub Actions. F00.9 dan F08.8 terlihat pada pengujian Sprint 7. |


## 8. Teknis dan Integrasi

### 8.1 Arsitektur

| Aspek | Keputusan |
|---|---|
| Aplikasi | Laravel 13 modular monolith untuk Modul 1 dan 2; Blade + Livewire 4; Tailwind CSS 4; Vite |
| Kode Modul 2 | `app/Modules/Modul2/Features/{Submissions, Scheduling, Assessment, Signatures, Revisions, FinalGrades, Graduation, Progress}` |
| Basis data | PostgreSQL 17; migrasi di `schema/` (Sequelize, Kelompok 4); `php artisan migrate` diblokir |
| Route | Web (URL Indonesia, nama `m2.*`) dan REST `/api/v1` (Sanctum, ability `modul2:*`); keduanya memanggil Service yang sama |
| Integrasi | Hanya kontrak `App\Contracts\Modul1`; tidak memakai `App\Modules\Modul1` (tes Arch) |
| Autentikasi | Fortify (sesi); spatie/laravel-permission tanpa teams; satu peran global per akun; akun Koordinator per prodi |
| Kesalahan | 409 aturan bisnis/bentrok/terkunci; 422 validasi/catatan kosong; 403 lintas kelompok/prodi/peran |
| Pengujian | Pest 4 (unit, fitur, Arch) pada PostgreSQL asli, Pint, GitHub Actions |


### 8.2 Kontrak Modul 1 yang Dipakai

| Kontrak | Penyedia | Kegunaan |
|---|---|---|
| `ReadinessService` | Readiness | Gate F06.2: dokumen disetujui, Turnitin & GenAI lolos, bimbingan valid, formulir bimbingan, kesiapan maju |
| `TimelineWindowService` | Timeline | Jendela pengajuan per kegiatan (409 bila tutup) |
| `ConfigurationReader` | Configuration | Snapshot kelompok: rantai approval, sesi, rubrik, bobot, skala, kategori keputusan, checklist artefak |
| `GroupAccessGate` | Grouping | Otorisasi Policy: anggota, Pembimbing 1/2, Penguji 1/2, Koordinator prodi |
| `ExaminerCandidateProvider`, `ExaminerAssignmentService` | Grouping | Penguji yang sudah ditetapkan (group_lecturers) diperiksa gate dan dipakai jadwal |
| `RoomReader` | MasterData | Master ruangan untuk BAAF dan deteksi bentrok |
| `DocumentReader` | Documents | Berkas yang ikut diajukan dan berkas sidang |
| `FileStorageService`, `FileAccessService` | Files | Unggah revisi, artefak, PDF resmi, pindaian SKL; signed URL 5 menit |
| `NotificationService` | Notifications | Notifikasi in-app (tanpa email) untuk setiap perubahan status |
| `PeriodReader`, `ProgressReader` | MasterData, Monitoring | Filter periode; data progres untuk dashboard M12 |
| `AssessmentStatusProvider` (disediakan Kelompok 5) | Modul 2 → Modul 1 | Status hasil per kegiatan untuk Dashboard dan Workspace Modul 1 |
| `CoordinatorAccessResolver (usulan v7)` | Accounts (Modul 1) | Prodi yang dapat dikelola akun sebagai Koordinator (akun prodi atau hak akses aktif); dipakai middleware ability `modul2:coordinator` dan pencatatan `acting_as` |


### 8.3 Data

32 tabel Modul 2; rincian di [ERD-modul2.md](ERD-modul2.md).

| Fitur | Tabel |
|---|---|
| `Submissions` | `assessment_sessions`, `assessment_submissions`, `submission_approvals`, `submission_file_marks` |
| `Scheduling` | `assessment_schedules`, `schedule_participants`, `schedule_changes` |
| `Assessment` | `attendance_sheets`, `attendance_entries`, `feedback_sheets`, `feedback_points`, `score_sheets`, `score_items`, `assessment_minutes`, `assessment_results` |
| `Signatures` | `official_documents`, `document_endorsements`, `signing_keys` |
| `Revisions` | `revisions`, `revision_items`, `revision_sheet_responses`, `revision_submissions`, `revision_approvals` |
| `FinalGrades` | `administration_scores`, `final_grades` |
| `Graduation` | `final_artifacts`, `graduation_statuses`, `archive_handovers`, `repository_entries` |
| `Progress` | `early_warnings`, `report_exports` |
| `AccessGrants` | `coordinator_access_grants` |


## 9. Rencana Rilis

| Sprint | Item | SP | Fokus | Fitur |
|---|---|---|---|---|
| Sprint 4 | 12 | 52 | M06, penjadwalan, dashboard | F06.1, F06.2, F06.3, F06.5, F06.6, F06.7, F07.1, F07.2, F07.3, F12.1, F12.2, F12.3 |
| Sprint 5 | 10 | 42 | F00.9, Ruang Ujian, awal revisi | F00.9, F08.1, F08.2, F08.3, F08.4, F08.5, F08.6, F08.7, F09.1, F09.2 |
| Sprint 6 | 15 | 53 | kunci nilai, revisi, sesi ulang, nilai akhir, artefak, ekspor | F06.8, F08.8, F09.3, F09.4, F10.1, F10.2, F10.3, F10.4, F10.5, F11.1, F11.2, F11.3, F11.4, F11.5, F12.4 |
| Should | 6 | 20 | Bila seluruh Must selesai | F07.4, F08.9, F11.6, F11.7, F12.5, F12.6 |
| Ditunda | 1 | 5 | Tidak dikerjakan rilis ini | F12.7 |
| **Jumlah** | 43 | 167 |  |  |


Kandidat diturunkan ke Should bila velocity Sprint 4 kurang: F07.2 → F09.4 → F12.4. F00.9 dan F08.8 tidak boleh dipotong. Logika murni (state machine, hitung nilai, bentrok, hash) dikerjakan lebih dulu sambil menunggu kontrak dan Fake Modul 1 (`contracts-v1.0.0`).

## 10. Asumsi, Risiko, dan Keputusan Terbuka

| Hal | Keadaan | Pemutus |
|---|---|---|
| Penetapan penguji | Prototipe: halaman di Modul 1 (UC-M03-21). Route API v3 repo: halaman di Modul 2 (F07.1 lama). | Kelompok 4 + 5 |
| Dokumen buatan sistem dan tanda tangan digital (Q-03) | Prototipe: STMS dan Rekap Nilai dibuat dan ditandatangani sistem. Prinsip wadah Modul 1: sistem tidak membuat surat. | Kelompok 4 + 5 + dosen Kriptografi |
| Bobot NS/NB | Sheet Nilai Akhir Koordinator menukar 0,45/0,40; dokumen memakai 0,40·NS + 0,45·NB. | Koordinator TA |
| Akses nilai BAAF | Asumsi BAAF tidak melihat dan tidak mengekspor nilai. | Klien |
| Pengelolaan kunci privat (T7) | Kunci per akun Koordinator dan BAAF disimpan terenkripsi; pemulihan kunci belum diputuskan. | Kelompok 5 + dosen Kriptografi |
| Konfigurasi S1SI dan S1TE | Sementara memakai struktur S1IF. | Klien |
| Pemilik tabel hak akses Koordinator | Usulan: `coordinator_access_grants` di Modul 1 (fitur Accounts) + kontrak `CoordinatorAccessResolver`; peran global baru Admin SDI dan BAA. | Kelompok 4 + 5 |
| Langkah BAAF pada rantai approval | v6/v7 menghapus verifikasi BAAF untuk S1IF; perlu konfirmasi apakah S1SI/S1TE masih memakainya (konfigurasi per prodi). | Klien + Koordinator |
| Batas jumlah sesi ulang | Prototipe tidak membatasi jumlah sesi ulang; aturan akademik (mis. maksimal 2 kali) belum diketahui. | Klien |
| Dokumen turunan SRS belum mengikuti v7 | SRS rev7 v2.3 sudah; dokumen turunan (use case scenario, user story, swimlane, product backlog) masih rev6. | Kelompok 5 |


- **Risiko:** Sprint 6 terberat (15 item, 53 SP, termasuk F06.8 baru); hak akses Koordinator bergantung persetujuan K4 atas tabel `coordinator_access_grants`; kontrak Modul 1 dan `schema/` belum ada di repo; F00.9 bergantung keputusan Q-03.
- **Asumsi:** kelompok dan pembimbing dipublikasikan di Modul 1 sebelum pengajuan; penguji ditetapkan sekali per kelompok; nilai hanya terlihat setelah publikasi.

## 11. Glosarium

| Istilah | Arti |
|---|---|
| NS, NB, NAD, NA | Nilai sidang, nilai bimbingan, nilai administrasi, nilai akhir fase |
| Ketua Sidang | Pembimbing 1 (sejak v6) |
| Ketua Penguji / Anggota Penguji | Penguji 1 / Penguji 2 |
| Sesi | Satu kali pelaksanaan kegiatan asesmen; sesi Gagal tetap tersimpan dan sesi ulang bernomor berikutnya |
| Hak akses Koordinator | Izin sementara dari BAAF bagi akun Dosen/Admin SDI/BAA untuk bertindak sebagai Koordinator TA satu prodi |
| Gate | Pemeriksaan otomatis syarat maju sebelum pengajuan dikirim |
| Ruang Ujian | Halaman kelompok bagi pembimbing dan penguji |
| STMS | Surat Tanda Telah Menyelesaikan Sidang |
| SKL | Surat Keterangan Lulus TA |
| BA | Berita acara |
| Snapshot konfigurasi | Konfigurasi prodi yang dibekukan saat kelompok dibentuk (`ta_groups.config_snapshot`) |


## 12. Riwayat Perubahan

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 3 Des 2026 | Versi awal dari prototipe v4, SRS rev6 v2.2, dan keputusan repo (architect.md, ERD v1.8) |
| 1.1 | 3 Des 2026 | Prototipe v6 → v7: F06.4 dihapus, F06.8 baru, F12.7 ditunda, Ketua Sidang = Pembimbing 1, formulir isian (hadir, feedback, berita acara), hak akses Koordinator; jumlah 43 fitur (37 Must, 6 Should), 167 SP. SRS diperbarui ke rev7 v2.3. |

